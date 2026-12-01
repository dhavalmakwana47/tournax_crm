<template>
  <div
    :class="[
      'rounded-xl bg-canvas border transition-colors overflow-hidden',
      hasError
        ? 'border-red-500/70'
        : isFocused
          ? 'border-accent'
          : 'border-line',
    ]"
  >
    <!-- Formatting Toolbar -->
    <div
      v-if="editor"
      class="flex flex-wrap items-center gap-1 px-2.5 py-2 bg-surface/90 border-b border-line"
    >
      <!-- Block Headings -->
      <div class="flex items-center gap-0.5 pr-1.5 mr-1 border-r border-line">
        <button
          type="button"
          @click="editor.chain().focus().setParagraph().run()"
          :class="toolbarBtnClass(editor.isActive('paragraph'))"
          title="Normal text"
        >
          <span class="text-[11px] font-semibold px-0.5">P</span>
        </button>
        <button
          type="button"
          @click="editor.chain().focus().toggleHeading({ level: 1 }).run()"
          :class="toolbarBtnClass(editor.isActive('heading', { level: 1 }))"
          title="Heading 1"
        >
          <span class="text-[11px] font-bold">H1</span>
        </button>
        <button
          type="button"
          @click="editor.chain().focus().toggleHeading({ level: 2 }).run()"
          :class="toolbarBtnClass(editor.isActive('heading', { level: 2 }))"
          title="Heading 2"
        >
          <span class="text-[11px] font-bold">H2</span>
        </button>
        <button
          type="button"
          @click="editor.chain().focus().toggleHeading({ level: 3 }).run()"
          :class="toolbarBtnClass(editor.isActive('heading', { level: 3 }))"
          title="Heading 3"
        >
          <span class="text-[11px] font-bold">H3</span>
        </button>
      </div>

      <!-- Inline Styles -->
      <div class="flex items-center gap-0.5 pr-1.5 mr-1 border-r border-line">
        <button
          type="button"
          @click="editor.chain().focus().toggleBold().run()"
          :class="toolbarBtnClass(editor.isActive('bold'))"
          title="Bold (Ctrl+B)"
        >
          <i class="bi bi-type-bold text-sm"></i>
        </button>
        <button
          type="button"
          @click="editor.chain().focus().toggleItalic().run()"
          :class="toolbarBtnClass(editor.isActive('italic'))"
          title="Italic (Ctrl+I)"
        >
          <i class="bi bi-type-italic text-sm"></i>
        </button>
        <button
          type="button"
          @click="editor.chain().focus().toggleUnderline().run()"
          :class="toolbarBtnClass(editor.isActive('underline'))"
          title="Underline (Ctrl+U)"
        >
          <i class="bi bi-type-underline text-sm"></i>
        </button>
        <button
          type="button"
          @click="editor.chain().focus().toggleStrike().run()"
          :class="toolbarBtnClass(editor.isActive('strike'))"
          title="Strikethrough"
        >
          <i class="bi bi-type-strikethrough text-sm"></i>
        </button>
      </div>

      <!-- Lists & Blocks -->
      <div class="flex items-center gap-0.5 pr-1.5 mr-1 border-r border-line">
        <button
          type="button"
          @click="editor.chain().focus().toggleBulletList().run()"
          :class="toolbarBtnClass(editor.isActive('bulletList'))"
          title="Bullet list"
        >
          <i class="bi bi-list-ul text-sm"></i>
        </button>
        <button
          type="button"
          @click="editor.chain().focus().toggleOrderedList().run()"
          :class="toolbarBtnClass(editor.isActive('orderedList'))"
          title="Numbered list"
        >
          <i class="bi bi-list-ol text-sm"></i>
        </button>
        <button
          type="button"
          @click="editor.chain().focus().toggleBlockquote().run()"
          :class="toolbarBtnClass(editor.isActive('blockquote'))"
          title="Quote block"
        >
          <i class="bi bi-blockquote-left text-sm"></i>
        </button>
        <button
          type="button"
          @click="editor.chain().focus().setHorizontalRule().run()"
          :class="toolbarBtnClass(false)"
          title="Divider line"
        >
          <i class="bi bi-hr text-sm"></i>
        </button>
      </div>

      <!-- Link & Cleanup & History -->
      <div class="flex items-center gap-0.5">
        <button
          type="button"
          @click="toggleLinkPopover"
          :class="toolbarBtnClass(editor.isActive('link') || showLinkPopover)"
          title="Insert or edit link"
        >
          <i class="bi bi-link-45deg text-sm"></i>
        </button>
        <button
          type="button"
          @click="editor.chain().focus().unsetAllMarks().clearNodes().run()"
          :class="toolbarBtnClass(false)"
          title="Clear formatting"
        >
          <i class="bi bi-eraser text-sm"></i>
        </button>
        <button
          type="button"
          @click="editor.chain().focus().undo().run()"
          :disabled="!editor.can().undo()"
          :class="toolbarBtnClass(false, !editor.can().undo())"
          title="Undo"
        >
          <i class="bi bi-arrow-counterclockwise text-sm"></i>
        </button>
        <button
          type="button"
          @click="editor.chain().focus().redo().run()"
          :disabled="!editor.can().redo()"
          :class="toolbarBtnClass(false, !editor.can().redo())"
          title="Redo"
        >
          <i class="bi bi-arrow-clockwise text-sm"></i>
        </button>
      </div>
    </div>

    <!-- Inline Link Input Popover -->
    <div
      v-if="showLinkPopover && editor"
      class="flex flex-wrap items-center gap-2 px-3 py-2 bg-elevated/90 border-b border-line"
    >
      <input
        ref="linkInputRef"
        v-model="linkUrl"
        type="url"
        placeholder="https://discord.gg/your-server"
        @keydown.enter.prevent="applyLink"
        @keydown.esc.prevent="showLinkPopover = false"
        class="flex-1 min-w-[180px] px-2.5 py-1.5 bg-canvas border border-line rounded-lg text-xs text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-accent"
      />
      <button
        type="button"
        @click="applyLink"
        class="px-2.5 py-1.5 rounded-lg bg-accent hover:bg-accent-hover text-white text-xs font-medium transition-colors cursor-pointer"
      >
        Apply
      </button>
      <button
        v-if="editor.isActive('link')"
        type="button"
        @click="removeLink"
        class="px-2.5 py-1.5 rounded-lg bg-surface hover:bg-red-500/15 border border-line text-zinc-300 hover:text-red-300 text-xs transition-colors cursor-pointer"
      >
        Remove
      </button>
      <button
        type="button"
        @click="showLinkPopover = false"
        class="px-2 py-1.5 rounded-lg text-zinc-400 hover:text-zinc-200 text-xs cursor-pointer"
      >
        Cancel
      </button>
    </div>

    <!-- Editor Surface -->
    <div class="tournax-editor px-3.5 py-3 max-h-[460px] overflow-y-auto">
      <editor-content :editor="editor" class="tournax-prose" />
    </div>

    <!-- Subtle Shortcut Hint -->
    <div class="px-3 py-1.5 bg-surface/50 border-t border-line/70 flex flex-wrap items-center justify-between gap-2 text-[10px] text-zinc-500">
      <span>Supports headings, bold, lists, quotes &amp; links</span>
      <span class="hidden sm:inline">Tip: Type ## for headings or - for bullet lists</span>
    </div>
  </div>
