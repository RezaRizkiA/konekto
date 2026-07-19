import Lenis from "lenis";
import { onBeforeUnmount, onMounted } from "vue";

export const useSmoothScroll = (): void => {
    let lenis: Lenis | null = null;

    onMounted(() => {
        const prefersReducedMotion = window.matchMedia(
            "(prefers-reduced-motion: reduce)",
        ).matches;

        if (prefersReducedMotion) {
            return;
        }

        lenis = new Lenis({
            allowNestedScroll: true,
            anchors: true,
            autoRaf: true,
            stopInertiaOnNavigate: true,
        });
    });

    onBeforeUnmount(() => {
        lenis?.destroy();
        lenis = null;
    });
};
