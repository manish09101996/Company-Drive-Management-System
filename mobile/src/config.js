export const APP_NAME = import.meta.env.VITE_APP_NAME || 'Arkle Homes Drive';
export const DEFAULT_API_BASE_URL = (
  import.meta.env.VITE_API_BASE_URL || 'https://powderblue-cat-675708.hostingersite.com'
).replace(/\/+$/, '');

export const BIOMETRIC_SERVER = 'com.arklehomes.drive.auth';
export const TOKEN_CREDENTIAL_SERVER = 'com.arklehomes.drive.token';
export const PREF_KEYS = {
  BIOMETRIC_ENABLED: 'ahd_biometric_enabled',
  API_BASE_URL: 'ahd_api_base_url',
  AUTH_TOKEN_FALLBACK: 'ahd_auth_token_fallback',
  USER_CACHE: 'ahd_user_cache',
  PUSH_TOKEN: 'ahd_push_token',
};
