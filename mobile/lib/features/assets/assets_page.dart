import 'package:material_ui/material_ui.dart';

import '../../core/api_client.dart';
import '../../core/errors.dart';
import '../../core/platform.dart';
import '../../shared/models/asset.dart';
import '../approvals/approvals.dart';
import '../opname/opname.dart';
import '../scan/scan.dart';
import 'asset_detail_page.dart';

class AssetsPage extends StatefulWidget {
  const AssetsPage({super.key, required this.api, required this.onLoggedOut, this.onBeforeLogout});

  final ApiClient api;
  final VoidCallback onLoggedOut;

  /// Dijalankan sebelum token Sanctum dibuang (mis. hapus device token push).
  final Future<void> Function()? onBeforeLogout;

  @override
  State<AssetsPage> createState() => _AssetsPageState();
}

class _AssetsPageState extends State<AssetsPage> {
  final _search = TextEditingController();
  List<Asset> _rows = [];
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _search.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    if (widget.api.pendingCount > 0) await widget.api.syncPending();
    try {
      final rows = await widget.api.assets(search: _search.text.trim());
      if (mounted) setState(() => _rows = rows.map(Asset.new).toList());
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _logout() async {
    await widget.onBeforeLogout?.call();
    await widget.api.logout();
    widget.onLoggedOut();
  }

  Future<void> _manualLookup() async {
    final id = await lookupAssetByCode(context, widget.api);
    if (id == null || !mounted) return;
    await Navigator.push(context, MaterialPageRoute(builder: (_) => AssetDetailPage(api: widget.api, id: id)));
  }

  Future<void> _scan() async {
    final id = await scanAssetQr(context, widget.api);
    if (id == null || !mounted) return;
    await Navigator.push(context, MaterialPageRoute(builder: (_) => AssetDetailPage(api: widget.api, id: id)));
    if (mounted) setState(() {});
  }

  Future<void> _openOpname() async {
    await Navigator.push(context, MaterialPageRoute(builder: (_) => OpnameListPage(api: widget.api)));
    if (mounted) setState(() {});
  }

  Future<void> _openApprovals() async {
    await Navigator.push(context, MaterialPageRoute(builder: (_) => ApprovalInboxPage(api: widget.api)));
    if (mounted) setState(() {});
  }

  Future<void> _sync() async {
    final sent = await widget.api.syncPending();
    if (!mounted) return;
    setState(() {});
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(sent == 0 ? 'Antrean kosong atau server belum terjangkau.' : '$sent data terkirim.')),
    );
    await _load();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(widget.api.userName == null ? 'Aset' : 'Aset · ${widget.api.userName}'),
        actions: [
          IconButton(tooltip: 'Stock opname', key: const Key('opname-button'), onPressed: _openOpname, icon: const Icon(Icons.fact_check_outlined)),
          if (widget.api.userRole == 'admin' || widget.api.userRole == 'teknisi')
            IconButton(tooltip: 'Persetujuan', key: const Key('approvals-button'), onPressed: _openApprovals, icon: const Icon(Icons.approval_outlined)),
          if (widget.api.pendingCount > 0)
            IconButton(
              tooltip: 'Sinkronkan ${widget.api.pendingCount} data offline',
              onPressed: _sync,
              icon: const Icon(Icons.cloud_upload_outlined),
            ),
          IconButton(tooltip: 'Keluar', onPressed: _logout, icon: const Icon(Icons.logout)),
        ],
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.all(12),
            child: Row(
              children: [
                Expanded(
                  child: TextField(
                    key: const Key('search'),
                    controller: _search,
                    decoration: const InputDecoration(hintText: 'Cari nama/kode aset', border: OutlineInputBorder(), isDense: true),
                    onSubmitted: (_) => _load(),
                  ),
                ),
                IconButton(tooltip: 'Cari', onPressed: _load, icon: const Icon(Icons.search)),
              ],
            ),
          ),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 12),
            child: Row(
              children: [
                if (cameraSupported)
                  Expanded(
                    child: FilledButton.icon(
                      key: const Key('scan-button'),
                      onPressed: _scan,
                      icon: const Icon(Icons.qr_code_scanner),
                      label: const Text('Scan QR'),
                    ),
                  ),
                if (cameraSupported) const SizedBox(width: 8),
                Expanded(
                  child: OutlinedButton.icon(
                    key: const Key('lookup-button'),
                    onPressed: _manualLookup,
                    icon: const Icon(Icons.keyboard),
                    label: const Text('Input kode/UUID'),
                  ),
                ),
              ],
            ),
          ),
          if (_error != null)
            Padding(
              padding: const EdgeInsets.all(12),
              child: Text(_error!, style: TextStyle(color: Theme.of(context).colorScheme.error)),
            ),
          Expanded(
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : RefreshIndicator(
                    onRefresh: _load,
                    child: _rows.isEmpty
                        ? ListView(children: const [Padding(padding: EdgeInsets.all(24), child: Center(child: Text('Tidak ada aset.')))])
                        : ListView.separated(
                            itemCount: _rows.length,
                            separatorBuilder: (_, _) => const Divider(height: 1),
                            itemBuilder: (_, i) {
                              final a = _rows[i];
                              return ListTile(
                                title: Text(a.code),
                                subtitle: Text('${a.name}${a.siteName == null ? '' : ' · ${a.siteName}'}'),
                                trailing: Text(a.status),
                                onTap: () => Navigator.push(
                                  context,
                                  MaterialPageRoute(builder: (_) => AssetDetailPage(api: widget.api, id: a.id)),
                                ),
                              );
                            },
                          ),
                  ),
          ),
        ],
      ),
    );
  }
}
