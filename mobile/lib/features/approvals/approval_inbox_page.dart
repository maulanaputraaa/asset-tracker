import 'package:material_ui/material_ui.dart';

import '../../app/theme.dart';
import '../../core/api_client.dart';
import '../../core/errors.dart';

/// Inbox approval: daftar pengajuan Pending + tombol Setujui/Tolak (khusus admin & teknisi).
class ApprovalInboxPage extends StatefulWidget {
  const ApprovalInboxPage({super.key, required this.api});

  final ApiClient api;

  @override
  State<ApprovalInboxPage> createState() => _ApprovalInboxPageState();
}

class _ApprovalInboxPageState extends State<ApprovalInboxPage> {
  List<Map<String, dynamic>> _rows = [];
  bool _refreshing = true;
  bool _busy = false;
  String? _error;

  bool get _canDecide => widget.api.userRole == 'admin' || widget.api.userRole == 'teknisi';

  @override
  void initState() {
    super.initState();
    _refresh();
  }

  Future<void> _refresh() async {
    setState(() {
      _refreshing = true;
      _error = null;
    });
    try {
      final rows = await widget.api.pendingApprovals();
      if (mounted) setState(() => _rows = rows);
    } on ApiException catch (e) {
      _error = e.message;
    } catch (_) {
      _error = 'Gagal memuat approval.';
    } finally {
      if (mounted) setState(() => _refreshing = false);
    }
  }

  Future<void> _decide(int id, String action) async {
    setState(() => _busy = true);
    try {
      await widget.api.decideApproval(id, action);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Pengajuan #$id: $action terkirim.')));
      await _refresh();
    } on ApiException catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.message)));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Row(
          children: [
            Text('AETS / ', style: TextStyle(color: AppColors.mutedForeground)),
            Text('Approval'),
          ],
        ),
      ),
      body: _refreshing
          ? const Center(child: CircularProgressIndicator())
          : _error != null
              ? Center(
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Text(_error!),
                      const SizedBox(height: 8),
                      OutlinedButton(onPressed: _refresh, child: const Text('Coba lagi')),
                    ],
                  ),
                )
              : RefreshIndicator(
                  onRefresh: _refresh,
                  child: _rows.isEmpty
                      ? ListView(children: const [Padding(padding: EdgeInsets.all(24), child: Center(child: Text('Tidak ada approval menunggu.')))])
                      : ListView.separated(
                          padding: const EdgeInsets.all(16),
                          itemCount: _rows.length,
                          separatorBuilder: (_, _) => const SizedBox(height: 10),
                          itemBuilder: (context, index) => _tile(_rows[index]),
                        ),
                ),
    );
  }

  Widget _tile(Map<String, dynamic> row) {
    final id = row['id'] as int;
    final requester = (row['requester'] as Map<String, dynamic>?)?['name'] as String?;
    final type = row['request_type'] as String? ?? 'Pengajuan';
    final status = row['status'] as String?;
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text('Request #$id', style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w600)),
                ),
                if (status != null)
                  Text(status, style: const TextStyle(fontSize: 12, color: AppColors.mutedForeground)),
              ],
            ),
            const SizedBox(height: 4),
            Text(
              '$type #${row['approvable_id'] ?? id} · langkah ${row['current_step']}',
              style: const TextStyle(fontFamily: plexMono, fontSize: 11, color: AppColors.mutedForeground),
            ),
            const SizedBox(height: 4),
            Text('Pemohon: ${requester ?? '-'}', style: const TextStyle(fontSize: 12)),
            if (_canDecide)
              Align(
                alignment: Alignment.centerRight,
                child: Padding(
                  padding: const EdgeInsets.only(top: 10),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      OutlinedButton(
                        key: Key('reject-$id'),
                        onPressed: _busy ? null : () => _decide(id, 'Reject'),
                        child: const Text('Tolak'),
                      ),
                      const SizedBox(width: 8),
                      FilledButton(
                        key: Key('approve-$id'),
                        onPressed: _busy ? null : () => _decide(id, 'Approve'),
                        child: const Text('Setujui'),
                      ),
                    ],
                  ),
                ),
              ),
          ],
        ),
      ),
    );
  }
}
