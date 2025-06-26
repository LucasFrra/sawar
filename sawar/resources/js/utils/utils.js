/**
 * @module utils
 */

/**
 * Convert a Firestore timestamp / JS Date / ISO string to **dd/MM/yyyy**.
 *
 * @param {number|string|Date} timestampToFormat
 *        - Firestore seconds (10-digit), milliseconds (13-digit) or any Date/ISO string
 * @export
 * @returns {string} Formatted date
 */
export function formatDate(timestampToFormat) {
    const timestamp =
        typeof timestampToFormat === "number" && timestampToFormat < 1e12
            ? timestampToFormat * 1000
            : timestampToFormat;

    const d = new Date(timestamp);
    const day = String(d.getDate()).padStart(2, "0");
    const month = String(d.getMonth() + 1).padStart(2, "0");
    const year = d.getFullYear();

    return `${day}/${month}/${year}`;
}

/**
 * Convert a Firestore timestamp / JS Date / ISO string to **dd/MM/yyyy HH:mm**.
 *
 * @param {number|string|Date} timestampToFormat
 *        - Firestore seconds (10-digit), milliseconds (13-digit) or any Date/ISO string
 * @returns {string} Formatted date + time
 */
export function formatDateAndTime(timestampToFormat) {
    const timestamp =
        typeof timestampToFormat === "number" && timestampToFormat < 1e12
            ? timestampToFormat * 1000
            : timestampToFormat;

    const d = new Date(timestamp);
    const day = String(d.getDate()).padStart(2, "0");
    const month = String(d.getMonth() + 1).padStart(2, "0");
    const year = d.getFullYear();
    const hours = String(d.getHours()).padStart(2, "0");
    const minutes = String(d.getMinutes()).padStart(2, "0");

    return `${day}/${month}/${year} ${hours}:${minutes}`;
}
