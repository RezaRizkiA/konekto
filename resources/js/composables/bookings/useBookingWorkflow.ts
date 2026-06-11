import { computed, ref } from "vue";
import { router } from "@inertiajs/vue3";
import axios from "axios";
import type { BookingAvailableAction, BookingShow } from "@/types";

export interface BookingRescheduleRequestPayload {
  reason: string;
  requested_appointment_date?: string | null;
  requested_start_time?: string | null;
  requested_end_time?: string | null;
}

export interface BookingRefundRequestPayload {
  reason: string;
}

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

  const workflowErrorMessage = (fallback: string, error: unknown): string => {
    if (!axios.isAxiosError(error)) {
      return fallback;
    }

    const errors = error.response?.data?.errors;
    if (errors && typeof errors === "object") {
      const firstError = Object.values(errors).flat()[0];

      if (typeof firstError === "string") {
        return firstError;
      }
    }

    return typeof error.response?.data?.message === "string"
      ? error.response.data.message
      : fallback;
  };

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
    } catch (error) {
      workflowError.value = workflowErrorMessage(
        "Gagal membuka support case. Silakan coba lagi.",
        error,
      );
    } finally {
      isSubmittingWorkflow.value = false;
    }
  };

  const requestReschedule = async (
    payload: BookingRescheduleRequestPayload,
  ): Promise<void> => {
    if (!canRequestReschedule.value || isSubmittingWorkflow.value) {
      return;
    }

    if (payload.reason.trim().length < 10) {
      workflowError.value = "Alasan reschedule minimal 10 karakter.";
      workflowSuccess.value = null;
      return;
    }

    isSubmittingWorkflow.value = true;

    try {
      await axios.post(route("bookings.reschedule-requests.store", { appointment: booking.id }), {
        reason: payload.reason.trim(),
        requested_appointment_date: payload.requested_appointment_date || null,
        requested_start_time: payload.requested_start_time || null,
        requested_end_time: payload.requested_end_time || null,
      });
      workflowSuccess.value = "Request reschedule sudah dikirim ke support.";
      workflowError.value = null;
      router.reload({ only: ["booking"] });
    } catch (error) {
      workflowError.value = workflowErrorMessage(
        "Gagal mengirim request reschedule.",
        error,
      );
    } finally {
      isSubmittingWorkflow.value = false;
    }
  };

  const requestRefund = async (
    payload: BookingRefundRequestPayload,
  ): Promise<void> => {
    if (!canRequestRefund.value || isSubmittingWorkflow.value) {
      return;
    }

    if (payload.reason.trim().length < 10) {
      workflowError.value = "Alasan refund minimal 10 karakter.";
      workflowSuccess.value = null;
      return;
    }

    isSubmittingWorkflow.value = true;

    try {
      await axios.post(route("bookings.refund-requests.store", { appointment: booking.id }), {
        reason: payload.reason.trim(),
      });
      workflowSuccess.value = "Refund request sudah dikirim ke support.";
      workflowError.value = null;
      router.reload({ only: ["booking"] });
    } catch (error) {
      workflowError.value = workflowErrorMessage(
        "Gagal mengirim refund request.",
        error,
      );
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
