import './styles.css';
import { APP_NAME, PREF_KEYS } from './config.js';
import {
  apiRequest,
  downloadBlobWithProgress,
  getApiBaseUrl,
  getAuthToken,
  initApiClient,
  setApiBaseUrl,
  setAuthToken,
  uploadFileWithProgress,
} from './api.js';
import {
  authenticateWithBiometric,
  clearBiometricCredentials,
  getPlatform,
  getPref,
  hapticTap,
  hasBiometricCredentials,
  hideSplashSafe,
  initNativeChrome,
  isBiometricAvailable,
  isNative,
  nativeShare,
  openExternalUrl,
  pickFromCameraOrGallery,
  pickNativeDocuments,
  registerAppListeners,
  saveBlobToDevice,
  saveBiometricCredentials,
  setPref,
  setupPushNotifications,
} from './native.js';

const state = {
  booting: true,
  connectionError: '',
  fatalError: '',
  user: null,
  tab: 'home', // home | drive | public | alerts | account
  loginError: '',
  loginLoading: false,
  showServerConfig: false,
  biometricInfo: { available: false, label: 'Biometrics' },
  biometricEnabled: false,
  pushStatus: 'prompt',
  pushToken: null,

  // Dashboard
  stats: null,
  recentFiles: [],

  // Drive
  currentFolderUuid: null,
  currentFolder: null,
  breadcrumbs: [],
  folders: [],
  files: [],
  canUpload: false,
  search: '',
  fileType: '',
  driveLoading: false,

  // Notifications & Admin
  notifications: [],
  adminUsers: [],
  adminLogs: [],

  // Public share viewer (works without login!)
  publicTokenInput: '',
  publicLoading: false,
  publicError: '',
  publicFile: null,
  publicUnlockProof: '',
  publicOverlayMode: false, // true when opened from login screen or deep link

  // UI overlays & transfer progress
  sheet: null, // { type: 'upload' | 'fileActions' | 'preview' | 'share' | 'newFolder' | 'rename', data: ... }
  transfer: null, // { label, percent, detail }
  toast: null,
  refreshing: false,
};

let toastTimer = null;
const root = document.getElementById('app');

function esc(value) {
  return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function showToast(message) {
  state.toast = message;
  render();
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => {
    state.toast = null;
    render();
  }, 2600);
}

