import 'dart:async';

import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../../core/api_client.dart';

/// Push FCM: daftar FID (Firebase Installation ID) sesudah login, hapus saat logout,
/// notifikasi lokal saat foreground, dan buka halaman approval saat notifikasi diketuk.
/// No-op di platform tanpa Firebase (web/desktop) dan aman bila google-services belum siap.
class PushService {
  PushService(this.api);

  final ApiClient api;
  static const prefsTokenKey = 'aets_fcm_token';
  static const _channelId = 'aets_push';

  final _local = FlutterLocalNotificationsPlugin();
  StreamSubscription<String>? _registeredSub;
  StreamSubscription<RemoteMessage>? _openSub;
  String? _fid;
  bool _ready = false;
  bool _pendingApprovalTap = false;
  void Function()? _onApprovalOpened;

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
        onDidReceiveNotificationResponse: (response) {
          if (response.payload == 'approval') _handleApprovalTap(true);
        },
      );
      if (defaultTargetPlatform == TargetPlatform.android) {
        // Channel harus ada sebelum push background tiba agar tidak jatuh ke channel default.
        await _local
            .resolvePlatformSpecificImplementation<AndroidFlutterLocalNotificationsPlugin>()
            ?.createNotificationChannel(const AndroidNotificationChannel(
              _channelId,
              'Notifikasi AETS',
              description: 'Pengajuan approval dan update aset',
              importance: Importance.high,
            ));
      }
      FirebaseMessaging.onMessage.listen(_showForeground);
      _openSub = FirebaseMessaging.onMessageOpenedApp.listen((m) => _handleApprovalTap(m.data['approval_request_id'] != null));
      unawaited(messaging.getInitialMessage().then((m) {
        if (m != null) _handleApprovalTap(m.data['approval_request_id'] != null);
      }));
      // FID menggantikan registration token API yang deprecated; register() aktif hanya
      // bila meta-data firebase_messaging_installation_id_enabled=true / Info.plist diset.
      _registeredSub = messaging.onRegistered.listen((fid) {
        _fid = fid;
        if (api.isLoggedIn) unawaited(_saveToken(fid));
      });
      await messaging.register();
      _ready = true;
    } catch (_) {
      _ready = false; // push opsional; aplikasi tetap jalan tanpa Firebase
    }
  }

  /// Daftarkan callback pembuka halaman approval; tap yang tertunda saat init dijalankan di sini.
  void bindApprovalOpen(void Function() callback) {
    _onApprovalOpened = callback;
    if (_pendingApprovalTap) {
      _pendingApprovalTap = false;
      callback();
    }
  }

  /// Kirim FID sesudah login ke POST /device-tokens.
  Future<void> registerForUser() async {
    if (!_ready || !api.isLoggedIn) return;
    try {
      final fid = _fid;
      if (fid != null) {
        await _saveToken(fid);
      } else {
        await FirebaseMessaging.instance.register(); // hasil lewat onRegistered
      }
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
      // gagal jaringan: dicoba lagi lewat onRegistered / login berikutnya
    }
  }

  void _handleApprovalTap(bool isApproval) {
    if (!isApproval) return;
    final callback = _onApprovalOpened;
    if (callback != null) {
      callback();
    } else {
      _pendingApprovalTap = true;
    }
  }

  Future<void> _showForeground(RemoteMessage message) async {
    final notification = message.notification;
    if (notification == null) return;
    await _local.show(
      id: notification.hashCode,
      title: notification.title,
      body: notification.body,
      payload: message.data['approval_request_id'] != null ? 'approval' : null,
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
    await _registeredSub?.cancel();
    _registeredSub = null;
    await _openSub?.cancel();
    _openSub = null;
  }
}
