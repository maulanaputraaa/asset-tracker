import 'package:shared_preferences/shared_preferences.dart';

import 'api_client.dart';
import 'constants.dart';

/// Simpan/pulihkan/hapus sesi login di SharedPreferences.
class SessionStore {
  SessionStore(this._prefs);

  final SharedPreferences _prefs;

  void restore(ApiClient api) {
    final token = _prefs.getString(prefsTokenKey);
    if (token == null) return;
    api.restoreSession(token, _prefs.getString(prefsUserNameKey), _prefs.getString(prefsUserRoleKey));
  }

  Future<void> save(ApiClient api) async {
    final token = api.token;
    if (token == null) {
      await _prefs.remove(prefsTokenKey);
      await _prefs.remove(prefsUserNameKey);
      await _prefs.remove(prefsUserRoleKey);
      return;
    }
    await _prefs.setString(prefsTokenKey, token);
    await _prefs.setString(prefsUserNameKey, api.userName ?? '');
    await _prefs.setString(prefsUserRoleKey, api.userRole ?? '');
  }
}
