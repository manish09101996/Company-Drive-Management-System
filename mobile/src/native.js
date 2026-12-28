import { Capacitor } from '@capacitor/core';
import { App } from '@capacitor/app';
import { Browser } from '@capacitor/browser';
import { Camera, CameraResultType, CameraSource } from '@capacitor/camera';
import { Filesystem, Directory } from '@capacitor/filesystem';
import { Haptics, ImpactStyle } from '@capacitor/haptics';
import { Preferences } from '@capacitor/preferences';
import { PushNotifications } from '@capacitor/push-notifications';
import { Share } from '@capacitor/share';
import { SplashScreen } from '@capacitor/splash-screen';
import { StatusBar, Style } from '@capacitor/status-bar';
import { FilePicker } from '@capawesome/capacitor-file-picker';
import { NativeBiometric } from '@capgo/capacitor-native-biometric';
import { BIOMETRIC_SERVER, PREF_KEYS, TOKEN_CREDENTIAL_SERVER } from './config.js';

export const isNative = () => Capacitor.isNativePlatform();
export const getPlatform = () => Capacitor.getPlatform(); // 'android' | 'ios' | 'web'

export async function initNativeChrome() {
  if (!isNative()) return;
  try {
    await StatusBar.setStyle({ style: Style.Dark });
    if (getPlatform() === 'android') {
      await StatusBar.setBackgroundColor({ color: '#0F172A' });
    }
  } catch {}
  try {
    await SplashScreen.hide();
  } catch {}
}

export async function hapticTap(style = ImpactStyle.Light) {
  if (!isNative()) return;
  try {
    await Haptics.impact({ style });
  } catch {}
}

/**
 * Store auth Bearer token inside OS secure Keychain/Keystore when running natively.
 */
export async function saveSecureToken(token) {
  if (isNative()) {
    try {
      await NativeBiometric.setCredentials({
        username: 'bearer_token',
        password: token,
        server: TOKEN_CREDENTIAL_SERVER,
      });
      await Preferences.remove({ key: PREF_KEYS.AUTH_TOKEN_FALLBACK });
      return;
    } catch {}
  }
  await Preferences.set({ key: PREF_KEYS.AUTH_TOKEN_FALLBACK, value: token });
}

export async function loadSecureToken() {
  if (isNative()) {
    try {
      const creds = await NativeBiometric.getCredentials({ server: TOKEN_CREDENTIAL_SERVER });
      if (creds?.password) return creds.password;
    } catch {}
  }
  const res = await Preferences.get({ key: PREF_KEYS.AUTH_TOKEN_FALLBACK });
  return res.value || null;
}

export async function clearSecureToken() {
  if (isNative()) {
    try {
      await NativeBiometric.deleteCredentials({ server: TOKEN_CREDENTIAL_SERVER });
    } catch {}
  }
  await Preferences.remove({ key: PREF_KEYS.AUTH_TOKEN_FALLBACK });
}

/**
 * Face ID / Touch ID / Android Fingerprint authentication helpers.
 */
export async function isBiometricAvailable() {
  if (!isNative()) return { available: false, label: 'Biometrics' };
  try {
    const result = await NativeBiometric.isAvailable();
    let label = 'Biometric Sign-In';
    if (result.biometryType === 1) label = 'Touch ID';
    else if (result.biometryType === 2) label = 'Face ID';
    else if (result.biometryType === 3) label = 'Fingerprint';
    else if (result.biometryType === 4) label = 'Face Unlock';
    return { available: !!result.isAvailable, label, biometryType: result.biometryType };
  } catch {
    return { available: false, label: 'Biometrics' };
  }
}

export async function saveBiometricCredentials(email, password) {
  if (!isNative()) return false;
  try {
    await NativeBiometric.setCredentials({
      username: email,
      password,
      server: BIOMETRIC_SERVER,
    });
    await Preferences.set({ key: PREF_KEYS.BIOMETRIC_ENABLED, value: '1' });
    return true;
  } catch {
    return false;
  }
}

export async function hasBiometricCredentials() {
  if (!isNative()) return false;
  const flag = await Preferences.get({ key: PREF_KEYS.BIOMETRIC_ENABLED });
  return flag.value === '1';
}

export async function authenticateWithBiometric(reason = 'Unlock Arkle Homes Drive') {
  if (!isNative()) return null;
  try {
    await NativeBiometric.verifyIdentity({
      reason,
      title: 'Arkle Homes Drive',
      subtitle: 'Biometric Authentication',
      description: 'Verify your identity to access company files.',
      useFallback: true,
    });
    const creds = await NativeBiometric.getCredentials({ server: BIOMETRIC_SERVER });
    if (creds?.username && creds?.password) {
      return { email: creds.username, password: creds.password };
    }
    return null;
  } catch {
    return null;
  }
}

export async function clearBiometricCredentials() {
  if (isNative()) {
    try {
      await NativeBiometric.deleteCredentials({ server: BIOMETRIC_SERVER });
    } catch {}
  }
  await Preferences.remove({ key: PREF_KEYS.BIOMETRIC_ENABLED });
}

/**
 * Capture photo using native Camera or pick from Photo Gallery.
 */
