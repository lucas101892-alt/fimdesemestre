<?php
// Pegando usuário atual pelo GET (?user_id=1) — igual ao seu projeto
$current_user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
if ($current_user_id <= 0) {
    die("User inválido. Passe ?user_id=1 na URL.");
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<title>Chat</title>
<style>
    body {
        margin: 0;
        font-family: Arial;
        display: flex;
        height: 100vh;
        overflow: hidden;
    }

    /* coluna esquerda */
    #users-panel {
        width: 250px;
        border-right: 1px solid #ccc;
        padding: 10px;
        overflow-y: auto;
    }

    .user-item {
        padding: 8px;
        border-bottom: 1px solid #eee;
        cursor: pointer;
    }
    .user-item:hover {
        background: #f5f5f5;
    }

    /* chat */
    #chat-area {
        flex: 1;
        display: flex;
        flex-direction: column;
    }

    #messages {
        flex: 1;
        padding: 10px;
        overflow-y: auto;
    }

    /* caixa digitando */
    #typing-indicator {
        display: none;
        font-size: 12px;
        color: #777;
        margin: 4px 10px;
    }

    /* área de envio */
    #send-area {
        display: flex;
        padding: 10px;
        border-top: 1px solid #ccc;
    }

    #messageInput {
        flex: 1;
        padding: 8px;
        font-size: 14px;
    }

    #btnSend {
        padding: 10px 18px;
        margin-left: 8px;
        background: #007bff;
        color: #fff;
        border: none;
        cursor: pointer;
    }
</style>
</head>
<body>

<!-- Painel de usuários -->
<div id="users-panel">
    <h3>Usuários</h3>
    <div id="users-list"></div>
</div>

<!-- Área do chat -->
<div id="chat-area">
    <div id="messages"></div>

    <!-- INDICADOR DE DIGITANDO -->
    <div id="typing-indicator">Digitando...</div>

    <div id="send-area">
        <input type="text" id="messageInput" placeholder="Digite sua mensagem...">
        <button id="btnSend">Enviar</button>
    </div>
</div>

<script>
window.currentUserId = <?php echo $current_user_id; ?>;
window.currentContactId = null;

// Carregar usuários
function carregarUsuarios() {
    fetch("lista_usuarios.php")
        .then(r => r.json())
        .then(lista => {
            const ul = document.getElementById("users-list");
            ul.innerHTML = "";
            lista.forEach(u => {
                if (u.id == window.currentUserId) return;
                let div = document.createElement("div");
                div.className = "user-item";
                div.textContent = u.nome;
                div.onclick = () => abrirConversa(u.id);
                ul.appendChild(div);
            });
        });
}

// Abrir conversa com contato
function abrirConversa(contatoId) {
    window.currentContactId = contatoId;
    carregarMensagens();
}

// Listar mensagens
function carregarMensagens() {
    if (!window.currentContactId) return;

    fetch(
        `messages_api.php?action=list&current_user_id=${window.currentUserId}&contact_id=${window.currentContactId}`
    )
    .then(r => r.json())
    .then(msgs => {
        const div = document.getElementById("messages");
        div.innerHTML = "";
        msgs.forEach(m => {
            let p = document.createElement("p");
            p.textContent = `${m.remetente_id == window.currentUserId ? "Você" : "Ele"}: ${m.conteudo}`;
            div.appendChild(p);
        });
    });
}

// Enviar mensagem
document.getElementById("btnSend").onclick = function () {
    if (!window.currentContactId) return alert("Escolha alguém.");

    const campo = document.getElementById("messageInput");
    const txt = campo.value.trim();
    if (txt === "") return;

    const body = new URLSearchParams();
    body.append("current_user_id", window.currentUserId);
    body.append("destinatario_id", window.currentContactId);
    body.append("conteudo", txt);

    fetch("messages_api.php?action=send", {
        method: "POST",
        headers: {"Content-Type":"application/x-www-form-urlencoded"},
        body
    })
    .then(() => {
        campo.value = "";
        carregarMensagens();
    });
};

// ----- DIGITANDO -----

// Enviar "estou digitando"
const messageInput = document.getElementById('messageInput');
let typingTimeout;
const TYPING_DELAY = 400;

messageInput.addEventListener('input', () => {
    if (!window.currentContactId) return;

    clearTimeout(typingTimeout);
    typingTimeout = setTimeout(() => {
        const body = new URLSearchParams();
        body.append('current_user_id', window.currentUserId);
        body.append('contact_id', window.currentContactId);

        fetch('messages_api.php?action=typing', {
            method: 'POST',
            headers: { 'Content-Type':'application/x-www-form-urlencoded' },
            body
        });
    }, TYPING_DELAY);
});

// Mostrar "digitando..."
const typingIndicator = document.getElementById('typing-indicator');

setInterval(() => {
    if (!window.currentContactId) {
        typingIndicator.style.display = "none";
        return;
    }

    fetch(
        `messages_api.php?action=typing_status&current_user_id=${window.currentUserId}&contact_id=${window.currentContactId}`
    )
    .then(r => r.json())
    .then(data => {
        typingIndicator.style.display = (data.typing === 1 ? "block" : "none");
    });
}, 1000);

// Inicializar
carregarUsuarios();
setInterval(carregarMensagens, 2000); // atualizar mensagens
</script>

</body>
</html>
