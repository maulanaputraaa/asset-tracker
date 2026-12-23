import 'dart:convert';

import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

const apiBaseUrl = String.fromEnvironment('API_URL', defaultValue: 'http://127.0.0.1:8011/api');

class ApiException implements Exception {
  ApiException(this.message);
  final String message;

  @override
  String toString() => message;
}

String apiErrorMessage(int status, dynamic json) {
  if (json is Map && json['errors'] is Map) {
    final errors = json['errors'] as Map;
    if (errors.isNotEmpty) {
      final first = errors.values.first;
      if (first is List && first.isNotEmpty) return first.first.toString();
    }
  }
  if (json is Map && json['message'] is String && (json['message'] as String).isNotEmpty) {
    return json['message'] as String;
  }
  return 'Terjadi kesalahan ($status).';
}

/// Ambil payload QR `aets://asset/{slug}/{uuid}?s=...` dari teks hasil scan kamera.
String? qrPayloadFrom(String raw) {
  final match = RegExp(r'aets://asset/[^/\s]+/[0-9a-fA-F-]{36}(\?s=[^\s]+)?').firstMatch(raw.trim());
  return match?.group(0);
}

class ApiClient {
  ApiClient({this.baseUrl = apiBaseUrl});

  final String baseUrl;
  String? _token;
  String? userName;
  String? userRole;
  SharedPreferences? _prefs;

  static const _outboxKey = 'aets_outbox';

  bool get isLoggedIn => _token != null;
  String? get token => _token;

  /// Antrean offline butuh prefs; tanpa prefs (unit test) aksi langsung ke jaringan.
  void attachPrefs(SharedPreferences prefs) => _prefs = prefs;

  int get pendingCount {
    final raw = _prefs?.getString(_outboxKey);
    if (raw == null) return 0;
    try {
      return (jsonDecode(raw) as List).length;
    } catch (_) {
      return 0;
    }
  }

  List<Map<String, dynamic>> _outbox() {
    final raw = _prefs?.getString(_outboxKey);
    if (raw == null) return [];
    try {
      return (jsonDecode(raw) as List).cast<Map<String, dynamic>>();
    } catch (_) {
      return [];
    }
  }

  /// Kirim ulang antrean offline berurutan; berhenti di error jaringan, buang item ditolak server (4xx).
  Future<int> syncPending() async {
    final prefs = _prefs;
    if (prefs == null) return 0;
    final queue = _outbox();
    var sent = 0;
    while (queue.isNotEmpty) {
      final item = queue.first;
      try {
        await _send(item['method'] as String, item['path'] as String, body: item['body']);
        sent++;
      } on ApiException catch (e) {
        if (e.message == 'Tidak bisa terhubung ke server.') break;
      }
      queue.removeAt(0);
      await prefs.setString(_outboxKey, jsonEncode(queue));
    }
    return sent;
  }

  Future<void> _enqueue(String method, String path, Object? body) async {
    final queue = _outbox()..add({'method': method, 'path': path, 'body': body});
    await _prefs!.setString(_outboxKey, jsonEncode(queue));
  }

  void restoreSession(String token, String? name, String? role) {
    _token = token;
    userName = name;
    userRole = role;
  }

  Future<dynamic> _send(String method, String path, {Object? body, Map<String, String>? query, bool offline = false}) async {
    var uri = Uri.parse('$baseUrl$path');
    if (query != null && query.isNotEmpty) uri = uri.replace(queryParameters: query);
    final headers = <String, String>{
      'Accept': 'application/json',
      if (_token != null) 'Authorization': 'Bearer $_token',
      if (body != null) 'Content-Type': 'application/json',
    };
    http.Response res;
    try {
      final req = http.Request(method, uri)..headers.addAll(headers);
      if (body != null) req.body = jsonEncode(body);
      res = await http.Response.fromStream(await req.send());
    } catch (_) {
      if (offline && method == 'POST' && _prefs != null) {
        await _enqueue(method, path, body);
        return {'queued': true};
      }
      throw ApiException('Tidak bisa terhubung ke server.');
    }
    dynamic json;
    try {
      json = res.body.isEmpty ? <String, dynamic>{} : jsonDecode(res.body);
    } catch (_) {
      json = <String, dynamic>{};
    }
    if (res.statusCode >= 400) throw ApiException(apiErrorMessage(res.statusCode, json));
    return json;
  }

