(()=>{
const tree=document.querySelector('#tree'),nodes=JSON.parse(tree.dataset.nodes),form=document.querySelector('#builder');
let dragged=-1;
function end(i){
 let j=i+1;
 while(j<nodes.length&&nodes[j].depth>nodes[i].depth)j++;
 return j;
}
function move(i,target,depth){
 const stop=end(i);
 if(target>i&&target<stop||depth<0)return;
 const delta=depth-nodes[i].depth,branch=nodes.splice(i,stop-i);
 branch.forEach(n=>n.depth+=delta);
 if(target>=stop)target-=branch.length;
 nodes.splice(target,0,...branch);render();
}
function render(){
 tree.replaceChildren();
 if(!nodes.length)tree.textContent='Bağlantı ekleyerek başlayın.';
 nodes.forEach((node,i)=>{
 const row=document.createElement('div');
 row.className='branch';row.style.marginLeft=Math.min(55,node.depth*5)+'%';
 row.draggable=true;
 row.innerHTML='<div class="branchTop"><span>⠿</span><strong></strong><small></small></div><div class="branchEdit" hidden><label>Etiket<input required></label><label>Adres<input></label><label><input type="checkbox"> Yeni sekmede aç</label></div>';
 const top=row.firstChild,edit=row.lastChild,[label,url,blank]=edit.querySelectorAll('input');
 top.querySelector('strong').textContent=label.value=node.label;
 top.querySelector('small').textContent=node.post?'İçerik':'Özel';
 url.value=node.url;url.parentElement.hidden=!!node.post;url.required=!node.post;
 blank.checked=node.blank;
 label.oninput=()=>top.querySelector('strong').textContent=node.label=label.value;
 url.oninput=()=>node.url=url.value;
 blank.onchange=()=>node.blank=blank.checked;
 function action(symbol,title,fn,disabled=false){
 const button=document.createElement('button');button.type='button';button.title=title;button.setAttribute('aria-label',title);button.textContent=symbol;button.disabled=disabled;button.onclick=fn;top.append(button);
 }
 let prev=i-1;
 while(prev>=0&&nodes[prev].depth>node.depth)prev--;
 const next=end(i);
 action('↑','Yukarı taşı',()=>move(i,prev,node.depth),prev<0||nodes[prev].depth!==node.depth);
 action('↓','Aşağı taşı',()=>move(i,end(next),node.depth),next>=nodes.length||nodes[next].depth!==node.depth);
 action('←','Üst düzeye çıkar',()=>{let j=next;while(j<nodes.length&&nodes[j].depth>=node.depth)j++;move(i,j,node.depth-1)},!node.depth);
 action('→','Alt menü yap',()=>move(i,i,node.depth+1),!i||nodes[i-1].depth<node.depth);
 action('✎','Düzenle',()=>{edit.hidden=!edit.hidden;row.draggable=edit.hidden});
 action('×','Kaldır',()=>{for(let j=i+1;j<next;j++)nodes[j].depth--;nodes.splice(i,1);render()});
 row.ondragstart=e=>{dragged=i;e.dataTransfer.setData('text/plain',String(i))};
 row.ondragend=()=>{dragged=-1;row.removeAttribute('data-at')};
 row.ondragleave=e=>{if(!row.contains(e.relatedTarget))row.removeAttribute('data-at')};
 row.ondragover=e=>{
 if(dragged<0||i>=dragged&&i<end(dragged))return;
 e.preventDefault();const rect=row.getBoundingClientRect(),y=(e.clientY-rect.top)/rect.height;
 row.dataset.at=y<.28?'before':y>.72?'after':'inside';
 };
 row.ondrop=e=>{
 e.preventDefault();const at=row.dataset.at;
 if(dragged>=0&&at)move(dragged,at==='before'?i:end(i),node.depth+(at==='inside'?1:0));
 dragged=-1;
 };
 tree.append(row);
 });
}
function add(label,url,post=0){nodes.push({label,url,post,depth:0,blank:false});render()}
document.querySelector('#linkForm').onsubmit=e=>{e.preventDefault();add(e.target.elements.label.value,e.target.elements.url.value);e.target.reset()};
document.querySelector('#homeLink').onclick=e=>add('Ana sayfa',e.currentTarget.dataset.home);
document.querySelectorAll('.addEntry').forEach(b=>b.onclick=()=>add(b.textContent,b.dataset.url||'',Number(b.dataset.post||0)));
form.onsubmit=()=>form.elements.items.value=JSON.stringify(nodes);
form.addEventListener('invalid',e=>{const box=e.target.closest('.branchEdit');if(box)box.hidden=false},true);
render();
})();
