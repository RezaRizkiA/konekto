<script setup lang="ts">
import { computed, onBeforeUnmount, watch } from "vue";
import type { CSSProperties } from "vue";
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

type HeadingLevel = 1 | 2 | 3 | 4 | 5 | 6;

interface RichTextEditorConfig {
  /** Include bold formatting toolbar */
  bold?: boolean;
  /** Include italic formatting toolbar */
  italic?: boolean;
  /** Include underline formatting toolbar */
  underline?: boolean;
  /** Include heading toolbar (H3, H4) */
  heading?: boolean;
  /** Include text alignment toolbar */
  textAlign?: boolean;
  /** Include bullet list toolbar */
  bulletList?: boolean;
  /** Include ordered list toolbar */
  orderedList?: boolean;
  /** Include clear formatting toolbar */
  clearFormatting?: boolean;
  /** Available heading levels */
  headingLevels?: HeadingLevel[];
  /** Enable minimum character validation */
  minCharacters?: number;
  /** Character count limit */
  characterLimit?: number;
  /** Placeholder text */
  placeholder?: string;
  /** Whether the editor is disabled */
  disabled?: boolean;
  /** Whether to show the bottom footer bar */
  showFooter?: boolean;
  /** Custom footer helper text */
  footerText?: string;
  /** Whether to show character count in footer */
  showCharacterCount?: boolean;
  /** Max height (px) of the editable area. When set, it scrolls vertically once taller. */
  maxHeight?: number;
}

const props = withDefaults(defineProps<{
  modelValue: string;
  placeholder?: string;
  disabled?: boolean;
  characterLimit?: number;
  minCharacters?: number;
  config?: Partial<RichTextEditorConfig>;
}>(), {
  placeholder: "Tulis detail di sini...",
  disabled: false,
  characterLimit: 2000,
  minCharacters: 0,
  config: () => ({}),
});

const defaultConfig: RichTextEditorConfig = {
  bold: true,
  italic: true,
  underline: true,
  heading: true,
  textAlign: true,
  bulletList: true,
  orderedList: true,
  clearFormatting: true,
  headingLevels: [3, 4],
  showFooter: true,
  showCharacterCount: true,
  footerText: "Gunakan format seperlunya agar brief mudah dipindai expert.",
};

const mergedConfig = computed<RichTextEditorConfig>(() => ({
  ...defaultConfig,
  ...props.config,
}));

// Wrap editor with max-height + vertical scroll when a maxHeight is configured,
// so content taller than the wrapper scrolls instead of growing the layout.
const editorWrapStyle = computed<CSSProperties | undefined>(() =>
  mergedConfig.value.maxHeight
    ? { maxHeight: `${mergedConfig.value.maxHeight}px`, overflowY: "auto" }
    : undefined,
);

const emit = defineEmits<{
  "update:modelValue": [value: string];
  "character-count": [count: number];
  "blur": [];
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
      heading: mergedConfig.value.heading ? {
        levels: mergedConfig.value.headingLevels || [3, 4],
      } : false,
    }),
    mergedConfig.value.underline ? Underline : undefined,
    mergedConfig.value.textAlign ? TextAlign.configure({
      types: ["heading", "paragraph"],
      alignments: ["left", "center", "right", "justify"],
    }) : undefined,
    Placeholder.configure({
      placeholder: props.placeholder,
    }),
    CharacterCount.configure({
      limit: props.characterLimit,
    }),
  ].filter(Boolean) as any[],
  editorProps: {
    attributes: {
      class:
        "rich-text-editor-content min-h-56 px-4 py-3 text-sm leading-6 text-on-surface outline-none",
    },
    handleDOMEvents: {
      blur: () => {
        emit("blur");
        return false;
      },
    },
  },
  onUpdate: ({ editor: currentEditor }) => {
    const html = currentEditor.getHTML();
    const count = currentEditor.storage.characterCount.characters();
    emit("update:modelValue", html);
    emit("character-count", count);
  },
});

