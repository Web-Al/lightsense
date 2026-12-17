import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

const isHttps = typeof window !== 'undefined' && window.location.protocol === 'https:';
const envHost = import.meta.env.VITE_REVERB_HOST;
const wsHost = isHttps && (!envHost || envHost === 'localhost' || envHost === '127.0.0.1')
    ? window.location.hostname
    : (envHost || 'localhost');

const wsPort = isHttps ? 443 : Number(import.meta.env.VITE_REVERB_PORT ?? 8080);
const forceTLS = isHttps || (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https';

window.Echo = new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost,
    wsPort,
    wssPort: wsPort,
    forceTLS,
    enabledTransports: ['ws', 'wss'],
});
