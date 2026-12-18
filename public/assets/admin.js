document.addEventListener('DOMContentLoaded',()=>{
  const bindRepeatable=(listId,templateId,addId,rowSelector)=>{
    const list=document.getElementById(listId);
    const template=document.getElementById(templateId);
    const add=document.getElementById(addId);
    if(!list||!template||!add)return;
    add.addEventListener('click',()=>list.appendChild(template.content.cloneNode(true)));
    list.addEventListener('click',event=>{
      const button=event.target.closest('.remove-section');
      if(button){const row=button.closest(rowSelector);if(row)row.remove();}
    });
  };
  bindRepeatable('section-list','section-template','add-section','.section-editor');
  bindRepeatable('partner-list','partner-template','add-partner','.partner-editor');
});
