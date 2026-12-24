import 'dart:typed_data';

import 'package:material_ui/material_ui.dart';
import 'package:image_picker/image_picker.dart';

import '../../app/theme.dart';
import '../../core/api_client.dart';
import '../../core/constants.dart';
import '../../core/errors.dart';
import '../transfer/transfer.dart';
import '../../shared/widgets/error_view.dart';
import '../../shared/widgets/status_badge.dart';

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
      appBar: AppBar(
        title: Row(
          children: [
            Text('AETS / Aset / ', style: TextStyle(color: AppPalette.of(context).mutedForeground)),
            const Text('Detail'),
          ],
        ),
      ),
      body: Column(
        children: [
          Expanded(
            child: FutureBuilder<Map<String, dynamic>>(
              future: _future,
              builder: (context, snap) {
                if (snap.connectionState != ConnectionState.done) return const Center(child: CircularProgressIndicator());
                if (snap.hasError) return ErrorView(message: '${snap.error}');
                final a = snap.data ?? {};
                String nameOf(String key) => ((a[key] as Map<String, dynamic>?)?['name']).toString();
                final rows = <MapEntry<String, String>>[
                  MapEntry('Kode aset', '${a['asset_code'] ?? '-'}'),
                  MapEntry('Nama', '${a['name'] ?? '-'}'),
                  MapEntry('Kategori', a['category'] == null ? '-' : nameOf('category')),
                  MapEntry('Site', a['site'] == null ? '-' : nameOf('site')),
                  MapEntry('Lokasi', a['location'] == null ? '-' : nameOf('location')),
                  MapEntry('Merek', '${a['brand'] ?? '-'}'),
                  MapEntry('Serial number', '${a['serial_number'] ?? '-'}'),
                  MapEntry('Harga perolehan', '${a['purchase_cost'] ?? '-'}'),
                  MapEntry('UUID', '${a['uuid'] ?? '-'}'),
                ];
                return ListView(
                  padding: const EdgeInsets.all(16),
                  children: [
                    Card(
                      child: Padding(
                        padding: const EdgeInsets.all(16),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Expanded(child: Text('${a['name'] ?? '-'}', style: Theme.of(context).textTheme.titleLarge)),
                                const SizedBox(width: 8),
                                StatusBadge('${a['status'] ?? '-'}'),
                              ],
                            ),
                            const SizedBox(height: 4),
                            Text(
                              '${a['asset_code'] ?? '-'}',
                              style: TextStyle(fontFamily: plexMono, fontSize: 12, color: AppPalette.of(context).mutedForeground),
                            ),
                            const Padding(
                              padding: EdgeInsets.symmetric(vertical: 14),
                              child: Divider(height: 1),
                            ),
                            for (var i = 0; i < rows.length; i++) ...[
                              if (i > 0) const SizedBox(height: 12),
                              _FieldRow(label: rows[i].key, value: rows[i].value),
                            ],
                          ],
                        ),
                      ),
                    ),
                  ],
                );
              },
            ),
          ),
          SafeArea(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                children: [
                  SizedBox(
                    width: double.infinity,
                    child: OutlinedButton.icon(
                      key: const Key('transfer-button'),
                      onPressed: _openTransfer,
                      icon: const Icon(Icons.local_shipping_outlined),
                      label: const Text('Ajukan transfer'),
                    ),
                  ),
                  const SizedBox(height: 8),
                  SizedBox(
                    width: double.infinity,
                    child: FilledButton.icon(
                      key: const Key('report-damage-button'),
                      onPressed: _reportDamage,
                      icon: const Icon(Icons.report_problem_outlined),
                      label: const Text('Lapor kerusakan'),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  Future<void> _openTransfer() async {
    final a = await _future;
    if (!mounted) return;
    final fromSiteId = int.tryParse('${a['site_id'] ?? ''}');
    if (fromSiteId == null) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Aset belum punya site asal.')));
      return;
    }
    await Navigator.push(context, MaterialPageRoute(builder: (_) => TransferPage(api: widget.api, assetId: widget.id, fromSiteId: fromSiteId)));
  }

  Future<void> _reportDamage() async {
    final ctrl = TextEditingController();
    XFile? picked;
    final result = await showDialog<({String complaint, XFile? photo})>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDialogState) => AlertDialog(
          title: const Text('Lapor kerusakan'),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              TextField(
                key: const Key('damage-complaint-field'),
                controller: ctrl,
                autofocus: true,
                maxLines: 3,
                decoration: const InputDecoration(labelText: 'Keluhan / kerusakan'),
              ),
              const SizedBox(height: 8),
              Row(
                children: [
                  TextButton.icon(
                    key: const Key('damage-photo-button'),
                    onPressed: () async {
                      final img = await ImagePicker().pickImage(source: ImageSource.gallery, maxWidth: 1600, imageQuality: 75);
                      if (img != null) setDialogState(() => picked = img);
                    },
                    icon: const Icon(Icons.photo_camera_outlined),
                    label: const Text('Pilih foto'),
                  ),
                  Expanded(
                    child: Text(
                      picked?.name ?? 'Tanpa foto',
                      key: const Key('damage-photo-name'),
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                ],
              ),
            ],
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Batal')),
            FilledButton(
              key: const Key('damage-submit-button'),
              onPressed: () => Navigator.pop(ctx, (complaint: ctrl.text, photo: picked)),
              child: const Text('Kirim'),
            ),
          ],
        ),
      ),
    );
    if (result == null || result.complaint.trim().isEmpty || !mounted) return;
    try {
      Uint8List? bytes;
      final photo = result.photo;
      if (photo != null) {
        bytes = await photo.readAsBytes();
        if (bytes.lengthInBytes > 2 * 1024 * 1024) {
          if (mounted) {
            ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Ukuran foto maksimal 2 MB.')));
          }
          return;
        }
      }
      final res = await widget.api.reportDamage(widget.id, result.complaint.trim(), photoBytes: bytes, photoName: photo?.name);
      if (!mounted) return;
      final queued = res['queued'] == true;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(queued ? offlineQueuedMessage : 'Laporan kerusakan terkirim.')),
      );
    } on ApiException catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.message)));
    }
  }
}

/// Field detail ala web: label kecil muted di atas, nilai di bawah.
class _FieldRow extends StatelessWidget {
  const _FieldRow({required this.label, required this.value});

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(label, style: TextStyle(fontSize: 12, color: AppPalette.of(context).mutedForeground)),
        const SizedBox(height: 3),
        Text(value, style: const TextStyle(fontSize: 14)),
      ],
    );
  }
}
