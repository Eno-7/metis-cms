(()=>{
 const image=document.querySelector('#slideEdit select[name=image]');
 if(image){
   const preview=document.querySelector('#slidePreview');
   image.onchange=()=>{preview.hidden=!image.value;preview.src=image.selectedOptions[0].dataset.url||'?media='+image.value};
 }
 let dragged;
 for(const row of document.querySelectorAll('[data-slide]')){
   row.ondragstart=e=>{dragged=row;e.dataTransfer.setData('text/plain',row.dataset.slide)};
   row.ondragover=e=>{e.preventDefault();row.classList.add('slideOver')};
   row.ondragleave=()=>row.classList.remove('slideOver');
   row.ondrop=e=>{
     e.preventDefault();row.classList.remove('slideOver');
     if(!dragged||dragged===row)return;
     const form=dragged.querySelector('form');
     for(const [name,value] of Object.entries({action:'move',target:row.dataset.slide})){
       const input=document.createElement('input');input.type='hidden';input.name=name;input.value=value;form.append(input);
     }
     form.requestSubmit();
   };
   row.ondragend=()=>{dragged=null;document.querySelectorAll('.slideOver').forEach(el=>el.classList.remove('slideOver'))};
 }
})();
