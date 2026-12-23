import 'package:material_ui/material_ui.dart';

import '../../core/api_client.dart';
import '../../core/errors.dart';

/// Lookup aset dari kode aset/serial/UUID tanpa kamera; kembalikan id aset atau null.
Future<int?> lookupAssetByCode(BuildContext context, ApiClient api) async {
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
  if (code == null || code.trim().isEmpty || !context.mounted) return null;
  try {
    final asset = await api.findByCode(code);
    return asset['id'] as int;
  } on ApiException catch (e) {
    if (context.mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.message)));
    return null;
  }
}
