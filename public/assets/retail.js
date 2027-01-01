function notify(message){
 document.getElementById('toast')?.remove();
 const toast=document.createElement('div');toast.id='toast';toast.role='status';toast.textContent=message;document.body.append(toast);setTimeout(()=>toast.remove(),2600);
}
if(sessionStorage.notice){notify(sessionStorage.notice);sessionStorage.removeItem('notice')}
const find=s=>document.querySelector(s),all=s=>Array.from(document.querySelectorAll(s));
const menu=find('.mast nav'),search=find('.finder input'),results=find('#results');
function closeMenus(except){all('details[open]').forEach(d=>{if(d!==except)d.open=false})}
find('#hamburger').onclick=()=>menu.classList.toggle('visible');
document.body.classList.toggle('dark',localStorage.dark==='true');
find('#night').onclick=()=>localStorage.dark=document.body.classList.toggle('dark');
for(const d of all('details')){
 const summary=d.querySelector('summary');
 summary.onclick=()=>closeMenus(d);
 if(d.closest('nav')){
 let timer;
 d.onpointerenter=e=>{if(e.pointerType==='mouse'&&innerWidth>1120){clearTimeout(timer);timer=setTimeout(()=>{closeMenus(d);d.open=true},150)}};
 d.onpointerleave=()=>{clearTimeout(timer);timer=setTimeout(()=>d.open=false,250)};
 summary.onclick=()=>{clearTimeout(timer);closeMenus(d)};
 }
}
document.addEventListener('click',e=>{
 if(!e.target.closest('details'))closeMenus();
 if(!e.target.closest('.finder'))results.hidden=true;
 if(!e.target.closest('.mast'))menu.classList.remove('visible');
});
document.onkeydown=e=>{
 if((e.ctrlKey||e.metaKey)&&e.key==='k'){e.preventDefault();search.focus()}
 if(e.key==='Escape'){closeMenus();results.hidden=true;menu.classList.remove('visible')}
};
const norm=s=>s.toLocaleLowerCase('tr').replaceAll('ı','i');
search.oninput=search.onfocus=()=>{
 results.replaceChildren();
 all('nav a').filter(a=>norm(a.textContent).includes(norm(search.value))).forEach(a=>results.append(a.cloneNode(true)));
 if(!results.children.length)results.textContent='Sonuç yok';
 results.hidden=false;
};
search.onkeydown=e=>{if(e.key==='Enter')results.querySelector('a')?.click()};
if(find('.pager')){
 const rows=all('tbody tr'),[statusFilter,category]=all('.filters select'),query=find('.filters input'),master=find('th input'),[prev,next]=all('.pager button');
 const size=find(".pager select");size.onchange=()=>{page=0;render()};
 let page=0,filtered=[],shown=[],direction=1;
 const selected=r=>r.querySelector('input').checked;
 function render(){
 filtered=rows.filter(r=>(!statusFilter.value||statusFilter.value===r.dataset.state)&&(!category.value||category.value===r.cells[3].textContent)&&norm(r.cells[1].textContent+' '+r.cells[3].textContent).includes(norm(query.value)));
 shown=filtered.slice(page*size.value,(page+1)*size.value);
 rows.forEach(r=>r.hidden=!shown.includes(r));
 master.checked=!!shown.length&&shown.every(selected);
 master.indeterminate=!master.checked&&shown.some(selected);
 const count=filtered.filter(selected).length;
 find('.pager span').textContent=filtered.length?filtered.length+' kayıt'+(count?' · '+count+' seçildi':''):'Gösterilecek kayıt yok';
 find('.pager b').textContent=(page+1)+' / '+Math.max(1,Math.ceil(filtered.length/size.value));
 prev.disabled=!page;next.disabled=(page+1)*size.value>=filtered.length;
 find('#csv').disabled=!filtered.length;
 }
 [query,statusFilter,category].forEach(el=>el.oninput=()=>{page=0;render()});
 prev.onclick=()=>{page--;render()};next.onclick=()=>{page++;render()};
 master.onchange=()=>{shown.forEach(r=>r.querySelector('input').checked=master.checked);render()};
 rows.forEach(r=>{
 r.querySelector('input').onchange=render;
 const toggle=r.querySelector('.visibility');
 if(toggle)toggle.onchange=async()=>{
 const state=toggle.checked?'publish':'draft';
 toggle.disabled=true;
 let msg;
 try{
 if(toggle.dataset.url){
 const response=await fetch(toggle.dataset.url,{method:'POST',body:new URLSearchParams({visibility:toggle.checked?'1':'0',token:r.querySelector('[name=token]').value})});
 if((await response.json()).status!==state)throw Error();
 }
 r.dataset.state=state;
 const pill=r.querySelector('.pill');pill.className='pill '+state;pill.textContent=toggle.checked?'● Yayında':'● Taslak';
 msg=(toggle.dataset.url?'':'Örnek · ')+(toggle.checked?'Yayına alındı':'Taslağa taşındı');
 if(!toggle.dataset.url){
 const totals=all('.kpis strong');
 totals[1].textContent=rows.filter(x=>x.dataset.state==='publish').length;
 totals[2].textContent=rows.filter(x=>x.dataset.state==='draft').length;
 }else{sessionStorage.notice=msg;location.reload();return}
 page=0;render();
 }catch{toggle.checked=!toggle.checked;msg='Kaydedilemedi'}
 toggle.disabled=false;notify(msg);
 };
 r.querySelector('.pick').onclick=()=>{r.querySelector('input').click();closeMenus()};
 const d=r.querySelector('details');
 d.ontoggle=()=>{if(d.open){const rect=d.getBoundingClientRect(),box=d.querySelector('.drop');box.style.right=(innerWidth-rect.right)+'px';box.style.top=(rect.bottom+155>innerHeight?rect.top-box.offsetHeight:rect.bottom)+'px'}};
 });
 addEventListener('scroll',()=>all('td details').forEach(d=>d.open=false),true);
 all('[data-sort]').forEach(b=>b.onclick=()=>{
 const k=+b.dataset.sort;
 rows.sort((a,c)=>direction*a.cells[k].textContent.localeCompare(c.cells[k].textContent,'tr'));
 direction*=-1;find('tbody').append(...rows);page=0;render();
 });
 find('#csv').onclick=()=>{
 const subset=filtered.some(selected)?filtered.filter(selected):filtered;
 const csv=[find('thead tr'),...subset].map(r=>Array.from(r.cells).slice(1,-1).filter((_,i)=>i!==4).map(c=>'"'+c.textContent.trim().replace(/^[=+@-]/,"'$&").replaceAll('"','""')+'"').join(';')).join('\r\n');
 const a=document.createElement('a');a.download='icerikler.csv';a.href=URL.createObjectURL(new Blob(['\ufeff'+csv],{type:'text/csv'}));a.click();setTimeout(()=>URL.revokeObjectURL(a.href),1000);
 };
 render();
}
function draw(){
 const weekly=find('#traffic select').value==='7';
 const values=weekly?[48,87,59,95,66,109,83,124,78,100,64,89,48]:[92,51,78,43,83,112,66,89,55,109,92,64,82,54,97,56,108,81,67,116,88,57,94,84,109,66,82,49,72,65];
 find('#axis').innerHTML=(weekly?['Pzt','Sal','Çar','Per','Cum','Cmt','Paz']:['1','5','10','15','20','25','30']).map(x=>'<span>'+x+'</span>').join('');
 find('.graph svg').innerHTML=['#9363ad','#12ac9b'].map((color,j)=>{
 const points=values.map((v,i)=>[630*i/(values.length-1),210-v*(j?.81:1.47)-(j?Math.sin(i*2)*19:0)]);
 const line=points.map(p=>p.join(',')).join(' ');
 return '<polygon points="0,210 '+line+' 630,210" fill="'+color+'" opacity=".21"/><polyline points="'+line+'" fill="none" stroke="'+color+'" stroke-width="2.5"/>'+points.map(([x,y])=>'<circle cx="'+x+'" cy="'+y+'" r="3.4" stroke="'+color+'" stroke-width="2" fill="white"/>').join('');
 }).join('');
}
if(find('#traffic')){find('#traffic select').onchange=draw;draw()}
const seo=find('.seo');
if(seo){
 const update=()=>{
 const f=seo.elements;
 find('.preview h2').textContent=f.title.value||f.namedItem('name').value;
 find('.preview p').textContent=f.description.value;
 };
 seo.oninput=update;update();
}

for(const button of all('.mast nav .module-more')){
 const list=button.parentElement,menuItem=button.closest('details');
 const setExpanded=expanded=>{
  list.classList.toggle('modules-short',!expanded);
  button.setAttribute('aria-expanded',String(expanded));
  button.querySelector('span').textContent=expanded?'Daha az göster':'Tümünü göster';
  if(!expanded)list.scrollTop=0;
 };
 setExpanded(false);
 button.hidden=false;
 button.addEventListener('click',()=>{
  const expanding=button.getAttribute('aria-expanded')==='false';
  setExpanded(expanding);
  if(expanding)list.querySelector('a:nth-of-type(7)').focus();
 });
 menuItem.addEventListener('toggle',()=>{if(!menuItem.open)setExpanded(false)});
}
