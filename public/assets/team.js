(()=>{
const role=document.querySelector('#team-role'),custom=document.querySelector('#team-custom');
function render(){
 const admin=role.value==='admin';
 custom.disabled=admin;
 document.querySelectorAll('[data-roles]').forEach(input=>{
  input.disabled=admin||!custom.checked;
  if(input.disabled)input.checked=input.dataset.roles.split(',').includes(role.value);
 });
}
role.onchange=()=>{custom.checked=false;render()};
custom.onchange=render;render();
})();
