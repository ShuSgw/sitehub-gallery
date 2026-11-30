import.meta.glob("../images/**/*", { eager: true });
import "./bootstrap";

import Alpine from "alpinejs";
import guestSites from "./guest-sites";
import "./page-loader";

window.Alpine = Alpine;

Alpine.data("guestSites", guestSites);

Alpine.start();
