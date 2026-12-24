import 'package:material_ui/material_ui.dart';

import '../../app/theme.dart';
import '../../core/api_client.dart';
import '../../core/constants.dart';
import '../../core/errors.dart';
import '../../core/platform.dart';
import '../../shared/models/asset.dart';
import '../../shared/widgets/error_view.dart';
import '../../shared/widgets/section_card.dart';
import '../../shared/widgets/status_badge.dart';
import '../scan/scan.dart';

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
      uuid = await scanAssetUuid(context, widget.api);
    }
    if (!mounted) return;
    // Kamera tak tersedia / batal: tetap izinkan input UUID manual.
    uuid ??= await _askUuid();
    if (uuid == null || uuid.isEmpty || !mounted) return;
    try {
      final res = await widget.api.scanOpname(widget.id, uuid);
      if (res['queued'] == true) {
        _toast(offlineQueuedMessage);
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
      appBar: AppBar(
        title: Row(
          children: [
            Text('AETS / ', style: TextStyle(color: AppPalette.of(context).mutedForeground)),
            const Text('Opname'),
          ],
        ),
      ),
      body: _loading && d == null
          ? const Center(child: CircularProgressIndicator())
          : _error != null
          ? ErrorView(message: _error!)
          : Column(
              children: [
                Expanded(
                  child: RefreshIndicator(
                    onRefresh: _load,
                    child: ListView.separated(
                      padding: const EdgeInsets.all(16),
                      itemCount: items.length + 1,
                      separatorBuilder: (_, _) => const SizedBox(height: 8),
                      itemBuilder: (_, i) {
                        if (i == 0) {
                          final found = items
                              .where((it) => it['status'] == 'Found' || it['status'] == 'Found Different Location')
                              .length;
                          return SectionCard(
                            title: d?['name']?.toString() ?? 'Detail opname',
                            status: status.isEmpty ? '-' : status,
                            children: [
                              const SizedBox(height: 6),
                              Text(
                                '${items.length} item · $found ditemukan'
                                '${pendingOffline ? ' · ${widget.api.pendingCount} scan offline menunggu sinkron' : ''}',
                                style: TextStyle(
                                  fontFamily: plexMono,
                                  fontSize: 11,
                                  color: AppPalette.of(context).mutedForeground,
                                ),
                              ),
                            ],
                          );
                        }
                        final it = items[i - 1];
                        final asset = it['asset'] == null ? null : Asset(it['asset'] as Map<String, dynamic>);
                        final label = asset != null ? '${asset.code} · ${asset.name}' : (it['external_uuid']?.toString() ?? '-');
                        return Card(
                          child: Padding(
                            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                            child: Row(
                              children: [
                                Expanded(
                                  child: Text(label, style: const TextStyle(fontSize: 13)),
                                ),
                                const SizedBox(width: 8),
                                StatusBadge('${it['status'] ?? '-'}'),
                              ],
                            ),
                          ),
                        );
                      },
                    ),
                  ),
                ),
                Container(
                  decoration: BoxDecoration(
                    color: AppPalette.of(context).background,
                    border: Border(top: BorderSide(color: AppPalette.of(context).border)),
                  ),
                  child: SafeArea(
                    top: false,
                    child: Padding(
                      padding: const EdgeInsets.all(16),
                      child: Row(
                        children: [
                          Expanded(
                            child: FilledButton.icon(
                              key: const Key('opname-scan-button'),
                              onPressed: status == 'In Progress' ? _scanUuid : null,
                              icon: const Icon(Icons.qr_code_scanner, size: 18),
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
                ),
              ],
            ),
    );
  }
}
