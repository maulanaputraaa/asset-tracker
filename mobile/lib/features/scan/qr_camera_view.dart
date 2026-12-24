import 'package:material_ui/material_ui.dart';
import 'package:mobile_scanner/mobile_scanner.dart';

import '../../app/theme.dart';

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
        Positioned(
          left: 16,
          right: 16,
          bottom: 24,
          child: Center(
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 7),
              decoration: BoxDecoration(
                color: const Color(0x991A1713),
                borderRadius: BorderRadius.circular(5),
              ),
              child: const Text(
                'Arahkan kamera ke QR aset (aets://asset/...).',
                textAlign: TextAlign.center,
                style: TextStyle(fontFamily: plexMono, fontSize: 11, letterSpacing: 0.2, color: Colors.white),
              ),
            ),
          ),
        ),
      ],
    );
  }
}
