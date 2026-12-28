import { DEFAULT_API_BASE_URL, PREF_KEYS } from './config.js';
import { getPlatform, getPref, setPref, loadSecureToken, saveSecureToken, clearSecureToken } from './native.js';

let cachedBaseUrl = DEFAULT_API_BASE_URL;
let cachedToken = null;

export async function initApiClient() {
  const savedUrl = await getPref(PREF_KEYS.API_BASE_URL);
  if (savedUrl && /^https?:\/\//i.test(savedUrl)) {
    cachedBaseUrl = savedUrl.replace(/\/+$/, '');
  }
  cachedToken = await loadSecureToken();
  return { baseUrl: cachedBaseUrl, token: cachedToken };
}

export function getApiBaseUrl() {
  return cachedBaseUrl;
}

export async function setApiBaseUrl(url) {
  const cleaned = url.trim().replace(/\/+$/, '');
  cachedBaseUrl = cleaned;
  await setPref(PREF_KEYS.API_BASE_URL, cleaned);
}

export function getAuthToken() {
  return cachedToken;
}

export async function setAuthToken(token) {
  cachedToken = token;
  if (token) await saveSecureToken(token);
  else await clearSecureToken();
}

export async function apiRequest(path, options = {}) {
  const url = `${cachedBaseUrl}/api/mobile/v1${path}`;
  const headers = {
    Accept: 'application/json',
    'X-Device-Platform': getPlatform(),
    ...(options.headers || {}),
  };

  if (options.auth !== false && cachedToken) {
    headers.Authorization = `Bearer ${cachedToken}`;
  }

  let body = options.body;
  if (body && !(body instanceof FormData) && typeof body === 'object') {
    headers['Content-Type'] = 'application/json';
    body = JSON.stringify(body);
  }

  const res = await fetch(url, {
    method: options.method || 'GET',
    headers,
    body,
  });

  let data = null;
  const ct = res.headers.get('content-type') || '';
  if (ct.includes('application/json')) {
    data = await res.json();
  }

  if (!res.ok) {
    const err = new Error(data?.message || `Request failed (${res.status})`);
    err.status = res.status;
    err.data = data;
    throw err;
  }

  return data;
}

/**
 * Upload a File with live progress reporting via XMLHttpRequest.
 */
export function uploadFileWithProgress(file, folderUuid = null, onProgress = null) {
  return new Promise((resolve, reject) => {
    const formData = new FormData();
    formData.append('file', file, file.name);
    if (folderUuid) formData.append('folder_uuid', folderUuid);

    const xhr = new XMLHttpRequest();
    xhr.open('POST', `${cachedBaseUrl}/api/mobile/v1/files/upload`, true);
    xhr.setRequestHeader('Accept', 'application/json');
    xhr.setRequestHeader('X-Device-Platform', getPlatform());
    if (cachedToken) xhr.setRequestHeader('Authorization', `Bearer ${cachedToken}`);

    xhr.upload.onprogress = (evt) => {
      if (evt.lengthComputable && onProgress) {
        onProgress(Math.round((evt.loaded / evt.total) * 100), evt.loaded, evt.total);
      }
    };

    xhr.onload = () => {
      let parsed = null;
      try { parsed = JSON.parse(xhr.responseText); } catch {}
      if (xhr.status >= 200 && xhr.status < 300 && parsed?.success) {
        resolve(parsed);
      } else {
        reject(new Error(parsed?.message || `Upload failed (${xhr.status})`));
      }
    };

    xhr.onerror = () => reject(new Error('Network error during upload.'));
    xhr.send(formData);
  });
}

/**
 * Download a file URL as Blob with live progress reporting.
 */
export function downloadBlobWithProgress(url, onProgress = null, withAuth = false) {
  return new Promise((resolve, reject) => {
    const xhr = new XMLHttpRequest();
    xhr.open('GET', url, true);
    xhr.responseType = 'blob';
    if (withAuth && cachedToken) {
      xhr.setRequestHeader('Authorization', `Bearer ${cachedToken}`);
    }

    xhr.onprogress = (evt) => {
      if (evt.lengthComputable && onProgress) {
        onProgress(Math.round((evt.loaded / evt.total) * 100), evt.loaded, evt.total);
      }
    };

    xhr.onload = () => {
      if (xhr.status >= 200 && xhr.status < 300) {
        resolve(xhr.response);
      } else {
        reject(new Error(`Download failed (${xhr.status})`));
      }
    };

    xhr.onerror = () => reject(new Error('Network error during download.'));
    xhr.send();
  });
}
