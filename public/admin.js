(function () {
    const tokenKey = 'admin_token';

    function esc(value) {
        return String(value ?? '').replace(/[&<>"']/g, (char) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;',
        }[char]));
    }

    async function request(url, options = {}) {
        const headers = Object.assign({
            Accept: 'application/json',
            Authorization: 'Bearer ' + localStorage.getItem(tokenKey),
        }, options.body ? { 'Content-Type': 'application/json' } : {}, options.headers || {});
        const response = await fetch(url, Object.assign({}, options, { headers }));

        if (response.status === 401) {
            localStorage.removeItem(tokenKey);
            window.location.replace('/admin/login');
            throw new Error('请重新登录');
        }

        const isJson = (response.headers.get('content-type') || '').includes('application/json');
        const payload = isJson ? await response.json().catch(() => ({})) : null;

        if (!response.ok) {
            throw new Error((payload && payload.message) || '请求失败');
        }

        return payload;
    }

    async function fetchAll(path) {
        const rows = [];
        let page = 1;
        let lastPage = 1;

        do {
            const joiner = path.includes('?') ? '&' : '?';
            const payload = await request(path + joiner + 'per_page=100&page=' + page);
            rows.push(...(payload.data.list || []));
            lastPage = payload.data.pagination.last_page || 1;
            page += 1;
        } while (page <= lastPage);

        return rows;
    }

    function filenameFromResponse(response, fallback) {
        const header = response.headers.get('Content-Disposition') || '';
        const encoded = header.match(/filename\*=UTF-8''([^;]+)/i);
        if (encoded) {
            try {
                return decodeURIComponent(encoded[1].trim().replace(/["']/g, ''));
            } catch (error) {
                return fallback;
            }
        }
        const plain = header.match(/filename="([^"]+)"/i);
        return plain ? plain[1] : fallback;
    }

    async function download(url, filename) {
        const response = await fetch(url, {
            headers: { Authorization: 'Bearer ' + localStorage.getItem(tokenKey) },
        });

        if (response.status === 401) {
            localStorage.removeItem(tokenKey);
            window.location.replace('/admin/login');
            return;
        }

        if (!response.ok) {
            const payload = await response.json().catch(() => ({}));
            throw new Error(payload.message || '下载失败');
        }

        const blob = await response.blob();
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = filenameFromResponse(response, filename);
        document.body.appendChild(link);
        link.click();
        link.remove();
        URL.revokeObjectURL(link.href);
    }

    function notify(message, isError) {
        const box = document.getElementById('notice');
        if (!box) return;
        box.textContent = message;
        box.className = isError ? 'fi-notice-error' : 'fi-notice-ok';
        box.style.display = message ? 'block' : 'none';
    }

    function cents(value) {
        return Math.round(Number(value) * 100);
    }

    window.Admin = { esc, request, fetchAll, download, notify, cents };

    document.addEventListener('DOMContentLoaded', async () => {
        const app = document.querySelector('.app[data-auth="required"]');
        if (!app) return;
        if (!localStorage.getItem(tokenKey)) {
            window.location.replace('/admin/login');
            return;
        }

        document.getElementById('logout-button').addEventListener('click', async () => {
            await fetch('/api/admin/logout', {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    Authorization: 'Bearer ' + localStorage.getItem(tokenKey),
                },
            }).catch(() => {});
            localStorage.removeItem(tokenKey);
            window.location.assign('/admin/login');
        });

        try {
            const me = await request('/api/admin/me');
            window.Admin.profile = me.data;
            window.Admin.can = (permission) => {
                if (permission === 'super') return !!me.data.is_super;
                if (me.data.is_super) return true;
                return (me.data.permissions || []).includes(permission);
            };
            document.getElementById('admin-name').textContent = me.data.name;
            const avatar = document.getElementById('admin-avatar');
            if (avatar && me.data.name) avatar.textContent = String(me.data.name).slice(0, 1);
            document.querySelectorAll('[data-perm]').forEach((el) => {
                el.classList.toggle('hidden', !window.Admin.can(el.dataset.perm));
            });
            document.querySelectorAll('[data-super-only]').forEach((el) => {
                el.classList.toggle('hidden', !window.Admin.can('super'));
            });
            document.querySelectorAll('details[data-nav-group]').forEach((group) => {
                const gated = [...group.querySelectorAll('[data-perm],[data-super-only]')];
                group.classList.toggle('hidden', gated.length > 0 && gated.every((el) => el.classList.contains('hidden')));
            });
            const page = app.dataset.page;
            const pagePermission = {
                buildings: 'buildings.view',
                buildingCreate: 'buildings.create',
                houses: 'houses.view',
                houseCreate: 'houses.create',
                vehicles: 'vehicles.view',
                vehicleCreate: 'vehicles.create',
                storefronts: 'storefronts.view',
                storefrontCreate: 'storefronts.create',
                fees: 'fee_standards.view',
                feeCreate: 'fee_standards.create',
                paymentOrders: 'payments.view',
                payments: 'payments.create',
                arrears: 'arrears.view',
                accounts: 'super',
                roles: 'super',
                operationLogs: 'logs.view',
            };
            if (page && pagePermission[page] && !window.Admin.can(pagePermission[page])) {
                notify(pagePermission[page] === 'super' ? '仅超级管理员可操作' : '没有操作权限', true);
                return;
            }
            if (page && window.AdminPages && window.AdminPages[page]) {
                await window.AdminPages[page]();
            }
        } catch (error) {
            if (!String(error.message).includes('重新登录')) notify(error.message, true);
        }
    });
})();
