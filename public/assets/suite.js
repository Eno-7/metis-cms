(() => {
 const list=document.querySelector('#mt-fields');
 if(!list)return;
 const sample=list.lastElementChild.cloneNode(true);
 let next=list.children.length;
 document.querySelector('#mt-add').onclick=()=>{
  const row=sample.cloneNode(true);
  row.querySelectorAll('[name]').forEach(el=>el.name=el.name.replace(/\[\d+\]/,'['+next+']'));
  next++;
  list.append(row);
  row.querySelector('input').focus();
 };
 list.addEventListener('click',event=>{
  const row=event.target.closest('.mt-line');
  if(event.target.dataset.action==='remove')row.remove();
  if(event.target.dataset.action==='up'&&row.previousElementSibling)list.insertBefore(row,row.previousElementSibling);
 });
})();
