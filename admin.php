<?php
require_once __DIR__ . '/includes/auth.php';
$usuario = dojoExigirLogin();

if (empty($usuario['is_admin'])) {
    header('Location: index.php');
    exit;
}

$pdo = dojoConectar();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $partidaId = (int) ($_POST['partida_id'] ?? 0);
    $vencedorId = (int) ($_POST['vencedor_id'] ?? 0);

    $stmt = $pdo->prepare("SELECT * FROM partidas WHERE id = :id AND status = 'disputada'");
    $stmt->execute([':id' => $partidaId]);
    $partida = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($partida && in_array($vencedorId, [(int) $partida['jogador1_id'], (int) $partida['jogador2_id']], true)) {
        dojoFinalizarPartida($pdo, $partida, $vencedorId);
    }

    header('Location: admin.php');
    exit;
}

$stmt = $pdo->query("
    SELECT p.*, u1.username AS j1_nome, u2.username AS j2_nome
    FROM partidas p
    JOIN usuarios u1 ON u1.id = p.jogador1_id
    JOIN usuarios u2 ON u2.id = p.jogador2_id
    WHERE p.status = 'disputada'
    ORDER BY p.criado_em ASC
");
$disputas = $stmt->fetchAll(PDO::FETCH_ASSOC);

$dojoTitulo = 'Disputas';
require __DIR__ . '/includes/header.php';
?>
<div class="dojo-container wide">
    <h1 class="dojo-titulo">🛡️ Disputas Pendentes</h1>
    <div class="dojo-subtitulo">Analise os prints e escolha o vencedor real</div>

    <?php if (empty($disputas)): ?>
        <div class="card"><p style="color:var(--muted); text-align:center;">Nenhuma disputa pendente. 🎉</p></div>
    <?php else: ?>
        <?php foreach ($disputas as $d): ?>
            <div class="card">
                <h2><?= dojoEscaparHtml($d['j1_nome']) ?> vs <?= dojoEscaparHtml($d['j2_nome']) ?></h2>
                <p style="color:var(--muted); font-size:13px; margin-bottom:14px;">Partida #<?= (int) $d['id'] ?> · aberta em <?= dojoEscaparHtml($d['criado_em']) ?></p>

                <?php
                $prints = $d['print_disputa'] ? json_decode($d['print_disputa'], true) : [];
                if (empty($prints)):
                ?>
                    <p style="color:var(--muted);">Nenhum print enviado ainda.</p>
                <?php else: ?>
                    <div style="display:flex; gap:12px; flex-wrap:wrap; margin-bottom:16px;">
                        <?php foreach ($prints as $p): ?>
                            <a href="uploads/prints/<?= dojoEscaparHtml($p['arquivo']) ?>" target="_blank">
                                <img src="uploads/prints/<?= dojoEscaparHtml($p['arquivo']) ?>" style="width:160px; border-radius:10px; border:1px solid rgba(212,175,55,0.3);">
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="report-grid">
                    <input type="hidden" name="partida_id" value="<?= (int) $d['id'] ?>">
                    <button type="submit" name="vencedor_id" value="<?= (int) $d['jogador1_id'] ?>" class="btn">✅ <?= dojoEscaparHtml($d['j1_nome']) ?> venceu</button>
                    <button type="submit" name="vencedor_id" value="<?= (int) $d['jogador2_id'] ?>" class="btn btn-secundario">✅ <?= dojoEscaparHtml($d['j2_nome']) ?> venceu</button>
                </form>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
