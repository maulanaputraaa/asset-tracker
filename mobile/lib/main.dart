import 'dart:async' show unawaited;

import 'package:flutter/foundation.dart' show TargetPlatform, defaultTargetPlatform, kIsWeb;
import 'package:flutter/semantics.dart' show SemanticsBinding;
import 'package:material_ui/material_ui.dart';
import 'package:mobile_scanner/mobile_scanner.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'api.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  if (kIsWeb) SemanticsBinding.instance.ensureSemantics();
  final prefs = await SharedPreferences.getInstance();
  final api = ApiClient();
  final token = prefs.getString('aets_token');
  if (token != null) {
    api.restoreSession(token, prefs.getString('aets_user_name'), prefs.getString('aets_user_role'));
  }
  api.attachPrefs(prefs);
  if (api.isLoggedIn) unawaited(api.syncPending());
  runApp(AetsApp(client: api, prefs: prefs));
}

/// Kamera hanya dipakai di platform yang didukung mobile_scanner; sisanya lewat input kode.
bool get cameraSupported =>
    kIsWeb ||
    defaultTargetPlatform == TargetPlatform.android ||
    defaultTargetPlatform == TargetPlatform.iOS ||
    defaultTargetPlatform == TargetPlatform.macOS;

class AetsApp extends StatefulWidget {
  const AetsApp({super.key, this.client, this.prefs});

  final ApiClient? client;
  final SharedPreferences? prefs;

  @override
  State<AetsApp> createState() => _AetsAppState();
}

class _AetsAppState extends State<AetsApp> {
  late final ApiClient api = widget.client ?? ApiClient();

