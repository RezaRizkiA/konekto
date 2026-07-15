<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import Modal from '@/Components/Modal.vue';
import { ref } from 'vue';

const props = defineProps<{
  show: boolean;
  appointmentId: number;
  userName: string;
  currentLink?: string;
  currentPlatform?: string;
}>();

const emit = defineEmits(['close']);

const form = useForm({
  meeting_link: props.currentLink || '',
  meeting_platform: props.currentPlatform || 'other',
});

const submit = () => {
  form.put(route('expert.appointments.meeting-link.update', props.appointmentId), {
    preserveScroll: true,
    onSuccess: () => {
      emit('close');
    },
  });
};
</script>

<template>
  <Modal :show="show" max-width="md" @close="emit('close')">
    <div class="p-6">
      <h2 class="text-lg font-bold text-gray-900 mb-2">
        Siapkan Link Rapat
      </h2>
      <p class="text-sm text-gray-600 mb-4">
        Masukkan link meeting untuk sesi konsultasi Anda dengan <span class="font-semibold text-gray-900">{{ userName }}</span>.
      </p>

      <form @submit.prevent="submit" class="space-y-4">
        <div>
          <label for="meeting_platform" class="block text-sm font-medium text-gray-700 mb-1">
            Platform Meeting
          </label>
          <select
            id="meeting_platform"
            v-model="form.meeting_platform"
            class="w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
            <option value="zoom">Zoom</option>
            <option value="google_meet">Google Meet</option>
            <option value="microsoft_teams">Microsoft Teams</option>
            <option value="other">Lainnya / Tautan Kustom</option>
          </select>
          <span v-if="form.errors.meeting_platform" class="text-xs text-red-600 mt-1 block">
            {{ form.errors.meeting_platform }}
          </span>
        </div>

        <div>
          <label for="meeting_link" class="block text-sm font-medium text-gray-700 mb-1">
            Tautan Link Meeting (URL)
          </label>
          <input
            type="url"
            id="meeting_link"
            v-model="form.meeting_link"
            placeholder="https://zoom.us/j/... atau https://meet.google.com/..."
            required
            class="w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
          <span v-if="form.errors.meeting_link" class="text-xs text-red-600 mt-1 block">
            {{ form.errors.meeting_link }}
          </span>
        </div>

        <div class="flex justify-end gap-3 pt-3">
          <button
            type="button"
            @click="emit('close')"
            class="px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded-lg border border-gray-300 transition">
            Batal
          </button>
          <button
            type="submit"
            :disabled="form.processing"
            class="px-5 py-2 text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 rounded-lg shadow-sm transition">
            Simpan Link
          </button>
        </div>
      </form>
    </div>
  </Modal>
</template>
