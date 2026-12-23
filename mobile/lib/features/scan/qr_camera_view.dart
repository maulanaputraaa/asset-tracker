import 'package:material_ui/material_ui.dart';
import 'package:mobile_scanner/mobile_scanner.dart';

/// Pratinjau kamera QR dengan caption seragam untuk semua layar scan AETS.
class QrCameraView extends StatelessWidget {
  const QrCameraView({super.key, required this.onDetect, this.busy = false});

  final void Function(BarcodeCapture capture) onDetect;
  final bool busy;

  @override
  Widget build(BuildContext context) {
    return Stack(
      children: [
        MobileScanner(onDetect: onDetect),
        if (busy) const Center(child: CircularProgressIndicator()),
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
    );
  }
}
