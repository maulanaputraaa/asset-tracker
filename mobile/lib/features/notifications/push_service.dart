import 'dart:async';

import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../../core/api_client.dart';

/// Push FCM: daftar token sesudah login, hapus saat logout, notifikasi lokal saat foreground.
/// No-op di platform tanpa Firebase (web/desktop) dan aman bila google-services belum siap.
class PushService {
  PushService(this.api);

  final ApiClient api;
  static const prefsTokenKey = 'aets_fcm_token';
  static const _channelId = 'aets_push';

  final _local = FlutterLocalNotificationsPlugin();
  StreamSubscription<String>? _refreshSub;
  bool _ready = false;

  bool get _supported =>
      !kIsWeb && (defaultTargetPlatform == TargetPlatform.android || defaultTargetPlatform == TargetPlatform.iOS);

  String get _platform => defaultTargetPlatform == TargetPlatform.iOS ? 'ios' : 'android';

  Future<void> init() async {
    if (!_supported) return;
    try {
      await Firebase.initializeApp();
      final messaging = FirebaseMessaging.instance;
      await messaging.requestPermission();
      await _local.initialize(
        settings: const InitializationSettings(
          android: AndroidInitializationSettings('@mipmap/ic_launcher'),
          iOS: DarwinInitializationSettings(),
        ),
      );
      FirebaseMessaging.onMessage.listen(_showForeground);
      // Backend kirim via FCM v1 `token`; tetap pakai registration token API (bukan FID).
      // ignore: deprecated_member_use
      _refreshSub = messaging.onTokenRefresh.listen((token) {
        if (api.isLoggedIn) unawaited(_saveToken(token));
      });
      _ready = true;
    } catch (_) {
      _ready = false; // push opsional; aplikasi tetap jalan tanpa Firebase
    }
  }

  /// Ambil FCM token sesudah login lalu kirim ke POST /device-tokens.
  Future<void> registerForUser() async {
    if (!_ready || !api.isLoggedIn) return;
    try {
      // ignore: deprecated_member_use
      final token = await FirebaseMessaging.instance.getToken();
      if (token != null) await _saveToken(token);
    } catch (_) {
      // abaikan; login tetap sukses walau push gagal
    }
  }

  /// Hapus token dari backend; panggil SEBELUM api.logout() karena butuh token Sanctum.
  Future<void> unregister() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final token = prefs.getString(prefsTokenKey);
      if (token == null) return;
      try {
        await api.deleteDeviceToken(token);
      } catch (_) {
        // server tak terjangkau: tetap buang token lokal
      }
      await prefs.remove(prefsTokenKey);
    } catch (_) {
      // prefs tak tersedia di unit test
    }
  }

  Future<void> _saveToken(String token) async {
    try {
      await api.registerDeviceToken(token, platform: _platform);
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString(prefsTokenKey, token);
    } catch (_) {
      // gagal jaringan: dicoba lagi lewat onTokenRefresh / login berikutnya
    }
  }

  Future<void> _showForeground(RemoteMessage message) async {
    final notification = message.notification;
    if (notification == null) return;
    await _local.show(
      id: notification.hashCode,
      title: notification.title,
      body: notification.body,
      notificationDetails: const NotificationDetails(
        android: AndroidNotificationDetails(
          _channelId,
          'Notifikasi AETS',
          channelDescription: 'Pengajuan approval dan update aset',
          importance: Importance.high,
          priority: Priority.high,
        ),
        iOS: DarwinNotificationDetails(),
      ),
    );
  }

  Future<void> dispose() async {
    await _refreshSub?.cancel();
    _refreshSub = null;
  }
}
