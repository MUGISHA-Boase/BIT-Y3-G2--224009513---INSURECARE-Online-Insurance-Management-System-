document.addEventListener('DOMContentLoaded', function () {
    const badge = document.getElementById('portalNotificationsCount');
    if (!badge) {
        return;
    }

    async function refreshUnreadCount() {
        try {
            const response = await fetch('index.php?page=notification-count', {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
                credentials: 'same-origin'
            });
            if (!response.ok) {
                throw new Error('Notification count request failed with status ' + response.status);
            }

            const data = await response.json();
            if (!Number.isInteger(data.unread_count) || data.unread_count < 0) {
                throw new Error('Notification count response was invalid.');
            }

            badge.textContent = data.unread_count > 99 ? '99+' : String(data.unread_count);
            badge.hidden = data.unread_count === 0;
            badge.setAttribute('aria-label', data.unread_count + ' unread notifications');
        } catch (error) {
            console.error('Unable to refresh notification count.', error);
        }
    }

    window.setInterval(refreshUnreadCount, 30000);
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) {
            refreshUnreadCount();
        }
    });
});
