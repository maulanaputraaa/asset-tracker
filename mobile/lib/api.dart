import 'dart:convert';

import 'package:http/http.dart' as http;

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

  bool get isLoggedIn => _token != null;
  String? get token => _token;

  void restoreSession(String token, String? name, String? role) {
    _token = token;
    userName = name;
    userRole = role;
  }

  Future<dynamic> _send(String method, String path, {Object? body, Map<String, String>? query}) async {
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
}
