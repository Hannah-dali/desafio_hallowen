<?php
session_start();
include('conexion.php');
$conexionDB = conectar();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    $_SESSION['flash'] = 'Completa usuario y contraseña.';
    header('Location: index.php');
    exit;
}

// Verificar si ya existe
$stmt = $conexionDB->prepare("SELECT id FROM users WHERE username = ?");
$stmt->bind_param('s', $username);
$stmt->execute();
$r = $stmt->get_result();
if ($r && $r->num_rows > 0) {
    $_SESSION['flash'] = 'El nombre de usuario ya existe.';
    $stmt->close();
    header('Location: index.php');
    exit;
}
$stmt->close();

$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $conexionDB->prepare("INSERT INTO users (username, password_hash) VALUES (?, ?)");
$stmt->bind_param('ss', $username, $hash);
$ok = $stmt->execute();
$stmt->close();

if ($ok) {
    $_SESSION['flash'] = 'Registro completado. Ya puedes iniciar sesión.';
} else {
    $_SESSION['flash'] = 'Error al registrar el usuario.';
}

header('Location: index.php');
exit;

?>
