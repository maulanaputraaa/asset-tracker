import 'package:material_ui/material_ui.dart';

import '../../app/theme.dart';
import '../../core/api_client.dart';
import '../../core/errors.dart';
import '../../core/platform.dart';
import '../../shared/models/asset.dart';
import '../../shared/widgets/status_badge.dart';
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
        title: Row(
          children: [
            Text('AETS', style: TextStyle(color: AppPalette.of(context).mutedForeground)),
            Text(' / ', style: TextStyle(color: AppPalette.of(context).mutedForeground)),
            const Text('Aset'),
          ],
        ),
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
          _UserStrip(name: widget.api.userName, role: widget.api.userRole),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 4, 8, 0),
            child: Row(
              children: [
                Expanded(
                  child: TextField(
                    key: const Key('search'),
                    controller: _search,
                    decoration: const InputDecoration(hintText: 'Cari nama/kode aset'),
                    onSubmitted: (_) => _load(),
                  ),
                ),
                IconButton(tooltip: 'Cari', onPressed: _load, icon: const Icon(Icons.search)),
              ],
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 10, 16, 10),
            child: Row(
              children: [
                if (cameraSupported)
                  Expanded(
                    child: FilledButton.icon(
                      key: const Key('scan-button'),
                      onPressed: _scan,
                      icon: const Icon(Icons.qr_code_scanner, size: 18),
                      label: const Text('Scan QR'),
                    ),
                  ),
                if (cameraSupported) const SizedBox(width: 8),
                Expanded(
                  child: OutlinedButton.icon(
                    key: const Key('lookup-button'),
                    onPressed: _manualLookup,
                    icon: const Icon(Icons.keyboard, size: 18),
                    label: const Text('Input kode/UUID'),
                  ),
                ),
              ],
            ),
          ),
          if (_error != null)
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
              child: Text(_error!, style: TextStyle(fontSize: 13, color: AppPalette.of(context).destructive)),
            ),
          Expanded(
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : RefreshIndicator(
                    onRefresh: _load,
                    child: _rows.isEmpty
                        ? ListView(
                            children: [
                              Padding(
                                padding: const EdgeInsets.all(16),
                                child: Card(
                                  child: SizedBox(
                                    height: 120,
                                    child: Center(
                                      child: Text(
                                        'Tidak ada aset yang cocok',
                                        style: TextStyle(fontSize: 13, color: AppPalette.of(context).mutedForeground),
                                      ),
                                    ),
                                  ),
                                ),
                              ),
                            ],
                          )
                        : ListView.separated(
                            padding: const EdgeInsets.fromLTRB(16, 2, 16, 16),
                            itemCount: _rows.length,
                            separatorBuilder: (_, _) => const SizedBox(height: 8),
                            itemBuilder: (_, i) => _assetCard(_rows[i]),
                          ),
                  ),
          ),
        ],
      ),
    );
  }

  Widget _assetCard(Asset a) {
    return Card(
      child: InkWell(
        borderRadius: BorderRadius.circular(6),
        onTap: () => Navigator.push(
          context,
          MaterialPageRoute(builder: (_) => AssetDetailPage(api: widget.api, id: a.id)),
        ),
        child: Padding(
          padding: const EdgeInsets.all(12),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(a.code, style: TextStyle(fontFamily: plexMono, fontSize: 11, color: AppPalette.of(context).mutedForeground)),
                    const SizedBox(height: 2),
                    Text(a.name, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w500)),
                    if (a.siteName != null) ...[
                      const SizedBox(height: 2),
                      Text(a.siteName!, style: TextStyle(fontSize: 12, color: AppPalette.of(context).mutedForeground)),
                    ],
                    const SizedBox(height: 8),
                    StatusBadge(a.status),
                  ],
                ),
              ),
              Padding(
                padding: const EdgeInsets.only(top: 2),
                child: Icon(Icons.chevron_right, size: 18, color: AppPalette.of(context).mutedForeground),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

/// Strip pengguna ala topbar web: avatar inisial + nama + role mono.
class _UserStrip extends StatelessWidget {
  const _UserStrip({required this.name, required this.role});

  final String? name;
  final String? role;

  @override
  Widget build(BuildContext context) {
    final label = (name ?? '?').trim();
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 10, 16, 6),
      child: Row(
        children: [
          Container(
            width: 30,
            height: 30,
            alignment: Alignment.center,
            decoration: BoxDecoration(color: AppPalette.of(context).foreground, shape: BoxShape.circle),
            child: Text(
              label.isEmpty ? '?' : label[0].toUpperCase(),
              style: TextStyle(fontFamily: plexMono, fontSize: 12, fontWeight: FontWeight.w600, color: AppPalette.of(context).background),
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(name ?? 'Guest', style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w500)),
                Text(
                  (role ?? '-').toUpperCase(),
                  style: TextStyle(fontFamily: plexMono, fontSize: 10, letterSpacing: 0.6, color: AppPalette.of(context).mutedForeground),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
