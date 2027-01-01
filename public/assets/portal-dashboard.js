(() => {
 const root = document.querySelector('#portal-stats');
 if (!root) return;
 const el = id => root.querySelector('#ps-' + id);
 const form = root.querySelector('form'), period = form.querySelector('select'), series = el('series'), plot = el('plot');
 const fmt = n => n == null ? '—' : Number(n).toLocaleString('tr-TR');
 const date = iso => new Date(iso + 'T12:00:00').toLocaleDateString('tr-TR', {day:'numeric',month:'short'});
 const colors = ['#3678e8','#12a370'];
 let rows = [], index = 0, labels = [], response = {}, active;
 const add = (parent, tag, text, cls = '') => {
   const node = document.createElement(tag);
   node.className = cls;
   node.textContent = text;
   parent.append(node);
   return node;
 };
 function line(box, title, value, symbol) {
   const row = add(box,'div','','ps-line');
   if (symbol) add(row,'i','').style.setProperty('--icon','url(/assets/i/' + symbol + '.svg)');
   add(row,'span',title);
   add(row,'b',fmt(value));
   return row;
 }
 function ranking(key, data, empty) {
   const box = el(key);
   box.replaceChildren();
   const list = [...(data || [])].sort((a,b)=>b[1]-a[1]).slice(0,5);
   if(!list.length) add(box,'p',empty,'ps-empty');
   for (const [title,count] of list) {
     line(box,title,count).style.setProperty('--amount',100*count/Math.max(1,list[0][1])+'%');
   }
 }
 function draw(){
   plot.replaceChildren();
   if(!rows.length){add(plot,'p','Bu dönem için günlük veri bulunamadı.','ps-empty');return;}
   const w=Math.max(plot.clientWidth,200), left=42, right=w-12, bottom=174;
   const peak=Math.max(1,...rows.flatMap(r=>r.slice(1)));
   const unit=10**Math.floor(Math.log10(peak/4));
   const step=Math.max(1,Math.ceil(peak/4/unit)*unit);
   const x=i=>left+(right-left)*i/Math.max(1,rows.length-1);
   const y=n=>bottom-(bottom-14)*n/(step*4);
   const svg=document.createElementNS('http://www.w3.org/2000/svg','svg');
   svg.setAttribute('viewBox','0 0 '+w+' 208');
   plot.append(svg);
   function shape(tag,attrs,text=''){
     const node=document.createElementNS(svg.namespaceURI,tag);
     for(const [k,v] of Object.entries(attrs))node.setAttribute(k,v);
     node.textContent=text;
     svg.append(node);
   }
   for(let i=0;i<=4;i++){
     const py=y(i*step);
     shape('line',{x1:left,y1:py,x2:right,y2:py,stroke:'var(--line)','stroke-dasharray':'3 4'});
     shape('text',{x:left-7,y:py+4,'text-anchor':'end'},(i*step).toLocaleString('tr-TR',{notation:'compact'}));
   }
   const ticks=Math.min(rows.length-1,Math.max(1,Math.floor((right-left)/75)));
   for(let i=0;i<=ticks;i++){
     const day=Math.round(i*(rows.length-1)/Math.max(1,ticks));
     shape('text',{x:x(day),y:197,'text-anchor':i===ticks?'end':i===0?'start':'middle'},date(rows[day][0]));
   }
   shape('line',{x1:x(index),x2:x(index),y1:8,y2:bottom,stroke:'var(--mute)',opacity:.55,'stroke-dasharray':'4 4'});
   labels.forEach((label,n)=>{
     let d='M'+left+' '+y(rows[0][n+1]);
     for(let i=1;i<rows.length;i++){
       const mid=(x(i-1)+x(i))/2;
       d+=' C'+mid+' '+y(rows[i-1][n+1])+' '+mid+' '+y(rows[i][n+1])+' '+x(i)+' '+y(rows[i][n+1]);
     }
     shape('path',{d:d+' L'+x(rows.length-1)+' '+bottom+' L'+left+' '+bottom+'Z',fill:colors[n],opacity:.055});
     shape('path',{d,stroke:colors[n],fill:'none','stroke-width':2.2});
     shape('circle',{cx:x(index),cy:y(rows[index][n+1]),r:4,fill:colors[n],stroke:'var(--card)','stroke-width':2});
   });
   el('day').textContent=date(rows[index][0])+' · '+labels.map((label,i)=>label+' '+fmt(rows[index][i+1])).join(' · ');
 }
 function chart(){
   const ga=series.value==='ga';
   rows=ga?(response.ga?.daily||[]):Object.entries(response.forms||{});
   labels=ga?['Aktif kullanıcı','Görüntüleme']:['Form mesajı'];
   el('range').textContent=rows.length?date(rows[0][0])+' – '+date(rows.at(-1)[0]):'';
   el('legend').replaceChildren();el('day').textContent='';
   labels.forEach((name,i)=>add(el('legend'),'span',name).style.setProperty('--dot',colors[i]));
   index=Math.max(0,rows.length-1);
   draw();
 }
 function focusDay(i){
   if(!rows.length)return;
   const next=Math.max(0,Math.min(rows.length-1,i));
   if(next!==index){index=next;draw();}
 }
 plot.onpointermove=plot.onpointerdown=e=>focusDay(Math.round((e.clientX-plot.getBoundingClientRect().left-42)/(plot.clientWidth-54)*(rows.length-1)));
 plot.onkeydown=e=>{
   if(['ArrowLeft','ArrowRight'].includes(e.key)){
     e.preventDefault();focusDay(index+(e.key==='ArrowLeft'?-1:1));
   }
 };
 new ResizeObserver(draw).observe(plot);
 series.onchange=chart;
 function render(data){
   response=data;
   const {ga,site,forms}=data;
   const values=[ga?.metrics?.['Aktif kullanıcı'],ga?.metrics?.['Görüntüleme'],site?.metrics?.['Tıklama'],site?.metrics?.['Gösterim'],forms?Object.values(forms).reduce((a,b)=>a+b,0):null];
   root.querySelectorAll('.ps-kpi').forEach((card,i)=>{
      card.querySelector('strong').textContent=fmt(values[i]);
      card.querySelector('small').textContent=(i<2?ga?.range:i<4?site?.range:null)||'Son '+period.value+' gün';
   });
   const events=el('events');
   events.replaceChildren();
   let total=0;
   for(const [key,name,icon] of [['whatsapp_click','WhatsApp tıklaması','messages-square'],['phone_click','Telefon tıklaması','globe'],['map_click','Harita tıklaması','arrow-up-right'],['form_submit','Form gönderimi','file-text']]){
     const value=ga?.events?.[key];
     line(events,name,value,icon);
     total+=value||0;
   }
   line(events,'Ölçülen etkileşimler',total||null);
   const empty='Bu dönemde kayıt yok.';
   const missing='Ayrıntılı Analytics verisi alınamadı.';
   ranking('pages',ga?.top,ga?.top?empty:'Analytics verisi yok.');
   ranking('queries',site?.top,site?.top?empty:'Search Console verisi yok.');
   const names={'Organic Search':'Organik arama','Direct':'Doğrudan','Organic Social':'Organik sosyal medya','Paid Search':'Ücretli arama',Referral:'Yönlendirme',mobile:'Mobil',desktop:'Masaüstü',tablet:'Tablet'};
   for(const key of ['channels','devices']){
     ranking(key,Object.entries(ga?.[key]||{}).map(([name,v])=>[Object.hasOwn(names,name)?names[name]:name,v]),ga?.[key]?empty:missing);
   }
   const alerts=[];
   if(!forms) alerts.push('Form verisi alınamadı.');
   if(root.dataset.ga==='1'&&(!ga||ga.error)) alerts.push('GA4 · '+(ga?.error||'Veri alınamadı.'));
   if(root.dataset.site==='1'&&(!site||site.error))alerts.push('Search Console · '+(site?.error||'Veri alınamadı.'));
   if(ga&&!ga.daily) alerts.push('Günlük trafik verisi henüz alınamadı.');
   const times=[ga?.time,site?.time].filter(Boolean);
   if(times.length)alerts.push('Son veri '+new Date(Math.min(...times)*1000).toLocaleString('tr-TR',{dateStyle:'short',timeStyle:'short'}));
   el('status').textContent=alerts.join(' · ')||'Son '+period.value+' gün';
   series.options[0].disabled=!ga?.daily?.length;
   series.options[1].disabled=!forms;
   series.value=ga?.daily?.length?'ga':'forms';
   chart();
 }
 async function load(refresh){
   active?.abort();
   const controller=active=new AbortController();
   const request=async (path,key,value)=>{
     const body=new FormData(form);
     body.set(key,value);
     const r=await fetch(path,{method:'POST',body,signal:controller.signal});
     if(!r.ok) throw Error();
     return r.json();
   };
   const button=form.querySelector('button');
   button.disabled=true;
   el('status').textContent='Raporlar yükleniyor…';
   const tasks=[request('?page=dashboard','portalStats',period.value)];
   if(period.value===root.dataset.days&&(root.dataset.ga==='1'||root.dataset.site==='1')){
     tasks.push(request('?page=plugins&manage=google-reports','metisReport',refresh?'refresh':'read'));
   }
   const results=await Promise.allSettled(tasks);
   if(controller!==active)return;
   button.disabled=false;
   render(Object.assign({},...results.map(r=>r.value)));
 }
 form.onsubmit=e=>{e.preventDefault();load(true);};
 period.onchange=()=>load(false);
 load(false);
})();
