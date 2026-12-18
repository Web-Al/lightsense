/**
 * ESP32 LightSense Master API & WebSocket client
 *
 * Real-time transport:
 *   - Subscribes to Laravel Echo public channel `lightsense`
 *   - Listens for `TelemetryUpdated` (Laravel broadcast) and `client-telemetry` (direct ESP32 Pusher client event)
 *   - Sends control payloads via `whisper('control', payload)` + `POST /api/lightsense/control` (or `http://192.168.4.1/api/control` on local HTTP)
 */

const DEFAULT_BASE_URL = 'http://192.168.4.1';
const REQUEST_TIMEOUT_MS = 5000;
const STALE_TELEMETRY_MS = 15000;

const MODE_LABELS = {
    0: 'Manual',
    1: 'Auto',
    2: 'Hybrid Schedule',
};

function isHttpsRelay() {
    return !window.LIGHTSENSE_ESP32_URL && window.location.protocol === 'https:';
}

function getBaseUrl() {
    if (isHttpsRelay()) {
        return window.location.origin;
    }
    const raw = window.LIGHTSENSE_ESP32_URL || DEFAULT_BASE_URL;
    return String(raw).replace(/\/+$/, '');
}

function getStatusUrl() {
    return isHttpsRelay() || window.Echo
        ? `${window.location.origin}/api/lightsense/status`
        : `${getBaseUrl()}/api/status`;
}

function getControlUrl() {
    return isHttpsRelay() || window.Echo
        ? `${window.location.origin}/api/lightsense/control`
        : `${getBaseUrl()}/api/control`;
}

function getLogsUrl() {
    return isHttpsRelay() || window.Echo
        ? `${window.location.origin}/api/lightsense/logs`
        : `${getBaseUrl()}/api/logs`;
}

async function fetchWithTimeout(url, options = {}, timeoutMs = REQUEST_TIMEOUT_MS) {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), timeoutMs);
    try {
        const sameOrigin = url.startsWith(window.location.origin);
        return await fetch(url, {
            ...options,
            mode: sameOrigin ? 'same-origin' : 'cors',
            cache: 'no-store',
            signal: controller.signal,
        });
    } finally {
        clearTimeout(timer);
    }
}

function normalizeStatus(data) {
    if (!data || typeof data !== 'object') return null;
    const meter = data.meter && typeof data.meter === 'object' ? data.meter : {};
    const modeNum = Number.isFinite(Number(data.mode)) ? Number(data.mode) : 0;

    return {
        raw: data,
        mode: modeNum,
        modeName: data.modeName || MODE_LABELS[modeNum] || 'Unknown',
        emergency: Boolean(data.emergency),
        node2Online: Boolean(data.node2Online),
        rtcTime: data.rtcTime ?? '—',
        b1: clampPct(data.b1),
        b2: clampPct(data.b2),
        lux: toNum(data.lux, 0),
        motion: Boolean(data.motion),
        voltage: toNum(data.voltage, 0),
        current: toNum(data.current, 0), // mA
        power: toNum(data.power, 0),     // mW
        meter: {
            todayWh: toNum(meter.todayWh, 0),
            todayCostPhp: toNum(meter.todayCostPhp, 0),
            monthCostPhp: toNum(meter.monthCostPhp, 0),
            totalCostPhp: toNum(meter.totalCostPhp, 0),
            ratePhp: toNum(meter.ratePhp, 0),
        },
    };
}

function clampPct(value) {
    const n = Number(value);
    if (!Number.isFinite(n)) return 0;
    return Math.max(0, Math.min(100, Math.round(n)));
}

function toNum(value, fallback = 0) {
    const n = Number(value);
    return Number.isFinite(n) ? n : fallback;
}

