document.addEventListener('DOMContentLoaded',()=>{
  const list=document.getElementById('section-list');
  const template=document.getElementById('section-template');
  const add=document.getElementById('add-section');
  if(!list||!template||!add)return;
  add.addEventListener('click',()=>list.appendChild(template.content.cloneNode(true)));
  list.addEventListener('click',event=>{
    const button=event.target.closest('.remove-section');
    if(button){const row=button.closest('.section-editor');if(row)row.remove();}
  });
});
