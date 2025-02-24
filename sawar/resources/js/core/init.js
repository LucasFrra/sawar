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
    if (pageType && pageInits[pageType]) {
        pageInits[pageType]();
    } else {
        console.warn(`Aucune fonction d'initialisation trouvée pour '${pageType}'`);
    }
}

