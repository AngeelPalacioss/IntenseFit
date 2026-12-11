<?php
require_once "sesion.php";
protegerPagina("admin");
require_once "conexion.php";
require_once "validacion-cliente.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: administrador.php");
    exit;
}
if (!tokenClienteValido()) {
    http_response_code(403);
    exit("Vuelve a abrir el formulario desde el directorio.");
}

$idCliente = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);
$accion = $_POST["accion"] ?? "";
if (!$idCliente || $idCliente < 1 || !in_array($accion, ["editar", "eliminar"], true)) {
    http_response_code(400);
    exit("Revisa el cliente y la acción seleccionada.");
}

$formulario = "registro-cliente.php?accion=" . $accion . "&id=" . $idCliente;
if ($accion === "editar") {
    $nombre = trim(filter_input(INPUT_POST, "nombre") ?? "");
    $apellidos = trim(filter_input(INPUT_POST, "apellidos") ?? "");
    $telefono = trim(filter_input(INPUT_POST, "telefono") ?? "");
    $nacimiento = trim(filter_input(INPUT_POST, "nacimiento") ?? "");
    $correo = strtolower(trim(filter_input(INPUT_POST, "correo") ?? ""));
    if (!datosClienteValidos($nombre, $apellidos, $telefono, $nacimiento, $correo)) {
        $_SESSION["mensaje"] = "Revisa los datos personales y el correo del cliente.";
        header("Location: " . $formulario);
        exit;
    }
}

// La cuenta, el perfil y las membresías se modifican en una sola transacción.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
mysqli_begin_transaction($conexion);
$destino = "administrador.php";
try {
    $buscar = mysqli_prepare($conexion,
        "SELECT c.id_usuario FROM clientes AS c INNER JOIN usuarios AS u ON u.id_usuario = c.id_usuario
         WHERE c.id_cliente = ? AND c.activo = 1 AND u.rol = 'cliente' FOR UPDATE");
    mysqli_stmt_bind_param($buscar, "i", $idCliente);
    mysqli_stmt_execute($buscar);
    $cliente = mysqli_fetch_assoc(mysqli_stmt_get_result($buscar));

    if (!$cliente) {
        $mensaje = "El cliente ya no está en el directorio.";
    } elseif ($accion === "editar") {
        $editar = mysqli_prepare($conexion,
            "UPDATE clientes AS c INNER JOIN usuarios AS u ON u.id_usuario = c.id_usuario
             SET c.nombres = ?, c.apellidos = ?, c.telefono = ?, c.fecha_nacimiento = ?, u.correo = ?
             WHERE c.id_cliente = ?");
        mysqli_stmt_bind_param($editar, "sssssi", $nombre, $apellidos, $telefono, $nacimiento, $correo, $idCliente);
        mysqli_stmt_execute($editar);
        $mensaje = "Datos del cliente actualizados.";
    } else {
        $pagos = mysqli_prepare($conexion,
            "SELECT p.id_pago FROM pagos AS p INNER JOIN membresias AS m ON m.id_membresia = p.id_membresia
             WHERE m.id_cliente = ? LIMIT 1 FOR UPDATE");
        mysqli_stmt_bind_param($pagos, "i", $idCliente);
        mysqli_stmt_execute($pagos);
        if (mysqli_num_rows(mysqli_stmt_get_result($pagos)) > 0) {
            $baja = mysqli_prepare($conexion, "UPDATE clientes SET activo = 0 WHERE id_cliente = ?");
            mysqli_stmt_bind_param($baja, "i", $idCliente);
            mysqli_stmt_execute($baja);
            $mensaje = "Cliente dado de baja. Su historial de pagos se conserva.";
        } else {
            $membresias = mysqli_prepare($conexion, "DELETE FROM membresias WHERE id_cliente = ?");
            mysqli_stmt_bind_param($membresias, "i", $idCliente);
            mysqli_stmt_execute($membresias);
            $perfil = mysqli_prepare($conexion, "DELETE FROM clientes WHERE id_cliente = ?");
            mysqli_stmt_bind_param($perfil, "i", $idCliente);
            mysqli_stmt_execute($perfil);
            $cuenta = mysqli_prepare($conexion, "DELETE FROM usuarios WHERE id_usuario = ?");
            mysqli_stmt_bind_param($cuenta, "i", $cliente["id_usuario"]);
            mysqli_stmt_execute($cuenta);
            $mensaje = "Cliente eliminado del sistema.";
        }
    }
    mysqli_commit($conexion);
} catch (mysqli_sql_exception $error) {
    mysqli_rollback($conexion);
    $destino = $formulario;
    $mensaje = $error->getCode() == 1062
        ? "Ya existe una cuenta con ese correo. Escribe otro."
        : "No se pudo completar el cambio. Inténtalo de nuevo.";
}
$_SESSION["mensaje"] = $mensaje;
header("Location: " . $destino);
