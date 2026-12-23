import 'dart:convert';

import 'package:shared_preferences/shared_preferences.dart';

import 'constants.dart';
import 'errors.dart';

/// Antrean aksi tulis (POST) yang gagal karena jaringan, disimpan di SharedPreferences.
class OfflineQueue {
  OfflineQueue(this._prefs);

  final SharedPreferences _prefs;

  int get length => items().length;

  List<Map<String, dynamic>> items() {
    final raw = _prefs.getString(prefsOutboxKey);
    if (raw == null) return [];
    try {
      return (jsonDecode(raw) as List).cast<Map<String, dynamic>>();
    } catch (_) {
      return [];
    }
  }

  Future<void> add(String method, String path, Object? body) async {
    final queue = items()..add({'method': method, 'path': path, 'body': body});
    await _prefs.setString(prefsOutboxKey, jsonEncode(queue));
  }

  /// Kirim ulang antrean berurutan; berhenti di error jaringan, buang item ditolak server (4xx).
  Future<int> flush(Future<dynamic> Function(String method, String path, Object? body) send) async {
    final queue = items();
    var sent = 0;
    while (queue.isNotEmpty) {
      final item = queue.first;
      try {
        await send(item['method'] as String, item['path'] as String, item['body']);
        sent++;
      } on ApiException catch (e) {
        if (e.message == networkErrorMessage) break;
      }
      queue.removeAt(0);
      await _prefs.setString(prefsOutboxKey, jsonEncode(queue));
    }
    return sent;
  }
}
