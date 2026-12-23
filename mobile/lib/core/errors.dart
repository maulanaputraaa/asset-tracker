const networkErrorMessage = 'Tidak bisa terhubung ke server.';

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