export async function pickFromCameraOrGallery(source = 'camera') {
  if (!isNative()) return null;
  const photo = await Camera.getPhoto({
    quality: 88,
    allowEditing: false,
    resultType: CameraResultType.Base64,
    source: source === 'camera' ? CameraSource.Camera : CameraSource.Photos,
  });

  if (!photo?.base64String) return null;
  const format = (photo.format || 'jpeg').toLowerCase();
  const mime = `image/${format === 'jpg' ? 'jpeg' : format}`;
  const binary = atob(photo.base64String);
  const bytes = new Uint8Array(binary.length);
  for (let i = 0; i < binary.length; i++) bytes[i] = binary.charCodeAt(i);
  const blob = new Blob([bytes], { type: mime });
  const stamp = new Date().toISOString().replace(/[:.]/g, '-');
  const fileName = `${source === 'camera' ? 'photo' : 'gallery'}-${stamp}.${format}`;
  return new File([blob], fileName, { type: mime });
}

/**
 * Native Document Picker (iOS UIDocumentPickerView / Android SAF).
 */
export async function pickNativeDocuments() {
  if (!isNative()) return [];
  const res = await FilePicker.pickFiles({
    multiple: true,
    readData: true,
  });

  const files = [];
  for (const item of res?.files || []) {
    if (!item.data) continue;
    const binary = atob(item.data);
    const bytes = new Uint8Array(binary.length);
    for (let i = 0; i < binary.length; i++) bytes[i] = binary.charCodeAt(i);
    const mime = item.mimeType || 'application/octet-stream';
    files.push(new File([new Blob([bytes], { type: mime })], item.name, { type: mime }));
  }
  return files;
}

/**
 * Save downloaded Blob to native device filesystem (Documents/ArkleHomesDrive).
 */
export async function saveBlobToDevice(blob, fileName) {
  const safeName = fileName.replace(/[\\/:*?"<>|]/g, '_');
  if (!isNative()) {
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = safeName;
    document.body.appendChild(a);
    a.click();
    a.remove();
    setTimeout(() => URL.revokeObjectURL(url), 5000);
    return { path: safeName, uri: null };
  }

  const base64 = await blobToBase64(blob);
  const targetPath = `ArkleHomesDrive/${safeName}`;
  const result = await Filesystem.writeFile({
    path: targetPath,
    data: base64,
    directory: Directory.Documents,
    recursive: true,
  });

  return { path: targetPath, uri: result.uri };
}

function blobToBase64(blob) {
  return new Promise((resolve, reject) => {
    const reader = new FileReader();
    reader.onloadend = () => {
      const dataUrl = String(reader.result || '');
      resolve(dataUrl.includes(',') ? dataUrl.split(',')[1] : dataUrl);
    };
    reader.onerror = reject;
    reader.readAsDataURL(blob);
  });
}

/**
 * Native OS Share Sheet for links or downloaded local files.
 */
export async function nativeShare({ title, text, url, fileUri }) {
  if (isNative()) {
    try {
      await Share.share({
        title: title || 'Arkle Homes Drive',
        text: text || undefined,
        url: fileUri || url || undefined,
        dialogTitle: 'Share via',
      });
      return true;
    } catch {
      return false;
    }
  }
  if (navigator.share) {
    try {
      await navigator.share({ title, text, url });
      return true;
    } catch {
      return false;
    }
  }
  if (url && navigator.clipboard) {
    await navigator.clipboard.writeText(url);
    return true;
  }
  return false;
}

export async function openExternalUrl(url) {
  if (isNative()) {
    await Browser.open({ url });
  } else {
    window.open(url, '_blank', 'noopener,noreferrer');
  }
}

/**
 * Register for FCM / APNs push notifications and invoke callback with token.
 */
export async function setupPushNotifications(onToken, onReceived) {
  if (!isNative()) return { status: 'web_unsupported' };
  try {
    let permStatus = await PushNotifications.checkPermissions();
    if (permStatus.receive === 'prompt') {
      permStatus = await PushNotifications.requestPermissions();
    }
    if (permStatus.receive !== 'granted') {
      return { status: 'denied' };
    }

    await PushNotifications.removeAllListeners();

    PushNotifications.addListener('registration', (token) => {
      if (token?.value && onToken) onToken(token.value);
    });

    PushNotifications.addListener('registrationError', () => {});

    PushNotifications.addListener('pushNotificationReceived', (notification) => {
      if (onReceived) onReceived(notification);
    });

    await PushNotifications.register();
    return { status: 'granted' };
  } catch {
    return { status: 'error' };
  }
}

/**
 * Listen for Android hardware back button and deep links (/s/{token}).
 */
export function registerAppListeners({ onDeepLink, onBackButton }) {
  if (!isNative()) return;
  App.addListener('appUrlOpen', ({ url }) => {
    if (url && onDeepLink) onDeepLink(url);
  });
  App.addListener('backButton', ({ canGoBack }) => {
    if (onBackButton) onBackButton(canGoBack);
  });
}

export async function getPref(key) {
  const res = await Preferences.get({ key });
  return res.value;
}

export async function setPref(key, value) {
  await Preferences.set({ key, value: String(value) });
}

export async function removePref(key) {
  await Preferences.remove({ key });
}
