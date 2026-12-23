import 'package:aets_mobile/core/api_client.dart';
import 'package:aets_mobile/core/constants.dart';
import 'package:aets_mobile/core/session_store.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  test('sesi disimpan, dipulihkan, lalu dihapus saat logout', () async {
    SharedPreferences.setMockInitialValues({});
    final prefs = await SharedPreferences.getInstance();
    final store = SessionStore(prefs);
    final api = ApiClient(baseUrl: 'http://127.0.0.1:9/api')..restoreSession('tok', 'Admin', 'admin');

    await store.save(api);
    expect(prefs.getString(prefsTokenKey), 'tok');
    expect(prefs.getString(prefsUserNameKey), 'Admin');
    expect(prefs.getString(prefsUserRoleKey), 'admin');

    final restored = ApiClient(baseUrl: 'http://127.0.0.1:9/api');
    store.restore(restored);
    expect(restored.isLoggedIn, isTrue);
    expect(restored.token, 'tok');
    expect(restored.userName, 'Admin');
    expect(restored.userRole, 'admin');

    await restored.logout();
    await store.save(restored);
    expect(prefs.getString(prefsTokenKey), isNull);
    expect(prefs.getString(prefsUserNameKey), isNull);
    expect(prefs.getString(prefsUserRoleKey), isNull);
  });
}
