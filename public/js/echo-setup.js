/**
 * Echo/Reverb connection setup. Loaded via a plain <script> tag (not a
 * bundler import) so it runs before app.js without requiring a build step
 * for the base experience — Vite is still used to compile this same logic
 * for production via resources/js/echo-setup.import.js if you choose to
 * bundle it (see vite.config.js). This file uses the global Pusher client
 * (loaded from CDN in layout.blade.php) directly, configured to talk to
 * Reverb, since Reverb speaks the Pusher protocol.
 */
(function () {
    if (!window.ChitChat || !window.Pusher) {
        console.warn('ChitChat: Pusher client or config missing, real-time features disabled.');
        return;
    }

    const cfg = window.ChitChat.reverb;

    window.Pusher.logToConsole = false;

    const pusher = new window.Pusher(cfg.key, {
        wsHost: cfg.host,
        wsPort: cfg.port,
        wssPort: cfg.port,
        forceTLS: cfg.scheme === 'https',
        enabledTransports: cfg.scheme === 'https' ? ['ws', 'wss'] : ['ws'],
        disableStats: true,
        authEndpoint: '/broadcasting/auth',
        auth: {
            headers: {
                'X-CSRF-TOKEN': window.ChitChat.csrfToken,
            },
        },
    });

    /**
     * Minimal Echo-like wrapper. We avoid pulling in the full laravel-echo
     * package at runtime (it's still listed in package.json for anyone who
     * wants to bundle with Vite) so the app works with zero build step.
     */
    window.Echo = {
        _pusher: pusher,
        _channels: {},

        private(name) {
            const channelName = 'private-' + name;
            if (!this._channels[channelName]) {
                this._channels[channelName] = pusher.subscribe(channelName);
            }
            return this._wrap(this._channels[channelName]);
        },

        channel(name) {
            if (!this._channels[name]) {
                this._channels[name] = pusher.subscribe(name);
            }
            return this._wrap(this._channels[name]);
        },

        leave(name) {
            pusher.unsubscribe('private-' + name);
            pusher.unsubscribe(name);
            delete this._channels['private-' + name];
            delete this._channels[name];
        },

        _wrap(channel) {
            return {
                listen(eventName, callback) {
                    // Laravel broadcastAs() names come over the wire prefixed with "."
                    channel.bind('.' + eventName.replace(/^\./, ''), callback);
                    return this;
                },
                stopListening(eventName) {
                    channel.unbind('.' + eventName.replace(/^\./, ''));
                    return this;
                },
            };
        },
    };

    pusher.connection.bind('connected', () => {
        document.dispatchEvent(new CustomEvent('chitchat:connected'));
    });
})();
