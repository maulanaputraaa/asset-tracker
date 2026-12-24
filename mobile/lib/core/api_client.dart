import 'dart:convert';
import 'dart:typed_data';

import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

import 'constants.dart';
import 'errors.dart';
import 'offline_queue.dart';

/// Satu-satunya pintu HTTP ke backend AETS (kontrak API tidak berubah).
class ApiClient {
  ApiClient({this.baseUrl = apiBaseUrl});

  final String baseUrl;
  String? _token;
  String? userName;
  String? userRole;
  OfflineQueue? _queue;

  bool get isLoggedIn => _token != null;
  String? get token => _token;

  /// Antrean offline butuh prefs; tanpa prefs (unit test) aksi langsung ke jaringan.
  void attachPrefs(SharedPreferences prefs) => _queue = OfflineQueue(prefs);

  int get pendingCount => _queue?.length ?? 0;

  /// Kirim ulang antrean offline berurutan; berhenti di error jaringan, buang item ditolak server (4xx).
  Future<int> syncPending() async {
    final queue = _queue;
    if (queue == null) return 0;
    return queue.flush((method, path, body) => _send(method, path, body: body));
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
      if (offline && method == 'POST' && _queue != null) {
        await _queue!.add(method, path, body);
        return {'queued': true};
      }
      throw ApiException(networkErrorMessage);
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

  /// Daftarkan token push perangkat milik user login.
  Future<void> registerDeviceToken(String token, {required String platform}) async {
    await _send('POST', '/device-tokens', body: {'token': token, 'platform': platform});
  }

  /// Hapus token push saat logout.
  Future<void> deleteDeviceToken(String token) async {
    await _send('DELETE', '/device-tokens', body: {'token': token});
  }

  /// Daftar approval yang menunggu keputusan approver.
  Future<List<Map<String, dynamic>>> pendingApprovals() async =>
      ((await _send('GET', '/approvals/pending')) as List).cast<Map<String, dynamic>>();

  /// Approve / Reject / RequestChanges approval_request.
  Future<void> decideApproval(int id, String action) async {
    await _send('POST', '/approvals/$id/decide', body: {'action': action});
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
  Future<Map<String, dynamic>> reportDamage(int assetId, String complaint, {Uint8List? photoBytes, String? photoName}) async {
    if (photoBytes == null) {
      return await _send('POST', '/damage-reports', body: {'asset_id': assetId, 'complaint': complaint}, offline: true)
          as Map<String, dynamic>;
    }
    // shortcut: foto tidak masuk antrean offline (outbox hanya JSON), kirim harus online.
    final req = http.MultipartRequest('POST', Uri.parse('$baseUrl/damage-reports'))
      ..headers['Accept'] = 'application/json'
      ..fields['asset_id'] = '$assetId'
      ..fields['complaint'] = complaint
      ..files.add(http.MultipartFile.fromBytes('photo', photoBytes, filename: photoName ?? 'kerusakan.jpg'));
    if (_token != null) req.headers['Authorization'] = 'Bearer $_token';
    http.Response res;
    try {
      res = await http.Response.fromStream(await req.send());
    } catch (_) {
      throw ApiException(networkErrorMessage);
    }
    dynamic json;
    try {
      json = res.body.isEmpty ? <String, dynamic>{} : jsonDecode(res.body);
    } catch (_) {
      json = <String, dynamic>{};
    }
    if (res.statusCode >= 400) throw ApiException(apiErrorMessage(res.statusCode, json));
    return json as Map<String, dynamic>;
  }

  /// Ajukan transfer aset dari site asal ke site tujuan; offline = masuk antrean.
  Future<Map<String, dynamic>> createTransfer(int assetId, int fromSiteId, int toSiteId, String reason) async =>
      await _send('POST', '/transfers', body: {
        'asset_ids': [assetId],
        'from_site_id': fromSiteId,
        'to_site_id': toSiteId,
        'reason': reason.isEmpty ? null : reason,
      }, offline: true) as Map<String, dynamic>;

  Future<List<Map<String, dynamic>>> sites() async {
    final json = await _send('GET', '/sites', query: {'per_page': '100'});
    final data = json is Map<String, dynamic> ? json['data'] : json;
    return (data as List).cast<Map<String, dynamic>>();
  }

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
