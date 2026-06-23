import { ref } from "vue";
import { router } from "@inertiajs/vue3";

const isLoggingOut = ref<boolean>(false);

export const useLogout = () => {
  const logout = (): void => {
    if (isLoggingOut.value) {
      return;
    }

    isLoggingOut.value = true;

    router.post(route("logout"), {}, {
      preserveScroll: true,
      replace: true,
      onFinish: () => {
        isLoggingOut.value = false;
      },
    });
  };

  return {
    isLoggingOut,
    logout,
  };
};
