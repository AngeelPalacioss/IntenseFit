<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function protegerPagina($rolNecesario)
{
    if (!isset($_SESSION["rol"])) {
        header("Location: index.php");
        exit;
    }

    if ($_SESSION["rol"] != $rolNecesario) {
        if ($_SESSION["rol"] == "admin") {
            header("Location: administrador.php");
        } else {
            header("Location: cliente.php");
        }
        exit;
    }

    // Comprobar también las sesiones abiertas antes de una baja o edición.
    if ($rolNecesario == "cliente") {
        global $conexion;
        require_once __DIR__ . "/conexion.php";
        $consulta = mysqli_prepare($conexion,
            "SELECT c.nombres, c.apellidos, u.correo
             FROM clientes AS c INNER JOIN usuarios AS u ON u.id_usuario = c.id_usuario
             WHERE c.id_cliente = ? AND c.id_usuario = ? AND c.activo = 1");
        mysqli_stmt_bind_param($consulta, "ii", $_SESSION["id_cliente"], $_SESSION["id_usuario"]);
        mysqli_stmt_execute($consulta);
        $cliente = mysqli_fetch_assoc(mysqli_stmt_get_result($consulta));
        mysqli_stmt_close($consulta);
        if (!$cliente) {
            $_SESSION = [];
            session_regenerate_id(true);
            $_SESSION["mensaje"] = "Esta cuenta ya no está activa.";
            header("Location: index.php");
            exit;
        }
        $_SESSION["nombre"] = $cliente["nombres"] . " " . $cliente["apellidos"];
        $_SESSION["correo"] = $cliente["correo"];
    }
}

function escapar($dato)
{
    return htmlspecialchars((string)$dato, ENT_QUOTES, "UTF-8");
}

function responderJson($datos, $codigo = 200)
{
    http_response_code($codigo);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}
?>
