/** 2026-12-21 -> 21.12.2026 */
export const data = (iso) => (iso ? `${iso.slice(8, 10)}.${iso.slice(5, 7)}.${iso.slice(0, 4)}` : '—');

/** 2026-12-21 14:05 -> 21.12 14:05 */
export const moment = (iso) => (iso ? `${iso.slice(8, 10)}.${iso.slice(5, 7)} ${iso.slice(11, 16)}` : '');

const numere = new Intl.NumberFormat('ro-RO', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
export const lei = (n) => (n == null ? '—' : `${numere.format(n)} lei`);
export const leiIntregi = (n) => (n == null ? '—' : `${new Intl.NumberFormat('ro-RO').format(n)} lei`);

export const zile = (n) => (n === 1 ? '1 zi' : `${String(n).replace('.', ',')} zile`);

export const TIPURI = { anual: 'Anual', medical: 'Medical', neplatit: 'Neplătit' };

/** Дата в ISO плюс дни; для предварительных подсказок на экране, итог считает сервер. */
export function plusZile(iso, n) {
    const d = new Date(`${iso}T12:00:00Z`);
    d.setUTCDate(d.getUTCDate() + n);

    return d.toISOString().slice(0, 10);
}

/** Плюс месяц без перескока: 31 января -> 28 февраля. */
export function plusLuna(iso) {
    const [a, l, z] = iso.split('-').map(Number);
    const ultima = new Date(Date.UTC(a, l + 1, 0)).getUTCDate();

    return new Date(Date.UTC(a, l, Math.min(z, ultima), 12)).toISOString().slice(0, 10);
}
