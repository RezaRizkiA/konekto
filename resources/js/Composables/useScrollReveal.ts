import { onMounted, onUnmounted } from "vue";
import gsap from "gsap";
import { ScrollTrigger } from "gsap/ScrollTrigger";

gsap.registerPlugin(ScrollTrigger);

interface RevealOptions {
    y?: number;
    x?: number;
    scale?: number;
    duration?: number;
    delay?: number;
    ease?: string;
    start?: string;
    once?: boolean;
    /** If true, animate immediately instead of on scroll */
    immediate?: boolean;
}

interface StaggerOptions extends RevealOptions {
    stagger?: number;
}

/**
 * Reusable composable for GSAP scroll-triggered reveal animations.
 * Auto-cleans all ScrollTrigger instances on component unmount.
 *
 * @example
 * const { reveal, stagger } = useScrollReveal();
 * reveal('.hero-heading', { immediate: true });
 * stagger('.cards-wrapper', '.card', { stagger: 0.12 });
 */
export function useScrollReveal() {
    const triggers: ScrollTrigger[] = [];

    const defaults: Required<RevealOptions> = {
        y: 40,
        x: 0,
        scale: 1,
        duration: 0.8,
        delay: 0,
        ease: "power3.out",
        start: "top 85%",
        once: true,
        immediate: false,
    };

    /**
     * Reveal a single element with fade-up on scroll (or immediately).
     */
    function reveal(selector: string | Element, opts: RevealOptions = {}) {
        const o = { ...defaults, ...opts };

        onMounted(() => {
            const el =
                typeof selector === "string"
                    ? document.querySelector(selector)
                    : selector;
            if (!el) return;

            gsap.set(el, {
                opacity: 0,
                y: o.y,
                x: o.x,
                scale: o.scale,
            });

            if (o.immediate) {
                gsap.to(el, {
                    opacity: 1,
                    y: 0,
                    x: 0,
                    scale: 1,
                    duration: o.duration,
                    delay: o.delay,
                    ease: o.ease,
                });
            } else {
                const st = ScrollTrigger.create({
                    trigger: el,
                    start: o.start,
                    once: o.once,
                    onEnter: () => {
                        gsap.to(el, {
                            opacity: 1,
                            y: 0,
                            x: 0,
                            scale: 1,
                            duration: o.duration,
                            delay: o.delay,
                            ease: o.ease,
                        });
                    },
                });
                triggers.push(st);
            }
        });
    }

    /**
     * Reveal children of a parent with staggered fade-up on scroll.
     */
    function stagger(
        parentSelector: string | Element,
        childSelector: string,
        opts: StaggerOptions = {},
    ) {
        const o = { stagger: 0.1, ...defaults, ...opts };

        onMounted(() => {
            const parent =
                typeof parentSelector === "string"
                    ? document.querySelector(parentSelector)
                    : parentSelector;
            if (!parent) return;

            const children = parent.querySelectorAll(childSelector);
            if (!children.length) return;

            gsap.set(children, {
                opacity: 0,
                y: o.y,
                x: o.x,
                scale: o.scale,
            });

            if (o.immediate) {
                gsap.to(children, {
                    opacity: 1,
                    y: 0,
                    x: 0,
                    scale: 1,
                    duration: o.duration,
                    delay: o.delay,
                    ease: o.ease,
                    stagger: o.stagger,
                });
            } else {
                const st = ScrollTrigger.create({
                    trigger: parent,
                    start: o.start,
                    once: o.once,
                    onEnter: () => {
                        gsap.to(children, {
                            opacity: 1,
                            y: 0,
                            x: 0,
                            scale: 1,
                            duration: o.duration,
                            delay: o.delay,
                            ease: o.ease,
                            stagger: o.stagger,
                        });
                    },
                });
                triggers.push(st);
            }
        });
    }

    /**
     * Animate elements directly (not scroll-triggered).
     * Useful for tab-switch re-animations.
     */
    function animate(
        selector: string | Element | NodeListOf<Element>,
        opts: StaggerOptions = {},
    ) {
        const o = { stagger: 0, ...defaults, ...opts };

        let targets: gsap.TweenTarget;
        if (typeof selector === "string") {
            const els = document.querySelectorAll(selector);
            if (els.length === 0) return;
            targets = els;
        } else {
            if (!selector || (selector as any).length === 0) return;
            targets = selector;
        }

        gsap.fromTo(
            targets,
            { opacity: 0, y: o.y, x: o.x, scale: o.scale },
            {
                opacity: 1,
                y: 0,
                x: 0,
                scale: 1,
                duration: o.duration,
                delay: o.delay,
                ease: o.ease,
                stagger: o.stagger,
                overwrite: true,
            },
        );
    }

    onUnmounted(() => {
        triggers.forEach((st) => st.kill());
        triggers.length = 0;
    });

    return { reveal, stagger, animate };
}
