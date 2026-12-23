const apiBaseUrl = String.fromEnvironment('API_URL', defaultValue: 'http://127.0.0.1:8011/api');

/// Kunci SharedPreferences untuk sesi login dan antrean offline.
const prefsTokenKey = 'aets_token';
const prefsUserNameKey = 'aets_user_name';
const prefsUserRoleKey = 'aets_user_role';
const prefsOutboxKey = 'aets_outbox';

const offlineQueuedMessage = 'Disimpan offline, akan dikirim saat online.';
