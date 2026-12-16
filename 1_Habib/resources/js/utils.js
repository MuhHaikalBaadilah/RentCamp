export function escapeHtml(value) {
    if (value === null || value === undefined) return '';
    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

export function formatRupiah(amount) {
    const num = Number(amount || 0);
    return 'Rp ' + new Intl.NumberFormat('id-ID').format(num);
}

export function formatDate(dateStr) {
    if (!dateStr) return '-';
    const parts = String(dateStr).split('T')[0].split('-');
    if (parts.length !== 3) return dateStr;
    const [y, m, d] = parts;
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const monthName = months[Number(m) - 1] || m;
    return `${d} ${monthName} ${y}`;
}

export function todayIso() {
    const now = new Date();
    const y = now.getFullYear();
    const m = String(now.getMonth() + 1).padStart(2, '0');
    const d = String(now.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
}

export function addDaysIso(dateStr, days) {
    const base = dateStr ? new Date(dateStr + 'T00:00:00') : new Date();
    base.setDate(base.getDate() + days);
    const y = base.getFullYear();
    const m = String(base.getMonth() + 1).padStart(2, '0');
    const d = String(base.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
}

export function diffDays(startStr, endStr) {
    if (!startStr || !endStr) return 1;
    const start = new Date(startStr + 'T00:00:00');
    const end = new Date(endStr + 'T00:00:00');
    const ms = end - start;
    if (Number.isNaN(ms) || ms <= 0) return 1;
    return Math.max(1, Math.round(ms / (1000 * 60 * 60 * 24)));
}

export function rentalStatusMeta(status) {
    const map = {
        active: { label: 'Sedang Disewa', cls: 'bg-[#E6F0EA] text-[#1F4D36] border-[#B6D2C1]' },
        returned: { label: 'Selesai', cls: 'bg-[#EEF1EE] text-[#2F3A33] border-[#CBD2CC]' },
        late: { label: 'Terlambat', cls: 'bg-[#FBECE5] text-[#9E4411] border-[#EBC1AE]' },
        cancelled: { label: 'Dibatalkan', cls: 'bg-[#F5E8E8] text-[#8B2626] border-[#DFB9B9]' },
    };
    return map[status] || { label: status || 'Tidak diketahui', cls: 'bg-[#EEF1EE] text-[#2F3A33] border-[#CBD2CC]' };
}

export function itemConditionMeta(condition) {
    const map = {
        baik: { label: 'Layak Sewa', cls: 'bg-[#E6F0EA] text-[#1F4D36] border-[#B6D2C1]' },
        perlu_perawatan: { label: 'Perlu Perawatan', cls: 'bg-[#FDF4E3] text-[#7D4E08] border-[#E8D09F]' },
        rusak: { label: 'Rusak', cls: 'bg-[#F5E8E8] text-[#8B2626] border-[#DFB9B9]' },
    };
    return map[condition] || { label: condition || 'Baik', cls: 'bg-[#EEF1EE] text-[#2F3A33] border-[#CBD2CC]' };
}

export function returnConditionLabel(condition) {
    const map = {
        baik: 'Baik',
        rusak: 'Rusak',
        hilang: 'Hilang',
    };
    return map[condition] || '-';
}
