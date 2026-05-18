import './bootstrap';
import './stores/index'; 

import Alpine from 'alpinejs';

window.rateLimitCountdown = (payload = {}) => ({
    message: payload.message ?? 'Too many requests. Please retry in a moment.',
    availableAt: payload.available_at ?? null,
    remainingSeconds: Math.max(0, Number(payload.retry_after ?? 0)),
    intervalId: null,

    init() {
        if (this.availableAt) {
            this.syncWithClock();
        }

        this.intervalId = window.setInterval(() => {
            this.syncWithClock();

            if (this.remainingSeconds <= 0) {
                window.clearInterval(this.intervalId);
                this.intervalId = null;
            }
        }, 1000);
    },

    syncWithClock() {
        if (! this.availableAt) {
            this.remainingSeconds = Math.max(0, this.remainingSeconds - 1);
            return;
        }

        const availableAt = new Date(this.availableAt).getTime();
        const now = Date.now();
        this.remainingSeconds = Math.max(0, Math.ceil((availableAt - now) / 1000));
    },

    get formattedRemaining() {
        const minutes = Math.floor(this.remainingSeconds / 60);
        const seconds = this.remainingSeconds % 60;

        if (minutes === 0) {
            return `${seconds}s`;
        }

        return `${minutes}m ${String(seconds).padStart(2, '0')}s`;
    },
});

window.adminNotifications = (initialFeed = {}) => ({
    open: false,
    unreadCount: initialFeed.unread_count ?? 0,
    notifications: initialFeed.notifications ?? [],
    toasts: [],
    fetchUrl: initialFeed.fetch_url ?? null,
    markAllReadUrl: initialFeed.mark_all_read_url ?? null,
    pollIntervalId: null,

    init() {
        this.enqueueUnreadToasts(this.notifications);
        this.startPolling();
    },

    get hasUnread() {
        return this.unreadCount > 0;
    },

    async refresh() {
        if (! this.fetchUrl) {
            return;
        }

        const { data } = await window.axios.get(this.fetchUrl);
        this.syncFeed(data);
    },

    syncFeed(feed) {
        this.unreadCount = feed.unread_count ?? 0;

        const incoming = Array.isArray(feed.notifications) ? feed.notifications : [];
        const merged = new Map();

        [...incoming, ...this.notifications].forEach((notification) => {
            if (notification?.id) {
                merged.set(notification.id, notification);
            }
        });

        this.notifications = Array.from(merged.values())
            .sort((left, right) => new Date(right.occurred_at) - new Date(left.occurred_at))
            .slice(0, 12);

        this.enqueueUnreadToasts(incoming);
    },

    enqueueUnreadToasts(notifications) {
        notifications
            .filter((notification) => notification && ! notification.read_at)
            .forEach((notification) => {
                if (this.hasSeenToast(notification.id)) {
                    return;
                }

                this.markToastAsSeen(notification.id);
                this.showToast(notification);
            });
    },

    showToast(notification) {
        const toast = {
            ...notification,
            toastId: `${notification.id}-${Date.now()}`,
        };

        this.toasts.push(toast);

        window.setTimeout(() => {
            this.dismissToast(toast.toastId);
        }, 5000);
    },

    dismissToast(toastId) {
        this.toasts = this.toasts.filter((toast) => toast.toastId !== toastId);
    },

    async markRead(notification) {
        if (! notification?.read_url || notification.read_at) {
            return;
        }

        await window.axios.post(notification.read_url);
        this.notifications = this.notifications.map((item) => item.id === notification.id
            ? { ...item, read_at: new Date().toISOString() }
            : item);
        this.unreadCount = Math.max(0, this.unreadCount - 1);
    },

    async markAllRead() {
        if (! this.markAllReadUrl || this.unreadCount === 0) {
            return;
        }

        await window.axios.post(this.markAllReadUrl);
        const timestamp = new Date().toISOString();
        this.notifications = this.notifications.map((notification) => ({
            ...notification,
            read_at: notification.read_at ?? timestamp,
        }));
        this.unreadCount = 0;
    },

    startPolling() {
        if (! this.fetchUrl) {
            return;
        }

        this.pollIntervalId = window.setInterval(() => {
            this.refresh().catch(() => {});
        }, 15000);
    },

    seenToastIds() {
        try {
            return JSON.parse(window.sessionStorage.getItem('admin-notification-toast-ids') ?? '[]');
        } catch {
            return [];
        }
    },

    hasSeenToast(notificationId) {
        return this.seenToastIds().includes(notificationId);
    },

    markToastAsSeen(notificationId) {
        const seen = this.seenToastIds();

        if (seen.includes(notificationId)) {
            return;
        }

        const next = [...seen, notificationId].slice(-50);
        window.sessionStorage.setItem('admin-notification-toast-ids', JSON.stringify(next));
    },
});

window.supportChat = (payload = {}) => ({
    open: false,
    loading: false,
    draft: '',
    error: '',
    storeUrl: payload.storeUrl,
    resetUrl: payload.resetUrl,
    suggestions: payload.initialSuggestions ?? [],
    entries: [
        {
            id: 'welcome',
            role: 'assistant',
            content: 'Hi! I can help with orders, books, checkout, reviews, and store policies.',
        },
    ],

    async sendMessage() {
        const message = this.draft.trim();

        if (! message || this.loading) {
            return;
        }

        this.error = '';
        this.entries.push({
            id: `user-${Date.now()}`,
            role: 'user',
            content: message,
        });
        this.draft = '';
        this.loading = true;
        this.scrollToBottom();

        try {
            const { data } = await window.axios.post(this.storeUrl, { message });

            this.entries.push({
                id: `assistant-${Date.now()}`,
                role: 'assistant',
                content: data.reply ?? 'I could not generate a reply right now.',
            });
            this.suggestions = Array.isArray(data.suggestions) ? data.suggestions : this.suggestions;
        } catch (error) {
            this.error = error?.response?.data?.message ?? 'Support chat is unavailable right now.';
        } finally {
            this.loading = false;
            this.scrollToBottom();
        }
    },

    useSuggestion(suggestion) {
        this.draft = suggestion;
        this.sendMessage();
    },

    async resetChat() {
        this.entries = [
            {
                id: `welcome-${Date.now()}`,
                role: 'assistant',
                content: 'Hi! I can help with orders, books, checkout, reviews, and store policies.',
            },
        ];
        this.error = '';

        try {
            const { data } = await window.axios.delete(this.resetUrl);
            this.suggestions = Array.isArray(data.suggestions) ? data.suggestions : this.suggestions;
        } catch {
            // Ignore reset failures and keep the local state clean.
        }
    },

    scrollToBottom() {
        queueMicrotask(() => {
            const element = this.$refs.messages;

            if (element) {
                element.scrollTop = element.scrollHeight;
            }
        });
    },
});

window.Alpine = Alpine;

Alpine.start();