  Future<void> _persistSession() async {
    final prefs = widget.prefs;
    if (prefs == null) return;
    final token = api.token;
    if (token == null) {
      await prefs.remove('aets_token');
      await prefs.remove('aets_user_name');
      await prefs.remove('aets_user_role');
    } else {
      await prefs.setString('aets_token', token);
      await prefs.setString('aets_user_name', api.userName ?? '');
      await prefs.setString('aets_user_role', api.userRole ?? '');
    }
  }

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'AETS Mobile',
      theme: ThemeData(colorScheme: ColorScheme.fromSeed(seedColor: Colors.teal)),
      home: api.isLoggedIn
          ? AssetsPage(
              api: api,
              onLoggedOut: () {
                _persistSession();
                setState(() {});
              },
            )
          : LoginPage(
              api: api,
              onLoggedIn: () {
                _persistSession();
                setState(() {});
              },
            ),
    );
  }
}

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

  @override
  void dispose() {
    _email.dispose();
    _password.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;
    setState(() => _loading = true);
    try {
      await widget.api.login(_email.text.trim(), _password.text);
      widget.onLoggedIn();
    } on ApiException catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.message)));
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(24),
            child: Form(
              key: _formKey,
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const Text('AETS', textAlign: TextAlign.center, style: TextStyle(fontSize: 28, fontWeight: FontWeight.bold)),
                  const SizedBox(height: 24),
                  TextFormField(
                    key: const Key('email'),
                    controller: _email,
                    keyboardType: TextInputType.emailAddress,
                    decoration: const InputDecoration(labelText: 'Email', border: OutlineInputBorder()),
                    validator: (v) => (v == null || v.trim().isEmpty) ? 'Email wajib diisi.' : null,
                  ),
                  const SizedBox(height: 12),
                  TextFormField(
                    key: const Key('password'),
                    controller: _password,
                    obscureText: true,
                    decoration: const InputDecoration(labelText: 'Password', border: OutlineInputBorder()),
                    validator: (v) => (v == null || v.isEmpty) ? 'Password wajib diisi.' : null,
                    onFieldSubmitted: (_) => _submit(),
                  ),
                  const SizedBox(height: 16),
                  FilledButton(
                    key: const Key('login-button'),
                    onPressed: _loading ? null : _submit,
                    child: Text(_loading ? 'Memproses...' : 'Masuk'),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}

class AssetsPage extends StatefulWidget {
  const AssetsPage({super.key, required this.api, required this.onLoggedOut});

  final ApiClient api;
  final VoidCallback onLoggedOut;

  @override
  State<AssetsPage> createState() => _AssetsPageState();
}

class _AssetsPageState extends State<AssetsPage> {
  final _search = TextEditingController();
  List<Map<String, dynamic>> _rows = [];
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _search.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    if (widget.api.pendingCount > 0) await widget.api.syncPending();
    try {
      final rows = await widget.api.assets(search: _search.text.trim());
      if (mounted) setState(() => _rows = rows);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _logout() async {
    await widget.api.logout();
    widget.onLoggedOut();
  }

  Future<void> _manualLookup() async {
    final ctrl = TextEditingController();
    final code = await showDialog<String>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Cari aset'),
        content: TextField(
          controller: ctrl,
          autofocus: true,
          decoration: const InputDecoration(hintText: 'Kode aset, serial, atau UUID'),
          onSubmitted: (v) => Navigator.pop(ctx, v),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Batal')),
          FilledButton(onPressed: () => Navigator.pop(ctx, ctrl.text), child: const Text('Cari')),
        ],
      ),
    );
    if (code == null || code.trim().isEmpty || !mounted) return;
    try {
      final asset = await widget.api.findByCode(code);
      if (!mounted) return;
      await Navigator.push(context, MaterialPageRoute(builder: (_) => AssetDetailPage(api: widget.api, id: asset['id'] as int)));
    } on ApiException catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.message)));
    }
  }

  Future<void> _scan() async {
    final id = await Navigator.push<int>(context, MaterialPageRoute(builder: (_) => ScanPage(api: widget.api)));
    if (id == null || !mounted) return;
    await Navigator.push(context, MaterialPageRoute(builder: (_) => AssetDetailPage(api: widget.api, id: id)));
    if (mounted) setState(() {});
  }

  Future<void> _openOpname() async {
    await Navigator.push(context, MaterialPageRoute(builder: (_) => OpnameListPage(api: widget.api)));
    if (mounted) setState(() {});
  }

  Future<void> _sync() async {
    final sent = await widget.api.syncPending();
    if (!mounted) return;
    setState(() {});
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(sent == 0 ? 'Antrean kosong atau server belum terjangkau.' : '$sent data terkirim.')),
    );
    await _load();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(widget.api.userName == null ? 'Aset' : 'Aset · ${widget.api.userName}'),
        actions: [
          IconButton(tooltip: 'Stock opname', key: const Key('opname-button'), onPressed: _openOpname, icon: const Icon(Icons.fact_check_outlined)),
          if (widget.api.pendingCount > 0)
            IconButton(
              tooltip: 'Sinkronkan ${widget.api.pendingCount} data offline',
              onPressed: _sync,
              icon: const Icon(Icons.cloud_upload_outlined),
            ),
          IconButton(tooltip: 'Keluar', onPressed: _logout, icon: const Icon(Icons.logout)),
        ],
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.all(12),
            child: Row(
              children: [
                Expanded(
                  child: TextField(
                    key: const Key('search'),
                    controller: _search,
                    decoration: const InputDecoration(hintText: 'Cari nama/kode aset', border: OutlineInputBorder(), isDense: true),
                    onSubmitted: (_) => _load(),
                  ),
                ),
                IconButton(tooltip: 'Cari', onPressed: _load, icon: const Icon(Icons.search)),
              ],
            ),
          ),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 12),
            child: Row(
              children: [
                if (cameraSupported)
                  Expanded(
                    child: FilledButton.icon(
                      key: const Key('scan-button'),
                      onPressed: _scan,
                      icon: const Icon(Icons.qr_code_scanner),
                      label: const Text('Scan QR'),
                    ),
                  ),
                if (cameraSupported) const SizedBox(width: 8),
                Expanded(
                  child: OutlinedButton.icon(
                    key: const Key('lookup-button'),
                    onPressed: _manualLookup,
                    icon: const Icon(Icons.keyboard),
                    label: const Text('Input kode/UUID'),
                  ),
                ),
              ],
            ),
          ),
          if (_error != null)
            Padding(
              padding: const EdgeInsets.all(12),
              child: Text(_error!, style: TextStyle(color: Theme.of(context).colorScheme.error)),
            ),
          Expanded(
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : RefreshIndicator(
                    onRefresh: _load,
                    child: _rows.isEmpty
                        ? ListView(children: const [Padding(padding: EdgeInsets.all(24), child: Center(child: Text('Tidak ada aset.')))])
                        : ListView.separated(
                            itemCount: _rows.length,
                            separatorBuilder: (_, _) => const Divider(height: 1),
                            itemBuilder: (_, i) {
                              final a = _rows[i];
                              final site = (a['site'] as Map<String, dynamic>?)?['name'];
                              return ListTile(
                                title: Text('${a['asset_code']}'),
                                subtitle: Text('${a['name']}${site == null ? '' : ' · $site'}'),
                                trailing: Text('${a['status']}'),
                                onTap: () => Navigator.push(
                                  context,
                                  MaterialPageRoute(builder: (_) => AssetDetailPage(api: widget.api, id: a['id'] as int)),
                                ),
                              );
                            },
                          ),
                  ),
          ),
        ],
      ),
    );
  }
}

