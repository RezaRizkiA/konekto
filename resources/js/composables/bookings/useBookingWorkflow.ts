import { computed, ref } from "vue";
import { router } from "@inertiajs/vue3";
import axios from "axios";
import type { BookingAvailableAction, BookingShow } from "@/types";

export const useBookingWorkflow = (booking: BookingShow) => {
  const workflowError = ref<string | null>(null);
  const workflowSuccess = ref<string | null>(null);
  const isSubmittingWorkflow = ref<boolean>(false);

  const hasAvailableAction = (action: BookingAvailableAction): boolean => (
    booking.availableActions.includes(action)
  );

  const canContactSupport = computed<boolean>(() => hasAvailableAction("contact_support"));
  const canRequestReschedule = computed<boolean>(() => hasAvailableAction("request_reschedule"));
  const canRequestRefund = computed<boolean>(() => hasAvailableAction("request_refund"));

  const createSupportCase = async (
    type = "manual_support",
    description = "User meminta bantuan dari detail booking.",
  ): Promise<void> => {
    if (isSubmittingWorkflow.value || !canContactSupport.value) {
      return;
    }

    isSubmittingWorkflow.value = true;

    try {
      await axios.post(route("bookings.support-cases.store", { appointment: booking.id }), {
        type,
        description,
      });
      workflowSuccess.value = "Support case sudah dibuka.";
      workflowError.value = null;
      router.reload({ only: ["booking"] });
    } catch {
      workflowError.value = "Gagal membuka support case. Silakan coba lagi.";
    } finally {
      isSubmittingWorkflow.value = false;
    }
  };

  const requestReschedule = async (): Promise<void> => {
    if (!canRequestReschedule.value || isSubmittingWorkflow.value) {
      return;
    }

    const reason = window.prompt("Alasan dan usulan jadwal reschedule:");

    if (!reason || reason.trim().length < 10 || isSubmittingWorkflow.value) {
      return;
    }

    isSubmittingWorkflow.value = true;

    try {
      await axios.post(route("bookings.reschedule-requests.store", { appointment: booking.id }), {
        reason: reason.trim(),
      });
      workflowSuccess.value = "Request reschedule sudah dikirim ke support.";
      workflowError.value = null;
      router.reload({ only: ["booking"] });
    } catch {
      workflowError.value = "Gagal mengirim request reschedule.";
    } finally {
      isSubmittingWorkflow.value = false;
    }
  };

  const requestRefund = async (): Promise<void> => {
    if (!canRequestRefund.value || isSubmittingWorkflow.value) {
      return;
    }

    const reason = window.prompt("Alasan refund request:");

    if (!reason || reason.trim().length < 10 || isSubmittingWorkflow.value) {
      return;
    }

    isSubmittingWorkflow.value = true;

    try {
      await axios.post(route("bookings.refund-requests.store", { appointment: booking.id }), {
        reason: reason.trim(),
      });
      workflowSuccess.value = "Refund request sudah dikirim ke support.";
      workflowError.value = null;
      router.reload({ only: ["booking"] });
    } catch {
      workflowError.value = "Gagal mengirim refund request.";
    } finally {
      isSubmittingWorkflow.value = false;
    }
  };

  return {
    workflowError,
    workflowSuccess,
    isSubmittingWorkflow,
    canContactSupport,
    canRequestReschedule,
    canRequestRefund,
    createSupportCase,
    requestReschedule,
    requestRefund,
  };
};
