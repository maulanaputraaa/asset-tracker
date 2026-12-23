/// Bungkus satu objek aset dari API (dipakai fitur assets & opname); field mentah tetap di [raw].
class Asset {
  const Asset(this.raw);

  final Map<String, dynamic> raw;

  int get id => raw['id'] as int;
  String get code => '${raw['asset_code'] ?? '-'}';
  String get name => '${raw['name'] ?? '-'}';
  String get status => '${raw['status'] ?? '-'}';
  String? get uuid => raw['uuid']?.toString();
  String? get siteName => (raw['site'] as Map<String, dynamic>?)?['name']?.toString();
}
