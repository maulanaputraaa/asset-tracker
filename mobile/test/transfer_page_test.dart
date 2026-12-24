import 'package:aets_mobile/core/api_client.dart';
import 'package:aets_mobile/features/transfer/transfer.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';

class _FakeApi extends ApiClient {
  _FakeApi() : super(baseUrl: 'http://127.0.0.1:9/api');

  List<Object?>? lastArgs;

  @override
  Future<List<Map<String, dynamic>>> sites() async => [
        {'id': 1, 'name': 'Gudang Utama'},
        {'id': 2, 'name': 'Site 2'},
      ];

  @override
  Future<Map<String, dynamic>> createTransfer(int assetId, int fromSiteId, int toSiteId, String reason) async {
    lastArgs = [assetId, fromSiteId, toSiteId, reason];
    return {'message': 'Transfers created.'};
  }
}

void main() {
  testWidgets('TransferPage hanya menampilkan site tujuan selain asal lalu mengirim pengajuan', (tester) async {
    final api = _FakeApi();
    await tester.pumpWidget(MaterialApp(
      home: Scaffold(
        body: Builder(
          builder: (ctx) => TextButton(
            onPressed: () => Navigator.push(ctx, MaterialPageRoute(builder: (_) => TransferPage(api: api, assetId: 11, fromSiteId: 1))),
            child: const Text('buka'),
          ),
        ),
      ),
    ));
    await tester.tap(find.text('buka'));
    await tester.pumpAndSettle();

    await tester.tap(find.byKey(const Key('transfer-to-site-field')));
    await tester.pumpAndSettle();
    expect(find.text('Site 2'), findsWidgets);
    expect(find.text('Gudang Utama'), findsNothing); // site asal bukan pilihan tujuan
    await tester.tap(find.text('Site 2').last);
    await tester.pumpAndSettle();

    await tester.enterText(find.byKey(const Key('transfer-reason-field')), 'Pindah gudang');
    await tester.tap(find.byKey(const Key('transfer-submit-button')));
    await tester.pumpAndSettle();

    expect(api.lastArgs, [11, 1, 2, 'Pindah gudang']);
    expect(find.text('Pengajuan transfer terkirim.'), findsOneWidget);
    expect(find.text('buka'), findsOneWidget); // form ditutup setelah sukses
  });
}
