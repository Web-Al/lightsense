import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

const runtimeConfig = typeof window !== 'undefined' ? (window.__REVERB_CONFIG__ || {}) : {};
const isHttps = typeof window !== 'undefined' && window.location.protocol === 'https:';
const rawHost = runtimeConfig.host || import.meta.env.VITE_REVERB_HOST || '';
const isLocalHost = !rawHost
    || rawHost === 'localhost'
    || rawHost === '127.0.0.1'
    || rawHost === '0.0.0.0'
    || rawHost.startsWith('192.168.')
    || rawHost.startsWith('10.');
const wsHost = isHttps && isLocalHost
    ? window.location.hostname
    : (rawHost || 'localhost');

const wsPort = isHttps ? 443 : Number(runtimeConfig.port || import.meta.env.VITE_REVERB_PORT || 8080);
const forceTLS = isHttps || (runtimeConfig.scheme || import.meta.env.VITE_REVERB_SCHEME || 'https') === 'https';
const reverbKey = runtimeConfig.key || import.meta.env.VITE_REVERB_APP_KEY || '';

if (reverbKey) {
    window.Echo = new Echo({
        broadcaster: 'reverb',
        key: reverbKey,
        wsHost,
        wsPort,
        wssPort: wsPort,
        forceTLS,
        enabledTransports: ['ws', 'wss'],
    });
} else {
    console.warn('[LightSenseEcho] Missing REVERB_APP_KEY / VITE_REVERB_APP_KEY; Echo disabled.');
    window.Echo = null;
}
