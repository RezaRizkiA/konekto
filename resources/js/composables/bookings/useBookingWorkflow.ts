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

export interface BookingMeetingLinkPayload {
  meeting_link: string;
  meeting_platform?: string | null;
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
  const expertActionError = ref<string | null>(null);
  const expertActionSuccess = ref<string | null>(null);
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
  const canApproveBooking = computed<boolean>(() => hasAvailableAction("approve_booking"));
  const canRejectBooking = computed<boolean>(() => hasAvailableAction("reject_booking"));
  const canManageMeetingLink = computed<boolean>(() => hasAvailableAction("manage_meeting_link"));
  const canCompleteSession = computed<boolean>(() => hasAvailableAction("complete_session"));
  const canProposeReschedule = computed<boolean>(() => hasAvailableAction("propose_reschedule"));
  const canDecideReschedule = computed<boolean>(() => hasAvailableAction("decide_reschedule"));
  const canAdminReviewWorkflow = computed<boolean>(() => hasAvailableAction("admin_review_workflow"));
  const contactSupportDisabledReason = computed<string | null>(() => actionByKey("contact_support")?.disabledReason ?? null);
  const rescheduleDisabledReason = computed<string | null>(() => actionByKey("request_reschedule")?.disabledReason ?? null);
  const refundDisabledReason = computed<string | null>(() => actionByKey("request_refund")?.disabledReason ?? null);
  const meetingLinkDisabledReason = computed<string | null>(() => actionByKey("manage_meeting_link")?.disabledReason ?? null);
  const completeSessionDisabledReason = computed<string | null>(() => actionByKey("complete_session")?.disabledReason ?? null);
  const proposeRescheduleDisabledReason = computed<string | null>(() => actionByKey("propose_reschedule")?.disabledReason ?? null);
  const decideRescheduleDisabledReason = computed<string | null>(() => actionByKey("decide_reschedule")?.disabledReason ?? null);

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