function fileBadgeMeta(file) {
  const ext = (file.extension || '').toLowerCase();
  const mime = (file.mime_type || '').toLowerCase();
  if (ext === 'pdf' || mime === 'application/pdf') return { cls: 'pdf', icon: '📄' };
  if (['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'bmp'].includes(ext) || mime.startsWith('image/')) return { cls: 'img', icon: '🖼️' };
  if (['mp4', 'webm', 'mov', 'avi', 'mkv'].includes(ext) || mime.startsWith('video/')) return { cls: 'vid', icon: '🎬' };
  if (['mp3', 'wav', 'm4a', 'ogg', 'flac'].includes(ext) || mime.startsWith('audio/')) return { cls: 'vid', icon: '🎵' };
  if (['zip', 'rar', '7z', 'tar', 'gz'].includes(ext)) return { cls: 'zip', icon: '🗜️' };
  return { cls: 'doc', icon: '📑' };
}

function extractShareToken(raw) {
  const trimmed = String(raw || '').trim();
  const match = trimmed.match(/\/s\/([a-zA-Z0-9]{32,64})/);
  if (match) return match[1];
  if (/^[a-zA-Z0-9]{32,64}$/.test(trimmed)) return trimmed;
  return null;
}

/* ==================== BOOTSTRAP ==================== */
function renderBootScreen() {
  root.innerHTML = `
    <div class="auth-screen" style="align-items:center;text-align:center;">
      <div class="brand-badge" style="margin-bottom:16px;">
        <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z"/>
          <path d="M9 21v-6h6v6"/>
        </svg>
      </div>
      <div style="font-size:19px;font-weight:700;margin-bottom:6px;">${esc(APP_NAME)}</div>
      <div style="font-size:13px;color:#94a3b8;">Connecting securely...</div>
    </div>
  `;
}

function renderConnectionErrorScreen() {
  root.innerHTML = `
    <div class="auth-screen" style="align-items:center;text-align:center;">
      <div class="auth-card" style="text-align:center;">
        <div style="font-size:40px;margin-bottom:10px;">📡</div>
        <h2 class="auth-title">Connection Unavailable</h2>
        <p class="auth-sub" style="margin-bottom:14px;">${esc(state.connectionError)}</p>
        <div style="font-size:11px;color:#94a3b8;margin-bottom:18px;word-break:break-all;">
          Server: ${esc(getApiBaseUrl())}
        </div>
        <button type="button" class="btn btn-primary btn-block" id="btnRetryConnect">Retry Connection</button>
        <button type="button" class="btn btn-outline-light btn-block" id="btnPublicFromOffline" style="margin-top:10px;">Open Public Shared Link</button>
        <button type="button" class="btn btn-outline-light btn-block" id="btnSignOutFromOffline" style="margin-top:10px;">Sign Out</button>
      </div>
    </div>
  `;
  document.getElementById('btnRetryConnect')?.addEventListener('click', () => bootstrap());
  document.getElementById('btnPublicFromOffline')?.addEventListener('click', () => {
    state.connectionError = '';
    state.publicOverlayMode = true;
    render();
  });
  document.getElementById('btnSignOutFromOffline')?.addEventListener('click', async () => {
    state.connectionError = '';
    await setAuthToken(null);
    state.user = null;
    render();
  });
}

async function bootstrap() {
  state.booting = true;
  state.connectionError = '';
  renderBootScreen();

  // Hard fallback ensures native splash screen is always hidden even if a plugin stalls
  const splashGuard = setTimeout(() => {
    hideSplashSafe();
  }, 1500);

  try {
    await initNativeChrome();
    await initApiClient();

    state.biometricInfo = await isBiometricAvailable();
    state.biometricEnabled = await hasBiometricCredentials();
    state.pushToken = await getPref(PREF_KEYS.PUSH_TOKEN);

    registerAppListeners({
      onDeepLink: async (url) => {
        const token = extractShareToken(url);
        if (token) {
          state.publicTokenInput = token;
          state.connectionError = '';
          state.publicOverlayMode = !state.user;
          state.tab = 'public';
          await loadPublicShare(token);
        }
      },
      onBackButton: (canGoBack) => {
        if (state.sheet) {
          state.sheet = null;
          render();
        } else if (state.tab === 'drive' && state.breadcrumbs.length > 0) {
          const parent = state.breadcrumbs[state.breadcrumbs.length - 2];
          loadDrive(parent ? parent.uuid : null);
        } else if (state.publicOverlayMode) {
          state.publicOverlayMode = false;
          render();
        } else if (!canGoBack && state.tab !== 'home') {
          state.tab = 'home';
          render();
        }
      },
      onStateChange: (isActive) => {
        if (isActive && state.user && !state.connectionError) {
          if (state.tab === 'home') loadDashboard();
          else if (state.tab === 'drive') loadDrive(state.currentFolderUuid);
          else if (state.tab === 'alerts') loadNotifications();
        }
      },
    });

    // Check if app URL already contains a /s/{token} deep link
    const initialToken = extractShareToken(window.location.href);
    if (initialToken) {
      state.publicTokenInput = initialToken;
      state.publicOverlayMode = true;
      await loadPublicShare(initialToken);
      return;
    }

    // Restore persistent session without wiping tokens on temporary network failures
    if (getAuthToken()) {
      try {
        const me = await apiRequest('/auth/me');
        state.user = me.user;
        await onAuthenticatedSetup();
      } catch (err) {
        if (err?.status === 401 || err?.status === 403) {
          await setAuthToken(null);
          state.user = null;
        } else {
          state.connectionError = err?.message || 'Unable to reach server. Please check your connection.';
        }
      }
    }
  } catch (err) {
    state.fatalError = err?.message || 'Unexpected startup error.';
    state.connectionError = state.fatalError;
  } finally {
    clearTimeout(splashGuard);
    state.booting = false;
    render();
    await hideSplashSafe();
  }
}

window.addEventListener('error', (event) => {
  if (state.booting) {
    state.connectionError = event?.message || 'A startup error occurred. Please tap Retry.';
    state.booting = false;
    renderConnectionErrorScreen();
    hideSplashSafe();
  }
});

window.addEventListener('unhandledrejection', (event) => {
  if (state.booting) {
    state.connectionError = event?.reason?.message || 'A startup error occurred. Please tap Retry.';
    state.booting = false;
    renderConnectionErrorScreen();
    hideSplashSafe();
  }
});

async function onAuthenticatedSetup() {
  await Promise.allSettled([loadDashboard(), loadDrive(null), loadNotifications()]);
  if (isNative()) {
    const res = await setupPushNotifications(
      async (token) => {
        state.pushToken = token;
        await setPref(PREF_KEYS.PUSH_TOKEN, token);
        try {
          await apiRequest('/auth/device-token', {
            method: 'POST',
            body: {
              push_token: token,
              platform: getPlatform(),
              device_name: `${getPlatform().toUpperCase()} App`,
            },
          });
        } catch {}
      },
      (notification) => {
        showToast(notification.title || 'New notification');
        loadNotifications();
      }
    );
    state.pushStatus = res.status;
  }
}

/* ==================== AUTH ACTIONS ==================== */
async function performLogin(email, password, rememberBiometric = false) {
  state.loginLoading = true;
  state.loginError = '';
  render();

  try {
    const data = await apiRequest('/auth/login', {
      method: 'POST',
      auth: false,
      body: {
        email,
        password,
        platform: getPlatform(),
        device_name: `${APP_NAME} (${getPlatform()})`,
      },
    });

    await setAuthToken(data.token);
    state.user = data.user;
    state.publicOverlayMode = false;
    state.tab = 'home';

    if (rememberBiometric && state.biometricInfo.available) {
      const saved = await saveBiometricCredentials(email, password);
      state.biometricEnabled = saved;
    }

    await hapticTap();
    await onAuthenticatedSetup();
  } catch (err) {
    state.loginError = err.message || 'Sign in failed.';
  } finally {
    state.loginLoading = false;
    render();
  }
}

async function handleBiometricLogin() {
  const creds = await authenticateWithBiometric('Sign in to Arkle Homes Drive');
  if (!creds) {
    state.loginError = 'Biometric authentication cancelled or unavailable.';
    render();
    return;
  }
  await performLogin(creds.email, creds.password, false);
}

async function handleLogout(allDevices = false) {
  try {
    if (state.pushToken) {
      await apiRequest('/auth/device-token', {
        method: 'DELETE',
        body: { push_token: state.pushToken },
      }).catch(() => {});
    }
    await apiRequest(allDevices ? '/auth/logout-all' : '/auth/logout', { method: 'POST' });
  } catch {}
  await setAuthToken(null);
  state.user = null;
  state.tab = 'home';
  state.sheet = null;
  state.stats = null;
  state.folders = [];
  state.files = [];
  state.currentFolderUuid = null;
  state.breadcrumbs = [];
  showToast(allDevices ? 'Signed out from all devices' : 'Signed out');
  render();
}

/* ==================== DATA LOADERS ==================== */
async function loadDashboard() {
  if (!state.user) return;
  try {
    const data = await apiRequest('/dashboard');
    state.stats = data.stats;
    state.recentFiles = data.recent_files || [];
    render();
  } catch (err) {
    if (err.status === 401) await handleLogout();
  }
}

async function loadDrive(folderUuid = state.currentFolderUuid) {
  if (!state.user) return;
  state.driveLoading = true;
  state.currentFolderUuid = folderUuid;
  render();
  try {
    const qs = new URLSearchParams();
    if (folderUuid) qs.set('folder_uuid', folderUuid);
    if (state.search.trim()) qs.set('search', state.search.trim());
    if (state.fileType) qs.set('type', state.fileType);
    const data = await apiRequest(`/drive?${qs.toString()}`);
    state.currentFolder = data.current_folder;
    state.breadcrumbs = data.breadcrumbs || [];
    state.folders = data.folders || [];
    state.files = data.files || [];
    state.canUpload = !!data.can_upload;
  } catch (err) {
    showToast(err.message || 'Could not load folder');
  } finally {
    state.driveLoading = false;
    render();
  }
}

async function loadNotifications() {
  if (!state.user) return;
  try {
    const data = await apiRequest('/notifications');
    state.notifications = data.notifications || [];
    if (state.user.is_super_admin) {
      const [usersRes, logsRes] = await Promise.allSettled([
        apiRequest('/admin/users'),
        apiRequest('/admin/audit-logs'),
      ]);
      if (usersRes.status === 'fulfilled') state.adminUsers = usersRes.value.users || [];
      if (logsRes.status === 'fulfilled') state.adminLogs = logsRes.value.logs || [];
    }
    render();
  } catch {}
}

async function refreshCurrentTab() {
  state.refreshing = true;
  render();
  await hapticTap();
  if (state.tab === 'home') await loadDashboard();
  else if (state.tab === 'drive') await loadDrive(state.currentFolderUuid);
  else if (state.tab === 'alerts') await loadNotifications();
  state.refreshing = false;
  render();
}

/* ==================== FILE OPERATIONS ==================== */
async function uploadFilesList(fileList) {
  const files = Array.from(fileList || []).filter(Boolean);
  if (!files.length) return;
  state.sheet = null;
  for (let i = 0; i < files.length; i++) {
    const file = files[i];
    state.transfer = { label: `Uploading ${file.name} (${i + 1}/${files.length})`, percent: 0 };
    render();
    try {
      await uploadFileWithProgress(file, state.currentFolderUuid, (pct) => {
        if (state.transfer) {
          state.transfer.percent = pct;
          render();
        }
      });
    } catch (err) {
      showToast(`Upload failed: ${err.message}`);
    }
  }
  state.transfer = null;
  await hapticTap();
  showToast(`${files.length} file(s) uploaded`);
  await Promise.allSettled([loadDrive(state.currentFolderUuid), loadDashboard()]);
}

async function handleNativePick(source) {
  try {
    if (source === 'camera' || source === 'gallery') {
      if (isNative()) {
        const f = await pickFromCameraOrGallery(source);
        if (f) await uploadFilesList([f]);
      } else {
        document.getElementById('fallbackFileInput')?.click();
      }
    } else if (source === 'document') {
      if (isNative()) {
        const picked = await pickNativeDocuments();
        if (picked.length) await uploadFilesList(picked);
      } else {
        document.getElementById('fallbackFileInput')?.click();
      }
    }
  } catch (err) {
    showToast(err.message || 'Could not pick file');
  }
}

async function openFilePreview(fileId) {
  try {
    const data = await apiRequest(`/files/${fileId}`);
    state.sheet = { type: 'preview', data: data.file };
    render();
  } catch (err) {
    showToast(err.message || 'Unable to load preview');
  }
}

async function downloadFileNative(url, fileName, withAuth = false) {
  state.transfer = { label: `Downloading ${fileName}`, percent: 0 };
  render();
  try {
    const blob = await downloadBlobWithProgress(url, (pct) => {
      if (state.transfer) {
        state.transfer.percent = pct;
        render();
      }
    }, withAuth);
    const saved = await saveBlobToDevice(blob, fileName);
    await hapticTap();
    showToast(isNative() ? `Saved to Documents/${saved.path}` : `Downloaded ${fileName}`);
    return saved;
  } catch (err) {
    showToast(err.message || 'Download failed');
    return null;
  } finally {
    state.transfer = null;
    render();
  }
}

async function openShareSheet(file) {
  try {
    const data = await apiRequest(`/files/${file.id}/share-link`);
    state.sheet = { type: 'share', data: { file, link: data.share_link } };
    render();
  } catch (err) {
    showToast(err.message || 'Unable to load share settings');
  }
}

async function saveShareSettings(fileId, payload) {
  try {
    const data = await apiRequest(`/files/${fileId}/share-link`, {
      method: 'POST',
      body: payload,
    });
    if (state.sheet?.type === 'share') {
      state.sheet.data.link = data.share_link;
    }
    showToast(payload.access_type === 'public' ? 'Public link enabled' : 'Set to Restricted');
    await loadDrive(state.currentFolderUuid);
  } catch (err) {
    showToast(err.message || 'Could not update share settings');
  }
}

async function loadPublicShare(token) {
  const cleaned = extractShareToken(token);
  if (!cleaned) {
    state.publicError = 'Please enter a valid share link or 64-character token.';
    state.publicFile = null;
    render();
    return;
  }
  state.publicTokenInput = cleaned;
  state.publicLoading = true;
  state.publicError = '';
  render();
  try {
    const headers = state.publicUnlockProof ? { 'X-Share-Unlock': state.publicUnlockProof } : {};
    const data = await apiRequest(`/public/share/${cleaned}`, { auth: false, headers });
    state.publicFile = data;
  } catch (err) {
    state.publicFile = null;
    state.publicError = err.message || 'Shared link unavailable.';
  } finally {
    state.publicLoading = false;
    render();
  }
}

async function unlockPublicShare(password) {
  if (!state.publicTokenInput) return;
  state.publicLoading = true;
  state.publicError = '';
  render();
  try {
    const res = await apiRequest(`/public/share/${state.publicTokenInput}/unlock`, {
      method: 'POST',
      auth: false,
      body: { password },
    });
    state.publicUnlockProof = res.unlock_proof;
    await loadPublicShare(state.publicTokenInput);
  } catch (err) {
    state.publicError = err.message || 'Incorrect passcode.';
    state.publicLoading = false;
    render();
  }
}

/* ==================== RENDERING ==================== */
function render() {
  if (state.booting) {
    renderBootScreen();
    return;
  }

  if (state.connectionError && !state.user && !state.publicOverlayMode) {
    renderConnectionErrorScreen();
    return;
  }

  if (!state.user && !state.publicOverlayMode) {
    root.innerHTML = renderLoginScreen() + renderToast();
    bindLoginEvents();
    return;
  }

  if (!state.user && state.publicOverlayMode) {
    root.innerHTML = `
      <div class="app-shell">
        <header class="topbar">
          <button class="icon-btn" id="btnExitPublic">←</button>
          <div style="flex:1;min-width:0;">
            <div class="topbar-title">Shared File Preview</div>
            <div class="topbar-sub">No login required</div>
          </div>
        </header>
        <main class="page-body">${renderPublicTab()}</main>
      </div>
      ${renderTransferBanner()}
      ${renderToast()}
    `;
    document.getElementById('btnExitPublic')?.addEventListener('click', () => {
      state.publicOverlayMode = false;
      render();
    });
    bindPublicEvents();
    return;
  }

  const unread = state.notifications.filter((n) => !n.is_read).length;

  root.innerHTML = `
    <div class="app-shell">
      <header class="topbar">
        <div style="min-width:0;flex:1;">
          <div class="topbar-title">${esc(topbarTitle())}</div>
          <div class="topbar-sub">${esc(state.user.name)} &bull; ${esc(state.user.roles[0] || 'Employee')}</div>
        </div>
        <button class="icon-btn" id="btnRefresh" title="Refresh">↻</button>
      </header>

      <main class="page-body" id="scrollArea">
        <div class="ptr-indicator ${state.refreshing ? 'active' : ''}">
          ${state.refreshing ? 'Refreshing...' : 'Pull to refresh'}
        </div>
        ${renderCurrentTab()}
      </main>

      ${state.tab === 'drive' && state.canUpload ? `<button class="fab" id="fabUpload" title="Upload or create">+</button>` : ''}

      <nav class="bottom-nav">
        ${navBtn('home', '🏠', 'Home')}
        ${navBtn('drive', '📁', 'Drive')}
        ${navBtn('public', '🔗', 'Shared')}
        ${navBtn('alerts', '🔔', 'Alerts', unread > 0)}
        ${navBtn('account', '👤', 'Account')}
      </nav>

      ${renderSheet()}
      ${renderTransferBanner()}
      ${renderToast()}
      <input type="file" id="fallbackFileInput" multiple style="display:none;" />
    </div>
  `;

  bindAppEvents();
}

function topbarTitle() {
  if (state.tab === 'home') return APP_NAME;
  if (state.tab === 'drive') return state.currentFolder ? state.currentFolder.name : 'Company Drive';
  if (state.tab === 'public') return 'Shared Link Viewer';
  if (state.tab === 'alerts') return state.user.is_super_admin ? 'Alerts & Admin' : 'Notifications';
  return 'Account & Security';
}

function navBtn(id, icon, label, dot = false) {
  return `
    <button class="nav-item ${state.tab === id ? 'active' : ''}" data-nav="${id}">
      ${dot ? '<span class="nav-dot"></span>' : ''}
      <span class="nav-icon">${icon}</span>
      <span>${label}</span>
    </button>
  `;
}

function renderLoginScreen() {
  return `
    <div class="auth-screen">
      <div class="auth-card">
        <div style="text-align:center;">
          <div class="brand-badge">
            <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z"/>
              <path d="M9 21v-6h6v6"/>
            </svg>
          </div>
          <h1 class="auth-title">${esc(APP_NAME)}</h1>
          <p class="auth-sub">Secure Enterprise Mobile Drive</p>
        </div>

        ${state.loginError ? `<div class="alert-box alert-error">${esc(state.loginError)}</div>` : ''}

        <form id="loginForm">
          <div class="field">
            <label>Work Email</label>
            <input type="email" id="loginEmail" required placeholder="name@arklehomes.com.au" autocomplete="username" />
          </div>
          <div class="field">
            <label>Password</label>
            <input type="password" id="loginPassword" required placeholder="Enter password" autocomplete="current-password" />
          </div>
          ${state.biometricInfo.available ? `
            <label style="display:flex;align-items:center;gap:8px;font-size:12px;color:#cbd5e1;margin-bottom:14px;">
              <input type="checkbox" id="enableBiometricChk" checked />
              Save credentials securely for ${esc(state.biometricInfo.label)}
            </label>
          ` : ''}
          <button type="submit" class="btn btn-primary btn-block" ${state.loginLoading ? 'disabled' : ''}>
            ${state.loginLoading ? 'Signing in...' : 'Sign In Securely'}
          </button>
        </form>

        ${state.biometricInfo.available && state.biometricEnabled ? `
          <button type="button" class="btn btn-outline-light btn-block" id="btnBiometricLogin" style="margin-top:10px;">
            🔒 Unlock with ${esc(state.biometricInfo.label)}
          </button>
        ` : ''}

        <button type="button" class="btn btn-outline-light btn-block" id="btnOpenPublicFromLogin" style="margin-top:10px;">
          🔗 Open Public Shared Link
        </button>

        <div style="margin-top:16px;text-align:center;">
          <button type="button" id="btnToggleServerCfg" style="background:none;border:0;color:#94a3b8;font-size:11px;cursor:pointer;">
            Server: ${esc(getApiBaseUrl())} ✎
          </button>
        </div>

        ${state.showServerConfig ? `
          <div class="field" style="margin-top:12px;">
            <label>Live HTTPS Backend URL</label>
            <input type="url" id="serverUrlInput" value="${esc(getApiBaseUrl())}" placeholder="https://powderblue-cat-675708.hostingersite.com" />
            <button type="button" class="btn btn-primary btn-sm btn-block" id="btnSaveServerUrl" style="margin-top:8px;">Save Server URL</button>
          </div>
        ` : ''}
      </div>
    </div>
  `;
}

function renderCurrentTab() {
  if (state.tab === 'home') return renderHomeTab();
  if (state.tab === 'drive') return renderDriveTab();
  if (state.tab === 'public') return renderPublicTab();
  if (state.tab === 'alerts') return renderAlertsTab();
  return renderAccountTab();
}

function renderHomeTab() {
  const s = state.stats;
  return `
    <div class="stats-grid">
      <div class="stat-tile">
        <div class="stat-val">${s ? s.total_files : '—'}</div>
        <div class="stat-lbl">Accessible Files</div>
      </div>
      <div class="stat-tile">
        <div class="stat-val">${s ? s.total_folders : '—'}</div>
        <div class="stat-lbl">Folders</div>
      </div>
    </div>

    ${s?.storage ? `
      <div class="card">
        <div style="display:flex;justify-content:space-between;font-size:12px;font-weight:600;">
          <span>Private Cloud Storage</span>
          <span>${esc(s.storage.used_formatted)} / ${esc(s.storage.quota_formatted)}</span>
        </div>
        <div class="progress-track">
          <div class="progress-fill" style="width:${Math.min(100, s.storage.used_percentage)}%;"></div>
        </div>
      </div>
    ` : ''}

    <div class="quick-actions">
      <button class="qa-btn" data-qa="camera"><span class="qa-icon">📷</span><span>Camera</span></button>
      <button class="qa-btn" data-qa="gallery"><span class="qa-icon">🖼️</span><span>Gallery</span></button>
      <button class="qa-btn" data-qa="document"><span class="qa-icon">📄</span><span>Upload</span></button>
      <button class="qa-btn" data-qa="public"><span class="qa-icon">🔗</span><span>Shared</span></button>
    </div>

    <div class="section-title">Recent Files</div>
    ${state.recentFiles.length ? state.recentFiles.map(renderFileRow).join('') : '<div class="empty-state">No files uploaded yet.</div>'}
  `;
}

function renderDriveTab() {
  return `
    <div class="search-bar">
      <input type="search" id="driveSearchInput" placeholder="Search files & folders..." value="${esc(state.search)}" />
      <button class="btn btn-primary btn-sm" id="btnDriveSearch">Search</button>
    </div>

    <div class="chips">
      ${[
        ['', 'All'],
        ['documents', 'Documents'],
        ['images', 'Images'],
        ['media', 'Video/Audio'],
        ['archives', 'ZIP'],
      ].map(([val, lbl]) => `<button class="chip ${state.fileType === val ? 'active' : ''}" data-type="${val}">${lbl}</button>`).join('')}
    </div>

    <div class="breadcrumbs">
      <button class="crumb-link" data-folder="">Company Drive</button>
      ${state.breadcrumbs.map((b) => `<span>›</span><button class="crumb-link" data-folder="${esc(b.uuid)}">${esc(b.name)}</button>`).join('')}
    </div>

    ${state.driveLoading ? '<div class="empty-state">Loading files...</div>' : `
      ${state.folders.length ? `
        <div class="section-title">Folders (${state.folders.length})</div>
        ${state.folders.map((f) => `
          <div class="list-row">
            <div class="item-icon" style="background:${esc(f.color)}22;color:${esc(f.color)};">📁</div>
            <div class="item-info" data-open-folder="${esc(f.uuid)}">
              <div class="item-name">${esc(f.name)}</div>
              <div class="item-meta">
                <span>${f.children_count || 0} folders &bull; ${f.files_count || 0} files</span>
                ${f.assigned_user ? `<span class="badge badge-blue">${esc(f.assigned_user)}</span>` : ''}
              </div>
            </div>
            <button class="icon-btn icon-btn-light" data-open-folder="${esc(f.uuid)}">›</button>
          </div>
        `).join('')}
      ` : ''}

      <div class="section-title">Files (${state.files.length})</div>
      ${state.files.length ? state.files.map(renderFileRow).join('') : '<div class="empty-state">No files in this folder.</div>'}
    `}
  `;
}

function renderFileRow(f) {
  const m = fileBadgeMeta(f);
  return `
    <div class="list-row">
      <div class="item-icon ${m.cls}">${m.icon}</div>
      <div class="item-info" data-preview-file="${f.id}">
        <div class="item-name">${esc(f.name)}</div>
        <div class="item-meta">
          <span>${esc(f.formatted_size)}</span>
          <span>&bull;</span>
          <span>${esc(f.created_at || '')}</span>
          ${f.is_public_shared ? `<span class="badge badge-green">🌐 Public${f.has_share_password ? ' 🔒' : ''}</span>` : ''}
        </div>
      </div>
      <button class="icon-btn icon-btn-light" data-file-menu="${f.id}" title="Options">⋮</button>
    </div>
  `;
}

function renderPublicTab() {
  const pf = state.publicFile;
  return `
    <div class="card field-light">
      <div class="field" style="margin-bottom:10px;">
        <label>Open a Public Share Link or Token</label>
        <div style="display:flex;gap:8px;">
          <input type="text" id="publicTokenInput" placeholder="https://.../s/token or token" value="${esc(state.publicTokenInput)}" />
          <button class="btn btn-primary btn-sm" id="btnLoadPublic">Open</button>
        </div>
      </div>
      ${state.publicError ? `<div class="alert-box alert-error" style="color:#991b1b;background:#fee2e2;border-color:#fca5a5;">${esc(state.publicError)}</div>` : ''}
    </div>

    ${state.publicLoading ? '<div class="empty-state">Loading shared file...</div>' : ''}

    ${pf && pf.password_required ? `
      <div class="card field-light" style="text-align:center;">
        <div style="font-size:36px;margin-bottom:8px;">🔒</div>
        <h3 style="margin:0 0 6px;">Passcode Required</h3>
        <p style="font-size:12px;color:#64748b;margin:0 0 14px;">${esc(pf.file_name)} &bull; ${esc(pf.formatted_size)}</p>
        <div class="field">
          <input type="password" id="publicPassInput" placeholder="Enter share passcode" />
        </div>
        <button class="btn btn-primary btn-block" id="btnUnlockPublic">Unlock File</button>
      </div>
    ` : ''}

    ${pf && !pf.password_required ? `
      <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:10px;">
          <div style="min-width:0;">
            <div class="item-name">${esc(pf.file_name)}</div>
            <div class="item-meta">
              <span>${esc(pf.extension)} &bull; ${esc(pf.formatted_size)}</span>
              ${pf.expires_at_human ? `<span class="badge badge-amber">Expires ${esc(pf.expires_at_human)}</span>` : ''}
            </div>
          </div>
          ${pf.allow_download && pf.download_url ? `
            <button class="btn btn-primary btn-sm" id="btnDownloadPublic">Download</button>
          ` : `<span class="badge badge-slate">View Only</span>`}
        </div>
        <div style="background:#0f172a;border-radius:12px;overflow:hidden;min-height:260px;display:flex;align-items:center;justify-content:center;">
          ${renderMediaViewer(pf.preview_type, pf.stream_url, pf.file_name, pf.allow_download)}
        </div>
      </div>
    ` : ''}
  `;
}

function renderMediaViewer(type, url, name, allowDownload = true) {
  if (!url) return `<div style="color:#94a3b8;padding:30px;text-align:center;">Preview unavailable.</div>`;
  if (type === 'image') {
    return `<img src="${esc(url)}" alt="${esc(name)}" style="max-width:100%;max-height:70vh;object-fit:contain;" />`;
  }
  if (type === 'video') {
    return `<video src="${esc(url)}" controls playsinline ${allowDownload ? '' : 'controlsList="nodownload"'} style="width:100%;max-height:70vh;"></video>`;
  }
  if (type === 'audio') {
    return `<audio src="${esc(url)}" controls ${allowDownload ? '' : 'controlsList="nodownload"'} style="width:92%;margin:30px 0;"></audio>`;
  }
  if (type === 'pdf') {
    return `<iframe src="${esc(url)}" title="${esc(name)}" style="width:100%;height:65vh;border:0;background:#fff;"></iframe>`;
  }
  if (type === 'empty') {
    return `<div style="color:#fbbf24;padding:30px;text-align:center;">Empty file (0 Bytes)</div>`;
  }
  return `<div style="color:#cbd5e1;padding:30px;text-align:center;">Tap Open or Download to view <strong>${esc(name)}</strong></div>`;
}

function renderAlertsTab() {
  return `
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
      <div class="section-title" style="margin:0;">Notifications</div>
      ${state.notifications.some((n) => !n.is_read) ? `<button class="btn btn-outline btn-sm" id="btnMarkRead">Mark all read</button>` : ''}
    </div>
    ${state.notifications.length ? state.notifications.map((n) => `
      <div class="card" style="${n.is_read ? '' : 'border-left:4px solid #2563eb;'}">
        <div style="display:flex;justify-content:space-between;font-size:13px;font-weight:700;">
          <span>${esc(n.title)}</span>
          <span style="font-size:11px;color:#64748b;font-weight:400;">${esc(n.created_at || '')}</span>
        </div>
        <div style="font-size:12px;color:#475569;margin-top:4px;">${esc(n.body)}</div>
      </div>
    `).join('') : '<div class="empty-state">You are all caught up.</div>'}

    ${state.user.is_super_admin ? `
      <div class="section-title" style="margin-top:18px;">Admin: Users (${state.adminUsers.length})</div>
      ${state.adminUsers.map((u) => `
        <div class="list-row">
          <div class="item-icon">${esc(u.name.charAt(0).toUpperCase())}</div>
          <div class="item-info">
            <div class="item-name">${esc(u.name)}</div>
            <div class="item-meta">${esc(u.email)} &bull; ${esc(u.roles.join(', '))}</div>
          </div>
          <span class="badge ${u.status === 'active' ? 'badge-green' : 'badge-red'}">${esc(u.status)}</span>
        </div>
      `).join('')}

      <div class="section-title" style="margin-top:18px;">Admin: Recent Audit Logs</div>
      ${state.adminLogs.slice(0, 15).map((l) => `
        <div class="card" style="padding:10px 12px;margin-bottom:8px;">
          <div style="font-size:12px;font-weight:700;">${esc(l.action)}</div>
          <div style="font-size:11px;color:#64748b;">${esc(l.user_name)} &bull; ${esc(l.created_at)} &bull; ${esc(l.ip_address)}</div>
        </div>
      `).join('')}
    ` : ''}
  `;
}

function renderAccountTab() {
  const u = state.user;
  return `
    <div class="card" style="display:flex;align-items:center;gap:14px;">
      <div style="width:52px;height:52px;border-radius:50%;background:#2563eb;color:#fff;display:flex;align-items:center;justify-content:center;font-size:22px;font-weight:700;">
        ${esc(u.initials)}
      </div>
      <div style="min-width:0;">
        <div style="font-size:16px;font-weight:700;">${esc(u.name)}</div>
        <div style="font-size:12px;color:#64748b;">${esc(u.email)}</div>
        <div style="margin-top:4px;"><span class="badge badge-blue">${esc(u.roles.join(', ') || 'Employee')}</span></div>
      </div>
    </div>

    <div class="card">
      <div class="switch-row">
        <div>
          <div style="font-size:14px;font-weight:600;">${esc(state.biometricInfo.label)}</div>
          <div style="font-size:11px;color:#64748b;">${state.biometricInfo.available ? 'Hardware biometric unlock available' : 'Available on physical iOS/Android devices'}</div>
        </div>
        ${state.biometricEnabled ? `<button class="btn btn-outline btn-sm" id="btnDisableBio">Disable</button>` : `<span class="badge badge-slate">Off</span>`}
      </div>
      <div class="switch-row">
        <div>
          <div style="font-size:14px;font-weight:600;">Push Notifications</div>
          <div style="font-size:11px;color:#64748b;">Status: ${esc(state.pushStatus === 'not_configured' ? 'Setup required (FCM key)' : state.pushStatus)}</div>
        </div>
        <span class="badge ${state.pushStatus === 'granted' ? 'badge-green' : 'badge-slate'}">${state.pushToken ? 'Registered' : 'Native Only'}</span>
      </div>
      <div class="switch-row">
        <div>
          <div style="font-size:14px;font-weight:600;">Backend Server</div>
          <div style="font-size:11px;color:#64748b;">${esc(getApiBaseUrl())}</div>
        </div>
        <span class="badge badge-green">HTTPS</span>
      </div>
      <div class="switch-row">
        <div>
          <div style="font-size:14px;font-weight:600;">Platform</div>
          <div style="font-size:11px;color:#64748b;">${esc(getPlatform())} &bull; com.arklehomes.drive</div>
        </div>
        <span class="badge badge-blue">v1.0.1</span>
      </div>
    </div>

    <button class="btn btn-danger btn-block" id="btnLogout" style="margin-bottom:10px;">Sign Out</button>
    <button class="btn btn-outline btn-block" id="btnLogoutAll">Revoke All Mobile Sessions</button>
  `;
}

function renderSheet() {
  if (!state.sheet) return '';
  const { type, data } = state.sheet;

  if (type === 'upload') {
    return `
      <div class="sheet-backdrop" data-close-sheet="1">
        <div class="sheet" onclick="event.stopPropagation()">
          <div class="sheet-header">
            <h3 class="sheet-title">Add to Drive</h3>
            <button class="icon-btn icon-btn-light" data-close-sheet="1">✕</button>
          </div>
          <button class="action-row" data-pick="camera">📷 <span>Take Photo with Camera</span></button>
          <button class="action-row" data-pick="gallery">🖼️ <span>Choose from Photo Gallery</span></button>
          <button class="action-row" data-pick="document">📄 <span>Pick Document / File</span></button>
          <button class="action-row" id="btnOpenNewFolder">📁 <span>Create New Folder</span></button>
        </div>
      </div>
    `;
  }

  if (type === 'newFolder') {
    return `
      <div class="sheet-backdrop center" data-close-sheet="1">
        <div class="sheet" style="border-radius:18px;" onclick="event.stopPropagation()">
          <div class="sheet-header">
            <h3 class="sheet-title">New Folder</h3>
            <button class="icon-btn icon-btn-light" data-close-sheet="1">✕</button>
          </div>
          <div class="field field-light">
            <label>Folder Name</label>
            <input type="text" id="newFolderName" placeholder="e.g. Site Photos" />
          </div>
          <button class="btn btn-primary btn-block" id="btnCreateFolderSubmit">Create Folder</button>
        </div>
      </div>
    `;
  }

  if (type === 'fileActions') {
    const f = data;
    return `
      <div class="sheet-backdrop" data-close-sheet="1">
        <div class="sheet" onclick="event.stopPropagation()">
          <div class="sheet-header">
            <h3 class="sheet-title" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(f.name)}</h3>
            <button class="icon-btn icon-btn-light" data-close-sheet="1">✕</button>
          </div>
          <button class="action-row" data-act="preview">👁️ <span>Preview File</span></button>
          ${f.can_download ? `<button class="action-row" data-act="download">⬇️ <span>Download to Device</span></button>` : ''}
          ${f.can_share ? `<button class="action-row" data-act="share">🔗 <span>Share & Public Link Settings</span></button>` : ''}
          ${f.is_public_shared && f.public_share_url ? `<button class="action-row" data-act="nativeShare">📤 <span>Share Link via OS Sheet</span></button>` : ''}
          ${f.can_edit ? `<button class="action-row" data-act="rename">✏️ <span>Rename</span></button>` : ''}
          ${f.can_delete ? `<button class="action-row danger" data-act="delete">🗑️ <span>Move to Recycle Bin</span></button>` : ''}
        </div>
      </div>
    `;
  }

  if (type === 'rename') {
    return `
      <div class="sheet-backdrop center" data-close-sheet="1">
        <div class="sheet" style="border-radius:18px;" onclick="event.stopPropagation()">
          <div class="sheet-header">
            <h3 class="sheet-title">Rename File</h3>
            <button class="icon-btn icon-btn-light" data-close-sheet="1">✕</button>
          </div>
          <div class="field field-light">
            <label>New Name</label>
            <input type="text" id="renameFileInput" value="${esc(data.name)}" />
          </div>
          <button class="btn btn-primary btn-block" id="btnRenameSubmit">Save Name</button>
        </div>
      </div>
    `;
  }

  if (type === 'preview') {
    const f = data;
    const ext = (f.extension || '').toLowerCase();
    const previewType = ext === 'pdf' ? 'pdf'
      : ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'bmp'].includes(ext) ? 'image'
      : ['mp4', 'webm', 'mov'].includes(ext) ? 'video'
      : ['mp3', 'wav', 'm4a', 'ogg'].includes(ext) ? 'audio'
      : f.size_bytes === 0 ? 'empty' : 'unsupported';

    return `
      <div class="sheet-backdrop">
        <div class="sheet full">
          <div class="topbar">
            <button class="icon-btn" data-close-sheet="1">✕</button>
            <div style="flex:1;min-width:0;">
              <div class="topbar-title">${esc(f.name)}</div>
              <div class="topbar-sub">${esc(f.formatted_size)}</div>
            </div>
            ${f.can_download ? `<button class="icon-btn" id="btnPreviewDownload" title="Download">⬇</button>` : ''}
            <button class="icon-btn" id="btnPreviewExternal" title="Open">↗</button>
          </div>
          <div class="preview-content">
            ${renderMediaViewer(previewType, f.preview_url, f.name, f.can_download)}
          </div>
        </div>
      </div>
    `;
  }

  if (type === 'share') {
    const { file, link } = data;
    const isPublic = link.access_type === 'public' && link.is_enabled;
    return `
      <div class="sheet-backdrop" data-close-sheet="1">
        <div class="sheet field-light" onclick="event.stopPropagation()">
          <div class="sheet-header">
            <h3 class="sheet-title">Share: ${esc(file.name)}</h3>
            <button class="icon-btn icon-btn-light" data-close-sheet="1">✕</button>
          </div>

          <div class="field">
            <label>Access Setting</label>
            <select id="mShareAccess">
              <option value="restricted" ${!isPublic ? 'selected' : ''}>Restricted — Authorized users only</option>
              <option value="public" ${isPublic ? 'selected' : ''}>Anyone with the link — Preview without login</option>
            </select>
          </div>

          ${link.public_url && isPublic ? `
            <div class="field">
              <label>Public Share URL</label>
              <input type="text" readonly value="${esc(link.public_url)}" />
              <div style="display:flex;gap:8px;margin-top:8px;">
                <button class="btn btn-primary btn-sm" style="flex:1;" id="btnNativeShareLink">Share Link</button>
                <button class="btn btn-outline btn-sm" id="btnRegenShare">Regenerate</button>
              </div>
            </div>
          ` : ''}

          <div class="switch-row">
            <span style="font-size:13px;font-weight:600;">Allow Download</span>
            <input type="checkbox" id="mShareDownload" ${link.allow_download !== false ? 'checked' : ''} />
          </div>

          <div class="field" style="margin-top:10px;">
            <label>Expiry Date (Optional)</label>
            <input type="datetime-local" id="mShareExpiry" value="${esc(link.expires_at_input || '')}" />
          </div>

          <div class="field">
            <label>Password Protection (Optional ${link.has_password ? '— currently set' : ''})</label>
            <input type="password" id="mSharePassword" placeholder="Min 4 chars (leave blank to keep)" />
            ${link.has_password ? `
              <label style="display:flex;align-items:center;gap:6px;margin-top:6px;color:#dc2626;">
                <input type="checkbox" id="mShareRemovePw" /> Remove existing password
              </label>
            ` : ''}
          </div>

          <div style="display:flex;gap:8px;">
            <button class="btn btn-success" style="flex:1;" id="btnSaveShare">Save Settings</button>
            ${isPublic ? `<button class="btn btn-danger btn-sm" id="btnDisableShare">Disable</button>` : ''}
          </div>
        </div>
      </div>
    `;
  }

  return '';
}

function renderTransferBanner() {
  if (!state.transfer) return '';
  return `
    <div class="transfer-banner">
      <div style="display:flex;justify-content:space-between;font-weight:600;">
        <span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:78%;">${esc(state.transfer.label)}</span>
        <span>${state.transfer.percent}%</span>
      </div>
      <div class="progress-track" style="background:rgba(255,255,255,0.2);">
        <div class="progress-fill" style="width:${state.transfer.percent}%;background:#38bdf8;"></div>
      </div>
    </div>
  `;
}

function renderToast() {
  if (!state.toast) return '';
  return `<div class="toast">${esc(state.toast)}</div>`;
}

/* ==================== EVENT BINDING ==================== */
function bindLoginEvents() {
  document.getElementById('loginForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const email = document.getElementById('loginEmail').value.trim();
    const password = document.getElementById('loginPassword').value;
    const rememberBio = document.getElementById('enableBiometricChk')?.checked || false;
    await performLogin(email, password, rememberBio);
  });
  document.getElementById('btnBiometricLogin')?.addEventListener('click', handleBiometricLogin);
  document.getElementById('btnOpenPublicFromLogin')?.addEventListener('click', () => {
    state.publicOverlayMode = true;
    render();
  });
  document.getElementById('btnToggleServerCfg')?.addEventListener('click', () => {
    state.showServerConfig = !state.showServerConfig;
    render();
  });
  document.getElementById('btnSaveServerUrl')?.addEventListener('click', async () => {
    const val = document.getElementById('serverUrlInput').value.trim();
    if (!/^https:\/\//i.test(val)) {
      showToast('Please enter a valid HTTPS URL');
      return;
    }
    await setApiBaseUrl(val);
    state.showServerConfig = false;
    showToast('Server URL updated');
    render();
  });
}

