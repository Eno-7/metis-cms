const find=s=>document.querySelector(s);
const prefs=find('#preferences');
for(const key of ['compact','dark']){
 const input=find('#'+key);
 input.checked=localStorage[key]==='true';
 const apply=()=>{document.body.classList.toggle(key,input.checked);localStorage[key]=input.checked};
 input.onchange=apply;apply();
}
find('#menu').onclick=()=>innerWidth<=800?document.body.classList.toggle('open'):find('#compact').click();
document.querySelectorAll('[data-open]').forEach(b=>b.onclick=()=>prefs.showModal());
find('header input').oninput=event=>{
 document.body.classList.toggle('open',!!event.target.value);
 document.querySelectorAll('aside details').forEach(d=>d.hidden=!d.textContent.toLocaleLowerCase('tr').includes(event.target.value.toLocaleLowerCase('tr')));
 document.querySelectorAll('aside > a:not(.logo),nav > a').forEach(a=>a.hidden=!a.textContent.toLocaleLowerCase('tr').includes(event.target.value.toLocaleLowerCase('tr')));
};
document.querySelectorAll('aside a').forEach(a=>a.onclick=()=>document.body.classList.remove('open'));
const cards=document.querySelectorAll('.tiles article');
cards.forEach(card=>{
 card.hidden=localStorage[card.id]==='hidden';
 card.querySelector('button').onclick=()=>{card.hidden=true;localStorage[card.id]='hidden'};
});
find('#reset').onclick=()=>cards.forEach(c=>{localStorage.removeItem(c.id);c.hidden=false});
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