class ScanPage extends StatefulWidget {
  const ScanPage({super.key, required this.api});

  final ApiClient api;

  @override
  State<ScanPage> createState() => _ScanPageState();
}

class _ScanPageState extends State<ScanPage> {
  bool _busy = false;

  Future<void> _onDetect(BarcodeCapture capture) async {
    if (_busy) return;
    final raw = capture.barcodes.isEmpty ? null : capture.barcodes.first.rawValue;
    if (raw == null) return;
    final payload = qrPayloadFrom(raw);
    if (payload == null) return;
    setState(() => _busy = true);
    try {
      final asset = await widget.api.resolveQr(payload);
      if (mounted) Navigator.pop(context, asset['id'] as int);
    } on ApiException catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.message)));
        setState(() => _busy = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Scan QR aset')),
      body: Stack(
        children: [
          MobileScanner(onDetect: _onDetect),
          if (_busy) const Center(child: CircularProgressIndicator()),
          const Positioned(
            left: 16,
            right: 16,
            bottom: 24,
            child: Text(
              'Arahkan kamera ke QR aset (aets://asset/...).',
              textAlign: TextAlign.center,
              style: TextStyle(color: Colors.white, shadows: [Shadow(blurRadius: 4, color: Colors.black)]),
            ),
          ),
        ],
      ),
    );
  }
}

class AssetDetailPage extends StatefulWidget {
  const AssetDetailPage({super.key, required this.api, required this.id});

  final ApiClient api;
  final int id;

  @override
  State<AssetDetailPage> createState() => _AssetDetailPageState();
}

class _AssetDetailPageState extends State<AssetDetailPage> {
  late Future<Map<String, dynamic>> _future;

  @override
  void initState() {
    super.initState();
    _future = widget.api.asset(widget.id);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Detail aset')),
      body: Column(
        children: [
          Expanded(
            child: FutureBuilder<Map<String, dynamic>>(
              future: _future,
              builder: (context, snap) {
          if (snap.connectionState != ConnectionState.done) return const Center(child: CircularProgressIndicator());
          if (snap.hasError) {
            return Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Text('${snap.error}', textAlign: TextAlign.center),
              ),
            );
          }
          final a = snap.data ?? {};
          String nameOf(String key) => ((a[key] as Map<String, dynamic>?)?['name']).toString();
          final rows = <MapEntry<String, String>>[
            MapEntry('Kode', '${a['asset_code'] ?? '-'}'),
            MapEntry('Nama', '${a['name'] ?? '-'}'),
            MapEntry('Status', '${a['status'] ?? '-'}'),
            MapEntry('Kategori', a['category'] == null ? '-' : nameOf('category')),
            MapEntry('Site', a['site'] == null ? '-' : nameOf('site')),
            MapEntry('Lokasi', a['location'] == null ? '-' : nameOf('location')),
            MapEntry('Merek', '${a['brand'] ?? '-'}'),
            MapEntry('Serial', '${a['serial_number'] ?? '-'}'),
            MapEntry('Harga perolehan', '${a['purchase_cost'] ?? '-'}'),
            MapEntry('UUID', '${a['uuid'] ?? '-'}'),
          ];
          return ListView.separated(
            padding: const EdgeInsets.all(16),
            itemCount: rows.length,
            separatorBuilder: (_, _) => const Divider(height: 1),
            itemBuilder: (_, i) => ListTile(
              dense: true,
              title: Text(rows[i].key),
              trailing: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 220),
                child: Text(rows[i].value, textAlign: TextAlign.right),
              ),
            ),
              );
            },
            ),
          ),
          SafeArea(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: SizedBox(
                width: double.infinity,
                child: FilledButton.icon(
                  key: const Key('report-damage-button'),
                  onPressed: _reportDamage,
                  icon: const Icon(Icons.report_problem_outlined),
                  label: const Text('Lapor kerusakan'),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Future<void> _reportDamage() async {
    final ctrl = TextEditingController();
    final complaint = await showDialog<String>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Lapor kerusakan'),
        content: TextField(
          key: const Key('damage-complaint-field'),
          controller: ctrl,
          autofocus: true,
          maxLines: 3,
          decoration: const InputDecoration(labelText: 'Keluhan / kerusakan'),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Batal')),
          FilledButton(key: const Key('damage-submit-button'), onPressed: () => Navigator.pop(ctx, ctrl.text), child: const Text('Kirim')),
        ],
      ),
    );
    if (complaint == null || complaint.trim().isEmpty || !mounted) return;
    try {
      final res = await widget.api.reportDamage(widget.id, complaint.trim());
      if (!mounted) return;
      final queued = res['queued'] == true;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(queued ? 'Disimpan offline, akan dikirim saat online.' : 'Laporan kerusakan terkirim.')),
      );
    } on ApiException catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.message)));
    }
  }
}