const characterCount = computed<number>(() => {
  return editor.value?.storage.characterCount.characters() ?? 0;
});

watch(
  characterCount,
  (newCount) => {
    emit("character-count", newCount);
  },
  { immediate: true },
);

const isOverLimit = computed<boolean>(() => {
  return characterCount.value > props.characterLimit;
});

const isBelowMin = computed<boolean>(() => {
  return props.minCharacters > 0 && characterCount.value < props.minCharacters;
});

const characterStatus = computed<{
  count: number;
  limit: number;
  min: number;
  overLimit: boolean;
  belowMin: boolean;
  status: 'success' | 'warning' | 'error';
}>(() => ({
  count: characterCount.value,
  limit: props.characterLimit,
  min: props.minCharacters,
  overLimit: isOverLimit.value,
  belowMin: isBelowMin.value,
  status: isOverLimit.value ? 'error' : isBelowMin.value ? 'warning' : 'success',
}));

const toolbarActions = computed<ToolbarAction[]>(() => {
  const currentEditor = editor.value;

  if (!currentEditor) {
    return [];
  }

  const actions: ToolbarAction[] = [];

  // Bold toolbar action
  if (mergedConfig.value.bold) {
    actions.push({
      label: "Bold",
      icon: Bold,
      active: () => currentEditor.isActive("bold"),
      run: () => currentEditor.chain().focus().toggleBold().run(),
    });
  }

  // Italic toolbar action
  if (mergedConfig.value.italic) {
    actions.push({
      label: "Italic",
      icon: Italic,
      active: () => currentEditor.isActive("italic"),
      run: () => currentEditor.chain().focus().toggleItalic().run(),
    });
  }

  // Underline toolbar action
  if (mergedConfig.value.underline) {
    actions.push({
      label: "Underline",
      icon: UnderlineIcon,
      active: () => currentEditor.isActive("underline"),
      run: () => currentEditor.chain().focus().toggleUnderline().run(),
    });
  }

  // Heading toolbar action
  if (mergedConfig.value.heading && mergedConfig.value.headingLevels?.length) {
    actions.push({
      label: "Heading",
      icon: Type,
      active: () => currentEditor.isActive("heading", { level: mergedConfig.value.headingLevels![0] }),
      run: () => currentEditor.chain().focus().toggleHeading({ level: mergedConfig.value.headingLevels![0] }).run(),
    });
  }

  // Bullet list toolbar action
  if (mergedConfig.value.bulletList) {
    actions.push({
      label: "Bullet list",
      icon: List,
      active: () => currentEditor.isActive("bulletList"),
      run: () => currentEditor.chain().focus().toggleBulletList().run(),
    });
  }

  // Ordered list toolbar action
  if (mergedConfig.value.orderedList) {
    actions.push({
      label: "Numbered list",
      icon: ListOrdered,
      active: () => currentEditor.isActive("orderedList"),
      run: () => currentEditor.chain().focus().toggleOrderedList().run(),
    });
  }

  // Text alignment toolbar actions
  if (mergedConfig.value.textAlign) {
    actions.push(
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
      }
    );
  }

  // Clear formatting toolbar action
  if (mergedConfig.value.clearFormatting) {
    actions.push({
      label: "Clear formatting",
      icon: Eraser,
      run: () => currentEditor.chain().focus().unsetAllMarks().clearNodes().run(),
    });
  }

  return actions;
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

    <div :style="editorWrapStyle">
      <EditorContent :editor="editor" />
    </div>

    <div
      v-if="mergedConfig.showFooter"
      class="flex items-center justify-between gap-3 border-t border-outline-variant bg-surface-container-low px-3 py-2">
      <p class="text-xs text-on-surface-variant">
        {{ mergedConfig.footerText }}
      </p>
      <p
        v-if="mergedConfig.showCharacterCount"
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
