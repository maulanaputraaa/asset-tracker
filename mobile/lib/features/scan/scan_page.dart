import 'package:material_ui/material_ui.dart';
import 'package:mobile_scanner/mobile_scanner.dart';

import '../../app/theme.dart';
import '../../core/api_client.dart';
import '../../core/errors.dart';
import '../../core/qr.dart';
import 'qr_camera_view.dart';

/// Buka layar scan QR dan kembalikan id aset hasil resolve server (null bila batal).
Future<int?> scanAssetQr(BuildContext context, ApiClient api) =>
    Navigator.push<int>(context, MaterialPageRoute(builder: (_) => ScanPage(api: api)));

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
      appBar: AppBar(
        title: Row(
          children: [
            Text('AETS / ', style: TextStyle(color: AppPalette.of(context).mutedForeground)),
            const Text('Scan QR'),
          ],
        ),
      ),
      body: QrCameraView(onDetect: _onDetect, busy: _busy),
    );
  }
}
