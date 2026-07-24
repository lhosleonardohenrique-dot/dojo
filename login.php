<?php
// dojo/login.php

// Inclui a configuração de idioma
require_once __DIR__ . '/../config/lang.php';

// Inclui a autenticação
require_once __DIR__ . '/includes/auth.php';

// Se já estiver logado, vai para o dashboard
if (dojoUsuarioLogado()) {
    header('Location: index.php');
    exit;
}

$erro = null;
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $senha = $_POST['senha'] ?? '';

    $pdo = dojoConectar();
    $usuario = dojoBuscarUsuarioPorNome($pdo, $username);

    if (!$usuario || !password_verify($senha, $usuario['senha_hash'])) {
        $erro = __('dojo_erro_login');
    } else {
        dojoFazerLogin((int) $usuario['id']);
        header('Location: index.php');
        exit;
    }
}

$dojoTitulo = __('dojo_entrar_titulo');
require __DIR__ . '/includes/header.php';
?>
<div class="dojo-container">
    <h1 class="dojo-titulo"><?= __('dojo_entrar_titulo') ?></h1>
    <div class="dojo-subtitulo"><?= __('dojo_subtitulo') ?></div>

    <div class="card">
        <?php if ($erro): ?>
            <div class="erro-box">⚠️ <?= dojoEscaparHtml($erro) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="username"><?= __('dojo_usuario') ?></label>
                <input type="text" id="username" name="username" value="<?= dojoEscaparHtml($username) ?>" required autofocus>
            </div>
            <div class="form-group">
                <label for="senha"><?= __('dojo_senha') ?></label>
                <input type="password" id="senha" name="senha" required>
            </div>
            <button type="submit" class="btn btn-full"><?= __('dojo_login_btn') ?></button>
        </form>
    </div>

    <p style="text-align:center; color:var(--muted); font-size:14px;">
        <?= __('dojo_sem_conta') ?> <a href="register.php" style="color:var(--gold);"><?= __('dojo_criar_conta') ?></a>
    </p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>