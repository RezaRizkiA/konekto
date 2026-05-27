import { PageProps as InertiaPageProps } from '@inertiajs/core';
import { AxiosInstance } from 'axios';
import { route as ziggyRoute } from 'ziggy-js';
import { PageProps as AppPageProps } from './';

declare global {
    interface Window {
        axios: AxiosInstance;
    }

    // View Transitions API (Chrome 111+, Safari 18+)
    interface Document {
        startViewTransition?: (callback: () => void | Promise<void>) => ViewTransition;
    }

    interface ViewTransition {
        finished: Promise<void>;
        ready: Promise<void>;
        updateCallbackDone: Promise<void>;
    }

    /* eslint-disable no-var */
    var route: typeof ziggyRoute;
}

declare module 'vue' {
    interface ComponentCustomProperties {
        route: typeof ziggyRoute;
    }
}

declare module '@inertiajs/core' {
    interface PageProps extends InertiaPageProps, AppPageProps {}
}
