import 'package:material_ui/material_ui.dart';

import '../../app/theme.dart';

/// Badge status aset — varian & warna sama dengan `AssetTable.tsx` di web.
class StatusBadge extends StatelessWidget {
  const StatusBadge(this.status, {super.key});

  final String status;

  @override
  Widget build(BuildContext context) {
    final active = status == 'Available';
    final destructive = status == 'Under Maintenance' || status == 'Damaged' || status == 'Lost';
    final outline = status == 'In Use';
    final (bg, fg, side) = switch ((active, destructive, outline)) {
      (true, _, _) => (AppColors.primary, AppColors.primaryForeground, const BorderSide(color: Colors.transparent)),
      (_, true, _) => (AppColors.destructive.withValues(alpha: 0.1), AppColors.destructive, const BorderSide(color: Colors.transparent)),
      (_, _, true) => (AppColors.card, AppColors.foreground, const BorderSide(color: AppColors.border)),
      _ => (AppColors.secondary, AppColors.secondaryForeground, const BorderSide(color: Colors.transparent)),
    };
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
      decoration: BoxDecoration(
        color: bg,
        border: Border.fromBorderSide(side),
        borderRadius: BorderRadius.circular(4),
      ),
      child: Text(
        status,
        style: TextStyle(fontFamily: plexMono, fontSize: 11, fontWeight: FontWeight.w500, letterSpacing: 0.3, color: fg),
      ),
    );
  }
}
