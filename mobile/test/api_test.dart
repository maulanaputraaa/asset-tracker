import 'package:aets_mobile/core/api_client.dart';
import 'package:aets_mobile/core/errors.dart';
import 'package:aets_mobile/core/qr.dart';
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
}
