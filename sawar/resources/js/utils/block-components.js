/**
 * @module utils
 */

/**
 * Build a generic Bootstrap modal skeleton (header + body placeholders).
 *
 * @param {string} [message='<h5 class="modal-title" id="modalLabel">Chargement<span class="dot-1">.</span><span class="dot-2">.</span><span class="dot-3">.</span></h5>']
 *        Custom header HTML. Defaults to animated “Chargement…” title.
 * @export
 * @returns {string} HTML template to inject into `.modal-content`
 */
export function modalSkeleton(
    message = '<h5 class="modal-title" id="modalLabel">Chargement<span class="dot-1">.</span><span class="dot-2">.</span><span class="dot-3">.</span></h5>'
) {
    return `
        <div class="modal-header">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
        </div>
        <div class="modal-body">
            <div class="placeholder-glow">
                <span class="placeholder col-12 mb-2"></span>
                <span class="placeholder col-10 mb-2"></span>
                <span class="placeholder col-8 mb-2"></span>
            </div>
        </div>`;
}
