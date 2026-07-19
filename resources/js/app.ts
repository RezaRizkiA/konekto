import "../css/app.css";
import "lenis/dist/lenis.css";
import "./bootstrap";
import "./realtime";

import { createInertiaApp } from "@inertiajs/vue3";
import { resolvePageComponent } from "laravel-vite-plugin/inertia-helpers";
import { createApp, DefineComponent, h, type Component } from "vue";
import { ZiggyVue } from "../../vendor/tightenco/ziggy";
import RouteLoadingOverlay from "@/Components/Shared/RouteLoadingOverlay.vue";
import { useRouteLoading } from "@/Composables/useRouteLoading";
import { createAppI18n } from "@/i18n";
import type { PageProps } from "@/types";

const appName = import.meta.env.VITE_APP_NAME || "Laravel";

const createAppShell = (App: Component, props: object) => ({
    setup() {
        const { isRouteLoading } = useRouteLoading();

        return () => [
            h(App, props),
            h(RouteLoadingOverlay, { show: isRouteLoading.value }),
        ];
    },
});

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob<DefineComponent>("./Pages/**/*.vue"),
        ),
    setup({ el, App, props, plugin }) {
        const pageProps = props.initialPage.props as PageProps;

        createApp(createAppShell(App, props))
            .use(plugin)
            .use(createAppI18n(pageProps))
            .use(ZiggyVue)
            .mount(el);
    },
    progress: {
        color: '#18181b',
    },
});
