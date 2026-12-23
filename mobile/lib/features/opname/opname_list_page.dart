import 'package:material_ui/material_ui.dart';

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
          if (rows.isEmpty) return const Center(child: Text('Belum ada sesi opname.'));
          return RefreshIndicator(
            onRefresh: () async => setState(() => _future = widget.api.stockOpnames()),
            child: ListView.separated(
              itemCount: rows.length,
              separatorBuilder: (_, _) => const Divider(height: 1),
              itemBuilder: (_, i) {
                final s = rows[i];
                return ListTile(
                  title: Text('${s['name'] ?? '-'}'),
                  subtitle: Text('${(s['site'] as Map<String, dynamic>?)?['name'] ?? '-'} · ${s['status'] ?? '-'}'),
                  trailing: const Icon(Icons.chevron_right),
                  onTap: () => Navigator.push(
                    context,
                    MaterialPageRoute(builder: (_) => OpnameDetailPage(api: widget.api, id: s['id'] as int)),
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
