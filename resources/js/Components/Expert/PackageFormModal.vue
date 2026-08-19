<script setup lang="ts">
import { computed, ref, watch } from "vue";
import { useForm } from "@inertiajs/vue3";
import {
    CalendarDays,
    Check,
    ClipboardList,
    Loader2,
    Package,
    Plus,
    Trash2,
    X,
} from "lucide-vue-next";
import InputError from "@/Components/InputError.vue";
import RichTextEditor from "@/Components/Shared/RichTextEditor.vue";
import { useFormErrorHandler } from "@/Composables/useFormErrorHandler";
import { useValidator } from "@/Composables/useValidator";
import { htmlToPlainText, packageItemSchema } from "@/Schemas/expert";

export interface PackageFormData {
    id?: number;
    subcategory_id: number | string;
    name: string;
    description: string;
    duration_minutes: number | string;
    price: number | string;
    pre_consultation_questions: string[];
    is_active: boolean;
    sort_order: number;
}

const props = withDefaults(
    defineProps<{
        isOpen: boolean;
        isEditing: boolean;
        packageItem?: any | null;
        subcategories: Array<{
            id: number;
            name: string;
            category_name?: string;
        }>;
        defaultSubcategoryId?: number | string;
        packagesCount?: number;
        storeUrl?: string;
        updateUrl?: string;
    }>(),
    {
        packageItem: null,
        defaultSubcategoryId: "",
        packagesCount: 0,
        storeUrl: "",
        updateUrl: "",
    },
);

const emit = defineEmits<{
    (e: "close"): void;
    (e: "save-success", subcategoryId: number): void;
}>();

const newQuestionInput = ref<string>("");

const form = useForm<PackageFormData>({
    id: undefined,
    subcategory_id: "",
    name: "",
    description: "",
    duration_minutes: 60,
    price: "",
    pre_consultation_questions: [],
    is_active: true,
    sort_order: 0,
});

const { clearErrorOnBlur, getError } = useFormErrorHandler(form);

// Counts the visible plain text of the description — the same rule the
// packageItemSchema validation uses — so the displayed counter can never
// disagree with the client-side validation (see htmlToPlainText in expert.ts).
const descriptionCharCount = computed(() => htmlToPlainText(form.description).length);

const durationPresets = [30, 45, 60, 90, 120];

watch(
    () => props.isOpen,
    (open) => {
        if (open) {
            if (props.isEditing && props.packageItem) {
                form.id = props.packageItem.id;
                form.name = props.packageItem.name || "";
                form.subcategory_id =
                    props.packageItem.subcategory_id ||
                    props.defaultSubcategoryId ||
                    props.subcategories[0]?.id ||
                    "";
                form.description = props.packageItem.description || "";
                form.duration_minutes =
                    props.packageItem.duration_minutes ||
                    props.packageItem.durationMinutes ||
                    60;
                form.price = props.packageItem.price || "";
                form.pre_consultation_questions = [
                    ...(props.packageItem.pre_consultation_questions ||
                        props.packageItem.preConsultationQuestions ||
                        []),
                ];
                form.is_active =
                    props.packageItem.is_active ??
                    props.packageItem.isActive ??
                    true;
                form.sort_order =
                    props.packageItem.sort_order ??
                    props.packageItem.sortOrder ??
                    0;
            } else {
                form.id = undefined;
                form.name = "";
                const defaultSub = props.defaultSubcategoryId || props.subcategories[0]?.id;
                form.subcategory_id = defaultSub ? Number(defaultSub) : "";
                form.description = "";
                form.duration_minutes = 60;
                form.price = "";
                form.pre_consultation_questions = [];
                form.is_active = true;
                form.sort_order = props.packagesCount;
            }
            form.clearErrors();
        }
    },
    { immediate: true },
);

const addQuestion = (): void => {
    const trimmed = newQuestionInput.value.trim();
    if (trimmed) {
        form.pre_consultation_questions.push(trimmed);
        newQuestionInput.value = "";
    }
};

const removeQuestion = (index: number): void => {
    form.pre_consultation_questions.splice(index, 1);
};

const { validate } = useValidator();

const submitForm = (): void => {
    const isValid = validate(form, packageItemSchema, {
        subcategory_id:
            form.subcategory_id !== "" &&
            form.subcategory_id !== null &&
            form.subcategory_id !== undefined
                ? Number(form.subcategory_id)
                : undefined,
        name: form.name,
        description: form.description,
        duration_minutes: Number(form.duration_minutes),
        price: Number(form.price),
    });

if (!isValid) return;

    if (props.isEditing && props.packageItem) {
        form.put(
            props.updateUrl ||
                route("expert.packages.update", props.packageItem.id),
            {
                preserveScroll: true,
                onSuccess: () => {
                    emit("save-success", Number(form.subcategory_id));
                    emit("close");
                },
            },
        );
    } else {
        form.post(props.storeUrl || route("expert.packages.store"), {
            preserveScroll: true,
            onSuccess: () => {
                emit("save-success", Number(form.subcategory_id));
                emit("close");
            },
        });
    }
};
</script>

