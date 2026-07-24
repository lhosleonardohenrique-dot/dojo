<?php
require_once __DIR__ . '/includes/auth.php';
$usuario = dojoExigirLogin();
$pdo = dojoConectar();

// Se já tem partida ativa, manda pra lá
$partidaAtiva = dojoPartidaAtiva($pdo, (int) $usuario['id']);
if ($partidaAtiva) {
    header('Location: partida.php?id=' . $partidaAtiva['id']);
    exit;
}

// Entra na fila (idempotente — se já estava, só atualiza)
if (!dojoEstaNaFila($pdo, (int) $usuario['id'])) {
    dojoEntrarNaFila($pdo, (int) $usuario['id'], (int) $usuario['custo']);
}

$janela = dojoJanelaDoCusto((int) $usuario['custo']);

$dojoTitulo = 'Fila';
require __DIR__ . '/includes/header.php';
?>
<div class="dojo-container">
    <h1 class="dojo-titulo">⚔️ Procurando Adversário</h1>
    <div class="dojo-subtitulo">Fique nessa página — assim que alguém for encontrado, você vai direto pra partida.</div>

    <div class="card fila-status">
        <div class="fila-spinner"></div>
        <div class="fila-tempo" id="filaTempo">00:00</div>
        <div class="fila-janela">Janela: <b><?= $janela['label'] ?></b> (custo <?= (int) $usuario['custo'] ?>)</div>
        <p style="color:var(--muted); font-size:12px; margin-top:14px;">
            Sem oponente na sua janela em ~20s? A busca expande pra janela vizinha automaticamente.
        </p>
        <button class="btn btn-perigo" id="btnCancelar" style="margin-top:20px;">Cancelar Fila</button>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

<script>
let segundos = 0;
const elTempo = document.getElementById('filaTempo');
const btnCancelar = document.getElementById('btnCancelar');

function formatarTempo(s) {
    const m = Math.floor(s / 60).toString().padStart(2, '0');
    const r = (s % 60).toString().padStart(2, '0');
    return `${m}:${r}`;
}

const timerInterval = setInterval(() => {
    segundos++;
    elTempo.textContent = formatarTempo(segundos);
}, 1000);

let checando = false;
async function checarPareamento() {
    if (checando) return;
    checando = true;
    try {
        const resp = await fetch('api/status.php');
        const data = await resp.json();
        if (data.status === 'matched') {
            clearInterval(timerInterval);
            clearInterval(pollInterval);
            window.location.href = 'partida.php?id=' + data.partida_id;
        }
    } catch (e) {
        console.error('Erro ao checar fila:', e);
    }
    checando = false;
}

const pollInterval = setInterval(checarPareamento, 2000);
checarPareamento();

btnCancelar.addEventListener('click', async () => {
    btnCancelar.disabled = true;
    clearInterval(timerInterval);
    clearInterval(pollInterval);
    try {
        await fetch('api/queue_leave.php', { method: 'POST' });
    } catch (e) {}
    window.location.href = 'index.php';
});
</script>
