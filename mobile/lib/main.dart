import 'dart:async' show unawaited;

import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter/semantics.dart' show SemanticsBinding;
import 'package:flutter/widgets.dart' show WidgetsFlutterBinding, runApp;
import 'package:shared_preferences/shared_preferences.dart';

import 'app/app.dart';
import 'core/api_client.dart';
import 'core/session_store.dart';
import 'features/notifications/notifications.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  if (kIsWeb) SemanticsBinding.instance.ensureSemantics();
  final prefs = await SharedPreferences.getInstance();
  final api = ApiClient();
  SessionStore(prefs).restore(api);
  api.attachPrefs(prefs);
  final push = PushService(api);
  unawaited(push.init());
  if (api.isLoggedIn) unawaited(api.syncPending());
  runApp(AetsApp(client: api, prefs: prefs, push: push));
}
