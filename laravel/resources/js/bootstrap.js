import axios from 'axios';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

const env = import.meta.env;
if (env.VITE_PUSHER_APP_KEY) {
    window.Pusher = Pusher;
    window.Echo = new Echo({
        broadcaster: 'pusher',
        key: env.VITE_PUSHER_APP_KEY,
        cluster: env.VITE_PUSHER_APP_CLUSTER || 'eu',
        ...(env.VITE_PUSHER_HOST && { wsHost: env.VITE_PUSHER_HOST }),
        wsPort: Number(env.VITE_PUSHER_PORT || 80),
        wssPort: Number(env.VITE_PUSHER_PORT || 443),
        forceTLS: env.VITE_PUSHER_SCHEME !== 'http',
        enabledTransports: ['ws', 'wss'],
    });
}
