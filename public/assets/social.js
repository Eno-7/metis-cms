(()=>{
 const list=document.querySelector('.languageList'),body=list.querySelector('tbody');
 const rows=Array.from(body.rows),search=list.querySelector('input[type=search]');
 const pages=list.querySelector('.langPages'),size=pages.querySelector('select');
 const [prev,next]=pages.querySelectorAll('button');
 const dialog=document.querySelector('#socialDialog'),fields=dialog.querySelector('form').elements;
 const contact=dialog.hasAttribute('data-contact');
 if(contact) fields.platform.onchange=()=>{if(!fields.label.value)fields.label.value=fields.platform.selectedOptions[0].textContent};
 let page=0,sort='',direction=1;
 function render(){
   const query=search.value.trim().toLocaleLowerCase('tr');
   const matches=rows.filter(r=>[r.dataset.platform,r.dataset.label,r.dataset.url].some(v=>v.toLocaleLowerCase('tr').includes(query)||v.toLowerCase().includes(search.value.trim().toLowerCase())));
   const limit=Number(size.value),start=page*limit,total=matches.length;
   body.replaceChildren(...matches.slice(start,start+limit));
   pages.querySelector('span').textContent=total?total+' kayıt · '+(start+1)+'–'+Math.min(start+limit,total):'Kayıt bulunamadı';
   pages.querySelector('b').textContent=(page+1)+' / '+Math.max(1,Math.ceil(total/limit));
   prev.disabled=page===0;next.disabled=start+limit>=total;
 }
 function openForm(row){
   fields.account.value=row?.dataset.id??'';
   for(const key of ['platform','label','url'])fields[key].value=row?.dataset[key]??'';
   fields.active.checked=!row||row.querySelector('[role=switch]').getAttribute('aria-checked')==='true';
   dialog.querySelector('h2').textContent=contact?(row?'Bilgiyi düzenle':'Yeni bilgi ekle'):row?'Hesabı düzenle':'Yeni hesap ekle';
   dialog.showModal();fields.platform.focus();
 }
 document.querySelector('#addSocial').onclick=()=>openForm();
 dialog.querySelector('button[type=button]').onclick=()=>dialog.close();
 body.onclick=event=>{if(event.target.closest('[data-edit]'))openForm(event.target.closest('tr'))};
 list.querySelectorAll('[data-column]').forEach(button=>button.onclick=()=>{
   direction=sort===button.dataset.column?-direction:1;
   sort=button.dataset.column;
   rows.sort((a,b)=>direction*a.dataset[sort].localeCompare(b.dataset[sort],'tr'));
   page=0;render();
 });
 search.oninput=size.onchange=()=>{page=0;render()};
 prev.onclick=()=>{page--;render()};next.onclick=()=>{page++;render()};
 render();
})();