function formatPhp(value) {
    return '₱' + toNum(value, 0).toLocaleString('en-PH', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
}

function updateBannerUI(isConnected, lastError) {
    const banner = document.getElementById('esp32-disconnected-banner');
    if (banner) {
        banner.classList.toggle('hidden', isConnected);
        const detail = banner.querySelector('[data-esp32-error]');
        if (detail && lastError) {
            detail.textContent = lastError;
        }
    }

    const badge = document.getElementById('esp32-status-pill');
    if (badge) {
        const dot = badge.querySelector('[data-esp32-dot]');
        const label = badge.querySelector('[data-esp32-label]');
        if (isConnected) {
            badge.className = 'metric inline-flex items-center gap-1.5 rounded-md border border-brand/30 bg-brand/15 px-2.5 py-1 text-[10px] font-bold text-brand';
            if (dot) dot.className = 'size-1.5 rounded-full bg-brand pulse-live';
            if (label) label.textContent = 'ESP32 Live (WS)';
        } else {
            badge.className = 'metric inline-flex items-center gap-1.5 rounded-md border border-ember/40 bg-ember/15 px-2.5 py-1 text-[10px] font-bold text-ember';
            if (dot) dot.className = 'size-1.5 rounded-full bg-ember';
            if (label) label.textContent = 'ESP32 Disconnected';
        }
    }
}

const statusListeners = new Set();
const connectionListeners = new Set();
let lastStatus = null;
let connected = null;
let echoChannel = null;
let staleTimer = null;
let statusSeq = 0;

function resetStaleWatchdog() {
    if (staleTimer) clearTimeout(staleTimer);
    staleTimer = setTimeout(() => {
        markDisconnected('Waiting for ESP32 telemetry over WebSocket…');
    }, STALE_TELEMETRY_MS);
}

function markConnected(status) {
    lastStatus = status;
    const changed = connected !== true;
    connected = true;
    updateBannerUI(true, '');
    resetStaleWatchdog();
    if (changed) {
        connectionListeners.forEach((fn) => fn(true, null));
    }
    statusListeners.forEach((fn) => fn(status));
}

function markDisconnected(message, err = null) {
    const changed = connected !== false;
    connected = false;
    updateBannerUI(false, message);
    if (changed) {
        connectionListeners.forEach((fn) => fn(false, err));
    }
}

function handleIncomingTelemetry(rawPayload) {
    let data = rawPayload;
    if (typeof data === 'string') {
        try {
            data = JSON.parse(data);
        } catch (_) {
            return null;
        }
    }
    const status = normalizeStatus(data);
    if (!status) return null;
    statusSeq++;
    markConnected(status);
    return status;
}

async function fetchStatus() {
    const url = getStatusUrl();
    const res = await fetchWithTimeout(url, {
        method: 'GET',
        headers: { Accept: 'application/json' },
    });
    if (!res.ok) {
        throw new Error(`HTTP ${res.status} from ${url}`);
    }
    const json = await res.json();
    if (json && json.connected === false) {
        throw new Error('Waiting for ESP32 telemetry over WebSocket…');
    }
    return normalizeStatus(json);
}

async function refreshStatus() {
    const reqSeq = ++statusSeq;
    const statusUrl = getStatusUrl();
    try {
        const status = await fetchStatus();
        if (!status) throw new Error('Invalid status JSON payload');
        if (reqSeq !== statusSeq) return lastStatus;
        markConnected(status);
        return status;
    } catch (err) {
        if (reqSeq !== statusSeq) return null;
        const msg = err?.name === 'AbortError'
            ? `Timed out contacting ${statusUrl}`
            : (err?.message || `Unable to reach ${statusUrl}`);
        markDisconnected(msg, err);
        return null;
    }
}

function sanitizeControlPayload(payload) {
    if (!payload || typeof payload !== 'object') return payload;
    const out = { ...payload };
    if ('b1' in out) out.b1 = clampPct(Number(out.b1));
    if ('b2' in out) out.b2 = clampPct(Number(out.b2));
    if ('mode' in out) out.mode = Math.trunc(Number(out.mode));
    if ('ratePhp' in out) out.ratePhp = Number(out.ratePhp);
    if ('emergency' in out) out.emergency = Boolean(out.emergency);
    if ('resetMeter' in out) out.resetMeter = Boolean(out.resetMeter);
    return out;
}

async function sendControl(payload) {
    const cleanPayload = sanitizeControlPayload(payload);
    const url = getControlUrl();
    console.debug('[LightSenseESP32] Control', url, cleanPayload);

    // Emit direct Reverb client-control whisper if subscribed
    if (echoChannel && typeof echoChannel.whisper === 'function') {
        try {
            echoChannel.whisper('control', cleanPayload);
        } catch (err) {
            console.debug('[LightSenseESP32] Whisper skipped:', err?.message);
        }
    }

    // Also POST to /api/lightsense/control (broadcasts ControlCommandIssued + queues HTTP fallback)
    const res = await fetchWithTimeout(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
        },
        body: JSON.stringify(cleanPayload),
    });
    if (!res.ok) {
        let detail = '';
        try {
            detail = await res.text();
        } catch (_) { /* ignore */ }
        throw new Error(`Control failed (${res.status})${detail ? ': ' + detail : ''}`);
    }

    const text = await res.text();
    if (!text) return null;
    try {
        return JSON.parse(text);
    } catch (_) {
        return { raw: text };
    }
}

