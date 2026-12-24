import 'package:material_ui/material_ui.dart';
import 'package:mobile_scanner/mobile_scanner.dart';

import '../../app/theme.dart';
import '../../core/api_client.dart';
import '../../core/qr.dart';
import 'qr_camera_view.dart';

/// Scan QR lalu kembalikan UUID aset (tanpa resolve server → aman offline).
Future<String?> scanAssetUuid(BuildContext context, ApiClient api) =>
    Navigator.push<String>(context, MaterialPageRoute(builder: (_) => ScanUuidPage(api: api)));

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
      appBar: AppBar(
        title: Row(
          children: [
            Text('AETS / ', style: TextStyle(color: AppPalette.of(context).mutedForeground)),
            const Text('Scan aset'),
          ],
        ),
      ),
      body: QrCameraView(onDetect: _onDetect),
    );
  }
}