  Future<void> login(String email, String password) async {
    final json = await _send('POST', '/login', body: {'email': email, 'password': password}) as Map<String, dynamic>;
    _token = json['access_token'] as String?;
    final user = json['user'] as Map<String, dynamic>?;
    userName = user?['name'] as String?;
    userRole = user?['role'] as String?;
    if (_token == null) throw ApiException('Token tidak diterima dari server.');
  }

  Future<void> logout() async {
    if (_token == null) return;
    try {
      await _send('POST', '/logout');
    } catch (_) {
      // token tetap dibuang walau server tak terjangkau
    }
    _token = null;
    userName = null;
    userRole = null;
  }

  Future<List<Map<String, dynamic>>> assets({String? search}) async {
    final json = await _send('GET', '/assets', query: {
      'per_page': '50',
      if (search != null && search.isNotEmpty) 'search': search,
    }) as Map<String, dynamic>;
    return (json['data'] as List).cast<Map<String, dynamic>>();
  }

  Future<Map<String, dynamic>> asset(int id) async => await _send('GET', '/assets/$id') as Map<String, dynamic>;

  /// Payload QR bertanda tangan yang dicetak untuk aset.
  Future<String> qrPayload(int id) async =>
      (await _send('POST', '/assets/$id/qr-generate') as Map<String, dynamic>)['signed_payload'] as String;

  /// Resolve payload QR bertanda tangan; server menolak signature/tenant salah.
  Future<Map<String, dynamic>> resolveQr(String payload) async =>
      await _send('POST', '/qr/resolve', body: {'payload': payload}) as Map<String, dynamic>;

  /// Cari aset dari kode aset, serial, atau UUID (fallback tanpa kamera).
  Future<Map<String, dynamic>> findByCode(String code) async {
    final q = code.trim();
    final rows = await assets(search: q);
    if (rows.isEmpty) throw ApiException('Aset "$q" tidak ditemukan.');
    final lower = q.toLowerCase();
    return rows.firstWhere(
      (a) =>
          (a['asset_code']?.toString().toLowerCase() == lower) ||
          (a['uuid']?.toString().toLowerCase() == lower) ||
          (a['serial_number']?.toString().toLowerCase() == lower),
      orElse: () => rows.first,
    );
  }

  /// Lapor kerusakan; bila jaringan putus, masuk antrean offline (sinkron saat online).
  Future<Map<String, dynamic>> reportDamage(int assetId, String complaint) async =>
      await _send('POST', '/damage-reports', body: {'asset_id': assetId, 'complaint': complaint}, offline: true)
          as Map<String, dynamic>;

  Future<List<Map<String, dynamic>>> stockOpnames() async {
    final json = await _send('GET', '/stock-opnames', query: {'per_page': '50'}) as Map<String, dynamic>;
    return (json['data'] as List).cast<Map<String, dynamic>>();
  }

  Future<Map<String, dynamic>> stockOpname(int id) async =>
      await _send('GET', '/stock-opnames/$id') as Map<String, dynamic>;

  /// Scan 1 aset ke sesi opname; offline = masuk antrean.
  Future<Map<String, dynamic>> scanOpname(int id, String assetUuid) async =>
      await _send('POST', '/stock-opnames/$id/scan', body: {'asset_uuid': assetUuid}, offline: true)
          as Map<String, dynamic>;

  Future<Map<String, dynamic>> finalizeOpname(int id) async =>
      await _send('POST', '/stock-opnames/$id/finalize') as Map<String, dynamic>;
}

/// UUID aset dari payload QR `aets://asset/{slug}/{uuid}?...` — dipakai opname offline tanpa resolve server.
String? assetUuidFrom(String raw) {
  final payload = qrPayloadFrom(raw);
  if (payload == null) return null;
  return RegExp(r'[0-9a-fA-F-]{36}').firstMatch(payload)?.group(0);
}
