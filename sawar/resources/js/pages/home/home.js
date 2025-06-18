import '../../app.js';

export function initHome() {
    initTarifSwitch();
}

function initTarifSwitch() {
    const switchBtn = document.getElementById('tarifSwitch');
    const container = document.getElementById('tarifCards');

    if (!switchBtn || !container) return;

    switchBtn.addEventListener('change', async function () {
        const periode = this.checked ? 'annuel' : 'mensuel';

        try {
            const response = await fetch(`/abonnements?periode=${periode}`);
            const data = await response.json();

            container.innerHTML = ''; // Clear cards

            data.forEach(abonnement => {
                const ul = (abonnement.description || []).map(line =>
                    `<li><i class="fa fa-check" aria-hidden="true"></i> ${line}</li>`
                ).join('');

                const html = `
                <div class="col-12 col-sm-6 col-md-4 d-flex">
                    <div class="card text-center flex-fill h-100 d-flex flex-column">
                        <div class="title">
                            <i class="fa fa-paper-plane" aria-hidden="true"></i>
                            <h2>${abonnement.type}</h2>
                        </div>
                        <div class="price">
                            <h4><sup>$</sup>${abonnement.tarif}</h4>
                        </div>
                        <div class="option flex-grow-1">
                            <ul>${ul}</ul>
                        </div>
                        <a href="#" class="mt-auto">Order Now</a>
                    </div>
                </div>`;

                container.insertAdjacentHTML('beforeend', html);
            });

        } catch (error) {
            console.error('Erreur lors du chargement des abonnements :', error);
        }
    });
}

document.addEventListener("DOMContentLoaded", function () {
    initHome();
});
