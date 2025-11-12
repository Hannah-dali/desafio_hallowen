<?php
session_start();
include('conexion.php');
$conexionDB = conectar();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

if (!isset($_SESSION['user_id'])) {
    $_SESSION['flash'] = 'Debes iniciar sesión para votar.';
    header('Location: index.php');
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$disfraz_id = isset($_POST['disfraz_id']) ? (int)$_POST['disfraz_id'] : 0;
if ($disfraz_id <= 0) {
    $_SESSION['flash'] = 'ID de disfraz inválido.';
    header('Location: index.php');
    exit;
}

// Verificar si ya votó
$stmt = $conexionDB->prepare("SELECT id FROM votes WHERE user_id = ? AND disfraz_id = ?");
$stmt->bind_param('ii', $user_id, $disfraz_id);
$stmt->execute();
$r = $stmt->get_result();
if ($r && $r->num_rows > 0) {
    $_SESSION['flash'] = 'Ya has votado por este disfraz.';
    $stmt->close();
    header('Location: index.php');
    exit;
}
$stmt->close();

// Insertar voto
$stmt = $conexionDB->prepare("INSERT INTO votes (user_id, disfraz_id) VALUES (?, ?)");
$stmt->bind_param('ii', $user_id, $disfraz_id);
$ok = $stmt->execute();
$stmt->close();

if ($ok) {
    $_SESSION['flash'] = 'Voto registrado. Gracias.';
} else {
    // Si existe una constraint unique en la BD podría fallar aquí
    $_SESSION['flash'] = 'No se pudo registrar el voto.';
}

header('Location: index.php');
exit;

?>
