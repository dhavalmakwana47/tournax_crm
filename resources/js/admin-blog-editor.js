import { Editor } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import { Placeholder } from '@tiptap/extensions';

function initAdminBlogEditor() {
    const mountEl = document.getElementById('adminTiptapEditor');
    const hiddenInput = document.getElementById('contentHiddenInput');
    const toolbarEl = document.getElementById('adminTiptapToolbar');
    const statsEl = document.getElementById('adminEditorStats');

    if (!mountEl || !hiddenInput) {
        return;
    }

    const updateStats = (text) => {
        if (!statsEl) return;
        const clean = text.trim();
        const chars = clean.length;
        const words = clean ? clean.split(/\s+/).length : 0;
        const mins = Math.max(1, Math.ceil(words / 200));
        statsEl.textContent = `${words} words · ${chars} chars · ~${mins} min read`;
    };

    const editor = new Editor({
        element: mountEl,
        extensions: [
            StarterKit.configure({
                heading: { levels: [1, 2, 3] },
                link: {
                    openOnClick: false,
                    autolink: true,
                    defaultProtocol: 'https',
                },
            }),
            Placeholder.configure({
                placeholder: 'Write your esports article, meta breakdown, scrim guide, or organizer playbook...',
            }),
        ],
        content: hiddenInput.value || '',
        editorProps: {
            attributes: {
                class: 'tx-tiptap-prose focus:outline-none',
            },
        },
        onUpdate: ({ editor: ed }) => {
            hiddenInput.value = ed.isEmpty ? '' : ed.getHTML();
            updateStats(ed.getText());
            refreshToolbar();
        },
        onSelectionUpdate: () => {
            refreshToolbar();
        },
    });

    const actions = {
        paragraph: () => editor.chain().focus().setParagraph().run(),
        h1: () => editor.chain().focus().toggleHeading({ level: 1 }).run(),
        h2: () => editor.chain().focus().toggleHeading({ level: 2 }).run(),
        h3: () => editor.chain().focus().toggleHeading({ level: 3 }).run(),
        bold: () => editor.chain().focus().toggleBold().run(),
        italic: () => editor.chain().focus().toggleItalic().run(),
        underline: () => editor.chain().focus().toggleUnderline().run(),
        strike: () => editor.chain().focus().toggleStrike().run(),
        bulletList: () => editor.chain().focus().toggleBulletList().run(),
        orderedList: () => editor.chain().focus().toggleOrderedList().run(),
        blockquote: () => editor.chain().focus().toggleBlockquote().run(),
        codeBlock: () => editor.chain().focus().toggleCodeBlock().run(),
        hr: () => editor.chain().focus().setHorizontalRule().run(),
        undo: () => editor.chain().focus().undo().run(),
        redo: () => editor.chain().focus().redo().run(),
        link: () => {
            const prevUrl = editor.getAttributes('link').href || '';
            const nextUrl = window.prompt('Enter URL (leave empty to remove link):', prevUrl);
            if (nextUrl === null) return;
            const trimmed = nextUrl.trim();
            if (trimmed === '') {
                editor.chain().focus().extendMarkRange('link').unsetLink().run();
                return;
            }
            const normalized = /^(https?:\/\/|\/)/i.test(trimmed) ? trimmed : `https://${trimmed}`;
            editor.chain().focus().extendMarkRange('link').setLink({ href: normalized }).run();
        },
    };

    const isActiveMap = {
        paragraph: () => editor.isActive('paragraph'),
        h1: () => editor.isActive('heading', { level: 1 }),
        h2: () => editor.isActive('heading', { level: 2 }),
        h3: () => editor.isActive('heading', { level: 3 }),
        bold: () => editor.isActive('bold'),
        italic: () => editor.isActive('italic'),
        underline: () => editor.isActive('underline'),
        strike: () => editor.isActive('strike'),
        bulletList: () => editor.isActive('bulletList'),
        orderedList: () => editor.isActive('orderedList'),
        blockquote: () => editor.isActive('blockquote'),
        codeBlock: () => editor.isActive('codeBlock'),
        link: () => editor.isActive('link'),
    };

    const refreshToolbar = () => {
        if (!toolbarEl) return;
        toolbarEl.querySelectorAll('[data-tiptap-action]').forEach((btn) => {
            const key = btn.getAttribute('data-tiptap-action');
            const checker = isActiveMap[key];
            if (checker) {
                btn.classList.toggle('is-active', checker());
            }
        });
    };

    if (toolbarEl) {
        toolbarEl.querySelectorAll('[data-tiptap-action]').forEach((btn) => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                const action = btn.getAttribute('data-tiptap-action');
                if (actions[action]) {
                    actions[action]();
                    refreshToolbar();
                }
            });
        });
    }

    updateStats(editor.getText());
    refreshToolbar();
}

document.addEventListener('DOMContentLoaded', initAdminBlogEditor);

