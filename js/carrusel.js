// Carrusel del inicio de sesión
const diapositivas = $('#carrusel .diapositiva');
let actual = 0;

function mostrarDiapositiva(posicion) {
    if (posicion < 0) posicion = diapositivas.length - 1;
    if (posicion >= diapositivas.length) posicion = 0;

    diapositivas.eq(actual).prop('hidden', true);
    actual = posicion;
    diapositivas.eq(actual).prop('hidden', false);
}

$('#anterior').on('click', function() {
    mostrarDiapositiva(actual - 1);
});

$('#siguiente').on('click', function() {
    mostrarDiapositiva(actual + 1);
});

$('#controles-carrusel').prop('hidden', false);
