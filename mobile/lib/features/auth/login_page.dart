import 'package:material_ui/material_ui.dart';

import '../../app/theme.dart';
import '../../core/api_client.dart';
import '../../core/errors.dart';

class LoginPage extends StatefulWidget {
  const LoginPage({super.key, required this.api, required this.onLoggedIn});

  final ApiClient api;
  final VoidCallback onLoggedIn;

  @override
  State<LoginPage> createState() => _LoginPageState();
}

class _LoginPageState extends State<LoginPage> {
  final _formKey = GlobalKey<FormState>();
  final _email = TextEditingController();
  final _password = TextEditingController();
  bool _loading = false;
  String? _error;

  @override
  void dispose() {
    _email.dispose();
    _password.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      await widget.api.login(_email.text.trim(), _password.text);
      widget.onLoggedIn();
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: Column(
        children: [
          const _BrandPanel(),
          Expanded(
            child: SafeArea(
              top: false,
              child: SingleChildScrollView(
                padding: const EdgeInsets.fromLTRB(24, 28, 24, 24),
                child: Form(
                  key: _formKey,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Text('Masuk', style: Theme.of(context).textTheme.headlineSmall),
                      const SizedBox(height: 6),
                      Text(
                        'Gunakan akun yang diberikan admin perusahaan.',
                        style: TextStyle(fontSize: 14, color: AppPalette.of(context).mutedForeground),
                      ),
                      const SizedBox(height: 28),
                      Text('EMAIL', style: monoLabelStyleOf(context)),
                      const SizedBox(height: 8),
                      TextFormField(
                        key: const Key('email'),
                        controller: _email,
                        keyboardType: TextInputType.emailAddress,
                        decoration: const InputDecoration(hintText: 'admin@demo.com'),
                        validator: (v) => (v == null || v.trim().isEmpty) ? 'Email wajib diisi.' : null,
                      ),
                      const SizedBox(height: 18),
                      Text('PASSWORD', style: monoLabelStyleOf(context)),
                      const SizedBox(height: 8),
                      TextFormField(
                        key: const Key('password'),
                        controller: _password,
                        obscureText: true,
                        decoration: const InputDecoration(hintText: '••••••••'),
                        validator: (v) => (v == null || v.isEmpty) ? 'Password wajib diisi.' : null,
                        onFieldSubmitted: (_) => _submit(),
                      ),
                      if (_error != null) ...[
                        const SizedBox(height: 18),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                          decoration: BoxDecoration(
                            color: AppPalette.of(context).destructive.withValues(alpha: 0.05),
                            border: Border.all(color: AppPalette.of(context).destructive.withValues(alpha: 0.3)),
                            borderRadius: BorderRadius.circular(3),
                          ),
                          child: Text(_error!, style: TextStyle(fontSize: 14, color: AppPalette.of(context).destructive)),
                        ),
                      ],
                      const SizedBox(height: 22),
                      SizedBox(
                        height: 44,
                        child: FilledButton(
                          key: const Key('login-button'),
                          onPressed: _loading ? null : _submit,
                          child: Text(_loading ? 'Memproses...' : 'Masuk'),
                        ),
                      ),
                      const SizedBox(height: 28),
                      Container(
                        padding: const EdgeInsets.only(top: 14),
                        decoration: BoxDecoration(border: Border(top: BorderSide(color: AppPalette.of(context).border))),
                        child: Text(
                          'Demo · admin@demo.com / password',
                          style: TextStyle(fontFamily: plexMono, fontSize: 11, color: AppPalette.of(context).mutedForeground),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

/// Panel identitas gelap di atas form (padanan panel kiri halaman login web).
class _BrandPanel extends StatelessWidget {
  const _BrandPanel();

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      color: AppColors.sidebar,
      child: Stack(
        children: [
          const Positioned.fill(child: CustomPaint(painter: _GridPainter())),
          SafeArea(
            bottom: false,
            child: Padding(
              padding: const EdgeInsets.fromLTRB(24, 20, 24, 22),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Row(
                    children: [
                      Icon(Icons.hexagon_outlined, color: AppColors.brandOrange, size: 24),
                      SizedBox(width: 10),
                      Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'AETS',
                            style: TextStyle(
                              fontFamily: plexMono,
                              fontSize: 14,
                              fontWeight: FontWeight.w600,
                              letterSpacing: 2.5,
                              color: AppColors.brandWhite,
                            ),
                          ),
                          SizedBox(height: 3),
                          Text('Asset Tracking', style: TextStyle(fontSize: 10, color: Color(0x8CEAE8E3))),
                        ],
                      ),
                    ],
                  ),
                  const SizedBox(height: 22),
                  const Text(
                    'ASSET & EQUIPMENT TRACKING SYSTEM',
                    style: TextStyle(
                      fontFamily: plexMono,
                      fontSize: 10,
                      letterSpacing: 1.4,
                      color: AppColors.brandOrange,
                    ),
                  ),
                  const SizedBox(height: 8),
                  const Text(
                    'Satu catatan untuk setiap aset: di mana, kondisi apa, biaya berapa.',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.w600, height: 1.3, color: AppColors.brandWhite),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _GridPainter extends CustomPainter {
  const _GridPainter();

  @override
  void paint(Canvas canvas, Size size) {
    final paint = Paint()
      ..color = const Color(0x14FFFFFF)
      ..strokeWidth = 1;
    for (double x = 0; x <= size.width; x += 64) {
      canvas.drawLine(Offset(x, 0), Offset(x, size.height), paint);
    }
    for (double y = 0; y <= size.height; y += 64) {
      canvas.drawLine(Offset(0, y), Offset(size.width, y), paint);
    }
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}