<template>
    <div
        v-if="props.isOpen"
        class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/60 backdrop-blur-sm p-4 transition-all duration-300"
    >
        <div
            class="relative w-full max-w-2xl max-h-[90vh] flex flex-col rounded-3xl border border-outline-variant bg-surface shadow-2xl overflow-hidden transition-all duration-300"
        >
            <!-- Header -->
            <div
                class="flex items-center justify-between border-b border-outline-variant bg-surface-container-low/40 px-6 py-5"
            >
                <div class="flex items-center gap-3">
                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-2xl bg-primary/10 text-primary"
                    >
                        <Package class="h-5 w-5" />
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-on-surface">
                            {{
                                props.isEditing
                                    ? "Edit Service Package"
                                    : "Add Service Package"
                            }}
                        </h3>
                        <p class="text-xs text-on-surface-variant">
                            Set the package name, duration, price, and service
                            details.
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    class="flex h-9 w-9 items-center justify-center rounded-xl text-on-surface-variant transition-colors hover:bg-surface-container-high hover:text-on-surface"
                    @click="emit('close')"
                >
                    <X class="h-5 w-5" />
                </button>
            </div>

            <!-- Form Body -->
            <form
                id="onboarding-package-form"
                @submit.prevent="submitForm"
                class="flex-1 overflow-y-auto p-6 space-y-6"
            >
                <!-- Name & Subcategory -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label
                            for="name"
                            class="block text-xs font-semibold text-on-surface mb-1.5"
                        >
                            Package Name <span class="text-error">*</span>
                        </label>
                        <input
                            id="name"
                            v-model="form.name"
                            type="text"
                            aria-required="true"
                            autocomplete="off"
                            placeholder="e.g. Digital Strategy Consultation"
                            class="w-full rounded-xl border border-outline-variant bg-surface p-3 text-xs text-on-surface focus:border-primary focus:ring-1 focus:ring-primary not-placeholder-shown:border-primary/50 not-placeholder-shown:bg-surface-container-lowest"
                            @blur="clearErrorOnBlur('name')"
                        />
                        <InputError :message="getError('name')" class="mt-1" />
                    </div>

                    <div>
                        <label
                            for="subcategory_id"
                            class="block text-xs font-semibold text-on-surface mb-1.5"
                        >
                            Consultation Service
                            <span class="text-error">*</span>
                        </label>
                        <select
                            id="subcategory_id"
                            v-model="form.subcategory_id"
                            aria-required="true"
                            :class="[
                                'w-full rounded-xl border p-3 text-xs text-on-surface focus:border-primary focus:ring-1 focus:ring-primary transition-colors',
                                form.subcategory_id
                                    ? 'border-primary/50 bg-surface-container-lowest font-medium'
                                    : 'border-outline-variant bg-surface text-on-surface-variant'
                            ]"
                            @change="clearErrorOnBlur('subcategory_id')"
                            @blur="clearErrorOnBlur('subcategory_id')"
                        >
                            <option value="" disabled>Select Service</option>
                            <option
                                v-for="sc in props.subcategories"
                                :key="sc.id"
                                :value="sc.id"
                            >
                                {{ sc.name }}
                            </option>
                        </select>
                        <InputError
                            :message="getError('subcategory_id')"
                            class="mt-1"
                        />
                    </div>
                </div>

                <!-- Duration & Price -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label
                            for="duration_minutes"
                            class="block text-xs font-semibold text-on-surface mb-1.5"
                        >
                            Duration (Minutes) <span class="text-error">*</span>
                        </label>
                        <div class="flex items-center gap-2 mb-2">
                            <button
                                v-for="mins in durationPresets"
                                :key="mins"
                                type="button"
                                :class="[
                                    'rounded-lg px-2.5 py-1 text-xs font-medium transition-colors border',
                                    Number(form.duration_minutes) === mins
                                        ? 'bg-primary text-on-primary border-primary font-bold'
                                        : 'border-outline-variant bg-surface text-on-surface-variant hover:bg-surface-container-high',
                                ]"
                                @click="
                                    form.duration_minutes = mins;
                                    clearErrorOnBlur('duration_minutes');
                                "
                            >
                                {{ mins }} min
                            </button>
                        </div>
                        <input
                            id="duration_minutes"
                            v-model.number="form.duration_minutes"
                            type="number"
                            min="15"
                            max="480"
                            aria-required="true"
                            placeholder="60"
                            class="w-full rounded-xl border border-outline-variant bg-surface p-3 text-xs text-on-surface focus:border-primary focus:ring-1 focus:ring-primary not-placeholder-shown:border-primary/50 not-placeholder-shown:bg-surface-container-lowest"
                            @blur="clearErrorOnBlur('duration_minutes')"
                        />
                        <InputError
                            :message="getError('duration_minutes')"
                            class="mt-1"
                        />
                    </div>

                    <div>
                        <label
                            for="price"
                            class="block text-xs font-semibold text-on-surface mb-1.5"
                        >
                            Price (IDR) <span class="text-error">*</span>
                        </label>
                        <div class="relative">
                            <span
                                class="absolute left-3 top-3 text-xs font-bold text-on-surface-variant"
                                >Rp</span
                            >
                             <input
                                id="price"
                                v-model.number="form.price"
                                type="number"
                                min="10000"
                                max="100000000"
                                step="any"
                                aria-required="true"
                                placeholder="250000"
                                class="w-full rounded-xl border border-outline-variant bg-surface p-3 pl-9 text-xs text-on-surface focus:border-primary focus:ring-1 focus:ring-primary not-placeholder-shown:border-primary/50 not-placeholder-shown:bg-surface-container-lowest"
                                @blur="clearErrorOnBlur('price')"
                            />
                        </div>
                        <InputError :message="getError('price')" class="mt-1" />
                    </div>
                </div>

                <!-- Description RichText -->
                <div>
                    <div class="flex items-center justify-between gap-4">
                        <label
                            class="block text-xs font-semibold text-on-surface mb-1.5"
                        >
                            Description & Service Scope
                            <span class="text-error">*</span>
                        </label>
                        <span
                            class="text-xs text-on-surface-variant"
                            :class="{
                                'text-error':
                                    descriptionCharCount > 1000 ||
                                    (descriptionCharCount > 0 &&
                                        descriptionCharCount < 10),
                                'text-warning':
                                    descriptionCharCount >= 10 &&
                                    descriptionCharCount <= 50,
                                'text-success':
                                    descriptionCharCount > 50 &&
                                    descriptionCharCount <= 1000,
                            }"
                        >
                            {{ descriptionCharCount }} / 1000
                        </span>
                    </div>
                    <RichTextEditor
                        v-model="form.description"
                        placeholder="Describe the consultation scope: session format, topics covered, and the key deliverables the client will receive"
                        :character-limit="1000"
                        :min-characters="10"
                        :config="{
                            bold: true,
                            italic: true,
                            underline: false,
                            heading: false,
                            textAlign: false,
                            bulletList: true,
                            orderedList: true,
                            clearFormatting: true,
                            headingLevels: [],
                            showFooter: false,
                            maxHeight: 280,
                        }"
                        @blur="clearErrorOnBlur('description')"
                    />
                    <InputError
                        :message="getError('description')"
                        class="mt-1"
                    />
                </div>

                <!-- Pre-Consultation Questions -->
                <div
                    class="space-y-3 rounded-2xl border border-outline-variant bg-surface-container-low/30 p-4"
                >
                    <div class="flex items-center gap-2">
                        <ClipboardList class="h-4 w-4 text-primary" />
                        <h4 class="text-xs font-bold text-on-surface">
                            Pre-Consultation Questions (Optional)
                        </h4>
                    </div>

                    <div
                        v-if="form.pre_consultation_questions.length > 0"
                        class="space-y-2"
                    >
                        <div
                            v-for="(q, idx) in form.pre_consultation_questions"
                            :key="idx"
                            class="flex items-center justify-between gap-2 rounded-xl border border-outline-variant bg-surface p-2.5 text-xs text-on-surface"
                        >
                            <span class="font-medium"
                                >{{ idx + 1 }}. {{ q }}</span
                            >
                            <button
                                type="button"
                                class="text-error hover:text-red-700 transition-colors p-1"
                                @click="removeQuestion(idx)"
                            >
                                <Trash2 class="h-4 w-4" />
                            </button>
                        </div>
                    </div>

                    <div class="flex gap-2">
                        <input
                            v-model="newQuestionInput"
                            type="text"
                            placeholder="e.g. What is the main challenge you want to solve?"
                            class="flex-1 rounded-xl border border-outline-variant bg-surface p-2.5 text-xs text-on-surface focus:border-primary focus:ring-1 focus:ring-primary"
                            @keydown.enter.prevent="addQuestion"
                        />
                        <button
                            type="button"
                            class="flex items-center gap-1 rounded-xl bg-primary/10 px-3 py-2 text-xs font-semibold text-primary hover:bg-primary/20 transition-colors"
                            @click="addQuestion"
                        >
                            <Plus class="h-4 w-4" />
                            Add
                        </button>
                    </div>
                </div>
            </form>

            <!-- Footer -->
            <div
                class="flex items-center justify-end gap-3 border-t border-outline-variant bg-surface-container-low/40 px-6 py-4"
            >
                <button
                    type="button"
                    class="rounded-xl border border-outline-variant bg-surface px-4 py-2.5 text-xs font-semibold text-on-surface hover:bg-surface-container-high transition-colors"
                    @click="emit('close')"
                >
                    Cancel
                </button>
                <button
                    type="submit"
                    form="onboarding-package-form"
                    :disabled="form.processing"
                    class="flex items-center gap-2 rounded-xl bg-primary px-5 py-2.5 text-xs font-bold text-on-primary hover:bg-primary-hover disabled:opacity-50 transition-colors"
                >
                    <Loader2
                        v-if="form.processing"
                        class="h-4 w-4 animate-spin"
                    />
                    <span>{{
                        props.isEditing ? "Save Package" : "Add Package"
                    }}</span>
                </button>
            </div>
        </div>
    </div>
</template>
