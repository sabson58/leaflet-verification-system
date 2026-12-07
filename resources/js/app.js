import * as bootstrap from 'bootstrap';
import {
    Chart, ArcElement, BarController, BarElement, CategoryScale, DoughnutController, Filler,
    Legend, LinearScale, LineController, LineElement, PointElement, Tooltip,
} from 'chart.js';

window.bootstrap = bootstrap;

Chart.register(ArcElement, BarController, BarElement, CategoryScale, DoughnutController, Filler,
    Legend, LinearScale, LineController, LineElement, PointElement, Tooltip);

const css = (name) => getComputedStyle(document.documentElement).getPropertyValue(name).trim();

document.addEventListener('DOMContentLoaded', () => {
    // ---- Sidebar toggle (mobile) --------------------------------------
    const sidebar = document.querySelector('.sidebar');
    const backdrop = document.querySelector('.sidebar-backdrop');
    document.querySelectorAll('[data-toggle-sidebar]').forEach((btn) => btn.addEventListener('click', () => {
        sidebar?.classList.toggle('show');
        backdrop?.classList.toggle('show');
    }));
    backdrop?.addEventListener('click', () => {
        sidebar?.classList.remove('show');
        backdrop.classList.remove('show');
    });

    // ---- Tooltips -----------------------------------------------------
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => new bootstrap.Tooltip(el));

    // ---- Confirm dialogs for destructive forms ------------------------
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (!window.confirm(form.dataset.confirm)) e.preventDefault();
        });
    });

    // ---- Prevent double submission (keeps the clicked button's value) --
    document.querySelectorAll('form:not([data-no-lock])').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (e.defaultPrevented || form.method.toLowerCase() === 'get') return;
            setTimeout(() => form.querySelectorAll('button[type="submit"]').forEach((b) => { b.disabled = true; }), 0);
        });
    });

    // ---- File input preview label ------------------------------------
    document.querySelectorAll('input[type="file"][data-preview]').forEach((input) => {
        const target = document.querySelector(input.dataset.preview);
        input.addEventListener('change', () => {
            const f = input.files?.[0];
            if (target) target.textContent = f ? `${f.name} — ${(f.size / 1024 / 1024).toFixed(2)} MB` : '';
        });
    });

    // ---- Copy to clipboard -------------------------------------------
    document.querySelectorAll('[data-copy]').forEach((btn) => btn.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(btn.dataset.copy);
            const original = btn.innerHTML;
            btn.innerHTML = '<i class="bi bi-check2"></i> Copied';
            setTimeout(() => { btn.innerHTML = original; }, 1600);
        } catch { /* clipboard unavailable */ }
    }));

    // ---- Role → permission preview on the user form -------------------
    const roleSelect = document.querySelector('[data-role-select]');
    if (roleSelect) {
        const map = JSON.parse(roleSelect.dataset.rolePermissions || '{}');
        const sync = () => {
            const inherited = map[roleSelect.value] || [];
            document.querySelectorAll('[data-perm]').forEach((cb) => {
                const via = cb.closest('.form-check')?.querySelector('.via-role');
                if (via) via.classList.toggle('d-none', !inherited.includes(cb.value));
            });
        };
        roleSelect.addEventListener('change', sync);
        sync();
    }

    // ---- Select all permissions in a group ----------------------------
    document.querySelectorAll('[data-check-group]').forEach((btn) => btn.addEventListener('click', () => {
        const boxes = document.querySelectorAll(`[data-group="${btn.dataset.checkGroup}"]:not(:disabled)`);
        const allOn = [...boxes].every((b) => b.checked);
        boxes.forEach((b) => { b.checked = !allOn; });
    }));

    renderCharts();
});

function renderCharts() {
    const brand = css('--brand') || '#0b2545';
    const accent = css('--accent') || '#0ea5e9';
    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    Chart.defaults.color = '#64748b';
    Chart.defaults.plugins.legend.labels.usePointStyle = true;
    Chart.defaults.plugins.legend.labels.boxWidth = 8;

    const read = (id) => {
        const el = document.getElementById(id);
        return el ? JSON.parse(el.textContent) : null;
    };
    const grid = { color: 'rgba(148,163,184,.15)' };

    const verification = read('chart-verification-data');
    if (verification) {
        new Chart(document.getElementById('chart-verification'), {
            type: 'line',
            data: {
                labels: verification.labels,
                datasets: [
                    { label: 'Valid', data: verification.valid, borderColor: '#10b981', backgroundColor: 'rgba(16,185,129,.12)', fill: true, tension: .35, pointRadius: 0, borderWidth: 2 },
                    { label: 'Failed / other', data: verification.failed, borderColor: '#ef4444', backgroundColor: 'rgba(239,68,68,.08)', fill: true, tension: .35, pointRadius: 0, borderWidth: 2 },
                ],
            },
            options: {
                maintainAspectRatio: false, interaction: { intersect: false, mode: 'index' },
                scales: { x: { grid: { display: false }, ticks: { maxTicksLimit: 8 } }, y: { beginAtZero: true, grid, ticks: { precision: 0 } } },
                plugins: { legend: { position: 'bottom' } },
            },
        });
    }

    const registration = read('chart-registration-data');
    if (registration) {
        new Chart(document.getElementById('chart-registration'), {
            type: 'bar',
            data: { labels: registration.labels, datasets: [{ label: 'Leaflets registered', data: registration.values, backgroundColor: accent, hoverBackgroundColor: brand, borderRadius: 6, maxBarThickness: 28 }] },
            options: {
                maintainAspectRatio: false,
                scales: { x: { grid: { display: false } }, y: { beginAtZero: true, grid, ticks: { precision: 0 } } },
                plugins: { legend: { display: false } },
            },
        });
    }

    const status = read('chart-status-data');
    if (status) {
        const palette = { draft: '#94a3b8', pending: '#f59e0b', approved: '#38bdf8', active: '#10b981', rejected: '#ef4444', revoked: '#334155', expired: '#ea580c' };
        new Chart(document.getElementById('chart-status'), {
            type: 'doughnut',
            data: { labels: status.labels, datasets: [{ data: status.values, backgroundColor: status.keys.map((k) => palette[k]), borderWidth: 2, borderColor: '#fff' }] },
            options: { maintainAspectRatio: false, cutout: '68%', plugins: { legend: { position: 'bottom' } } },
        });
    }
}
