<?php
require_once __DIR__ . '/includes/auth.php';
$usuario = dojoExigirLogin();
$pdo = dojoConectar();

$janelaSelecionada = $_GET['janela'] ?? 'todas';

$sql = "SELECT username, custo, mmr, vitorias, derrotas FROM usuarios";
$params = [];
if ($janelaSelecionada !== 'todas') {
    [$min, $max] = array_map('intval', explode('-', $janelaSelecionada));
    $sql .= " WHERE custo >= :min AND custo <= :max";
    $params = [':min' => $min, ':max' => $max];
}
$sql .= " ORDER BY mmr DESC LIMIT 100";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$jogadores = $stmt->fetchAll(PDO::FETCH_ASSOC);

$dojoTitulo = 'Ranking';
require __DIR__ . '/includes/header.php';
?>
<div class="dojo-container wide">
    <h1 class="dojo-titulo">🏆 Ranking</h1>
    <div class="dojo-subtitulo">Os melhores MMRs do Dojo, por janela de custo</div>

    <div class="janela-tabs">
        <a href="ranking.php?janela=todas" class="janela-tab <?= $janelaSelecionada === 'todas' ? 'ativo' : '' ?>">Todas</a>
        <?php foreach (DOJO_JANELAS as $j): $valor = $j['min'] . '-' . $j['max']; ?>
            <a href="ranking.php?janela=<?= $valor ?>" class="janela-tab <?= $janelaSelecionada === $valor ? 'ativo' : '' ?>"><?= $j['label'] ?></a>
        <?php endforeach; ?>
    </div>

    <div class="card">
        <?php if (empty($jogadores)): ?>
            <p style="color:var(--muted); text-align:center; padding:20px 0;">Ninguém nessa janela ainda.</p>
        <?php else: ?>
            <table class="ranking-tabela">
                <thead>
                    <tr><th>#</th><th>Jogador</th><th>Custo</th><th>MMR</th><th>V</th><th>D</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($jogadores as $i => $j): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= dojoEscaparHtml($j['username']) ?></td>
                            <td><?= (int) $j['custo'] ?></td>
                            <td class="mmr"><?= (int) $j['mmr'] ?></td>
                            <td><?= (int) $j['vitorias'] ?></td>
                            <td><?= (int) $j['derrotas'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
