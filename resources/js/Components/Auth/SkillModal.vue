<script setup lang="ts">
import { ref, watch } from "vue";
import { ChevronDown, X, Check } from "lucide-vue-next";

// Interface untuk struktur data
interface Skill {
  id: number;
  name: string;
}
interface SubCategory {
  id: number;
  name: string;
  skills: Skill[];
}
interface Category {
  id: number;
  name: string;
  sub_categories: SubCategory[];
}

const props = defineProps<{
  show: boolean;
  categories: Category[];
  initialSelected: number[];
}>();

const emit = defineEmits(["close", "save"]);

const localSelected = ref<number[]>([]);
const expandedCategory = ref<string | null>(null);
const expandedSubCategory = ref<string | null>(null);

// Sinkronisasi data saat modal dibuka
watch(
  () => props.show,
  (isOpen) => {
    if (isOpen) {
      // Copy data dari form utama ke keranjang lokal modal
      localSelected.value = [...props.initialSelected];
      // Reset state accordion
      expandedCategory.value = null;
      expandedSubCategory.value = null;
    }
  }
);

const toggleSkill = (skillId: number) => {
  const index = localSelected.value.indexOf(skillId);
  if (index > -1) {
    localSelected.value.splice(index, 1);
  } else {
    // Batasi maksimal 10 skill
    if (localSelected.value.length < 10) {
      localSelected.value.push(skillId);
    }
  }
};

const isSelected = (skillId: number) => localSelected.value.includes(skillId);

const handleSave = () => {
  // Kirim data lokal ke komponen induk (RegisterExpert.vue)
  emit("save", localSelected.value);
};
</script>

<template>
  <div
    v-if="show"
    class="fixed inset-0 z-100 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4 animate-in fade-in duration-200"
  >
    <div
      class="bg-[#FDFCF8] border-4 border-black w-full max-w-2xl shadow-[8px_8px_0px_0px_#000] flex flex-col max-h-[90vh] animate-in zoom-in-95 duration-200"
    >
      <div class="flex items-center justify-between border-b-4 border-black p-5 bg-white">
        <div>
          <h2 class="text-2xl font-black uppercase tracking-tight">Select Expertise</h2>
          <p class="text-sm font-bold text-gray-500 uppercase tracking-widest mt-1">
            Selected: {{ localSelected.length }} / 10
          </p>
        </div>
        <button
          @click="emit('close')"
          class="p-2 border-2 border-transparent hover:border-black transition-colors hover:bg-red-100 group"
        >
          <X class="w-6 h-6 text-black group-hover:text-red-600" />
        </button>
      </div>

      <div class="overflow-y-auto p-6 space-y-4 bg-white flex-1">
        <div
          v-if="categories.length === 0"
          class="text-center py-8 border-2 border-dashed border-gray-300"
        >
          <p class="text-sm font-bold text-gray-500 uppercase tracking-widest">
            No categories available.
          </p>
        </div>

        <div
          v-for="category in categories"
          :key="category.id"
          class="border-2 border-black bg-gray-50 transition-all"
        >
          <button
            type="button"
            @click="
              expandedCategory = expandedCategory === category.name ? null : category.name
            "
            class="w-full flex items-center justify-between p-4 bg-white hover:bg-gray-50 transition-colors text-left border-b-2 border-transparent hover:border-black"
          >
            <span class="text-base font-black uppercase tracking-tight">{{
              category.name
            }}</span>
            <div
              class="border-2 border-black p-1 transition-transform"
              :class="
                expandedCategory === category.name
                  ? 'rotate-180 bg-black text-white'
                  : 'bg-white'
              "
            >
              <ChevronDown class="w-4 h-4" />
            </div>
          </button>

          <div
            v-show="expandedCategory === category.name"
            class="p-4 border-t-2 border-black bg-[#FDFCF8]"
          >
            <div
              v-for="subCategory in category.sub_categories"
              :key="subCategory.id"
              class="mb-4 last:mb-0"
            >
              <div
                class="flex items-center gap-2 mb-3 cursor-pointer"
                @click="
                  expandedSubCategory =
                    expandedSubCategory === subCategory.name ? null : subCategory.name
                "
              >
                <span class="w-2 h-2 bg-primary"></span>
                <h4 class="font-bold text-sm uppercase">{{ subCategory.name }}</h4>
              </div>

              <div
                v-show="expandedSubCategory === subCategory.name"
                class="flex flex-wrap gap-2 pl-4 animate-in fade-in slide-in-from-top-1"
              >
                <button
                  v-for="skill in subCategory.skills"
                  :key="skill.id"
                  type="button"
                  @click="toggleSkill(skill.id)"
                  class="px-4 py-2 text-xs font-bold uppercase tracking-wide border-2 transition-all shadow-[2px_2px_0px_0px_rgba(0,0,0,0.1)] hover:shadow-none hover:translate-x-0.5 hover:translate-y-0.5"
                  :class="
                    isSelected(skill.id)
                      ? 'bg-black border-black text-white'
                      : 'bg-white border-black text-black hover:bg-gray-100'
                  "
                >
                  {{ skill.name }}
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="border-t-4 border-black p-5 bg-gray-50 flex justify-end gap-4">
        <button
          type="button"
          @click="emit('close')"
          class="px-6 py-3 border-2 border-black font-bold uppercase tracking-widest hover:bg-white transition-colors"
        >
          Cancel
        </button>
        <button
          type="button"
          @click="handleSave"
          class="px-8 py-3 bg-primary text-white border-2 border-black font-black uppercase tracking-widest shadow-[4px_4px_0px_0px_#000] hover:shadow-[6px_6px_0px_0px_#000] hover:-translate-y-0.5 transition-all flex items-center gap-2"
        >
          <Check class="w-5 h-5" />
          Save Selection
        </button>
      </div>
    </div>
  </div>
</template>
