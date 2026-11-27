export const OPERATIONS = [
    { value: 'multiplication', label: 'Perkalian', symbol: '×', tone: 'red' },
    { value: 'addition', label: 'Penjumlahan', symbol: '+', tone: 'blue' },
    { value: 'subtraction', label: 'Pengurangan', symbol: '−', tone: 'cyan' },
    { value: 'division', label: 'Pembagian', symbol: '÷', tone: 'navy' },
];

export const STATUS_LABELS = {
    waiting: 'Menunggu',
    ready: 'Siap bermain',
    playing: 'Berlangsung',
    finished: 'Selesai',
    cancelled: 'Dibatalkan',
};

export const STATUS_BADGES = {
    waiting: 'badge--info',
    ready: 'badge--success',
    playing: 'badge--danger',
    finished: 'badge--muted',
    cancelled: 'badge--muted',
};