// ignore_for_file: avoid_print
import 'package:aets_mobile/core/api_client.dart';
import 'package:aets_mobile/core/errors.dart';
import 'package:aets_mobile/core/qr.dart';

/// Smoke test manual terhadap backend nyata: `dart run tool/api_smoke.dart [email] [password]`.
Future<void> main(List<String> args) async {
  final email = args.isNotEmpty ? args[0] : 'admin@demo.com';
  final password = args.length > 1 ? args[1] : 'password';
  final api = ApiClient();

  await api.login(email, password);
  print('login OK: ${api.userName} (${api.userRole})');

  final rows = await api.assets();
  print('assets: ${rows.length}');
  if (rows.isEmpty) return;

  final id = rows.last['id'] as int;
  final detail = await api.asset(id);
  print('detail: ${detail['asset_code']} ${detail['name']} [${detail['status']}]');

  final found = await api.findByCode(detail['asset_code'] as String);
  print('findByCode: ${found['id']} ${found['asset_code']}');

  final payload = await api.qrPayload(id);
  final resolved = await api.resolveQr(qrPayloadFrom(payload)!);
  print('resolveQr: ${resolved['id']} ${resolved['asset_code']}');

  try {
    await api.resolveQr('aets://asset/x/00000000-0000-4000-8000-000000000000?s=palsu');
    print('resolveQr palsu: TIDAK DITOLAK (bug)');
  } on ApiException catch (e) {
    print('resolveQr palsu ditolak: ${e.message}');
  }

  await api.logout();
  print('logout OK');
}
