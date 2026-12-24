import 'dart:async' show unawaited;

import 'package:material_ui/material_ui.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../core/api_client.dart';
import '../core/session_store.dart';
import '../features/approvals/approvals.dart';
import '../features/assets/assets.dart';
import '../features/auth/auth.dart';
import '../features/notifications/notifications.dart';
import 'theme.dart';

/// Composition root: wiring ApiClient, sesi, tema, dan halaman awal (login/aset).
class AetsApp extends StatefulWidget {
  const AetsApp({super.key, this.client, this.prefs, this.push});

  final ApiClient? client;
  final SharedPreferences? prefs;
  final PushService? push;

  @override
  State<AetsApp> createState() => _AetsAppState();
}

class _AetsAppState extends State<AetsApp> {
  late final ApiClient api = widget.client ?? ApiClient();
  final _navigator = GlobalKey<NavigatorState>();

  @override
  void initState() {
    super.initState();
    widget.push?.bindApprovalOpen(_openApprovals);
  }

  void _openApprovals() {
    if (!api.isLoggedIn) return;
    _navigator.currentState?.push(MaterialPageRoute(builder: (_) => ApprovalInboxPage(api: api)));
  }

  void _onAuthChanged() {
    final prefs = widget.prefs;
    if (prefs != null) unawaited(SessionStore(prefs).save(api));
    if (api.isLoggedIn) unawaited(widget.push?.registerForUser());
    setState(() {});
  }

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'AETS Mobile',
      navigatorKey: _navigator,
      theme: appTheme(),
      darkTheme: appTheme(Brightness.dark),
      themeMode: ThemeMode.system,
      home: api.isLoggedIn
          ? AssetsPage(api: api, onLoggedOut: _onAuthChanged, onBeforeLogout: widget.push?.unregister)
          : LoginPage(api: api, onLoggedIn: _onAuthChanged),
    );
  }
}
