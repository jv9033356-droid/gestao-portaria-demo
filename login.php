<?php
session_start();
require 'db.php'; 

// Variável para controlar a abertura do modal
$abrirModalTrocaSenha = false;
$msgSucesso = "";
$erro = "";

// --- LÓGICA 1: PROCESSAR A TROCA DE SENHA ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['nova_senha'])) {
    $novaSenha = $_POST['nova_senha'];
    $confirmaSenha = $_POST['confirma_senha'];
    $idUsuarioTroca = $_SESSION['temp_id_troca'] ?? null;

    if ($idUsuarioTroca && $novaSenha === $confirmaSenha) {
        // Criptografa a nova senha (MUITO IMPORTANTE manter o padrão hash que vi no seu banco)
        $hashNovaSenha = password_hash($novaSenha, PASSWORD_DEFAULT);

        // Atualiza no banco e remove a flag de primeiro acesso
        $stmtUpdate = $pdo->prepare("UPDATE usuarios SET senha = :senha, primeiro_acesso = 0 WHERE id = :id");
        $stmtUpdate->execute([':senha' => $hashNovaSenha, ':id' => $idUsuarioTroca]);

        // Limpa a sessão temporária e define a mensagem
        unset($_SESSION['temp_id_troca']);
        $msgSucesso = "Senha alterada com sucesso! Faça login novamente.";
    } else {
        $erro = "As senhas não conferem ou sessão expirou.";
        $abrirModalTrocaSenha = true; // Mantém modal aberto se der erro
    }
}

// --- LÓGICA 2: PROCESSAR O LOGIN NORMAL ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['usuario']) && !isset($_POST['nova_senha'])) {
    $usuario = $_POST['usuario'] ?? '';
    $senha = $_POST['senha'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE usuario = :usuario");
    $stmt->execute([':usuario' => $usuario]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($senha, $user['senha'])) {
        
        // VERIFICAÇÃO DE PRIMEIRO ACESSO
        // Se a coluna primeiro_acesso for 1, a gente para tudo e abre o modal
        if ($user['primeiro_acesso'] == 1) {
            $abrirModalTrocaSenha = true;
            // Guardamos o ID numa sessão temporária só pra fazer a troca
            $_SESSION['temp_id_troca'] = $user['id'];
            $erro = "Primeiro acesso detectado. Por favor, defina uma nova senha.";
        } else {
            // Fluxo normal: Loga e redireciona
            $_SESSION['usuario'] = $user['usuario'];
            $_SESSION['nomeCompleto'] = $user['nome_completo'];
            $_SESSION['tipoUsuario'] = $user['tipo'];

            session_regenerate_id(true);

            if ($user['tipo'] === 'rh') {
                header('Location: portal_acessos/cadastro_rh.php');
            } else {
                header('Location: livro_ocorrencias.php');
            }

            exit;
        }

    } else {
        $erro = "Usuário ou senha inválidos.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Livro de Registros</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        /* --- SEU CSS ORIGINAL (Mantido) --- */
        body { margin: 0; font-family: Arial, sans-serif; background: url('background.svg') no-repeat center center fixed; background-size: cover; min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .login-box { background: #fff; border-radius: 18px; box-shadow: 0 8px 32px rgba(23,97,160,0.18); padding: 48px 36px 36px 36px; width: 370px; text-align: center; position: relative; display: flex; flex-direction: column; align-items: center; gap: 10px; }
        .login-box img { width: 160px; margin-bottom: 10px; }
        .login-box h2 { color: #1761a0; margin-bottom: 24px; font-size: 1.6rem; font-weight: 700; letter-spacing: 1px; }
        .login-box input { width: 100%; padding: 14px 12px; margin: 8px 0; border: 1.5px solid #b0bec5; border-radius: 8px; font-size: 1.07rem; background: #f7fafc; transition: border 0.2s; }
        .login-box input:focus { border-color: #1761a0; outline: none; }
        .login-box button { width: 100%; padding: 14px 0; background: linear-gradient(90deg, #1761a0 60%, #2196f3 100%); color: #fff; border: none; border-radius: 8px; font-size: 1.13rem; font-weight: bold; margin-top: 10px; cursor: pointer; box-shadow: 0 2px 8px rgba(33,150,243,0.08); transition: background 0.2s, box-shadow 0.2s; }
        .login-box button:hover { background: linear-gradient(90deg, #0d4070 60%, #1761a0 100%); box-shadow: 0 4px 16px rgba(33,150,243,0.13); }
        .erro { color: #c00; margin-bottom: 10px; font-size: 1rem; font-weight: 500; }
        .sucesso { color: #28a745; margin-bottom: 10px; font-size: 1rem; font-weight: 500; }
        .login-box form { width: 100%; display: flex; flex-direction: column; align-items: center; gap: 12px; }
        .login-box input, .login-box button { width: 90%; max-width: 320px; box-sizing: border-box; }
        
        /* --- CSS DO MODAL (Novo) --- */
        .modal-overlay {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0, 0, 0, 0.7);
            display: none; /* Escondido por padrão */
            justify-content: center; align-items: center;
            z-index: 1000;
        }
        .modal-overlay.active { display: flex; }
        .modal-content {
            background: #fff; padding: 30px; border-radius: 12px;
            width: 90%; max-width: 400px; text-align: center;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        }
        .modal-content h3 { color: #1761a0; margin-top: 0; }
    </style>
</head>
<body>

    <div class="login-box">
        <img src="logo.svg" alt="Logo da empresa">
        <h2>Livro de Registros</h2>
        
        <?php if (!empty($erro)): ?>
            <div class="erro"><?php echo $erro; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($msgSucesso)): ?>
            <div class="sucesso"><?php echo $msgSucesso; ?></div>
        <?php endif; ?>

        <form method="post" autocomplete="off">
            <input type="text" name="usuario" placeholder="Usuário" required autofocus>
            <input type="password" name="senha" placeholder="Senha" required>
            <button type="submit">ENTRAR</button>
        </form>
    </div>

    <div class="modal-overlay <?php echo $abrirModalTrocaSenha ? 'active' : ''; ?>" id="modalTrocaSenha">
        <div class="modal-content">
            <h3>Definir Nova Senha</h3>
            <p>Este é seu primeiro acesso. Por segurança, defina uma nova senha.</p>
            <form method="post" autocomplete="off">
                <input type="password" name="nova_senha" placeholder="Nova Senha" required>
                <input type="password" name="confirma_senha" placeholder="Confirmar Nova Senha" required>
                <button type="submit">SALVAR SENHA</button>
            </form>
        </div>
    </div>

</body>
</html>