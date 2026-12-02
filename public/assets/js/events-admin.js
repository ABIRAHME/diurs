import { Editor } from 'https://esm.sh/@tiptap/core@2.11.5';
import StarterKit from 'https://esm.sh/@tiptap/starter-kit@2.11.5';
import Link from 'https://esm.sh/@tiptap/extension-link@2.11.5';
import Underline from 'https://esm.sh/@tiptap/extension-underline@2.11.5';

const form = document.querySelector('[data-event-editor]');
if (form) {
  const contentField = form.querySelector('[data-event-content]');
  const editorElement = form.querySelector('[data-event-wysiwyg]');
  const editor = new Editor({
    element: editorElement,
    extensions: [StarterKit, Underline, Link.configure({openOnClick: false, autolink: true, defaultProtocol: 'https'})],
    content: contentField.value,
    editorProps: {attributes: {class: 'events-wysiwyg', 'aria-label': 'Event description', role: 'textbox', 'aria-multiline': 'true'}},
  });
  form.querySelectorAll('[data-edit]').forEach((button) => button.addEventListener('click', () => {
    const action = button.dataset.edit;
    const chain = editor.chain().focus();
    if (action === 'link') {
      const current = editor.getAttributes('link').href || '';
      const href = window.prompt('Link URL', current || 'https://');
      if (href === null) return;
      if (!href.trim()) chain.extendMarkRange('link').unsetLink().run();
      else chain.extendMarkRange('link').setLink({href: href.trim()}).run();
      return;
    }
    const commands = {bold: 'toggleBold', italic: 'toggleItalic', underline: 'toggleUnderline', strike: 'toggleStrike', bulletList: 'toggleBulletList', orderedList: 'toggleOrderedList', blockquote: 'toggleBlockquote', undo: 'undo', redo: 'redo'};
    const command = commands[action]; if (command && typeof chain[command] === 'function') chain[command]().run();
  }));
  form.querySelectorAll('[data-block]').forEach((button) => button.addEventListener('click', () => {
    if (button.dataset.block === 'paragraph') editor.chain().focus().setParagraph().run();
    else editor.chain().focus().toggleHeading({level: Number(button.dataset.level || 2)}).run();
  }));
  form.querySelectorAll('[data-save]').forEach((button) => button.addEventListener('click', () => {form.querySelector('[data-event-intent]').value = button.dataset.save;}));
  form.addEventListener('submit', () => {contentField.value = editor.getHTML();});

  const type = form.querySelector('[data-event-type]');
  const dateFields = form.querySelector('[data-event-fields]');
  const dateInput = form.querySelector('[name="event_date"]');
  const updateType = () => {const story = type.value === 'success_story'; dateFields.style.display = story ? 'none' : ''; dateInput.required = !story;};
  type.addEventListener('change', updateType); updateType();

  const input = form.querySelector('[data-image-input]'); const previews = form.querySelector('[data-image-previews]');
  input.addEventListener('change', () => {
    previews.replaceChildren();
    [...input.files].slice(0, 8).forEach((file) => {
      const card = document.createElement('div'); card.className = 'overflow-hidden rounded-xl border border-slate-200 bg-white';
      const image = document.createElement('img'); image.className = 'aspect-[4/3] w-full object-cover'; image.alt = file.name; image.src = URL.createObjectURL(file);
      const caption = document.createElement('p'); caption.className = 'truncate p-2 text-xs text-slate-600'; caption.textContent = file.name;
      const alt = document.createElement('input'); alt.type = 'text'; alt.name = `image_alt[${[...input.files].indexOf(file)}]`; alt.placeholder = 'Describe this image'; alt.maxLength = 180; alt.className = 'w-full border-t border-slate-100 px-2 py-2 text-xs outline-none focus:border-diurs-500';
      card.append(image, caption, alt); previews.append(card);
    });
  });
}
