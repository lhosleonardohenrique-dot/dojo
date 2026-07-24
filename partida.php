<?php
// dojo/partida.php

require_once __DIR__ . '/includes/auth.php';
$usuario = dojoExigirLogin();
$pdo = dojoConectar();

$partidaId = (int) ($_GET['id'] ?? 0);

if (!$partidaId) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM partidas WHERE id = :id");
$stmt->execute([':id' => $partidaId]);
$partida = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$partida) {
    header('Location: index.php');
    exit;
}

$meuId = (int) $usuario['id'];
$souParticipante = in_array($meuId, [(int) $partida['jogador1_id'], (int) $partida['jogador2_id']], true);

if (!$souParticipante) {
    header('Location: index.php');
    exit;
}

$oponenteId = dojoOponente($partida, $meuId);
$oponente = dojoBuscarUsuario($pdo, $oponenteId);
$souJ1 = (int) $partida['jogador1_id'] === $meuId;

$dojoTitulo = 'Partida vs ' . $oponente['username'];
require __DIR__ . '/includes/header.php';
?>

<div class="dojo-container">
    <h1 class="dojo-titulo">⚔️ Sua Partida</h1>
    
    <div class="card">
        <div class="vs-box">
            <div class="vs-jogador eu">
                <div class="nome"><?= dojoEscaparHtml($usuario['username']) ?></div>
                <div class="info">custo <?= (int) $usuario['custo'] ?> · <?= (int) $usuario['mmr'] ?> MMR</div>
            </div>
            <div class="vs-versus">VS</div>
            <div class="vs-jogador">
                <div class="nome"><?= dojoEscaparHtml($oponente['username']) ?></div>
                <div class="info">custo <?= (int) $oponente['custo'] ?> · <?= (int) $oponente['mmr'] ?> MMR</div>
            </div>
        </div>

        <div id="areaStatus"></div>
    </div>

    <div class="card">
        <h2>💬 Chat</h2>
        <div class="chat-box" id="chatBox">
            <div class="chat-mensagens" id="chatMensagens"></div>
            <div class="chat-input-row">
                <input type="text" id="inputMensagem" placeholder="Digite sua mensagem..." maxlength="500" autocomplete="off">
                <button id="btnEnviar">Enviar</button>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

<script>
const PARTIDA_ID = <?= (int) $partida['id'] ?>;
const MEU_ID = <?= $meuId ?>;
const OPONENTE_ID = <?= $oponenteId ?>;
const MEU_NOME = <?= json_encode($usuario['username']) ?>;
const OPONENTE_NOME = <?= json_encode($oponente['username']) ?>;
let STATUS_ATUAL = <?= json_encode($partida['status']) ?>;
let ULTIMO_ID_MSG = 0;

const chatMensagens = document.getElementById('chatMensagens');
const areaStatus = document.getElementById('areaStatus');
const inputMensagem = document.getElementById('inputMensagem');
const btnEnviar = document.getElementById('btnEnviar');

function escapeHtml(s) {
    const d = document.createElement('div');
    d.textContent = s;
    return d.innerHTML;
}

function renderMensagem(m) {
    const div = document.createElement('div');
    div.className = 'chat-msg ' + (m.usuario_id == MEU_ID ? 'minha' : 'dele');
    const autor = m.usuario_id == MEU_ID ? 'Você' : escapeHtml(m.username);
    div.innerHTML = `<span class="autor">${autor}</span>${escapeHtml(m.mensagem)}`;
    chatMensagens.appendChild(div);
    chatMensagens.scrollTop = chatMensagens.scrollHeight;
}

