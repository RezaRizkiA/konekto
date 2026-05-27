import { ref, onMounted } from "vue";

const isDark = ref(false);

/**
 * Apply the theme change to the DOM.
 * Uses the "no-transitions" trick: temporarily disable ALL CSS transitions
 * so the browser doesn't try to animate hundreds of elements individually.
 * The View Transitions API handles the smooth visual cross-fade instead.
 */
const applyTheme = (dark: boolean) => {
    // 1. Disable all CSS transitions to prevent per-element animation jank
    document.documentElement.classList.add("no-transitions");

    // 2. Apply the theme class change
    isDark.value = dark;
    if (dark) {
        document.documentElement.classList.add("dark");
        localStorage.setItem("theme", "dark");
    } else {
        document.documentElement.classList.remove("dark");
        localStorage.setItem("theme", "light");
    }

    // 3. Force a reflow so all styles compute instantly without transitions
    document.documentElement.offsetHeight;

    // 4. Re-enable transitions after a microtask (next frame)
    requestAnimationFrame(() => {
        document.documentElement.classList.remove("no-transitions");
    });
};

export function useTheme() {
    // Initialize theme based on localStorage or system preference
    const initTheme = () => {
        if (
            localStorage.getItem("theme") === "dark" ||
            (!("theme" in localStorage) &&
                window.matchMedia("(prefers-color-scheme: dark)").matches)
        ) {
            isDark.value = true;
            document.documentElement.classList.add("dark");
        } else {
            isDark.value = false;
            document.documentElement.classList.remove("dark");
        }
    };

    // Toggle theme using View Transitions API for smooth, performant switching.
    // 1. View Transitions: captures screenshot → applies changes → cross-fades (single GPU op)
    // 2. No-transitions trick: disables per-element CSS transitions during the switch
    // Result: smooth visual transition with near-zero INP regardless of DOM size.
    const toggleTheme = () => {
        const newDark = !isDark.value;

        // Use View Transitions API if supported (Chrome 111+, Safari 18+)
        if (document.startViewTransition) {
            document.startViewTransition(() => {
                applyTheme(newDark);
            });
        } else {
            // Fallback: still use no-transitions trick for instant swap
            applyTheme(newDark);
        }
    };

    // Watch for system preference changes
    onMounted(() => {
        initTheme();

        window
            .matchMedia("(prefers-color-scheme: dark)")
            .addEventListener("change", (event) => {
                if (!localStorage.getItem("theme")) {
                    if (event.matches) {
                        isDark.value = true;
                        document.documentElement.classList.add("dark");
                    } else {
                        isDark.value = false;
                        document.documentElement.classList.remove("dark");
                    }
                }
            });
    });

    return {
        isDark,
        toggleTheme,
    };
}
