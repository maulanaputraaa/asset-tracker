import 'package:material_ui/material_ui.dart';

import 'status_badge.dart';

/// Kartu section standar: judul + badge status opsional di kanan.
class SectionCard extends StatelessWidget {
  const SectionCard({super.key, required this.title, this.status, this.children = const []});

  final String title;
  final String? status;
  final List<Widget> children;

  @override
  Widget build(BuildContext context) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(title, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w600)),
                ),
                if (status != null) StatusBadge(status!),
              ],
            ),
            if (children.isNotEmpty) const SizedBox(height: 4),
            ...children,
          ],
        ),
      ),
    );
  }
}
