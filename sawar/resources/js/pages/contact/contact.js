import '../../app.js';

export function initContact() {
    $('#header_item_contact').addClass('fw-semibold');
    $('#header_item_contact').removeClass('text-muted');
    applyListeners();
}

function applyListeners() {}


document.addEventListener("DOMContentLoaded", function () {
    initContact();
});
