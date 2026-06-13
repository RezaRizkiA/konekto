<script setup lang="ts">
import { computed, onBeforeUnmount, watch } from "vue";
import { EditorContent, useEditor } from "@tiptap/vue-3";
import StarterKit from "@tiptap/starter-kit";
import TextAlign from "@tiptap/extension-text-align";
import Underline from "@tiptap/extension-underline";
import Placeholder from "@tiptap/extension-placeholder";
import CharacterCount from "@tiptap/extension-character-count";
import {
  AlignCenter,
  AlignJustify,
  AlignLeft,
  AlignRight,
  Bold,
  Eraser,
  Italic,
  List,
  ListOrdered,
  Type,
  Underline as UnderlineIcon,
} from "lucide-vue-next";

const props = withDefaults(defineProps<{
  modelValue: string;
  placeholder?: string;
  disabled?: boolean;
  characterLimit?: number;
}>(), {
  placeholder: "Tulis detail di sini...",
  disabled: false,
  characterLimit: 2000,
});

const emit = defineEmits<{
  "update:modelValue": [value: string];
}>();

interface ToolbarAction {
  label: string;
  icon: typeof Bold;
  active?: () => boolean;
  disabled?: () => boolean;
  run: () => void;
}

const editor = useEditor({
  content: props.modelValue || "",
  editable: !props.disabled,
  extensions: [
    StarterKit.configure({
      heading: {
        levels: [3, 4],
      },
    }),
    Underline,
    TextAlign.configure({
      types: ["heading", "paragraph"],
      alignments: ["left", "center", "right", "justify"],
    }),
    Placeholder.configure({
      placeholder: props.placeholder,
    }),
    CharacterCount.configure({
      limit: props.characterLimit,
    }),
  ],
  editorProps: {
    attributes: {
      class:
        "rich-text-editor-content min-h-56 px-4 py-3 text-sm leading-6 text-on-surface outline-none",
    },
  },
  onUpdate: ({ editor: currentEditor }) => {
    emit("update:modelValue", currentEditor.getHTML());
  },
});

const characterCount = computed<number>(() => {
  return editor.value?.storage.characterCount.characters() ?? 0;
});

const isOverLimit = computed<boolean>(() => {
  return characterCount.value > props.characterLimit;
});

const toolbarActions = computed<ToolbarAction[]>(() => {
  const currentEditor = editor.value;

  if (!currentEditor) {
    return [];
  }

  return [
    {
      label: "Bold",
      icon: Bold,
      active: () => currentEditor.isActive("bold"),
      run: () => currentEditor.chain().focus().toggleBold().run(),
    },
    {
      label: "Italic",
      icon: Italic,
      active: () => currentEditor.isActive("italic"),
      run: () => currentEditor.chain().focus().toggleItalic().run(),
    },
    {
      label: "Underline",
      icon: UnderlineIcon,
      active: () => currentEditor.isActive("underline"),
      run: () => currentEditor.chain().focus().toggleUnderline().run(),
    },
    {
      label: "Heading",
      icon: Type,
      active: () => currentEditor.isActive("heading", { level: 3 }),
      run: () => currentEditor.chain().focus().toggleHeading({ level: 3 }).run(),
    },
    {
      label: "Bullet list",
      icon: List,
      active: () => currentEditor.isActive("bulletList"),
      run: () => currentEditor.chain().focus().toggleBulletList().run(),
    },
    {
      label: "Numbered list",
      icon: ListOrdered,
      active: () => currentEditor.isActive("orderedList"),
      run: () => currentEditor.chain().focus().toggleOrderedList().run(),
    },
    {
      label: "Align left",
      icon: AlignLeft,
      active: () => currentEditor.isActive({ textAlign: "left" }),
      run: () => currentEditor.chain().focus().setTextAlign("left").run(),
    },
    {
      label: "Align center",
      icon: AlignCenter,
      active: () => currentEditor.isActive({ textAlign: "center" }),
      run: () => currentEditor.chain().focus().setTextAlign("center").run(),
    },
    {
      label: "Align right",
      icon: AlignRight,
      active: () => currentEditor.isActive({ textAlign: "right" }),
      run: () => currentEditor.chain().focus().setTextAlign("right").run(),
    },
    {
      label: "Justify",
      icon: AlignJustify,
      active: () => currentEditor.isActive({ textAlign: "justify" }),
      run: () => currentEditor.chain().focus().setTextAlign("justify").run(),
    },
    {
      label: "Clear formatting",
      icon: Eraser,
      run: () => currentEditor.chain().focus().unsetAllMarks().clearNodes().run(),
    },
  ];
});

