(() => {
  const editorForm = document.querySelector('#form-editor');
  if (!editorForm) return;
  let fields = Array.isArray(window.formBuilderInitial) ? window.formBuilderInitial : [];
  let editingIndex = -1;
  const list = document.querySelector('#field-list');
  const empty = document.querySelector('#field-empty');
  const dialog = document.querySelector('#field-dialog');
  const configForm = document.querySelector('#field-config');
  const optionsBox = document.querySelector('#cfg-options');
  const typeSelect = document.querySelector('#cfg-type');
  const slug = document.querySelector('#form-slug');
  const title = document.querySelector('#form-title');
  const toSlug = (s) => s.toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 180);
  const toName = (s) => s.toLowerCase().trim().replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, '').slice(0, 100);
  let slugTouched = Boolean(slug.value);
  slug.addEventListener('input', () => { slugTouched = true; slug.value = toSlug(slug.value); });
  title.addEventListener('input', () => { if (!slugTouched) slug.value = toSlug(title.value); });
  document.querySelectorAll('[data-command]').forEach((button) => button.addEventListener('click', () => {
    document.querySelector('#description-editor').focus();
    const value = button.dataset.command === 'createLink' ? prompt('Enter a web address (https://…) or email link (mailto:…).') : (button.dataset.value || null);
    if (button.dataset.command !== 'createLink' || value) document.execCommand(button.dataset.command, false, value);
  }));
  const typeLabel = (t) => ({textarea:'Textarea','datetime-local':'Date & time',checkboxes:'Multiple checkbox',select:'Dropdown',phone:'Phone',hidden:'Hidden field'}[t] || t.charAt(0).toUpperCase()+t.slice(1));
  function render() {
    list.innerHTML = '';
    empty.classList.toggle('hidden', fields.length > 0);
    fields.forEach((field, index) => {
      const card = document.createElement('article'); card.draggable = true; card.dataset.index = index;
      card.className = 'flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-center';
      card.innerHTML = `<button type="button" class="drag-grip cursor-grab rounded-lg bg-slate-100 px-3 py-2 text-slate-500" aria-label="Drag to reorder">☷</button><div class="min-w-0 flex-1"><div class="flex flex-wrap items-center gap-2"><h3 class="font-bold text-slate-900"></h3><span class="type-pill rounded-full bg-slate-100 px-2 py-1 text-[11px] font-semibold text-slate-600"></span><span class="required-pill rounded-full bg-rose-50 px-2 py-1 text-[11px] font-semibold text-rose-700"></span></div><p class="field-name mt-1 text-xs text-slate-500"></p></div><div class="flex gap-2"><button type="button" data-action="edit" class="rounded-lg border px-3 py-2 text-xs font-bold">Edit</button><button type="button" data-action="copy" class="rounded-lg border px-3 py-2 text-xs font-bold">Duplicate</button><button type="button" data-action="delete" class="rounded-lg border border-rose-200 px-3 py-2 text-xs font-bold text-rose-700">Delete</button></div>`;
      card.querySelector('h3').textContent = field.label; card.querySelector('.type-pill').textContent = typeLabel(field.type);
      card.querySelector('.required-pill').textContent = field.required ? 'Required' : 'Optional'; card.querySelector('.required-pill').classList.toggle('hidden', !field.required);
      card.querySelector('.field-name').textContent = `${field.name || ''}${field.active ? '' : ' · Inactive'}`;
      card.addEventListener('dragstart', (e) => { e.dataTransfer.setData('text/plain', String(index)); card.classList.add('opacity-50'); });
      card.addEventListener('dragend', () => card.classList.remove('opacity-50'));
      card.addEventListener('dragover', (e) => e.preventDefault());
      card.addEventListener('drop', (e) => { e.preventDefault(); const from=Number(e.dataTransfer.getData('text/plain'));const [item]=fields.splice(from,1);fields.splice(index,0,item);render(); });
      card.querySelectorAll('[data-action]').forEach((button) => button.addEventListener('click', () => {
        if (button.dataset.action==='edit') openField(index);
        if (button.dataset.action==='copy') { const copy=JSON.parse(JSON.stringify(fields[index]));copy.id=0;copy.name=uniqueName(copy.name+'_copy');copy.label += ' copy';fields.splice(index+1,0,copy);render(); }
        if (button.dataset.action==='delete' && confirm(`Delete “${field.label}”? Existing submission answers will be retained.`)) { fields.splice(index,1);render(); }
      }));
      list.append(card);
    });
  }
  function uniqueName(base) { let name=toName(base)||'field', n=2;while(fields.some((f,i)=>i!==editingIndex&&f.name===name)){name=`${toName(base)||'field'}_${n++}`;}return name; }
  function addOption(item={label:'',value:''}) { const row=document.createElement('div');row.className='grid grid-cols-[1fr_1fr_auto_auto_auto] gap-2';row.innerHTML='<input aria-label="Option label" placeholder="Option label" class="opt-label rounded-lg border-slate-300 text-sm"><input aria-label="Option value" placeholder="option_value" class="opt-value rounded-lg border-slate-300 text-sm"><button type="button" aria-label="Move option up" class="opt-up rounded-lg border px-2">↑</button><button type="button" aria-label="Move option down" class="opt-down rounded-lg border px-2">↓</button><button type="button" aria-label="Remove option" class="opt-remove rounded-lg border px-3 text-rose-700">×</button>';row.querySelector('.opt-label').value=item.label||'';row.querySelector('.opt-value').value=item.value||'';row.querySelector('.opt-label').addEventListener('input',()=>{if(!row.querySelector('.opt-value').dataset.touched)row.querySelector('.opt-value').value=toName(row.querySelector('.opt-label').value);});row.querySelector('.opt-value').addEventListener('input',()=>row.querySelector('.opt-value').dataset.touched='1');row.querySelector('.opt-remove').addEventListener('click',()=>row.remove());row.querySelector('.opt-up').addEventListener('click',()=>{if(row.previousElementSibling)optionsBox.insertBefore(row,row.previousElementSibling);});row.querySelector('.opt-down').addEventListener('click',()=>{if(row.nextElementSibling)optionsBox.insertBefore(row.nextElementSibling,row);});optionsBox.append(row); }
  function updateTypeVisibility() { const t=typeSelect.value;document.querySelectorAll('.cfg-validation').forEach(el=>el.classList.add('hidden'));if(['text','textarea','password','phone'].includes(t))document.querySelectorAll('.cfg-text').forEach(el=>el.classList.remove('hidden'));if(t==='number'){document.querySelectorAll('.cfg-number').forEach(el=>el.classList.remove('hidden'));document.querySelectorAll('.cfg-text').forEach(el=>el.classList.add('hidden'));}if(t==='file')document.querySelectorAll('.cfg-file').forEach(el=>el.classList.remove('hidden'));document.querySelector('#cfg-options-wrap').classList.toggle('hidden',!['select','radio','checkboxes'].includes(t));document.querySelector('#cfg-placeholder').closest('div').classList.toggle('hidden',t==='hidden'||t==='checkbox');document.querySelector('#cfg-default').closest('div').classList.toggle('hidden',t==='file'); }
  typeSelect.addEventListener('change',updateTypeVisibility);
  function openField(index=-1) {
    editingIndex=index;const f=index<0?{id:0,label:'',name:'',type:'text',placeholder:'',help:'',default:'',required:false,active:true,min_length:'',max_length:'',min:'',max:'',step:'any',max_mb:5,extensions:'jpg, jpeg, png, pdf',options:[]}:fields[index];
    document.querySelector('#field-dialog-title').textContent=index<0?'Add a field':'Edit field';
    typeSelect.value=f.type||'text';for(const [key,id] of Object.entries({label:'cfg-label',name:'cfg-name',placeholder:'cfg-placeholder',help:'cfg-help',default:'cfg-default',min_length:'cfg-min-length',max_length:'cfg-max-length',min:'cfg-min',max:'cfg-max',step:'cfg-step',max_mb:'cfg-max-mb',extensions:'cfg-extensions'}))document.getElementById(id).value=f[key]??'';
    document.querySelector('#cfg-required').checked=Boolean(f.required);document.querySelector('#cfg-active').checked=f.active!==false;optionsBox.innerHTML='';(f.options||[]).forEach(addOption);if(['select','radio','checkboxes'].includes(f.type)&&!(f.options||[]).length)addOption();updateTypeVisibility();dialog.showModal();document.querySelector('#cfg-label').focus();
  }
  document.querySelector('#cfg-label').addEventListener('input',()=>{const name=document.querySelector('#cfg-name');if(!name.dataset.touched)name.value=toName(document.querySelector('#cfg-label').value);});
  document.querySelector('#cfg-name').addEventListener('input',(e)=>e.currentTarget.dataset.touched='1');
  document.querySelector('#add-field').addEventListener('click',()=>openField());document.querySelector('#option-add').addEventListener('click',()=>addOption());
  document.querySelector('#field-save').addEventListener('click',()=>{
    if(!configForm.reportValidity())return;
    const type=typeSelect.value,label=document.querySelector('#cfg-label').value.trim();const name=uniqueName(document.querySelector('#cfg-name').value||label);
    const options=[...optionsBox.children].map(row=>({label:row.querySelector('.opt-label').value.trim(),value:toName(row.querySelector('.opt-value').value||row.querySelector('.opt-label').value)})).filter(o=>o.label&&o.value);
    if(['select','radio','checkboxes'].includes(type)&&!options.length){alert('Add at least one option.');return;}
    const previous=editingIndex<0?null:fields[editingIndex];
    if(previous&&previous.type!==type&&Number(previous.response_count)>0&&!confirm(`This field has ${previous.response_count} saved responses. Changing its type may affect how older answers are read. Continue?`))return;
    const f={id:editingIndex<0?0:fields[editingIndex].id,response_count:previous?.response_count||0,label,name,type,placeholder:document.querySelector('#cfg-placeholder').value.trim(),help:document.querySelector('#cfg-help').value.trim(),default:document.querySelector('#cfg-default').value,required:document.querySelector('#cfg-required').checked,active:document.querySelector('#cfg-active').checked,min_length:document.querySelector('#cfg-min-length').value,max_length:document.querySelector('#cfg-max-length').value,min:document.querySelector('#cfg-min').value,max:document.querySelector('#cfg-max').value,step:document.querySelector('#cfg-step').value,max_mb:document.querySelector('#cfg-max-mb').value,extensions:document.querySelector('#cfg-extensions').value,options};
    if(editingIndex<0)fields.push(f);else fields[editingIndex]=f;dialog.close();render();
  });
  document.querySelector('#field-close').addEventListener('click',()=>dialog.close());document.querySelector('#field-cancel').addEventListener('click',()=>dialog.close());
  editorForm.addEventListener('submit',(event)=>{if(event.submitter?.value==='published'&&!confirm('Publish this form? Visitors will be able to access and submit it.')){event.preventDefault();return;}document.querySelector('#fields-json').value=JSON.stringify(fields);document.querySelector('#description-input').value=document.querySelector('#description-editor').innerHTML;});
  render();
})();
