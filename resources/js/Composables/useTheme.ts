import { ref, watch, onMounted } from "vue";

const isDark = ref(false);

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

    // Toggle theme function
    const toggleTheme = () => {
        isDark.value = !isDark.value;
        if (isDark.value) {
            document.documentElement.classList.add("dark");
            localStorage.setItem("theme", "dark");
        } else {
            document.documentElement.classList.remove("dark");
            localStorage.setItem("theme", "light");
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