function bindPublicEvents() {
  document.getElementById('btnLoadPublic')?.addEventListener('click', () => {
    state.publicUnlockProof = '';
    loadPublicShare(document.getElementById('publicTokenInput').value);
  });
  document.getElementById('btnUnlockPublic')?.addEventListener('click', () => {
    unlockPublicShare(document.getElementById('publicPassInput').value);
  });
  document.getElementById('btnDownloadPublic')?.addEventListener('click', () => {
    if (state.publicFile?.download_url) {
      downloadFileNative(state.publicFile.download_url, state.publicFile.file_name, false);
    }
  });
}

function bindAppEvents() {
  document.querySelectorAll('[data-nav]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      state.tab = btn.dataset.nav;
      await hapticTap();
      if (state.tab === 'home') loadDashboard();
      if (state.tab === 'drive') loadDrive(state.currentFolderUuid);
      if (state.tab === 'alerts') loadNotifications();
      render();
    });
  });

  document.getElementById('btnRefresh')?.addEventListener('click', refreshCurrentTab);
  document.getElementById('fabUpload')?.addEventListener('click', () => {
    state.sheet = { type: 'upload' };
    render();
  });

  // Pull-to-refresh touch handler
  const area = document.getElementById('scrollArea');
  if (area) {
    let startY = 0;
    area.addEventListener('touchstart', (e) => { startY = window.scrollY === 0 ? e.touches[0].clientY : 0; }, { passive: true });
    area.addEventListener('touchend', (e) => {
      if (startY > 0 && e.changedTouches[0].clientY - startY > 95) {
        refreshCurrentTab();
      }
      startY = 0;
    }, { passive: true });
  }

  document.querySelectorAll('[data-qa]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const qa = btn.dataset.qa;
      if (qa === 'public') { state.tab = 'public'; render(); }
      else handleNativePick(qa);
    });
  });

  document.getElementById('btnDriveSearch')?.addEventListener('click', () => {
    state.search = document.getElementById('driveSearchInput').value;
    loadDrive(state.currentFolderUuid);
  });

  document.querySelectorAll('[data-type]').forEach((chip) => {
    chip.addEventListener('click', () => {
      state.fileType = chip.dataset.type;
      loadDrive(state.currentFolderUuid);
    });
  });

  document.querySelectorAll('[data-folder], [data-open-folder]').forEach((el) => {
    el.addEventListener('click', () => {
      const uuid = el.dataset.folder ?? el.dataset.openFolder;
      state.search = '';
      loadDrive(uuid || null);
    });
  });

  const allFilesMap = new Map([...state.recentFiles, ...state.files].map((f) => [String(f.id), f]));

  document.querySelectorAll('[data-preview-file]').forEach((el) => {
    el.addEventListener('click', () => openFilePreview(el.dataset.previewFile));
  });

  document.querySelectorAll('[data-file-menu]').forEach((el) => {
    el.addEventListener('click', () => {
      const file = allFilesMap.get(el.dataset.fileMenu);
      if (file) { state.sheet = { type: 'fileActions', data: file }; render(); }
    });
  });

  document.getElementById('btnMarkRead')?.addEventListener('click', async () => {
    await apiRequest('/notifications/read', { method: 'POST' });
    loadNotifications();
  });

  document.getElementById('btnDisableBio')?.addEventListener('click', async () => {
    await clearBiometricCredentials();
    state.biometricEnabled = false;
    showToast('Biometric sign-in disabled');
    render();
  });

  document.getElementById('btnLogout')?.addEventListener('click', () => handleLogout(false));
  document.getElementById('btnLogoutAll')?.addEventListener('click', () => handleLogout(true));

  document.getElementById('fallbackFileInput')?.addEventListener('change', (e) => {
    uploadFilesList(e.target.files);
    e.target.value = '';
  });

  bindPublicEvents();

  // Sheet close & action events
  document.querySelectorAll('[data-close-sheet]').forEach((el) => {
    el.addEventListener('click', () => { state.sheet = null; render(); });
  });

  document.querySelectorAll('[data-pick]').forEach((el) => {
    el.addEventListener('click', () => handleNativePick(el.dataset.pick));
  });

  document.getElementById('btnOpenNewFolder')?.addEventListener('click', () => {
    state.sheet = { type: 'newFolder' };
    render();
  });

  document.getElementById('btnCreateFolderSubmit')?.addEventListener('click', async () => {
    const name = document.getElementById('newFolderName').value.trim();
    if (!name) return;
    try {
      await apiRequest('/folders', {
        method: 'POST',
        body: { name, parent_uuid: state.currentFolderUuid },
      });
      state.sheet = null;
      showToast('Folder created');
      loadDrive(state.currentFolderUuid);
    } catch (err) {
      showToast(err.message);
    }
  });

  if (state.sheet?.type === 'fileActions') {
    const f = state.sheet.data;
    document.querySelectorAll('[data-act]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        const act = btn.dataset.act;
        if (act === 'preview') await openFilePreview(f.id);
        else if (act === 'download') {
          const detail = await apiRequest(`/files/${f.id}`);
          state.sheet = null;
          await downloadFileNative(detail.file.download_url, f.name, true);
        } else if (act === 'share') await openShareSheet(f);
        else if (act === 'nativeShare') await nativeShare({ title: f.name, url: f.public_share_url });
        else if (act === 'rename') { state.sheet = { type: 'rename', data: f }; render(); }
        else if (act === 'delete') {
          if (confirm(`Move "${f.name}" to Recycle Bin?`)) {
            await apiRequest(`/files/${f.id}`, { method: 'DELETE' });
            state.sheet = null;
            showToast('Moved to Recycle Bin');
            loadDrive(state.currentFolderUuid);
          }
        }
      });
    });
  }

  if (state.sheet?.type === 'rename') {
    const f = state.sheet.data;
    document.getElementById('btnRenameSubmit')?.addEventListener('click', async () => {
      const name = document.getElementById('renameFileInput').value.trim();
      if (!name) return;
      try {
        await apiRequest(`/files/${f.id}`, { method: 'PUT', body: { name } });
        state.sheet = null;
        showToast('File renamed');
        loadDrive(state.currentFolderUuid);
      } catch (err) {
        showToast(err.message);
      }
    });
  }

  if (state.sheet?.type === 'preview') {
    const f = state.sheet.data;
    document.getElementById('btnPreviewDownload')?.addEventListener('click', () => downloadFileNative(f.download_url, f.name, true));
    document.getElementById('btnPreviewExternal')?.addEventListener('click', () => openExternalUrl(f.preview_url));
  }

  if (state.sheet?.type === 'share') {
    const { file, link } = state.sheet.data;
    document.getElementById('btnSaveShare')?.addEventListener('click', () => {
      saveShareSettings(file.id, {
        access_type: document.getElementById('mShareAccess').value,
        allow_download: document.getElementById('mShareDownload').checked,
        expires_at: document.getElementById('mShareExpiry').value || null,
        password: document.getElementById('mSharePassword').value || null,
        remove_password: document.getElementById('mShareRemovePw')?.checked || false,
      });
    });
    document.getElementById('btnDisableShare')?.addEventListener('click', async () => {
      await apiRequest(`/files/${file.id}/share-link/disable`, { method: 'POST' });
      showToast('Public sharing disabled');
      state.sheet = null;
      loadDrive(state.currentFolderUuid);
    });
    document.getElementById('btnRegenShare')?.addEventListener('click', async () => {
      const res = await apiRequest(`/files/${file.id}/share-link/regenerate`, { method: 'POST' });
      state.sheet.data.link = res.share_link;
      showToast('New share link generated');
      render();
    });
    document.getElementById('btnNativeShareLink')?.addEventListener('click', () => {
      nativeShare({ title: file.name, url: link.public_url });
    });
  }
}

bootstrap();
