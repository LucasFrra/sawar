export function formatDate(timestampToFormat) {
    // Convertit Firestore timestamp (en ms ou sec) en Date JS
    const timestamp = typeof timestampToFormat === 'number' && timestampToFormat < 1e12
        ? timestampToFormat * 1000
        : timestampToFormat;

    const d = new Date(timestamp);
    const day = String(d.getDate()).padStart(2, '0');
    const month = String(d.getMonth() + 1).padStart(2, '0');
    const year = d.getFullYear();

    return `${day}/${month}/${year}`;
}

export function formatDateAndTime(timestampToFormat) {
    // Convertit Firestore timestamp (en ms ou sec) en Date JS
    const timestamp = typeof timestampToFormat === 'number' && timestampToFormat < 1e12
        ? timestampToFormat * 1000
        : timestampToFormat;

    const d = new Date(timestamp);
    const day = String(d.getDate()).padStart(2, '0');
    const month = String(d.getMonth() + 1).padStart(2, '0');
    const year = d.getFullYear();
    const hours = String(d.getHours()).padStart(2, '0');
    const minutes = String(d.getMinutes()).padStart(2, '0');

    return `${day}/${month}/${year} ${hours}:${minutes}`;
}
