<?php
function tokenClienteValido()
{
    return isset($_SESSION["token_clientes"], $_POST["token"]) && is_string($_POST["token"])
        && hash_equals($_SESSION["token_clientes"], $_POST["token"]);
}

function datosClienteValidos($nombre, $apellidos, $telefono, $nacimiento, $correo)
{
    $patronNombre = "/^\p{L}[\p{L}\p{M}]*(?:[ '’-]\p{L}[\p{L}\p{M}]*)*$/u";
    $fecha = DateTime::createFromFormat("!Y-m-d", $nacimiento);
    return preg_match($patronNombre, $nombre) && mb_strlen($nombre, "UTF-8") <= 80
        && preg_match($patronNombre, $apellidos) && mb_strlen($apellidos, "UTF-8") <= 100
        && preg_match("/^[0-9]{10}$/D", $telefono)
        && $fecha && $fecha->format("Y-m-d") === $nacimiento && $nacimiento <= date("Y-m-d")
        && filter_var($correo, FILTER_VALIDATE_EMAIL) && strlen($correo) <= 150;
}
