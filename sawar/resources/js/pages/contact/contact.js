/**
 * @module contact
 */

import '../../app.js';

/**
 * Highlight contact nav item and initialise page-specific listeners.
 *
 * @function initContact
 * @export
 * @returns {void}
 */
export function initContact() {
    $('#header_item_contact').addClass('fw-semibold');
    $('#header_item_contact').removeClass('text-muted');
}

/* Auto-init on DOM ready */
document.addEventListener("DOMContentLoaded", function () {
    initContact();
});
