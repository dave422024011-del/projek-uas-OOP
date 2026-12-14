/* =====================================================
   HotelKu - Custom JavaScript
   ===================================================== */

document.addEventListener('DOMContentLoaded', function () {

    // === Toggle Sidebar (Mobile) ===
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', function () {
            sidebar.classList.toggle('show');
        });
    }

    // === Auto-dismiss flash alerts after 5 seconds ===
    const flashAlert = document.querySelector('.alert-dismissible');
    if (flashAlert) {
        setTimeout(function () {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(flashAlert);
            bsAlert.close();
        }, 5000);
    }

    // === Confirm delete action ===
    const deleteForms = document.querySelectorAll('form[data-confirm]');
    deleteForms.forEach(function (form) {
        form.addEventListener('submit', function (e) {
            const message = form.getAttribute('data-confirm') || 'Apakah Anda yakin ingin menghapus data ini?';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });

    // === Preview image upload ===
    const imageInput = document.getElementById('imageUpload');
    const imagePreview = document.getElementById('imagePreview');
    if (imageInput && imagePreview) {
        imageInput.addEventListener('change', function () {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    imagePreview.src = e.target.result;
                    imagePreview.style.display = 'block';
                };
                reader.readAsDataURL(file);
            }
        });
    }

    // === Real-time Notification Polling (Navbar Bell) ===
    const notifWrapper = document.getElementById('notificationWrapper');
    const notifBadge   = document.getElementById('notifBadge');
    const notifList    = document.getElementById('notifList');
    const notifTime    = document.getElementById('notifUpdatedAt');
    const notifRefresh = document.getElementById('notifRefreshBtn');

    if (notifWrapper && notifBadge && notifList) {
        const endpoint = notifWrapper.getAttribute('data-notifications-url');
        const baseUrl  = notifWrapper.getAttribute('data-base-url') || '';

        function renderNotifications(payload) {
            const total = Number(payload.total_count || 0);
            const items = Array.isArray(payload.items) ? payload.items : [];

            if (total > 0) {
                notifBadge.textContent = total > 99 ? '99+' : String(total);
                notifBadge.classList.remove('d-none');
            } else {
                notifBadge.textContent = '0';
                notifBadge.classList.add('d-none');
            }

            if (notifTime && payload.updated_at) {
                notifTime.textContent = payload.updated_at;
            }

            notifList.innerHTML = '';

            if (items.length === 0) {
                const empty = document.createElement('div');
                empty.className = 'text-center text-muted small py-3 px-2';
                empty.textContent = 'Semua aman. Tidak ada notifikasi mendesak.';
                notifList.appendChild(empty);
                return;
            }

            items.forEach(function (item) {
                const link = document.createElement('a');
                link.href = baseUrl + (item.url || '/dashboard');
                link.className = 'list-group-item list-group-item-action d-flex align-items-start gap-2 py-2 px-3';

                const iconWrap = document.createElement('span');
                iconWrap.className = 'badge bg-' + (item.type || 'secondary') + '-subtle text-' + (item.type || 'secondary') + ' p-2 mt-1';
                const iconEl = document.createElement('i');
                iconEl.className = 'bi ' + (item.icon || 'bi-info-circle');
                iconWrap.appendChild(iconEl);

                const body = document.createElement('div');
                body.className = 'flex-grow-1';

                const title = document.createElement('div');
                title.className = 'fw-semibold small text-dark';
                title.textContent = item.title || '';

                const sub = document.createElement('div');
                sub.className = 'text-muted';
                sub.style.fontSize = '0.75rem';
                sub.textContent = item.subtitle || '';

                body.appendChild(title);
                body.appendChild(sub);
                link.appendChild(iconWrap);
                link.appendChild(body);
                notifList.appendChild(link);
            });
        }

        async function fetchNotifications() {
            try {
                const res = await fetch(endpoint, { credentials: 'same-origin' });
                if (!res.ok || res.redirected) {
                    return;
                }
                const json = await res.json();
                if (json && json.status === 'success' && json.data) {
                    renderNotifications(json.data);
                }
            } catch (err) {
                // Abaikan error jaringan sementara saat polling
            }
        }

        fetchNotifications();
        setInterval(fetchNotifications, 15000);

        if (notifRefresh) {
            notifRefresh.addEventListener('click', function (e) {
                e.stopPropagation();
                fetchNotifications();
            });
        }
    }
});
