import { initHome } from "../pages/home";
import { initLogin } from "../pages/auth/login";

export function initApp() {
    initHome();
    initLogin();
}
