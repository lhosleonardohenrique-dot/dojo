<?php
require_once __DIR__ . '/includes/auth.php';

if (dojoUsuarioLogado()) {
    header('Location: index.php');
    exit;
}

$erro = null;
$username = '';
$custoSelecionado = 40;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $confirmarSenha = $_POST['confirmar_senha'] ?? '';
    $custo = (int) ($_POST['custo'] ?? 0);
    $custoSelecionado = $custo;

    if ($username === '' || dojoStrlen($username) < 3) {
        $erro = 'O nome de usuário precisa ter pelo menos 3 caracteres.';
    } elseif (!preg_match('/^[a-zA-Z0-9_\-]+$/', $username)) {
        $erro = 'Use apenas letras, números, "_" ou "-" no nome de usuário.';
    } elseif (dojoStrlen($senha) < 4) {
        $erro = 'A senha precisa ter pelo menos 4 caracteres.';
    } elseif ($senha !== $confirmarSenha) {
        $erro = 'As senhas não coincidem.';
    } elseif (!in_array($custo, DOJO_CUSTOS_VALIDOS, true)) {
        $erro = 'Escolha um custo válido.';
    } else {
        $pdo = dojoConectar();
        if (dojoBuscarUsuarioPorNome($pdo, $username)) {
            $erro = 'Esse nome de usuário já está em uso.';
        } else {
            $primeiroUsuario = (int) $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn() === 0;

            $stmt = $pdo->prepare("
                INSERT INTO usuarios (username, senha_hash, custo, mmr, is_admin)
                VALUES (:u, :s, :c, :mmr, :admin)
            ");
            $stmt->execute([
                ':u' => $username,
                ':s' => password_hash($senha, PASSWORD_DEFAULT),
                ':c' => $custo,
                ':mmr' => DOJO_MMR_INICIAL,
                ':admin' => $primeiroUsuario ? 1 : 0, // o primeiro usuário criado vira admin (resolve disputas)
            ]);

            dojoFazerLogin((int) $pdo->lastInsertId());
            header('Location: index.php');
            exit;
        }
    }
}

$dojoTitulo = 'Criar Conta';
require __DIR__ . '/includes/header.php';
?>
<div class="dojo-container">
    <h1 class="dojo-titulo">⛩️ Criar Conta</h1>
    <div class="dojo-subtitulo">Sem e-mail, sem enrolação — só usuário, senha e seu custo.</div>

    <div class="card">
        <?php if ($erro): ?>
            <div class="erro-box">⚠️ <?= dojoEscaparHtml($erro) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="username">Nome de usuário</label>
                <input type="text" id="username" name="username" value="<?= dojoEscaparHtml($username) ?>" required minlength="3" autofocus>
            </div>
            <div class="form-group">
                <label for="senha">Senha</label>
                <input type="password" id="senha" name="senha" required minlength="4">
            </div>
            <div class="form-group">
                <label for="confirmar_senha">Confirmar senha</label>
                <input type="password" id="confirmar_senha" name="confirmar_senha" required minlength="4">
            </div>
            <div class="form-group">
                <label for="custo">Seu custo</label>
                <select id="custo" name="custo" required>
                    <?php foreach (DOJO_CUSTOS_VALIDOS as $c): ?>
                        <option value="<?= $c ?>" <?= $c === $custoSelecionado ? 'selected' : '' ?>><?= $c ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="form-hint">Define a janela de matchmaking em que você entra (ex: <?= dojoJanelaDoCusto($custoSelecionado)['label'] ?>). Você começa com <?= DOJO_MMR_INICIAL ?> MMR.</div>
            </div>
            <button type="submit" class="btn btn-full">Criar conta e entrar</button>
        </form>
    </div>

    <p style="text-align:center; color:var(--muted); font-size:14px;">
        Já tem conta? <a href="login.php" style="color:var(--gold);">Entrar</a>
    </p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
