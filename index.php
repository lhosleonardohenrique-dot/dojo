<?php
require_once __DIR__ . '/includes/auth.php';
$usuario = dojoExigirLogin();
$pdo = dojoConectar();

// Se já está numa partida ativa ou na fila, manda direto pra lá
$partidaAtiva = dojoPartidaAtiva($pdo, (int) $usuario['id']);
if ($partidaAtiva) {
    header('Location: partida.php?id=' . $partidaAtiva['id']);
    exit;
}
if (dojoEstaNaFila($pdo, (int) $usuario['id'])) {
    header('Location: fila.php');
    exit;
}

$janela = dojoJanelaDoCusto((int) $usuario['custo']);

$stmt = $pdo->prepare("
    SELECT p.*,
        CASE WHEN p.jogador1_id = :uid THEN u2.username ELSE u1.username END AS oponente_nome
    FROM partidas p
    JOIN usuarios u1 ON u1.id = p.jogador1_id
    JOIN usuarios u2 ON u2.id = p.jogador2_id
    WHERE (p.jogador1_id = :uid OR p.jogador2_id = :uid) AND p.status = 'finalizada'
    ORDER BY p.finalizada_em DESC
    LIMIT 10
");
$stmt->execute([':uid' => $usuario['id']]);
$historico = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalPartidas = (int) $usuario['vitorias'] + (int) $usuario['derrotas'];
$winrate = $totalPartidas > 0 ? round($usuario['vitorias'] / $totalPartidas * 100) : 0;

$dojoTitulo = 'Início';
require __DIR__ . '/includes/header.php';
?>
<div class="dojo-container">
    <h1 class="dojo-titulo">⛩️ Bem-vindo, <?= dojoEscaparHtml($usuario['username']) ?></h1>
    <div class="dojo-subtitulo">Janela de matchmaking: <?= $janela['label'] ?> (custo <?= (int) $usuario['custo'] ?>)</div>

    <div class="card">
        <div class="stats-grid">
            <div class="stat-box">
                <div class="valor"><?= (int) $usuario['mmr'] ?></div>
                <div class="label">MMR</div>
            </div>
            <div class="stat-box">
                <div class="valor"><?= (int) $usuario['vitorias'] ?></div>
                <div class="label">Vitórias</div>
            </div>
            <div class="stat-box">
                <div class="valor"><?= (int) $usuario['derrotas'] ?></div>
                <div class="label">Derrotas</div>
            </div>
            <div class="stat-box">
                <div class="valor"><?= $winrate ?>%</div>
                <div class="label">Winrate</div>
            </div>
        </div>
        <a href="fila.php" class="btn btn-full" style="margin-top:10px;">⚔️ Entrar na Fila</a>
    </div>

    <div class="card">
        <h2>📋 Últimas Partidas</h2>
        <?php if (empty($historico)): ?>
            <p style="color:var(--muted); text-align:center; padding:10px 0;">Você ainda não jogou nenhuma partida.</p>
        <?php else: ?>
            <?php foreach ($historico as $p):
                $souJ1 = (int) $p['jogador1_id'] === (int) $usuario['id'];
                $meuMmrAntes = $souJ1 ? (int) $p['mmr1_antes'] : (int) $p['mmr2_antes'];
                $meuMmrDepois = $souJ1 ? (int) $p['mmr1_depois'] : (int) $p['mmr2_depois'];
                $delta = $meuMmrDepois - $meuMmrAntes;
                $venci = (int) $p['vencedor_final'] === (int) $usuario['id'];
            ?>
                <div class="historico-linha">
                    <span class="historico-resultado <?= $venci ? 'vitoria' : 'derrota' ?>"><?= $venci ? 'VITÓRIA' : 'DERROTA' ?></span>
                    <span>vs <b><?= dojoEscaparHtml($p['oponente_nome']) ?></b></span>
                    <span class="historico-mmr-delta <?= $delta >= 0 ? 'positivo' : 'negativo' ?>"><?= $delta >= 0 ? '+' : '' ?><?= $delta ?> MMR</span>
                    <span style="color:var(--muted); font-size:12px;"><?= dojoEscaparHtml($p['finalizada_em']) ?></span>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
