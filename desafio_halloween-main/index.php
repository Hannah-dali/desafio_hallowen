<?php
session_start();
include('conexion.php');
$conexionDB = conectar();

// Obtener lista de disfraces con conteo de votos
$sql = "SELECT d.id, d.nombre, d.descripcion, d.foto, COALESCE(v.cnt,0) AS votos
        FROM disfraces d
        LEFT JOIN (
          SELECT disfraz_id, COUNT(*) AS cnt FROM votes GROUP BY disfraz_id
        ) v ON d.id = v.disfraz_id
        ORDER BY votos DESC, d.id ASC";
$res = $conexionDB->query($sql);

// Si usuario logueado, obtener ids de disfraces ya votados por él
$votedIds = [];
if (isset($_SESSION['user_id'])) {
    $stmt = $conexionDB->prepare("SELECT disfraz_id FROM votes WHERE user_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $r = $stmt->get_result();
    while ($row = $r->fetch_assoc()) $votedIds[] = (int)$row['disfraz_id'];
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Concurso de disfraces de Halloween</title>
    <link rel="stylesheet" href="css/estilos.css">
    <style>
        /* pequeño estilo para mensaje flash */
        .flash { background:#fffae6; padding:8px; border:1px solid #ffd976; margin:10px 0; }
    </style>
</head>
<body>
    <nav>
        <ul>
            <li><a href="#disfraces-list">Ver Disfraces</a></li>
            <li><a href="#registro">Registro</a></li>
            <li><a href="#login">Iniciar Sesión</a></li>
            <li><a href="#admin">Panel de Administración</a></li>
        </ul>
    </nav>
    <header>
        <h1>Concurso de disfraces de Halloween</h1>
    </header>
    <main>
        <?php if (!empty($_SESSION['flash'])): ?>
            <div class="flash"><?= htmlspecialchars($_SESSION['flash']) ?></div>
            <?php unset($_SESSION['flash']); ?>
        <?php endif; ?>

        <section id="disfraces-list" class="section">

        <?php
        if ($res && $res->num_rows > 0):
            while ($dis = $res->fetch_assoc()):
                $id = (int)$dis['id'];
                $nombre = htmlspecialchars($dis['nombre']);
                $desc = htmlspecialchars($dis['descripcion']);
                $foto = htmlspecialchars($dis['foto'] ?: 'imagenes/fondo.jpg');
                $votos = (int)$dis['votos'];
                $already = in_array($id, $votedIds);
        ?>

            <div class="disfraz">
                <h2><?= $nombre ?></h2>
                <p><?= nl2br($desc) ?></p>
                <p><img src="<?= $foto ?>" alt="<?= $nombre ?>" style="max-width:100%;"></p>
                <p>Votos: <strong><?= $votos ?></strong></p>

                <?php if (!isset($_SESSION['user_id'])): ?>
                    <p><em>Inicia sesión para votar</em></p>
                <?php else: ?>
                    <form action="votar.php" method="POST" style="display:inline">
                        <input type="hidden" name="disfraz_id" value="<?= $id ?>">
                        <button type="submit" <?= $already ? 'disabled' : '' ?>><?= $already ? 'Ya votaste' : 'Votar' ?></button>
                    </form>
                <?php endif; ?>
            </div>
            <hr>

        <?php
            endwhile;
        else:
            echo "<p>No hay disfraces aún.</p>";
        endif;
        ?>
        </section>

        <section id="registro" class="section">
            <h2>Registro</h2>
            <form action="procesar_registro.php" method="POST">
                <label for="username">Nombre de Usuario:</label>
                <input type="text" id="username" name="username" required>

                <label for="password">Contraseña:</label>
                <input type="password" id="password" name="password" required>

                <button type="submit">Registrarse</button>
            </form>
        </section>

        <section id="login" class="section">
            <h2>Iniciar Sesión</h2>
            <form action="procesar_login.php" method="POST">
                <label for="login-username">Nombre de Usuario:</label>
                <input type="text" id="login-username" name="login-username" required>

                <label for="login-password">Contraseña:</label>
                <input type="password" id="login-password" name="login-password" required>

                <button type="submit">Iniciar Sesión</button>
            </form>
        </section>

        <section id="admin" class="section">
            <h2>Panel de Administración</h2>
            <form action="procesar_disfraz.php" method="POST" enctype="multipart/form-data">
                <label for="disfraz-nombre">Nombre del Disfraz:</label>
                <input type="text" id="disfraz-nombre" name="disfraz-nombre" required>

                <label for="disfraz-descripcion">Descripción del Disfraz:</label>
                <textarea id="disfraz-descripcion" name="disfraz-descripcion" required></textarea>

                <label for="disfraz-foto">Foto:</label>
                <input type="file" id="disfraz-foto" name="disfraz-foto" required>

                <button type="submit">Agregar Disfraz</button>
            </form>
        </section>
    </main>
    <script src="js/script.js"></script>
</body>
</html>
