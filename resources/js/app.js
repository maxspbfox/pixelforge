import {createInertiaApp} from '@inertiajs/vue3'
import {ZiggyVue} from "ziggy-js";
import {Link, Head} from "@inertiajs/vue3";
import "../css/app.css"

createInertiaApp({
    withApp(app) {
        app
            .use(ZiggyVue)
            .component('Link', Link)
            .component('Head', Head)
    },
})