class OpnameListPage extends StatefulWidget {
  const OpnameListPage({super.key, required this.api});

  final ApiClient api;

  @override
  State<OpnameListPage> createState() => _OpnameListPageState();
}

class _OpnameListPageState extends State<OpnameListPage> {
  late Future<List<Map<String, dynamic>>> _future;

  @override
  void initState() {
    super.initState();
    _future = widget.api.stockOpnames();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Stock opname')),
      body: FutureBuilder<List<Map<String, dynamic>>>(
        future: _future,
        builder: (context, snap) {
          if (snap.connectionState != ConnectionState.done) return const Center(child: CircularProgressIndicator());
          if (snap.hasError) {
            return Center(child: Padding(padding: const EdgeInsets.all(24), child: Text('${snap.error}', textAlign: TextAlign.center)));
          }
          final rows = snap.data ?? [];
          if (rows.isEmpty) return const Center(child: Text('Belum ada sesi opname.'));
          return RefreshIndicator(
            onRefresh: () async => setState(() => _future = widget.api.stockOpnames()),
            child: ListView.separated(
              itemCount: rows.length,
              separatorBuilder: (_, _) => const Divider(height: 1),
              itemBuilder: (_, i) {
                final s = rows[i];
                return ListTile(
                  title: Text('${s['name'] ?? '-'}'),
                  subtitle: Text('${(s['site'] as Map<String, dynamic>?)?['name'] ?? '-'} · ${s['status'] ?? '-'}'),
                  trailing: const Icon(Icons.chevron_right),
                  onTap: () => Navigator.push(
                    context,
                    MaterialPageRoute(builder: (_) => OpnameDetailPage(api: widget.api, id: s['id'] as int)),
                  ),
                );
              },
            ),
          );
        },
      ),
    );
  }
}

class OpnameDetailPage extends StatefulWidget {
  const OpnameDetailPage({super.key, required this.api, required this.id});

  final ApiClient api;
  final int id;

  @override
  State<OpnameDetailPage> createState() => _OpnameDetailPageState();
}

class _OpnameDetailPageState extends State<OpnameDetailPage> {
  Map<String, dynamic>? _data;
  String? _error;
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final data = await widget.api.stockOpname(widget.id);
      if (mounted) setState(() => _data = data);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  void _toast(String msg) {
    if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
  }

  Future<void> _scanUuid() async {
    final enabled = cameraSupported;
    String? uuid;
    if (enabled) {
      uuid = await Navigator.push<String>(context, MaterialPageRoute(builder: (_) => ScanUuidPage(api: widget.api)));
    }
    if (!mounted) return;
    // Kamera tak tersedia / batal: tetap izinkan input UUID manual.
    uuid ??= await _askUuid();
    if (uuid == null || uuid.isEmpty || !mounted) return;
    try {
      final res = await widget.api.scanOpname(widget.id, uuid);
      if (res['queued'] == true) {
        _toast('Disimpan offline, akan dikirim saat online.');
      } else {
        _toast('${res['message'] ?? 'Aset dipindai.'}');
        await _load();
      }
    } on ApiException catch (e) {
      _toast(e.message);
    }
  }

