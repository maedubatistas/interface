<?php
// authenticate.php
session_start();
require_once 'db_config.php'; // arquivo com conexão PDO/MySQL

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.html');
    exit;
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if ($email === '' || $password === '') {
    $msg = urlencode('Preencha usuário e senha.');
    header("Location: login.html?error={$msg}");
    exit;
}

try {
    // Conexão PDO (veja db_config.php abaixo)
    $pdo = getPDO();

    $stmt = $pdo->prepare('SELECT user_id, nome, email, senha_hash, papel FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        // usuário não encontrado
        $msg = urlencode('Usuário não encontrado');
        header("Location: login.html?error={$msg}");
        exit;
    }

    // verifica senha com password_verify
    if (!password_verify($password, $user['senha_hash'])) {
        $msg = urlencode('Senha incorreta');
        header("Location: login.html?error={$msg}");
        exit;
    }

    // Sucesso: inicializar sessão
    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['user_nome'] = $user['nome'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_papel'] = $user['papel'];
    $_SESSION['last_activity'] = time();

    // redireciona para a página principal
    header('Location: main.php?success=' . urlencode('Login realizado com sucesso'));
    exit;

} catch (Exception $e) {
    // Em caso de erro interno, não vaza stack trace no frontend
    $msg = urlencode('Erro interno. Tente novamente.');
    header("Location: login.html?error={$msg}");
    exit;
}