async function fetchLogs() {
    const url = getLogsUrl();
    const res = await fetchWithTimeout(url, {
        method: 'GET',
        headers: { Accept: 'application/json' },
    }, 4000);
    if (!res.ok) {
        throw new Error(`HTTP ${res.status} from ${url}`);
    }
    const json = await res.json();
    if (!Array.isArray(json)) return [];
    return json.map((row) => ({
        date: String(row.date ?? ''),
        wh: toNum(row.wh, 0),
        kwh: toNum(row.kwh, 0),
        ratePhp: toNum(row.ratePhp, 0),
        costPhp: toNum(row.costPhp, 0),
    }));
}

function startWebSocketSubscription() {
    if (echoChannel) return;

    // Fetch initial snapshot once so cached state displays immediately on load
    refreshStatus();

    if (!window.Echo) {
        console.warn('[LightSenseESP32] window.Echo not available.');
        return;
    }

    echoChannel = window.Echo.channel('lightsense');

    // Laravel server broadcast: App\Events\TelemetryUpdated
    echoChannel.listen('TelemetryUpdated', (payload) => {
        handleIncomingTelemetry(payload);
    });

    // Direct ESP32 Pusher client event: client-telemetry
    echoChannel.listenForWhisper('telemetry', (payload) => {
        handleIncomingTelemetry(payload);
    });

    // Update badge if Reverb WebSocket connection drops
    const pusherConn = window.Echo.connector?.pusher?.connection;
    if (pusherConn) {
        pusherConn.bind('unavailable', () => {
            markDisconnected('Reverb WebSocket connection unavailable.');
        });
        pusherConn.bind('failed', () => {
            markDisconnected('Reverb WebSocket handshake failed.');
        });
        pusherConn.bind('error', (err) => {
            console.warn('[LightSenseESP32] WebSocket error:', err);
        });
    }
}

function stopWebSocketSubscription() {
    if (staleTimer) {
        clearTimeout(staleTimer);
        staleTimer = null;
    }
    if (window.Echo && echoChannel) {
        window.Echo.leave('lightsense');
        echoChannel = null;
    }
}

function onStatus(fn) {
    statusListeners.add(fn);
    if (lastStatus) fn(lastStatus);
    return () => statusListeners.delete(fn);
}

function onConnectionChange(fn) {
    connectionListeners.add(fn);
    if (connected !== null) fn(connected, null);
    return () => connectionListeners.delete(fn);
}

window.LightSenseESP32 = {
    getBaseUrl,
    getLastStatus: () => lastStatus,
    isConnected: () => connected === true,
    MODE_LABELS,
    formatPhp,
    refreshStatus,
    sendControl,
    fetchLogs,
    startPolling: startWebSocketSubscription,
    stopPolling: stopWebSocketSubscription,
    onStatus,
    onConnectionChange,
};

document.addEventListener('DOMContentLoaded', () => {
    if (document.querySelector('[data-esp32-poll]')) {
        startWebSocketSubscription();
    }
});
