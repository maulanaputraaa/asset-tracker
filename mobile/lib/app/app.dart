import 'dart:async' show unawaited;

import 'package:material_ui/material_ui.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../core/api_client.dart';
import '../core/session_store.dart';
import '../features/assets/assets.dart';
import '../features/auth/auth.dart';
import 'theme.dart';

/// Composition root: wiring ApiClient, sesi, tema, dan halaman awal (login/aset).
class AetsApp extends StatefulWidget {
  const AetsApp({super.key, this.client, this.prefs});

  final ApiClient? client;
  final SharedPreferences? prefs;

  @override
  State<AetsApp> createState() => _AetsAppState();
}

class _AetsAppState extends State<AetsApp> {
  late final ApiClient api = widget.client ?? ApiClient();

  void _onAuthChanged() {
    final prefs = widget.prefs;
    if (prefs != null) unawaited(SessionStore(prefs).save(api));
    setState(() {});
  }

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'AETS Mobile',
      theme: appTheme(),
      home: api.isLoggedIn
          ? AssetsPage(api: api, onLoggedOut: _onAuthChanged)
          : LoginPage(api: api, onLoggedIn: _onAuthChanged),
    );
  }
}
