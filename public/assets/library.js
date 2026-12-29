(()=>{
const dialog=document.querySelector('#library'),grid=dialog.querySelector('.gallery'),search=dialog.querySelector('[type=search]'),input=dialog.querySelector('[type=file]'),insert=dialog.querySelector('#insertMedia'),alt=dialog.querySelector('#alternative'),status=dialog.querySelector('p'),zone=dialog.querySelector('#dropzone'),tabs=[...dialog.querySelectorAll('.subnav button')];
let target,selected,files=[],bookmark;
function tab(i){
 tabs.forEach((b,j)=>b.classList.toggle('chosen',i===j));
 dialog.querySelector('#browse').hidden=i!==0;zone.hidden=i!==1;
 insert.disabled=!selected||i===1;
}
tabs.forEach((b,i)=>b.onclick=()=>tab(i));
function render(){
 grid.replaceChildren();
 for(const file of files.filter(f=>f.name.toLowerCase().includes(search.value.toLowerCase()))){
 const btn=document.createElement('button'),img=new Image();
 img.src='?media='+file.id;img.loading='lazy';img.alt='';
 btn.append(img,file.name);btn.classList.toggle('picked',file===selected);
 btn.onclick=()=>{selected=file;insert.disabled=false;grid.querySelector('.picked')?.classList.remove('picked');btn.classList.add('picked');status.textContent=file.name};
 grid.append(btn);
 }
 if(!grid.children.length)grid.textContent='Görsel bulunamadı. Dosya yükle sekmesinden ekleyebilirsiniz.';
}
search.oninput=render;
document.querySelectorAll('[data-library]').forEach(b=>b.onclick=async()=>{
 target=b.dataset.library;selected=null;files=[];search.value=alt.value=status.textContent='';alt.hidden=target!=='editor';
 if(!alt.hidden)bookmark=window.tinymce?.get('bodyEditor')?.selection.getBookmark(2,true);
 insert.textContent=alt.hidden?'Görseli seç':'İçeriğe ekle';
 tab(0);dialog.showModal();grid.textContent='Yükleniyor…';
 try{files=await (await fetch('?page=media&picker=1')).json();render()}catch{status.textContent='Kütüphane yüklenemedi.'}
});
async function upload(file){
 if(!file)return;
 const body=new FormData();body.append('token',dialog.dataset.token);body.append('image',file);
 input.disabled=true;status.textContent='Yükleniyor…';
 try{
 const result=await (await fetch('?page=media&picker=1',{method:'POST',body})).json();
 if(!result.id)throw Error(result.error);
 selected=result;files.unshift(result);search.value='';tab(0);render();status.textContent=result.name+' yüklendi.';
 }catch{status.textContent='Yükleme başarısız. Görsel biçimini ve 5 MB sınırını kontrol edin.'}
 finally{input.disabled=false;input.value=''}
}
input.onchange=()=>upload(input.files[0]);
zone.ondragover=e=>e.preventDefault();zone.ondrop=e=>{e.preventDefault();if(!input.disabled)upload(e.dataTransfer.files[0])};
insert.onclick=()=>{
 if(!selected)return;
 dialog.close();
 if(target==='editor'){
 const editor=window.tinymce?.get('bodyEditor'),img=new Image();
 img.src='?media='+selected.id;img.alt=alt.value;
 if(editor){editor.focus();if(bookmark)editor.selection.moveToBookmark(bookmark);editor.insertContent(img.outerHTML)}
 else document.querySelector('#bodyEditor').value+=img.outerHTML;
 }else if(cards.has(target)){
 cards.get(target)(selected);
 }else{
 const select=document.querySelector('select[name="'+target+'"]');
 if(![...select.options].some(o=>o.value==selected.id))select.add(new Option(selected.name,selected.id));
 select.value=selected.id;select.onchange();
 }
};

const cards=new Map();
let pending=0;
for(const card of document.querySelectorAll('[data-asset]')){
 const zone=card.querySelector('.assetZone'),file=card.querySelector('.assetFile'),info=card.querySelector('.assetInfo');
 const image=zone.querySelector('img'),hint=zone.querySelector('span'),clear=card.querySelector('.assetClear'),key=card.querySelector('[type=hidden]');
 function setAsset(asset){
   key.value=asset?.id||0;
   if(asset)image.src='?media='+asset.id;
   else image.removeAttribute('src');
   image.hidden=clear.hidden=!asset;
   hint.hidden=!!asset;
   info.textContent=asset?.name||'JPG, PNG, WebP, GIF · En fazla 5 MB';
 }
 cards.set(card.dataset.asset,setAsset);
 async function send(photo){
   if(!photo||zone.disabled)return;
   if(photo.size>5242880||!['image/jpeg','image/png','image/webp','image/gif'].includes(photo.type)){
     info.textContent='En fazla 5 MB boyutunda JPG, PNG, GIF veya WebP seçin.';return;
   }
   const body=new FormData();body.append('token',dialog.dataset.token);body.append('image',photo);
   info.textContent='Yükleniyor…';pending++;
   card.querySelectorAll('button').forEach(b=>b.disabled=true);
   try{
     const result=await (await fetch('?page=media&picker=1',{method:'POST',body})).json();
     if(!result.id)throw Error();
     setAsset(result);
   }catch{info.textContent='Yükleme başarısız. Dosyayı kontrol edin.'}
   finally{pending--;card.querySelectorAll('button').forEach(b=>b.disabled=false)}
 }
 zone.onclick=()=>file.click();
 file.onchange=()=>{send(file.files[0]);file.value=''};
 clear.onclick=()=>setAsset(null);
 zone.ondragover=e=>{e.preventDefault();zone.classList.add('over')};
 zone.ondragleave=()=>zone.classList.remove('over');
 zone.ondrop=e=>{e.preventDefault();zone.classList.remove('over');send(e.dataTransfer.files[0])};
}
document.querySelector('#editor')?.addEventListener('submit',e=>{if(pending)e.preventDefault()});
})();
