<?php
require_once "sesion.php";
protegerPagina("admin");
require_once "conexion.php";
$accion = $_GET["accion"] ?? "registrar";
$idCliente = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
$cliente = [];
$planes = [];
if ($accion === "registrar") {
    $nombrePanel = "Registrar cliente";
    $paginaActiva = "registro";
    $consultaPlanes = mysqli_query($conexion, "SELECT id_plan, nombre, precio FROM planes_membresia WHERE activo = 1 ORDER BY duracion_meses");
    while ($plan = mysqli_fetch_assoc($consultaPlanes)) {
        $planes[] = $plan;
    }
} else {
    if (!in_array($accion, ["editar", "eliminar"], true) || !$idCliente || $idCliente < 1) {
        header("Location: administrador.php");
        exit;
    }
    $consulta = mysqli_prepare($conexion,
        "SELECT c.nombres, c.apellidos, c.telefono, c.fecha_nacimiento, u.correo
         FROM clientes AS c INNER JOIN usuarios AS u ON u.id_usuario = c.id_usuario
         WHERE c.id_cliente = ? AND c.activo = 1 AND u.rol = 'cliente'");
    mysqli_stmt_bind_param($consulta, "i", $idCliente);
    mysqli_stmt_execute($consulta);
    $cliente = mysqli_fetch_assoc(mysqli_stmt_get_result($consulta));
    mysqli_stmt_close($consulta);
    if (!$cliente) {
        $_SESSION["mensaje"] = "El cliente ya no está en el directorio.";
        header("Location: administrador.php");
        exit;
    }
    $nombrePanel = $accion === "editar" ? "Editar cliente" : "Eliminar cliente";
    $paginaActiva = "admin";
}
$_SESSION["token_clientes"] ??= bin2hex(random_bytes(32));
$mensaje = $_SESSION["mensaje"] ?? "";
unset($_SESSION["mensaje"]);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IntenseFit | <?php echo escapar($nombrePanel); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Krub:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <?php include "header.php"; ?>
    <main class="contenedor contenido">
        <div class="titulo-pagina">
            <div>
                <p class="etiqueta">DIRECTORIO</p>
                <h1><?php echo escapar($nombrePanel); ?></h1>
                <?php if ($cliente) { ?>
                    <p>Cliente #<?php echo $idCliente; ?> · <?php echo escapar($cliente["nombres"] . " " . $cliente["apellidos"]); ?></p>
                <?php } else { ?>
                    <p>Captura sus datos y crea el acceso al portal.</p>
                <?php } ?>
            </div>
        </div>
        <?php if ($mensaje != "") { ?>
            <p class="mensaje-error"><?php echo escapar($mensaje); ?></p>
        <?php } ?>
        <form class="formulario-registro" action="<?php echo $accion === 'registrar' ? 'guardar-cliente.php' : 'administrar-cliente.php'; ?>" method="post">
            <input type="hidden" name="token" value="<?php echo escapar($_SESSION["token_clientes"]); ?>">
            <?php if ($cliente) { ?>
                <input type="hidden" name="id" value="<?php echo $idCliente; ?>">
                <input type="hidden" name="accion" value="<?php echo escapar($accion); ?>">
            <?php } ?>
            <?php if ($accion === "eliminar") { ?>
                <p>¿Quieres retirar a este cliente del directorio y quitarle el acceso al portal?</p>
                <p>Si tiene pagos registrados, su historial se conserva. Si nunca ha tenido pagos, se eliminan su cuenta, su perfil y sus membresías.</p>
            <?php } else { ?>
            <fieldset>
                <legend>Datos personales</legend>
                <div class="campos-registro">
                    <div class="campo-registro">
                        <label for="nombre">Nombre(s)</label>
                        <input type="text" id="nombre" name="nombre" value="<?php echo escapar($cliente['nombres'] ?? ''); ?>" maxlength="80" autocomplete="given-name" required>
                    </div>
                    <div class="campo-registro">
                        <label for="apellidos">Apellidos</label>
                        <input type="text" id="apellidos" name="apellidos" value="<?php echo escapar($cliente['apellidos'] ?? ''); ?>" maxlength="100" autocomplete="family-name" required>
                    </div>
                    <div class="campo-registro">
                        <label for="telefono">Teléfono</label>
                        <input type="tel" id="telefono" name="telefono" value="<?php echo escapar($cliente['telefono'] ?? ''); ?>" pattern="[0-9]{10}" title="Escribe 10 dígitos" required>
                    </div>
                    <div class="campo-registro">
                        <label for="nacimiento">Fecha de nacimiento</label>
                        <input type="date" id="nacimiento" name="nacimiento" value="<?php echo escapar($cliente['fecha_nacimiento'] ?? ''); ?>" max="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                </div>
            </fieldset>
            <fieldset>
                <legend>Datos para iniciar sesión</legend>
                <div class="campos-registro">
                    <div class="campo-registro campo-completo">
                        <label for="correo">Correo electrónico</label>
                        <input type="email" id="correo" name="correo" value="<?php echo escapar($cliente['correo'] ?? ''); ?>" autocomplete="email" maxlength="150" required>
                    </div>
                    <?php if ($accion === "registrar") { ?>
                    <div class="campo-registro">
                        <label for="contrasena">Contraseña inicial</label>
                        <input type="password" id="contrasena" name="contrasena" autocomplete="new-password" minlength="8" required>
                    </div>
                    <div class="campo-registro">
                        <label for="plan">Membresía inicial</label>
                        <select id="plan" name="plan" required>
                            <option value="">Selecciona un plan</option>
                            <?php foreach ($planes as $plan) { ?>
                                <option value="<?php echo escapar($plan["id_plan"]); ?>">
                                    <?php echo escapar($plan["nombre"]); ?> · $<?php echo number_format($plan["precio"]); ?> MXN
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    <?php } ?>
                </div>
            </fieldset>
            <?php } ?>
            <div class="acciones-formulario">
                <a class="boton boton-secundario" href="administrador.php">Cancelar</a>
                <button class="boton" type="submit"><?php echo ["registrar" => "Guardar cliente", "editar" => "Guardar cambios", "eliminar" => "Confirmar eliminación"][$accion]; ?></button>
            </div>
        </form>
        <?php if ($accion === "registrar") { ?>
        <p class="nota">La cuenta y su primera membresía se guardarán en la base de datos. La membresía quedará pendiente hasta que se confirme el pago.</p>
        <?php } ?>
    </main>
    <?php include "footer.php"; ?>
    <script src="js/scripts.js"></script>
</body>
</html>
