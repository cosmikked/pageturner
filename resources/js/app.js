import './bootstrap';
import './stores/index'; 

import Alpine from 'alpinejs';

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

window.Alpine = Alpine;

Alpine.start();