    if (
      payload.reason.trim().length < 10 ||
      !payload.requested_appointment_date ||
      !payload.requested_start_time ||
      !payload.requested_end_time
    ) {
      rescheduleError.value = "Tanggal, jam, dan alasan reschedule wajib diisi.";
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
      rescheduleSuccess.value = "Request reschedule dikirim ke konsultan.";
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
      const routeName = booking.viewerRole === "expert"
        ? "expert.reschedule-requests.approve"
        : "bookings.reschedule-requests.approve";

      await axios.post(route(routeName, { rescheduleRequest: rescheduleRequestId }));
      rescheduleSuccess.value = "Request reschedule disetujui. Jadwal sesi diperbarui.";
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
      const routeName = booking.viewerRole === "expert"
        ? "expert.reschedule-requests.decline"
        : "bookings.reschedule-requests.decline";

      await axios.post(route(routeName, { rescheduleRequest: rescheduleRequestId }), {
        note,
      });
      rescheduleSuccess.value = "Request reschedule ditolak.";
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

  const submitExpertRedirectAction = (
    routeName: string,
    data: Record<string, string | number | boolean | null | undefined>,
    successMessage: string,
    fallbackError: string,
    method: "post" | "put" = "post",
  ): Promise<void> =>
    new Promise((resolve) => {
      if (isSubmittingWorkflow.value) {
        resolve();
        return;
      }

      let waitingForBookingReload = false;
      let isResolved = false;
      const finishSubmission = (): void => {
        if (isResolved) {
          return;
        }

        isResolved = true;
        isSubmittingWorkflow.value = false;
        resolve();
      };

      isSubmittingWorkflow.value = true;
      expertActionError.value = null;
      expertActionSuccess.value = null;

      router[method](route(routeName, { appointment: booking.id }), data, {
        preserveScroll: true,
        onSuccess: () => {
          expertActionSuccess.value = successMessage;
          workflowSuccess.value = successMessage;
          workflowError.value = null;
          waitingForBookingReload = true;
          router.reload({
            only: ["booking"],
            onFinish: finishSubmission,
          });
        },
        onError: (errors) => {
          const firstError = Object.values(errors)[0];
          expertActionError.value = typeof firstError === "string"
            ? firstError
            : fallbackError;
          workflowError.value = expertActionError.value;
        },
        onFinish: () => {
          if (!waitingForBookingReload) {
            finishSubmission();
          }
        },
      });
    });

  const approveBooking = async (): Promise<void> => {
    if (!canApproveBooking.value) {
      return;
    }

    await submitExpertRedirectAction(
      "expert.appointments.approve",
      {},
      "Booking berhasil dikonfirmasi.",
      "Gagal mengonfirmasi booking.",
    );
  };

  const rejectBooking = async (reason: string): Promise<void> => {
    if (!canRejectBooking.value) {
      return;
    }

    if (reason.trim().length < 10) {
      expertActionError.value = "Alasan penolakan minimal 10 karakter.";
      return;
    }

    await submitExpertRedirectAction(
      "expert.appointments.reject",
      { reason: reason.trim() },
      "Booking ditolak dan support case dibuka.",
      "Gagal menolak booking.",
    );
  };

  const updateMeetingLink = async (payload: BookingMeetingLinkPayload): Promise<void> => {
    if (!canManageMeetingLink.value) {
      return;
    }

    await submitExpertRedirectAction(
      "expert.appointments.meeting-link.update",
      {
        meeting_link: payload.meeting_link,
        meeting_platform: payload.meeting_platform ?? null,
      },
      "Link meeting berhasil disimpan.",
      "Gagal menyimpan link meeting.",
      "put",
    );
  };

  const completeSession = async (): Promise<void> => {
    if (!canCompleteSession.value) {
      return;
    }

    await submitExpertRedirectAction(
      "expert.appointments.complete",
      {},
      "Sesi berhasil diselesaikan.",
      "Gagal menyelesaikan sesi.",
    );
  };

  const proposeReschedule = async (
    payload: BookingRescheduleRequestPayload,
  ): Promise<void> => {
    if (!canProposeReschedule.value || isSubmittingWorkflow.value) {
      return;
    }

    if (
      payload.reason.trim().length < 10 ||
      !payload.requested_appointment_date ||
      !payload.requested_start_time ||
      !payload.requested_end_time
    ) {
      rescheduleError.value = "Tanggal, jam, dan alasan proposal reschedule wajib diisi.";
      workflowError.value = rescheduleError.value;
      return;
    }

    isSubmittingWorkflow.value = true;

    try {
      await axios.post(route("expert.appointments.reschedule-proposals.store", { appointment: booking.id }), {
        reason: payload.reason.trim(),
        requested_appointment_date: payload.requested_appointment_date,
        requested_start_time: payload.requested_start_time,
        requested_end_time: payload.requested_end_time,
      });
      rescheduleSuccess.value = "Proposal reschedule dikirim ke user.";
      rescheduleError.value = null;
      workflowSuccess.value = rescheduleSuccess.value;
      workflowError.value = null;
      router.reload({ only: ["booking"] });
    } catch (error) {
      rescheduleError.value = workflowErrorMessage(
        "Gagal mengirim proposal reschedule.",
        error,
      );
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
    expertActionError,
    expertActionSuccess,
    isSubmittingWorkflow,
    canContactSupport,
    canRequestReschedule,
    canRequestRefund,
    canApproveBooking,
    canRejectBooking,
    canManageMeetingLink,
    canCompleteSession,
    canProposeReschedule,
    canDecideReschedule,
    canAdminReviewWorkflow,
    contactSupportDisabledReason,
    rescheduleDisabledReason,
    refundDisabledReason,
    meetingLinkDisabledReason,
    completeSessionDisabledReason,
    proposeRescheduleDisabledReason,
    decideRescheduleDisabledReason,
    createSupportCase,
    requestReschedule,
    proposeReschedule,
    approveReschedule,
    declineReschedule,
    requestRefund,
    approveBooking,
    rejectBooking,
    updateMeetingLink,
    completeSession,
  };
};
