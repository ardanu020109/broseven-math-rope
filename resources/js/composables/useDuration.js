export function formatDuration(totalSeconds) {
    if (totalSeconds === null || totalSeconds === undefined) {
        return '-';
    }

    const minutes = Math.floor(totalSeconds / 60);

    return `${minutes}:${String(totalSeconds % 60).padStart(2, '0')}`;
}