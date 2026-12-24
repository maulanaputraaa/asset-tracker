import 'package:material_ui/material_ui.dart';

import '../../core/api_client.dart';
import '../../core/constants.dart';
import '../../core/errors.dart';
import '../../shared/widgets/error_view.dart';

/// Form ajukan transfer untuk satu aset: pilih site tujuan + alasan.
class TransferPage extends StatefulWidget {
  const TransferPage({super.key, required this.api, required this.assetId, required this.fromSiteId});

  final ApiClient api;
  final int assetId;
  final int fromSiteId;

  @override
  State<TransferPage> createState() => _TransferPageState();
}

class _TransferPageState extends State<TransferPage> {
  late Future<List<Map<String, dynamic>>> _sites;
  final _reason = TextEditingController();
  int? _toSiteId;
  bool _saving = false;

  @override
  void initState() {
    super.initState();
    _sites = widget.api.sites();
  }

  @override
  void dispose() {
    _reason.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    final toSiteId = _toSiteId;
    if (toSiteId == null) return;
    setState(() => _saving = true);
    try {
      final res = await widget.api.createTransfer(widget.assetId, widget.fromSiteId, toSiteId, _reason.text.trim());
      if (!mounted) return;
      final queued = res['queued'] == true;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(queued ? offlineQueuedMessage : 'Pengajuan transfer terkirim.')),
      );
      Navigator.pop(context, true);
    } on ApiException catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.message)));
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Ajukan transfer')),
      body: FutureBuilder<List<Map<String, dynamic>>>(
        future: _sites,
        builder: (context, snap) {
          if (snap.connectionState != ConnectionState.done) return const Center(child: CircularProgressIndicator());
          if (snap.hasError) return ErrorView(message: '${snap.error}');
          final targets = (snap.data ?? []).where((s) => s['id'] != widget.fromSiteId).toList();
          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              Card(
                child: Padding(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      DropdownButtonFormField<int>(
                        key: const Key('transfer-to-site-field'),
                        initialValue: _toSiteId,
                        decoration: const InputDecoration(labelText: 'Site tujuan'),
                        items: [
                          for (final s in targets) DropdownMenuItem(value: s['id'] as int, child: Text('${s['name']}')),
                        ],
                        onChanged: (v) => setState(() => _toSiteId = v),
                      ),
                      const SizedBox(height: 14),
                      TextField(
                        key: const Key('transfer-reason-field'),
                        controller: _reason,
                        maxLines: 3,
                        decoration: const InputDecoration(labelText: 'Alasan (opsional)'),
                      ),
                      const SizedBox(height: 18),
                      FilledButton(
                        key: const Key('transfer-submit-button'),
                        onPressed: _toSiteId == null || _saving ? null : _submit,
                        child: Text(_saving ? 'Mengirim...' : 'Kirim pengajuan'),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          );
        },
      ),
    );
  }
}