watch(
  () => props.modelValue,
  (value) => {
    if (!editor.value || editor.value.getHTML() === value) {
      return;
    }

    editor.value.commands.setContent(value || "", { emitUpdate: false });
  },
);

watch(
  () => props.disabled,
  (disabled) => {
    editor.value?.setEditable(!disabled);
  },
);

onBeforeUnmount(() => {
  editor.value?.destroy();
});
</script>

<template>
  <div
    class="overflow-hidden rounded-lg border border-outline-variant bg-surface-container-lowest transition-colors focus-within:border-primary focus-within:ring-1 focus-within:ring-primary/30"
    :class="props.disabled ? 'opacity-70' : ''">
    <div class="flex flex-wrap items-center gap-1 border-b border-outline-variant bg-surface-container-low px-2 py-2">
      <button
        v-for="action in toolbarActions"
        :key="action.label"
        type="button"
        :disabled="props.disabled || action.disabled?.()"
        class="inline-flex h-8 w-8 items-center justify-center rounded-md text-on-surface-variant transition-colors hover:bg-surface-container-lowest hover:text-primary disabled:cursor-not-allowed disabled:opacity-50"
        :class="action.active?.() ? 'bg-primary/10 text-primary' : ''"
        :aria-label="action.label"
        :title="action.label"
        @click="action.run">
        <component :is="action.icon" class="h-4 w-4" />
      </button>
    </div>

    <EditorContent :editor="editor" />

    <div class="flex items-center justify-between gap-3 border-t border-outline-variant bg-surface-container-low px-3 py-2">
      <p class="text-xs text-on-surface-variant">
        Gunakan format seperlunya agar brief mudah dipindai expert.
      </p>
      <p
        class="shrink-0 text-xs font-medium"
        :class="isOverLimit ? 'text-error' : 'text-on-surface-variant'">
        {{ characterCount }}/{{ props.characterLimit }}
      </p>
    </div>
  </div>
</template>

<style scoped>
:deep(.rich-text-editor-content p) {
  margin: 0.5rem 0;
}

:deep(.rich-text-editor-content h3) {
  margin: 0.75rem 0 0.4rem;
  font-size: 1rem;
  font-weight: 700;
  line-height: 1.5;
}

:deep(.rich-text-editor-content h4) {
  margin: 0.75rem 0 0.4rem;
  font-size: 0.95rem;
  font-weight: 700;
  line-height: 1.5;
}

:deep(.rich-text-editor-content ul),
:deep(.rich-text-editor-content ol) {
  margin: 0.5rem 0;
  padding-left: 1.25rem;
}

:deep(.rich-text-editor-content ul) {
  list-style: disc;
}

:deep(.rich-text-editor-content ol) {
  list-style: decimal;
}

:deep(.rich-text-editor-content blockquote) {
  margin: 0.75rem 0;
  border-left: 3px solid var(--color-outline-variant);
  padding-left: 0.875rem;
  color: var(--color-on-surface-variant);
}

:deep(.rich-text-editor-content p.is-editor-empty:first-child::before) {
  color: var(--color-on-surface-variant);
  content: attr(data-placeholder);
  float: left;
  height: 0;
  pointer-events: none;
}
</style>
