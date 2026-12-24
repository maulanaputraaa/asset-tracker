import 'dart:convert';
import 'dart:io';
import 'dart:typed_data';

import 'package:aets_mobile/core/api_client.dart';
import 'package:aets_mobile/core/errors.dart';
import 'package:aets_mobile/core/qr.dart';
import 'package:aets_mobile/features/notifications/notifications.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  test('qrPayloadFrom mengekstrak payload aets bertanda tangan', () {
    const raw = 'aets://asset/meja-kerja/3f2b1a2c-1111-4222-8333-444455556666?s=abc123';
    expect(qrPayloadFrom('  $raw  '), raw);
    expect(qrPayloadFrom('aets://asset/meja/3f2b1a2c-1111-4222-8333-444455556666'), 'aets://asset/meja/3f2b1a2c-1111-4222-8333-444455556666');
    expect(qrPayloadFrom('https://example.com/asset/x'), isNull);
    expect(qrPayloadFrom(''), isNull);
  });

  test('apiErrorMessage utamakan error validasi pertama', () {
    expect(
      apiErrorMessage(422, {
        'message': 'The given data was invalid.',
        'errors': {'asset_ids': ['The asset ids field is required.']},
      }),
      'The asset ids field is required.',
    );
    expect(apiErrorMessage(403, {'message': 'You cannot approve your own request.'}), 'You cannot approve your own request.');
    expect(apiErrorMessage(500, {}), 'Terjadi kesalahan (500).');
  });

  test('restoreSession memulihkan token dan user', () {
    final api = ApiClient();
    expect(api.isLoggedIn, isFalse);
    api.restoreSession('tok', 'Admin', 'admin');
    expect(api.isLoggedIn, isTrue);
    expect(api.token, 'tok');
    expect(api.userRole, 'admin');
  });

  test('assetUuidFrom mengekstrak UUID dari payload QR, null untuk non-AETS', () {
    expect(
      assetUuidFrom('aets://asset/meja-kerja/3f2b1a2c-1111-4222-8333-444455556666?s=abc'),
      '3f2b1a2c-1111-4222-8333-444455556666',
    );
    expect(assetUuidFrom('https://example.com/x'), isNull);
  });

  test('antrean offline menyimpan aksi saat server tak terjangkau lalu tetap antre', () async {
    SharedPreferences.setMockInitialValues({});
    final prefs = await SharedPreferences.getInstance();
    final api = ApiClient(baseUrl: 'http://127.0.0.1:9/api')..attachPrefs(prefs);
    api.restoreSession('tok', 'Admin', 'admin');
    final res = await api.reportDamage(1, 'Layar retak');
    expect(res['queued'], isTrue);
    expect(api.pendingCount, 1);
    expect(await api.syncPending(), 0);
    expect(api.pendingCount, 1);
  });

  test('ajukan transfer mengirim payload dan antre saat offline; sites baca data', () async {
    final server = await HttpServer.bind(InternetAddress.loopbackIPv4, 0);
    var path = '';
    String saved = '';
    server.listen((req) async {
      path = req.uri.path;
      saved = await utf8.decoder.bind(req).join();
      req.response
        ..statusCode = path == '/api/sites' ? 200 : 201
        ..headers.contentType = ContentType.json
        ..write(path == '/api/sites' ? '{"data":[{"id":2,"name":"Site 2"},{"id":1,"name":"Gudang"}]}' : '{"message":"Transfers created."}');
      await req.response.close();
    });
    final api = ApiClient(baseUrl: 'http://127.0.0.1:${server.port}/api')..restoreSession('tok', 'Karyawan', 'karyawan');
    final sites = await api.sites();
    expect(sites.map((s) => s['name']), ['Site 2', 'Gudang']);
    await api.createTransfer(11, 1, 2, 'uji');
    expect(path, '/api/transfers');
    expect(jsonDecode(saved), {'asset_ids': [11], 'from_site_id': 1, 'to_site_id': 2, 'reason': 'uji'});
    await server.close(force: true);

    SharedPreferences.setMockInitialValues({});
    final prefs = await SharedPreferences.getInstance();
    final offline = ApiClient(baseUrl: 'http://127.0.0.1:9/api')..attachPrefs(prefs);
    offline.restoreSession('tok', 'Karyawan', 'karyawan');
    final queued = await offline.createTransfer(11, 1, 2, '');
    expect(queued['queued'], true);
    expect(offline.pendingCount, 1);
  });

  test('lapor kerusakan dengan foto mengirim multipart dan tidak masuk antrean offline', () async {
    final server = await HttpServer.bind(InternetAddress.loopbackIPv4, 0);
    String? contentType;
    String? auth;
    final body = <int>[];
    server.listen((req) async {
      contentType = req.headers.contentType?.mimeType;
      auth = req.headers.value('authorization');
      await for (final chunk in req) {
        body.addAll(chunk);
      }
      req.response
        ..statusCode = 201
        ..headers.contentType = ContentType.json
        ..write('{"id":1,"status":"Open"}');
      await req.response.close();
    });

    final api = ApiClient(baseUrl: 'http://127.0.0.1:${server.port}/api')..restoreSession('tok', 'Admin', 'admin');
    final res = await api.reportDamage(5, 'Layar retak', photoBytes: Uint8List.fromList([1, 2, 3]), photoName: 'foto.jpg');
    expect(res['status'], 'Open');
    expect(contentType, 'multipart/form-data');
    expect(auth, 'Bearer tok');
    final text = String.fromCharCodes(body);
    expect(text, contains('name="asset_id"'));
    expect(text, contains('5'));
    expect(text, contains('Layar retak'));
    expect(text, contains('filename="foto.jpg"'));
    await server.close(force: true);

    // Server mati + prefs terpasang: foto gagal kirim (bukan diantrekan seperti laporan tanpa foto).
    SharedPreferences.setMockInitialValues({});
    final prefs = await SharedPreferences.getInstance();
    final offline = ApiClient(baseUrl: 'http://127.0.0.1:9/api')..attachPrefs(prefs);
    offline.restoreSession('tok', 'Admin', 'admin');
    await expectLater(
      offline.reportDamage(5, 'Layar retak', photoBytes: Uint8List.fromList([1])),
      throwsA(isA<ApiException>()),
    );
    expect(offline.pendingCount, 0);
  });

  test('daftar dan hapus device token push lewat API + PushService.unregister', () async {
    final server = await HttpServer.bind(InternetAddress.loopbackIPv4, 0);
    final seen = <String>[];
    server.listen((req) async {
      final body = await utf8.decoder.bind(req).join();
      seen.add('${req.method} ${req.uri.path} $body');
      req.response
        ..statusCode = req.method == 'POST' ? 201 : 200
        ..headers.contentType = ContentType.json
        ..write('{"message":"ok"}');
      await req.response.close();
    });

    SharedPreferences.setMockInitialValues({'aets_fcm_token': 'fcm-tok-1'});
    final prefs = await SharedPreferences.getInstance();
    final api = ApiClient(baseUrl: 'http://127.0.0.1:${server.port}/api')..restoreSession('tok', 'Admin', 'admin');
    await api.registerDeviceToken('fcm-tok-1', platform: 'android');
    await PushService(api).unregister();

    expect(seen[0], 'POST /api/device-tokens {"token":"fcm-tok-1","platform":"android"}');
    expect(seen[1], 'DELETE /api/device-tokens {"token":"fcm-tok-1"}');
    expect(prefs.getString(PushService.prefsTokenKey), isNull);
    await server.close(force: true);
  });

  test('daftar approval pending dan kirim keputusan lewat API', () async {
    final server = await HttpServer.bind(InternetAddress.loopbackIPv4, 0);
    final seen = <String>[];
    server.listen((req) async {
      final body = await utf8.decoder.bind(req).join();
      seen.add('${req.method} ${req.uri.path} $body');
      req.response
        ..statusCode = 200
        ..headers.contentType = ContentType.json
        ..write(req.uri.path.endsWith('/pending')
            ? '[{"id":7,"request_type":"Asset","current_step":1,"requester":{"name":"Karyawan A"}}]'
            : '{"message":"Approved."}');
      await req.response.close();
    });

    final api = ApiClient(baseUrl: 'http://127.0.0.1:${server.port}/api')..restoreSession('tok', 'Admin', 'admin');
    final rows = await api.pendingApprovals();
    expect(rows.single['id'], 7);
    expect((rows.single['requester'] as Map)['name'], 'Karyawan A');
    await api.decideApproval(7, 'Approve');

    expect(seen[0], 'GET /api/approvals/pending ');
    expect(seen[1], 'POST /api/approvals/7/decide {"action":"Approve"}');
    await server.close(force: true);
  });
}
