import { initHome } from "../pages/home";
import { initLogin } from "../pages/auth/login";
import { initRegister } from "../pages/auth/register";

const pageInits = {
    home: initHome,
    login: initLogin,
    register: initRegister
};

export function initApp() {
    const pageType = document.body.getAttribute("data-type-page");

    console.log(`Initialisation de la page de type '${pageType}'`);

    if (pageType && pageInits[pageType]) {
        console.log(`✅ Fonction d'initialisation trouvée pour '${pageType}'`);
        console.log("🔹 Fonction récupérée :", pageInits[pageType]); 
        pageInits[pageType]();
    } else {
        console.warn(`Aucune fonction d'initialisation trouvée pour '${pageType}'`);
    }
}

