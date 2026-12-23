import 'package:aets_mobile/shared/models/asset.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  test('Asset membaca field API dan aman untuk field kosong', () {
    final a = Asset({
      'id': 7,
      'asset_code': 'AST-7',
      'name': 'Laptop',
      'status': 'Active',
      'uuid': 'abc',
      'site': {'name': 'Kantor'},
    });
    expect(a.id, 7);
    expect(a.code, 'AST-7');
    expect(a.name, 'Laptop');
    expect(a.status, 'Active');
    expect(a.uuid, 'abc');
    expect(a.siteName, 'Kantor');

    final empty = Asset({'id': 1});
    expect(empty.code, '-');
    expect(empty.name, '-');
    expect(empty.status, '-');
    expect(empty.uuid, isNull);
    expect(empty.siteName, isNull);
  });
}