function renderStatus() {
    if (STATUS_ATUAL === 'em_andamento') {
        areaStatus.innerHTML = `
            <p style="text-align:center; color:var(--muted); margin-bottom:12px;">Quando a partida acabar, reporte quem venceu:</p>
            <div class="report-grid">
                <button class="btn" onclick="reportar(MEU_ID)">✅ Eu venci</button>
                <button class="btn btn-secundario" onclick="reportar(OPONENTE_ID)">${escapeHtml(OPONENTE_NOME)} venceu</button>
            </div>
        `;
    } else if (STATUS_ATUAL === 'aguardando_confirmacao') {
        areaStatus.innerHTML = `<p style="text-align:center; color:var(--muted);">Aguardando confirmação...</p>`;
    } else if (STATUS_ATUAL === 'disputada') {
        areaStatus.innerHTML = `
            <div class="erro-box">⚠️ Vocês discordaram sobre o resultado. Envie o print da partida para resolver a disputa (um administrador vai analisar).</div>
            <form id="formPrint" enctype="multipart/form-data">
                <div class="form-group">
                    <input type="file" name="print" accept="image/png,image/jpeg,image/webp" required>
                </div>
                <button type="submit" class="btn btn-full">📤 Enviar Print</button>
            </form>
            <div id="printMsg"></div>
        `;
        document.getElementById('formPrint').addEventListener('submit', enviarPrint);
    } else if (STATUS_ATUAL === 'finalizada') {
        areaStatus.innerHTML = `<div class="sucesso-box" style="text-align:center;">🏁 Partida finalizada! <a href="index.php" style="color:var(--gold);">Voltar ao início</a></div>`;
    }
}

async function reportar(vencedorId) {
    const resp = await fetch('api/report.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `partida_id=${PARTIDA_ID}&vencedor_id=${vencedorId}`
    });
    const data = await resp.json();
    if (data.ok) {
        STATUS_ATUAL = data.novo_status;
        renderStatus();
        if (STATUS_ATUAL === 'finalizada') {
            setTimeout(() => window.location.reload(), 1500);
        }
    } else {
        alert(data.erro || 'Não foi possível reportar.');
    }
}

async function enviarPrint(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);
    formData.append('partida_id', PARTIDA_ID);
    const resp = await fetch('api/dispute_upload.php', { method: 'POST', body: formData });
    const data = await resp.json();
    const msgEl = document.getElementById('printMsg');
    if (data.ok) {
        msgEl.innerHTML = '<div class="sucesso-box">✅ Print enviado! Aguarde um administrador analisar a disputa.</div>';
        form.querySelector('button').disabled = true;
    } else {
        msgEl.innerHTML = `<div class="erro-box">⚠️ ${escapeHtml(data.erro || 'Erro ao enviar')}</div>`;
    }
}

async function pollChat() {
    try {
        const url = `api/chat_poll.php?partida_id=${PARTIDA_ID}&desde_id=${ULTIMO_ID_MSG}`;
        console.log('Polling chat:', url);
        
        const resp = await fetch(url);
        if (!resp.ok) {
            console.error('Erro na resposta:', resp.status);
            return;
        }
        
        const data = await resp.json();
        console.log('Dados do chat:', data);
        
        if (!data.ok) {
            console.error('Erro no chat:', data.erro);
            return;
        }

        let novasMsgs = false;
        data.mensagens.forEach(m => {
            renderMensagem(m);
            ULTIMO_ID_MSG = Math.max(ULTIMO_ID_MSG, m.id);
            novasMsgs = true;
        });

        if (data.status !== STATUS_ATUAL) {
            STATUS_ATUAL = data.status;
            renderStatus();
        }

        if (STATUS_ATUAL === 'finalizada') {
            clearInterval(chatInterval);
        }
    } catch (err) {
        console.error('Erro no poll do chat:', err);
    }
}

// Enviar mensagem
function enviarMensagem() {
    const texto = inputMensagem.value.trim();
    if (!texto) return;
    
    console.log('Enviando mensagem:', texto);
    inputMensagem.value = '';
    btnEnviar.disabled = true;
    
    fetch('api/chat_send.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `partida_id=${PARTIDA_ID}&mensagem=${encodeURIComponent(texto)}`
    })
    .then(resp => resp.json())
    .then(data => {
        console.log('Resposta do envio:', data);
        btnEnviar.disabled = false;
        if (data.ok) {
            pollChat(); // Atualiza imediatamente
        } else {
            alert('Erro ao enviar: ' + (data.erro || 'desconhecido'));
        }
    })
    .catch(err => {
        console.error('Erro ao enviar:', err);
        btnEnviar.disabled = false;
    });
}

// Eventos
btnEnviar.addEventListener('click', enviarMensagem);
inputMensagem.addEventListener('keypress', (e) => {
    if (e.key === 'Enter') {
        e.preventDefault();
        enviarMensagem();
    }
});

// Inicializa
renderStatus();
pollChat();
const chatInterval = setInterval(pollChat, 3000);

console.log('Chat iniciado! Partida ID:', PARTIDA_ID);
console.log('Meu ID:', MEU_ID);
console.log('Oponente ID:', OPONENTE_ID);
</script>