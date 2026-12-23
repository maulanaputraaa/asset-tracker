import 'package:aets_mobile/api.dart';
import 'package:flutter_test/flutter_test.dart';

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
}
