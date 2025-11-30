let currentContactId=null;

function selectContact(id){
  currentContactId=id;
  document.getElementById('contactName').innerText=
    id===1?'João':id===2?'Maria':id===3?'Carlos':'Contato';
}

const messagesDiv=document.getElementById('messages');
const currentUser=document.getElementById('currentUser');
const btnLoad=document.getElementById('btnLoad');
const msgForm=document.getElementById('messageForm');
const msgInput=document.getElementById('messageInput');

btnLoad.onclick=loadMessages;

function loadMessages(){
  const u=parseInt(currentUser.value);
  if(!currentContactId){messagesDiv.innerHTML='';return;}
  fetch(`../messages_api.php?action=list&contact_id=${currentContactId}&current_user_id=${u}`)
  .then(r=>r.json()).then(showMessages);
}

function showMessages(data){
  messagesDiv.innerHTML='';
  data.forEach(m=>{
    const div=document.createElement('div');
    div.className='message '+(m.remetente_id==currentUser.value?'me':'other');
    div.innerHTML=`
      <div>${m.conteudo}${m.editada?' <span class="edited">(editada)</span>':''}</div>
      <div class="meta">${m.data_envio}</div>
    `;
    if(m.remetente_id==currentUser.value){
      const a=document.createElement('div');
      a.className='actions';
      const e=document.createElement('button');
      e.className='edit-btn'; e.innerText='Editar';
      e.onclick=()=>editMessage(m.id,m.conteudo);
      const d=document.createElement('button');
      d.className='delete-btn'; d.innerText='Excluir';
      d.onclick=()=>deleteMessage(m.id);
      a.append(e,d);
      div.appendChild(a);
    }
    messagesDiv.appendChild(div);
  });
  messagesDiv.scrollTop=messagesDiv.scrollHeight;
}

msgForm.onsubmit=e=>{
  e.preventDefault();
  const txt=msgInput.value.trim();
  if(!txt||!currentContactId)return;
  const fd=new FormData();
  fd.append('destinatario_id',currentContactId);
  fd.append('conteudo',txt);
  fd.append('current_user_id',currentUser.value);
  fetch('../messages_api.php?action=send',{method:'POST',body:fd})
  .then(()=>{msgInput.value='';loadMessages();});
};

function editMessage(id,old){
  const novo=prompt("Editar:",old);
  if(!novo)return;
  const fd=new FormData();
  fd.append('id',id); fd.append('conteudo',novo);
  fd.append('current_user_id',currentUser.value);
  fetch('../messages_api.php?action=update',{method:'POST',body:fd}).then(loadMessages);
}

function deleteMessage(id){
  if(!confirm("Excluir?"))return;
  const fd=new FormData();
  fd.append('id',id);
  fd.append('current_user_id',currentUser.value);
  fetch('../messages_api.php?action=delete',{method:'POST',body:fd}).then(loadMessages);
}
