/// Ambil payload QR `aets://asset/{slug}/{uuid}?s=...` dari teks hasil scan kamera.
String? qrPayloadFrom(String raw) {
  final match = RegExp(r'aets://asset/[^/\s]+/[0-9a-fA-F-]{36}(\?s=[^\s]+)?').firstMatch(raw.trim());
  return match?.group(0);
}

/// UUID aset dari payload QR `aets://asset/{slug}/{uuid}?...` — dipakai opname offline tanpa resolve server.
String? assetUuidFrom(String raw) {
  final payload = qrPayloadFrom(raw);
  if (payload == null) return null;
  return RegExp(r'[0-9a-fA-F-]{36}').firstMatch(payload)?.group(0);
}
