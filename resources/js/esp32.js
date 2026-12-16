/**
 * ESP32 LightSense Master Real-Time Client
 *
 * Primary transport: Laravel Echo + Reverb WebSockets on public channel `lightsense`
 *   - Incoming telemetry: .listenForWhisper('telemetry', payload) / .listen('.client-telemetry', payload)
 *   - Outgoing control:   .whisper('control', payload)
 *
 * Optional local LAN fallback (only when on http:// with window.LIGHTSENSE_ESP32_URL configured):
 *   GET  /api/status   — Live telemetry (polled every 1000ms)
 *   POST /api/control  — Control payloads (JSON)
 *   GET  /api/logs     — Historical daily energy array
 */

const POLL_INTERVAL_MS = 1000;
const REQUEST_TIMEOUT_MS = 2500;
const TELEMETRY_STALE_MS = 8000;
const CHANNEL_NAME = 'lightsense';
const WAITING_MSG = "Waiting for ESP32 WebSocket telemetry on channel 'lightsense'…";

const MODE_LABELS = {
    0: 'Manual',
    1: 'Auto',
    2: 'Hybrid Schedule',
};

function canUseLanFallback() {
    return window.location.protocol === 'http:' && Boolean(window.LIGHTSENSE_ESP32_URL);
}

function hasEcho() {
    return Boolean(window.Echo && typeof window.Echo.channel === 'function');
}

function isEchoConnected() {
    if (!hasEcho()) return false;
    const state = window.Echo.connector?.pusher?.connection?.state;
    return state === 'connected';
}

function getBaseUrl() {
    if (canUseLanFallback()) {
        return String(window.LIGHTSENSE_ESP32_URL).replace(/\/+$/, '');
    }
    return window.location.origin;
}

