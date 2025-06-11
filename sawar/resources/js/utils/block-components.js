export function modalSkeleton(message = '<h5 class="modal-title" id="modalLabel">Chargement<span class="dot-1">.</span><span class="dot-2">.</span><span class="dot-3">.</span></h5>') {
    return `
        <div class="modal-header">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
        </div>
        <div class="modal-body">
            <!-- Skeleton loader -->
            <div class="placeholder-glow">
                <span class="placeholder col-12 mb-2"></span>
                <span class="placeholder col-10 mb-2"></span>
                <span class="placeholder col-8 mb-2"></span>
            </div>
        </div>`;
}