  Future<String?> _askUuid() async {
    final ctrl = TextEditingController();
    final raw = await showDialog<String>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Scan aset'),
        content: TextField(
          key: const Key('opname-uuid-field'),
          controller: ctrl,
          autofocus: true,
          decoration: const InputDecoration(labelText: 'UUID atau kode aset'),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Batal')),
          FilledButton(
            key: const Key('opname-uuid-submit'),
            onPressed: () => Navigator.pop(ctx, ctrl.text.trim()),
            child: const Text('Cek'),
          ),
        ],
      ),
    );
    if (raw == null || raw.isEmpty || !mounted) return null;
    if (RegExp(r'^[0-9a-fA-F-]{36}$').hasMatch(raw)) return raw;
    try {
      final asset = await widget.api.findByCode(raw);
      return asset['uuid']?.toString();
    } on ApiException catch (e) {
      _toast(e.message);
      return null;
    }
  }

  Future<void> _finalize() async {
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Finalisasi opname?'),
        content: const Text('Selisih akan ditandai dan sesi ditutup.'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Batal')),
          FilledButton(key: const Key('opname-finalize-confirm'), onPressed: () => Navigator.pop(ctx, true), child: const Text('Finalisasi')),
        ],
      ),
    );
    if (ok != true || !mounted) return;
    try {
      final res = await widget.api.finalizeOpname(widget.id);
      final stats = res['stats'] as Map<String, dynamic>?;
      _toast('Opname selesai. Ditemukan ${stats?['found'] ?? 0}, hilang ${stats?['missing'] ?? 0}.');
      await _load();
    } on ApiException catch (e) {
      _toast(e.message);
    }
  }

  @override
  Widget build(BuildContext context) {
    final d = _data;
    final items = (d?['items'] as List? ?? const []).cast<Map<String, dynamic>>();
    final status = d?['status']?.toString() ?? '';
    final canFinalize = status == 'In Progress' && (widget.api.userRole == 'admin' || widget.api.userRole == 'teknisi');
    final pendingOffline = widget.api.pendingCount > 0;
    return Scaffold(
      appBar: AppBar(title: Text(d?['name']?.toString() ?? 'Detail opname')),
      body: _loading && d == null
          ? const Center(child: CircularProgressIndicator())
          : _error != null
          ? Center(child: Padding(padding: const EdgeInsets.all(24), child: Text(_error!, textAlign: TextAlign.center)))
          : Column(
              children: [
                Expanded(
                  child: RefreshIndicator(
                    onRefresh: _load,
                    child: ListView.separated(
                      itemCount: items.length + 1,
                      separatorBuilder: (_, _) => const Divider(height: 1),
                      itemBuilder: (_, i) {
                        if (i == 0) {
                          return Padding(
                            padding: const EdgeInsets.all(16),
                            child: Text(
                              'Status: $status · ${items.length} item · ${items.where((it) => it['status'] == 'Found' || it['status'] == 'Found Different Location').length} ditemukan'
                              '${pendingOffline ? ' · ${widget.api.pendingCount} scan offline menunggu sinkron' : ''}',
                            ),
                          );
                        }
                        final it = items[i - 1];
                        final asset = it['asset'] as Map<String, dynamic>?;
                        final label = asset != null ? '${asset['asset_code']} · ${asset['name']}' : (it['external_uuid']?.toString() ?? '-');
                        return ListTile(
                          dense: true,
                          title: Text(label),
                          subtitle: Text('${it['status'] ?? '-'}'),
                        );
                      },
                    ),
                  ),
                ),
                SafeArea(
                  child: Padding(
                    padding: const EdgeInsets.all(16),
                    child: Row(
                      children: [
                        Expanded(
                          child: FilledButton.icon(
                            key: const Key('opname-scan-button'),
                            onPressed: status == 'In Progress' ? _scanUuid : null,
                            icon: const Icon(Icons.qr_code_scanner),
                            label: const Text('Scan aset'),
                          ),
                        ),
                        if (canFinalize) ...[
                          const SizedBox(width: 12),
                          OutlinedButton(key: const Key('opname-finalize-button'), onPressed: _finalize, child: const Text('Finalisasi')),
                        ],
                      ],
                    ),
                  ),
                ),
              ],
            ),
    );
  }
}

/// Scan QR lalu kembalikan UUID aset (tanpa resolve server → aman offline).
class ScanUuidPage extends StatefulWidget {
  const ScanUuidPage({super.key, required this.api});

  final ApiClient api;

  @override
  State<ScanUuidPage> createState() => _ScanUuidPageState();
}

class _ScanUuidPageState extends State<ScanUuidPage> {
  bool _handled = false;

  void _onDetect(BarcodeCapture capture) {
    if (_handled) return;
    for (final b in capture.barcodes) {
      final uuid = assetUuidFrom(b.rawValue ?? '');
      if (uuid != null) {
        _handled = true;
        Navigator.pop(context, uuid);
        return;
      }
    }
    if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('QR bukan aset AETS.')));
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Scan aset')),
      body: Stack(
        children: [
          MobileScanner(onDetect: _onDetect),
          const Positioned(
            left: 16,
            right: 16,
            bottom: 24,
            child: Text(
              'Arahkan kamera ke QR aset (aets://asset/...).',
              textAlign: TextAlign.center,
              style: TextStyle(color: Colors.white, shadows: [Shadow(blurRadius: 4, color: Colors.black)]),
            ),
          ),
        ],
      ),
    );
  }
}