async function fetchWithTimeout(url, options = {}, timeoutMs = REQUEST_TIMEOUT_MS) {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), timeoutMs);
    try {
        return await fetch(url, {
            ...options,
            mode: 'cors',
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

function updateBannerUI(connectedState, lastError) {
    const banner = document.getElementById('esp32-disconnected-banner');
    if (banner) {
        banner.classList.toggle('hidden', connectedState);
        const detail = banner.querySelector('[data-esp32-error]');
        if (detail && lastError) {
            detail.textContent = lastError;
        }
    }

    const badge = document.getElementById('esp32-status-pill');
    if (badge) {
        const dot = badge.querySelector('[data-esp32-dot]');
        const label = badge.querySelector('[data-esp32-label]');
        if (connectedState) {
            badge.className = 'metric inline-flex items-center gap-1.5 rounded-md border border-brand/30 bg-brand/15 px-2.5 py-1 text-[10px] font-bold text-brand';
            if (dot) dot.className = 'size-1.5 rounded-full bg-brand pulse-live';
            if (label) label.textContent = 'ESP32 Connected';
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
let connected = null; // null = unknown until first telemetry/attempt
let pollTimer = null;
let stalenessTimer = null;
let isPolling = false;
let pollInFlight = false;
let statusSeq = 0;
let echoChannel = null;
let echoStateBound = false;

function markConnected(status) {
    lastStatus = status;
    const changed = connected !== true;
    connected = true;
    updateBannerUI(true, '');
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

function resetStalenessWatchdog() {
    if (stalenessTimer) {
        clearTimeout(stalenessTimer);
    }
    stalenessTimer = setTimeout(() => {
        if (!isPolling) return;
        markDisconnected(WAITING_MSG);
    }, TELEMETRY_STALE_MS);
}

function clearStalenessWatchdog() {
    if (stalenessTimer) {
        clearTimeout(stalenessTimer);
        stalenessTimer = null;
    }
}

function handleTelemetryPayload(payload) {
    let raw = payload;
    if (typeof raw === 'string') {
        try {
            raw = JSON.parse(raw);
        } catch (_) {
            return;
        }
    }
    const status = normalizeStatus(raw);
    if (!status) return;

    resetStalenessWatchdog();
    markConnected(status);
}

function ensureEchoSubscription() {
    if (!hasEcho()) return null;

    if (!echoChannel) {
        echoChannel = window.Echo.channel(CHANNEL_NAME);
        echoChannel
            .listenForWhisper('telemetry', handleTelemetryPayload)
            .listen('.client-telemetry', handleTelemetryPayload);
    }

    const pusherConn = window.Echo.connector?.pusher?.connection;
    if (pusherConn && !echoStateBound) {
        echoStateBound = true;
        pusherConn.bind('state_change', ({ current }) => {
            if (!isPolling) return;
            if (current === 'connected') {
                resetStalenessWatchdog();
            } else if (current === 'disconnected' || current === 'unavailable' || current === 'failed') {
                clearStalenessWatchdog();
                markDisconnected(`Reverb WebSocket ${current} — reconnecting…`);
            }
        });
    }

    return echoChannel;
}

async function fetchStatusHttp() {
    const url = `${getBaseUrl()}/api/status`;
    const res = await fetchWithTimeout(url, {
        method: 'GET',
        headers: { Accept: 'application/json' },
    });
    if (!res.ok) {
        throw new Error(`HTTP ${res.status} from ${url}`);
    }
    const json = await res.json();
    return normalizeStatus(json);
}

async function refreshStatus() {
    if (hasEcho()) {
        ensureEchoSubscription();
        resetStalenessWatchdog();
        if (isEchoConnected() || !canUseLanFallback()) {
            return lastStatus;
        }
    }

    if (!canUseLanFallback()) {
        markDisconnected(
            hasEcho()
                ? WAITING_MSG
                : 'Laravel Echo (Reverb) is not configured — check VITE_REVERB_* settings.'
        );
        return null;
    }

    if (pollInFlight) return lastStatus;
    pollInFlight = true;
    const reqSeq = ++statusSeq;
    const statusUrl = `${getBaseUrl()}/api/status`;

    try {
        const status = await fetchStatusHttp();
        if (!status) throw new Error('Invalid status JSON payload');
        if (reqSeq !== statusSeq) return lastStatus;
        markConnected(status);
        return status;
    } catch (err) {
        if (reqSeq !== statusSeq) return null;
        const msg = err?.name === 'AbortError'
            ? `Timed out contacting ${statusUrl}`
            : `Unable to reach ${statusUrl}`;
        markDisconnected(msg, err);
        return null;
    } finally {
        if (reqSeq === statusSeq) {
            pollInFlight = false;
        }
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

    if (hasEcho() && isEchoConnected()) {
        const channel = ensureEchoSubscription();
        console.debug(`[LightSenseESP32] Echo whisper '${CHANNEL_NAME}' control`, cleanPayload);
        channel.whisper('control', cleanPayload);
        return { ok: true, transport: 'echo', payload: cleanPayload };
    }

    if (canUseLanFallback()) {
        const url = `${getBaseUrl()}/api/control`;
        console.debug('[LightSenseESP32] POST control (LAN fallback)', url, cleanPayload);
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

        let result = null;
        const text = await res.text();
        if (text) {
            try {
                result = JSON.parse(text);
            } catch (_) {
                result = { raw: text };
            }
        }

        pollInFlight = false;
        await refreshStatus();
        return result;
    }

    throw new Error(
        hasEcho()
            ? 'Reverb WebSocket is not connected yet — please wait and retry.'
            : 'Laravel Echo (Reverb) is not available.'
    );
}

async function fetchLogs() {
    if (!canUseLanFallback()) {
        return [];
    }
    const url = `${getBaseUrl()}/api/logs`;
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

function scheduleNextPoll() {
    if (!isPolling || hasEcho() || !canUseLanFallback()) return;
    pollTimer = setTimeout(async () => {
        await refreshStatus();
        scheduleNextPoll();
    }, POLL_INTERVAL_MS);
}

function startPolling() {
    if (isPolling) return;
    isPolling = true;

    if (hasEcho()) {
        ensureEchoSubscription();
        resetStalenessWatchdog();
        return;
    }

    if (canUseLanFallback()) {
        refreshStatus().then(scheduleNextPoll);
        return;
    }

    markDisconnected('Laravel Echo (Reverb) is not configured — check VITE_REVERB_* settings.');
}

function stopPolling() {
    isPolling = false;
    clearStalenessWatchdog();
    if (pollTimer) {
        clearTimeout(pollTimer);
        pollTimer = null;
    }
    if (echoChannel && hasEcho()) {
        window.Echo.leaveChannel(CHANNEL_NAME);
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
    startPolling,
    stopPolling,
    onStatus,
    onConnectionChange,
};

// Automatically begin real-time subscription (or LAN polling fallback) on pages with [data-esp32-poll]
document.addEventListener('DOMContentLoaded', () => {
    if (document.querySelector('[data-esp32-poll]')) {
        startPolling();
    }
});
