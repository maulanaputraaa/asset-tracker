import 'package:aets_mobile/core/api_client.dart';
import 'package:aets_mobile/app/app.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';

void main() {
  testWidgets('Login kosong menampilkan pesan validasi', (tester) async {
    await tester.pumpWidget(AetsApp(client: ApiClient(baseUrl: 'http://127.0.0.1:9/api')));
    expect(find.text('Masuk'), findsOneWidget);

    await tester.tap(find.byKey(const Key('login-button')));
    await tester.pump();

    expect(find.text('Email wajib diisi.'), findsOneWidget);
    expect(find.text('Password wajib diisi.'), findsOneWidget);
  });
}
