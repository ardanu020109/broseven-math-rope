const dateTimeFormatter = new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' });
const dateFormatter = new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium' });
const numberFormatter = new Intl.NumberFormat('id-ID');

export function formatDateTime(value) {
    return value ? dateTimeFormatter.format(new Date(value)) : '-';
}

export function formatDate(value) {
    return value ? dateFormatter.format(new Date(value)) : '-';
}

export function formatNumber(value) {
    return numberFormatter.format(value ?? 0);
}