</template>

<script setup>
import { nextTick, onBeforeUnmount, ref, watch } from 'vue';
import { Editor, EditorContent } from '@tiptap/vue-3';
import StarterKit from '@tiptap/starter-kit';
import { Placeholder } from '@tiptap/extensions';
import { toSafeHtml } from '../../Utils/richText';

const props = defineProps({
  modelValue: {
    type: String,
    default: '',
  },
  placeholder: {
    type: String,
    default: 'Write formatted content here...',
  },
  hasError: {
    type: Boolean,
    default: false,
  },
});

const emit = defineEmits(['update:modelValue', 'update:textLength']);

const isFocused = ref(false);
const showLinkPopover = ref(false);
const linkUrl = ref('');
const linkInputRef = ref(null);

const emitEditorState = (instance) => {
  if (!instance) return;
  const html = instance.isEmpty ? '' : instance.getHTML();
  const plainText = instance.getText({ blockSeparator: '\n' });
  emit('update:modelValue', html);
  emit('update:textLength', plainText.length);
};

const editor = new Editor({
  content: toSafeHtml(props.modelValue),
  extensions: [
    StarterKit.configure({
      heading: { levels: [1, 2, 3] },
      link: {
        openOnClick: false,
        autolink: true,
        HTMLAttributes: {
          rel: 'noopener noreferrer',
          target: '_blank',
        },
      },
    }),
    Placeholder.configure({
      placeholder: props.placeholder,
    }),
  ],
  onCreate: ({ editor: instance }) => {
    const plainText = instance.getText({ blockSeparator: '\n' });
    emit('update:textLength', plainText.length);
  },
  onFocus: () => {
    isFocused.value = true;
  },
  onBlur: () => {
    isFocused.value = false;
  },
  onUpdate: ({ editor: instance }) => {
    emitEditorState(instance);
  },
});

