import { computed, ref } from "vue";
import { router } from "@inertiajs/vue3";
import axios from "axios";
import type { BookingAvailableAction, BookingAvailableActionKey, BookingShow } from "@/types";

export interface BookingSupportCasePayload {
  type?: "manual_support" | "expert_no_response" | "expert_rejected" | "reschedule_request" | "refund_request";
  category?: "expert_response" | "meeting_access" | "payment" | "technical_issue" | "refund" | "reschedule" | "other";
  description: string;
}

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
  const supportError = ref<string | null>(null);
  const supportSuccess = ref<string | null>(null);
  const rescheduleError = ref<string | null>(null);
  const rescheduleSuccess = ref<string | null>(null);
  const refundError = ref<string | null>(null);
  const refundSuccess = ref<string | null>(null);
  const isSubmittingWorkflow = ref<boolean>(false);

  const actionByKey = (action: BookingAvailableActionKey): BookingAvailableAction | undefined => (
    booking.availableActions.find((availableAction) => availableAction.key === action)
  );

  const hasAvailableAction = (action: BookingAvailableActionKey): boolean => (
    actionByKey(action)?.available === true
  );

  const canContactSupport = computed<boolean>(() => hasAvailableAction("contact_support"));
  const canRequestReschedule = computed<boolean>(() => hasAvailableAction("request_reschedule"));
  const canRequestRefund = computed<boolean>(() => hasAvailableAction("request_refund"));
  const contactSupportDisabledReason = computed<string | null>(() => actionByKey("contact_support")?.disabledReason ?? null);
  const rescheduleDisabledReason = computed<string | null>(() => actionByKey("request_reschedule")?.disabledReason ?? null);
  const refundDisabledReason = computed<string | null>(() => actionByKey("request_refund")?.disabledReason ?? null);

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

  const createSupportCase = async (payload: BookingSupportCasePayload): Promise<void> => {
    if (isSubmittingWorkflow.value || !canContactSupport.value) {
      return;
    }

    if (payload.description.trim().length < 10) {
      supportError.value = "Deskripsi support minimal 10 karakter.";
      supportSuccess.value = null;
      return;
    }

    isSubmittingWorkflow.value = true;

    try {
      await axios.post(route("bookings.support-cases.store", { appointment: booking.id }), {
        type: payload.type ?? "manual_support",
        category: payload.category ?? null,
        description: payload.description.trim(),
      });
      supportSuccess.value = "Support case sudah dikirim ke tim support.";
      supportError.value = null;
      workflowSuccess.value = supportSuccess.value;
      workflowError.value = null;
      router.reload({ only: ["booking"] });
    } catch (error) {
      supportError.value = workflowErrorMessage(
        "Gagal membuka support case. Silakan coba lagi.",
        error,
      );
      workflowError.value = supportError.value;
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
      rescheduleError.value = "Alasan reschedule minimal 10 karakter.";
      rescheduleSuccess.value = null;
      workflowError.value = rescheduleError.value;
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
      rescheduleSuccess.value = "Request reschedule sudah dikirim ke support.";
      rescheduleError.value = null;
      workflowSuccess.value = rescheduleSuccess.value;
      workflowError.value = null;
      router.reload({ only: ["booking"] });
    } catch (error) {
      rescheduleError.value = workflowErrorMessage(
        "Gagal mengirim request reschedule.",
        error,
      );
      workflowError.value = rescheduleError.value;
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
      refundError.value = "Alasan refund minimal 10 karakter.";
      refundSuccess.value = null;
      workflowError.value = refundError.value;
      workflowSuccess.value = null;
      return;
    }

    isSubmittingWorkflow.value = true;

    try {
      await axios.post(route("bookings.refund-requests.store", { appointment: booking.id }), {
        reason: payload.reason.trim(),
      });
      refundSuccess.value = "Refund request sudah dikirim ke support.";
      refundError.value = null;
      workflowSuccess.value = refundSuccess.value;
      workflowError.value = null;
      router.reload({ only: ["booking"] });
    } catch (error) {
      refundError.value = workflowErrorMessage(
        "Gagal mengirim refund request.",
        error,
      );
      workflowError.value = refundError.value;
    } finally {
      isSubmittingWorkflow.value = false;
    }
  };

  const approveReschedule = async (rescheduleRequestId: number): Promise<void> => {
    if (isSubmittingWorkflow.value) {
      return;
    }

    isSubmittingWorkflow.value = true;

    try {
      await axios.post(route("bookings.reschedule-requests.approve", { rescheduleRequest: rescheduleRequestId }));
      rescheduleSuccess.value = "Proposal reschedule disetujui. Jadwal booking sudah diperbarui.";
      rescheduleError.value = null;
      workflowSuccess.value = rescheduleSuccess.value;
      workflowError.value = null;
      router.reload({ only: ["booking"] });
    } catch (error) {
      rescheduleError.value = workflowErrorMessage("Gagal menyetujui proposal reschedule.", error);
      workflowError.value = rescheduleError.value;
    } finally {
      isSubmittingWorkflow.value = false;
    }
  };

  const declineReschedule = async (rescheduleRequestId: number, note: string | null = null): Promise<void> => {
    if (isSubmittingWorkflow.value) {
      return;
    }

    isSubmittingWorkflow.value = true;

    try {
      await axios.post(route("bookings.reschedule-requests.decline", { rescheduleRequest: rescheduleRequestId }), {
        note,
      });
      rescheduleSuccess.value = "Proposal reschedule ditolak.";
      rescheduleError.value = null;
      workflowSuccess.value = rescheduleSuccess.value;
      workflowError.value = null;
      router.reload({ only: ["booking"] });
    } catch (error) {
      rescheduleError.value = workflowErrorMessage("Gagal menolak proposal reschedule.", error);
      workflowError.value = rescheduleError.value;
    } finally {
      isSubmittingWorkflow.value = false;
    }
  };

  return {
    workflowError,
    workflowSuccess,
    supportError,
    supportSuccess,
    rescheduleError,
    rescheduleSuccess,
    refundError,
    refundSuccess,
    isSubmittingWorkflow,
    canContactSupport,
    canRequestReschedule,
    canRequestRefund,
    contactSupportDisabledReason,
    rescheduleDisabledReason,
    refundDisabledReason,
    createSupportCase,
    requestReschedule,
    approveReschedule,
    declineReschedule,
    requestRefund,
  };
};
