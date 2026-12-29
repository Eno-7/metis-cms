(()=>{
 const form=document.querySelector('#sourceForm'),code=form.elements.source,lines=form.querySelector('pre');
 const panel=form.querySelector('#livePanel'),frame=form.querySelector('#liveFrame'),state=form.querySelector('#liveState');
 const divider=form.querySelector('#divider'),width=form.querySelector('#widthChoice');
 let changed=false,timer,request;
 function updatePreview(){
   clearTimeout(timer);
   request?.abort();
   if(panel.hidden)return;
   state.textContent='Güncelleniyor…';
   timer=setTimeout(async()=>{
     request=new AbortController();
     try{
       const response=await fetch(form.querySelector('[name=preview]').formAction,{method:'POST',body:new FormData(form),signal:request.signal});
       const html=await response.text();
       if(!response.ok){state.textContent=response.status===422?html:'Önizleme yüklenemedi';return}
       frame.srcdoc=html;
       state.textContent='Canlı önizleme';
     }catch(error){if(error.name!=='AbortError')state.textContent='Önizleme yüklenemedi'}
   },330);
 }
 function setMode(mode){
   panel.hidden=mode==='code';
   form.classList.toggle('codeOnly',panel.hidden);
   form.querySelectorAll('[data-mode]').forEach(btn=>btn.setAttribute('aria-pressed',String(btn.dataset.mode===mode)));
   localStorage.themeEditorMode=mode;
   updatePreview();
 }
 form.querySelectorAll('[data-mode]').forEach(btn=>btn.onclick=()=>setMode(btn.dataset.mode));
 width.onchange=()=>frame.style.width=width.value;
 form.querySelector('#reloadPreview').onclick=updatePreview;
 function resize(value){
   const h=Math.max(160,Math.min(innerHeight*.75,value));
   frame.style.height=h+'px';
   localStorage.themePreviewHeight=h;
   divider.setAttribute('aria-valuenow',Math.round(h));
 }
 divider.onpointerdown=e=>divider.setPointerCapture(e.pointerId);
 divider.onpointermove=e=>{if(divider.hasPointerCapture(e.pointerId))resize(e.clientY-frame.getBoundingClientRect().top)};
 divider.onkeydown=e=>{if(['ArrowDown','ArrowUp'].includes(e.key)){e.preventDefault();resize(frame.offsetHeight+(e.key==='ArrowDown'?20:-20))}};
 if(localStorage.themePreviewHeight)resize(Number(localStorage.themePreviewHeight));
 setMode(localStorage.themeEditorMode==='code'?'code':'split');
 function refresh(){
   updatePreview();
   changed=form.dataset.unsaved==='1'||code.value!==code.defaultValue;
   form.querySelector('#dirty').textContent=changed?'Kaydedilmedi':'';
   lines.textContent=code.value.split('\n').map((_,i)=>i+1).join('\n');
   lines.scrollTop=code.scrollTop;
 }
 function cursor(){
   const before=code.value.slice(0,code.selectionStart).split('\n');
   document.querySelector('#cursor').textContent='Satır '+before.length+' · Sütun '+(before.at(-1).length+1);
 }
 function insert(text){code.focus();code.setRangeText(text,code.selectionStart,code.selectionEnd,'end');refresh();cursor()}
 document.querySelectorAll('.var').forEach(button=>button.onclick=()=>insert(button.textContent));
 code.oninput=refresh;code.onscroll=()=>lines.scrollTop=code.scrollTop;
 code.onkeyup=code.onclick=cursor;
 code.onkeydown=e=>{if(e.key==='Tab'&&!e.shiftKey){e.preventDefault();insert('    ')}};
 document.addEventListener('keydown',e=>{if((e.metaKey||e.ctrlKey)&&e.key.toLowerCase()==='s'){e.preventDefault();form.querySelector('[name=save]').click()}});
 form.addEventListener('closeFile',event=>{
   if(changed&&!confirm('Kaydedilmemiş değişiklikler kaybolacak. Sekme kapatılsın mı?')){
     event.preventDefault();
     return;
   }
   changed=false;
 });
 window.addEventListener('beforeunload',e=>{if(changed){e.preventDefault();e.returnValue=''}});
 form.onsubmit=e=>{if(e.submitter?.name!=='preview')changed=false};
 refresh();cursor();
})();
(()=>{
 const $=s=>document.querySelector(s),space=$('.themeWorkspace'),tree=$('.tree'),files=[...tree.querySelectorAll('[data-file]')],dirs=[...tree.querySelectorAll('[data-folder]')],search=$('.fileSearch input'),code=$('.codeBox textarea'),layer=$('#highlight');
 const prefix='mor.editor.'+tree.dataset.design+'.',active=files.find(a=>a.classList.contains('selected'));
 function tab(name){
   for(const b of tree.querySelectorAll('[data-panel]')){
     b.setAttribute('aria-pressed',b.dataset.panel===name);
     document.getElementById(b.dataset.panel).hidden=b.dataset.panel!==name;
   }
 }
 for(const b of tree.querySelectorAll('[data-panel]'))b.onclick=()=>tab(b.dataset.panel);
 for(const dir of dirs){
   const key=prefix+'folder.'+dir.dataset.folder;
   dir.open=dir.contains(active)||localStorage[key]!=='closed';
   dir.ontoggle=()=>{if(!search.value)localStorage[key]=dir.open?'open':'closed';$('#collapseTree').textContent=dirs.some(d=>d.open)?'Tümünü daralt':'Tümünü aç'};
 }
 $('#collapseTree').onclick=()=>{const state=!dirs.some(d=>d.open);dirs.forEach(d=>d.open=state)};
 $('#toggleTree').onclick=()=>space.classList.toggle('hideTree');
 search.oninput=()=>{
   const q=search.value.toLowerCase().trim();
   files.forEach(a=>a.hidden=!a.dataset.file.toLowerCase().includes(q));
   dirs.forEach(d=>{d.hidden=!d.querySelector('a:not([hidden])');if(q)d.open=true});
   $('#noFiles').hidden=files.some(a=>!a.hidden);
 };
 search.onkeydown=e=>{if(e.key==='Enter')files.find(a=>!a.hidden)?.click()};
 const tabs=$('#fileTabs'),key=prefix+'recent';
 const links=new Map(files.map(a=>[a.dataset.file,a]));
 const current=active.dataset.file;
 const opened=[...new Set((localStorage[key]||'').split('|'))].filter(path=>links.has(path));
 if(!opened.includes(current))opened.push(current);
 function closeTab(path){
   const index=opened.indexOf(path);
   if(index<0)return;
   if(path===current&&!$('#sourceForm').dispatchEvent(new Event('closeFile',{cancelable:true})))return;
   opened.splice(index,1);
   localStorage[key]=opened.join('|');
   if(path===current){
     const next=opened[index]||opened[index-1];
     location.replace(next?links.get(next).href:'?page=themes');
   }else{
     renderTabs();
   }
 }
 function renderTabs(){
   tabs.replaceChildren();
   localStorage[key]=opened.join('|');
   const names=opened.map(path=>path.split('/').pop());
   opened.forEach((path,index)=>{
     const tab=document.createElement('div'),link=links.get(path).cloneNode(false);
     const name=names[index];
     link.textContent=names.indexOf(name)===names.lastIndexOf(name)?name:path;
     link.title=path;
     if(path===current)link.setAttribute('aria-current','page');
     const close=document.createElement('button');
     close.type='button';
     close.textContent='×';
     close.title=path+' sekmesini kapat';
     close.setAttribute('aria-label',close.title);
     close.onclick=()=>closeTab(path);
     tab.append(link,close);
     tabs.append(tab);
   });
   const selected=tabs.querySelector('.selected').parentElement;
   tabs.scrollLeft=selected.offsetLeft-(tabs.clientWidth-selected.offsetWidth)/2;
 }
 renderTabs();
 window.addEventListener('pageshow',event=>{
   if(event.persisted){
     const paths=localStorage[key].split('|').filter(path=>links.has(path));
     if(!paths.includes(current))paths.push(current);
     opened.splice(0,opened.length,...paths);
     renderTabs();
   }
 });
 const listing=$('#directories');
 listing.scrollTop=Math.max(0,active.getBoundingClientRect().top-listing.getBoundingClientRect().top-listing.clientHeight/2);
 const find=$('#searchCode'),term=find.querySelector('input'),count=find.querySelector('span');
 function match(direction){
   const text=code.value.toLowerCase(),q=term.value.toLowerCase();
   if(!q){count.textContent='';return}
   const all=[];let pos=0;
   while((pos=text.indexOf(q,pos))>=0){all.push(pos);pos+=q.length}
   if(!all.length){count.textContent='Sonuç yok';return}
   let i=direction<0?all.findLastIndex(n=>n<code.selectionStart):all.findIndex(n=>n>=code.selectionEnd);
   if(i<0)i=direction<0?all.length-1:0;
   const n=all[i];code.focus();code.setSelectionRange(n,n+q.length);
   const before=code.value.slice(0,n).split('\n');
   code.scrollTop=Math.max(0,before.length*24-code.clientHeight/2);
   code.scrollLeft=Math.max(0,before.at(-1).length*8.43-code.clientWidth/2);
   count.textContent=(i+1)+' / '+all.length;
 }
 $('#findCode').onclick=()=>{find.hidden=false;term.focus();term.select()};
 const [prev,next,close]=find.querySelectorAll('button');
 prev.onclick=()=>match(-1);next.onclick=()=>match(1);close.onclick=()=>{find.hidden=true;code.focus()};
 term.onkeydown=e=>{if(e.key==='Enter'){e.preventDefault();match(e.shiftKey?-1:1)}};
 $('#focusCode').onclick=()=>{
   const enter=space.classList.toggle('focused');
   $('#focusCode').textContent=enter?'Odaktan çık':'Odak modu';
   if(enter){space.dataset.previous=$('[data-mode][aria-pressed=true]').dataset.mode;$('[data-mode=code]').click()}
   else $('[data-mode='+space.dataset.previous+']').click();
 };
 document.addEventListener('keydown',e=>{
   if(e.key==='Escape'){if(!find.hidden)close.click();else if(space.classList.contains('focused'))$('#focusCode').click()}
   if(!e.metaKey&&!e.ctrlKey)return;
   if(e.key==='p'){e.preventDefault();space.classList.remove('hideTree');tab('explorer');search.focus();search.select()}
   if(e.key==='f'){e.preventDefault();$('#findCode').click()}
 });
 function sync(){layer.scrollTop=code.scrollTop;layer.scrollLeft=code.scrollLeft}
 function highlight(){
   const esc=s=>s.replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;');
   const text=esc(code.value);
   layer.innerHTML=text.replace(/&lt;!--[\s\S]*?--&gt;|\/\*[\s\S]*?\*\/|\{\{[^{}\n]+\}\}|&lt;\/?[\w-]+|&gt;|"[^"\n]*"|'[^'\n]*'|#[\da-f]{3,8}\b|[\w-]+(?=\s*:)/gi,m=>{
     const cls=m.startsWith('{{')?'tpl':m.startsWith('/*')||m.startsWith('&lt;!--')?'comment':/^["'#]/.test(m)?'string':'tag';
     return '<span class="'+cls+'">'+m+'</span>';
   })+'\n';
   sync();
 }
 code.addEventListener('scroll',sync);
 code.addEventListener('input',highlight);
 code.addEventListener('keydown',e=>{if(e.key==='Tab')highlight()});
 tree.querySelectorAll('.var').forEach(b=>b.addEventListener('click',highlight));
 highlight();
})();