watch(
  () => props.modelValue,
  (nextValue) => {
    if (!editor) return;
    const currentHtml = editor.isEmpty ? '' : editor.getHTML();
    if (nextValue === currentHtml) return;

    const normalizedNext = nextValue ? toSafeHtml(nextValue) : '';
    if (normalizedNext === currentHtml) return;

    editor.commands.setContent(normalizedNext, { emitUpdate: false });
    emit('update:textLength', editor.getText({ blockSeparator: '\n' }).length);
  },
);

onBeforeUnmount(() => {
  editor?.destroy();
});

const toolbarBtnClass = (active, disabled = false) => [
  'inline-flex items-center justify-center min-w-[28px] h-7 px-1.5 rounded-lg text-xs transition-colors',
  disabled
    ? 'text-zinc-600 cursor-not-allowed opacity-50'
    : active
      ? 'bg-accent/20 text-blue-300 border border-accent/50 cursor-pointer'
      : 'text-zinc-300 hover:text-zinc-100 hover:bg-elevated border border-transparent cursor-pointer',
];

const toggleLinkPopover = async () => {
  if (!editor) return;
  showLinkPopover.value = !showLinkPopover.value;
  if (showLinkPopover.value) {
    linkUrl.value = editor.getAttributes('link').href || 'https://';
    await nextTick();
    linkInputRef.value?.focus();
    linkInputRef.value?.select();
  }
};

const applyLink = () => {
  if (!editor) return;
  const trimmed = linkUrl.value.trim();
  if (!trimmed || trimmed === 'https://') {
    removeLink();
    return;
  }

  const safeHref = /^(https?:\/\/|mailto:)/i.test(trimmed) ? trimmed : `https://${trimmed}`;
  editor.chain().focus().extendMarkRange('link').setLink({ href: safeHref }).run();
  showLinkPopover.value = false;
};

const removeLink = () => {
  if (!editor) return;
  editor.chain().focus().extendMarkRange('link').unsetLink().run();
  showLinkPopover.value = false;
  linkUrl.value = '';
};

const clear = () => {
  if (!editor) return;
  editor.commands.clearContent(true);
  showLinkPopover.value = false;
  emit('update:modelValue', '');
  emit('update:textLength', 0);
};

const focus = () => {
  editor?.commands.focus();
};

defineExpose({ clear, focus });
</script>

