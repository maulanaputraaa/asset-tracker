import 'package:material_ui/material_ui.dart';

import '../../app/theme.dart';
import '../../core/api_client.dart';
import '../../shared/widgets/error_view.dart';
import 'opname_detail_page.dart';

class OpnameListPage extends StatefulWidget {
  const OpnameListPage({super.key, required this.api});

  final ApiClient api;

  @override
  State<OpnameListPage> createState() => _OpnameListPageState();
}

class _OpnameListPageState extends State<OpnameListPage> {
  late Future<List<Map<String, dynamic>>> _future;

  @override
  void initState() {
    super.initState();
    _future = widget.api.stockOpnames();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Stock opname')),
      body: FutureBuilder<List<Map<String, dynamic>>>(
        future: _future,
        builder: (context, snap) {
          if (snap.connectionState != ConnectionState.done) return const Center(child: CircularProgressIndicator());
          if (snap.hasError) {
            return ErrorView(message: '${snap.error}');
          }
          final rows = snap.data ?? [];
          return RefreshIndicator(
            onRefresh: () async => setState(() => _future = widget.api.stockOpnames()),
            child: rows.isEmpty
                ? ListView(children: const [Padding(padding: EdgeInsets.all(24), child: Center(child: Text('Belum ada sesi opname.')))])
                : ListView.separated(
                    padding: const EdgeInsets.all(16),
                    itemCount: rows.length,
                    separatorBuilder: (_, _) => const SizedBox(height: 8),
                    itemBuilder: (_, i) {
                      final s = rows[i];
                      return Card(
                        child: ListTile(
                          title: Text('${s['name'] ?? '-'}', style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w500)),
                          subtitle: Text(
                            '${(s['site'] as Map<String, dynamic>?)?['name'] ?? '-'} · ${s['status'] ?? '-'}',
                            style: TextStyle(fontSize: 12, color: AppPalette.of(context).mutedForeground),
                          ),
                          trailing: Icon(Icons.chevron_right, size: 18, color: AppPalette.of(context).mutedForeground),
                          onTap: () => Navigator.push(
                            context,
                            MaterialPageRoute(builder: (_) => OpnameDetailPage(api: widget.api, id: s['id'] as int)),
                          ),
                        ),
                      );
                    },
                  ),
          );
        },
      ),
    );
  }
}
