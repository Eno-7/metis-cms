(()=>{
 const list=document.querySelector('.languageList'),body=list.querySelector('tbody');
 const rows=Array.from(body.rows),search=list.querySelector('input[type=search]');
 const pages=list.querySelector('.langPages'),size=pages.querySelector('select');
 const [prev,next]=pages.querySelectorAll('button');
 const dialog=document.querySelector('#langDialog'),fields=dialog.querySelector('form').elements;
 let page=0,sort='',direction=1;
 function render(){
   const query=search.value.trim().toLocaleLowerCase('tr');
   const matches=rows.filter(r=>r.dataset.label.toLocaleLowerCase('tr').includes(query)||r.dataset.code.includes(search.value.trim().toLowerCase()));
   const limit=Number(size.value),start=page*limit,total=matches.length;
   body.replaceChildren(...matches.slice(start,start+limit));
   pages.querySelector('span').textContent=total?total+' dil · '+(start+1)+'–'+Math.min(start+limit,total):'Eşleşen dil bulunamadı';
   pages.querySelector('b').textContent=(page+1)+' / '+Math.max(1,Math.ceil(total/limit));
   prev.disabled=page===0;next.disabled=start+limit>=total;
 }
 function openForm(row){
   fields.original.value=fields.code.value=row?.dataset.code??'';
   fields.code.readOnly=!!row;
   fields.label.value=row?.dataset.label??'';
   dialog.querySelector('h2').textContent=row?'Dil adını düzenle':'Yeni dil ekle';
   dialog.showModal();fields.label.focus();
 }
 document.querySelector('#addLanguage').onclick=()=>openForm();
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
