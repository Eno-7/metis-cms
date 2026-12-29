(()=>{
 const grid=document.querySelector('#termsGrid'), body=grid.querySelector('tbody'), rows=[...body.rows];
 const tabs=[...grid.querySelectorAll('.termTabs button')], search=grid.querySelector('input'), [order,size]=grid.querySelectorAll('select'), foot=grid.querySelector('.listingFoot');
 let filter=0,page=0;
 function draw(){
   const q=search.value.trim().toLocaleLowerCase('tr'), limit=Number(size.value);
   const visible=rows.filter(({dataset:d})=>d.name.toLocaleLowerCase('tr').includes(q)&&(!filter||(+d.count>0)===(filter===1)));
   const sort=order.selectedIndex;
   visible.sort(({dataset:a},{dataset:b})=>sort<2?a.name.localeCompare(b.name,'tr')*(sort?-1:1):(a.count-b.count)*(sort===2?-1:1));
   const start=page*limit,end=Math.min(start+limit,visible.length);
   body.replaceChildren(...visible.slice(start,end));
   grid.querySelector('.blank').hidden=!!visible.length;
   foot.hidden=!visible.length;
   foot.querySelector('span').textContent=(start+1)+'–'+end+' / '+visible.length+' kayıt';
   foot.querySelector('strong').textContent=page+1;
   foot.querySelector('[data-prev]').disabled=!page;
   foot.querySelector('[data-next]').disabled=end===visible.length;
   tabs.forEach((b,i)=>b.setAttribute('aria-pressed',i===filter));
 }
 tabs.forEach((b,i)=>b.onclick=()=>{filter=i;page=0;draw()});
 search.oninput=order.onchange=size.onchange=()=>{page=0;draw()};
 foot.querySelector('[data-prev]').onclick=()=>{page--;draw()};
 foot.querySelector('[data-next]').onclick=()=>{page++;draw()};
 const dialog=document.querySelector('.manageDialog'),form=dialog.querySelector('form'), field=form.elements.namedItem('name'),submit=form.querySelector('.primary');
 function openEditor(name='',remove=false){
   form.elements.original.value=field.value=name;
   field.disabled=field.parentElement.hidden=remove;
   dialog.querySelector('h2').textContent=document.querySelector('[data-new]').textContent.split(' ')[0]+(remove?' sil':name?' düzenle':' ekle');
   dialog.querySelector('p').textContent=remove?'“'+name+'” tüm içeriklerden kaldırılacak. İçerikler silinmeyecek.':name?'Yeni ad bağlı içeriklerde de güncellenir.':'Listede görünecek adı girin.';
   submit.name=remove?'delete':'save';submit.textContent=remove?'Sil':'Kaydet';
   dialog.showModal();if(!remove)field.focus();
 }
 dialog.querySelector('[data-close]').onclick=()=>dialog.close();
 document.querySelector('[data-new]').onclick=()=>openEditor();
 grid.querySelector('[data-empty]').onclick=()=>{if(!rows.length)return openEditor();search.value='';tabs[0].click()};
 body.onclick=e=>{const b=e.target.closest('button');if(b)openEditor(b.closest('tr').dataset.name,b.hasAttribute('data-remove'))};
 draw();
})();
