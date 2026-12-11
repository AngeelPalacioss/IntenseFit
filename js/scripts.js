// Validación de formularios
const patronCorreo = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const patronNombre = /^\p{L}[\p{L}\p{M}]*(?:[ '’-]\p{L}[\p{L}\p{M}]*)*$/u;

function revisarCampo(campo) {
    const valor = campo.value.trim();

    if (campo.name === 'plan' || campo.name === 'id_plan') {
        return /^[1-9]\d*$/.test(valor) ? '' : 'Selecciona un plan disponible.';
    }
    if (campo.name === 'nacimiento' && campo.validity.badInput) {
        return 'Completa la fecha de nacimiento.';
    }
    if (campo.name === 'contrasena' || campo.name === 'confirmar') {
        if (campo.value === '') return 'Escribe la contraseña.';
        if (campo.minLength > 0 && [...campo.value].length < campo.minLength) {
            return 'Escribe al menos 8 caracteres.';
        }
        if (campo.name === 'confirmar' && campo.value !== campo.form.elements.contrasena.value) {
            return 'Las contraseñas deben coincidir.';
        }
        return '';
    }
    if (valor === '') return 'Completa este campo.';
    if (campo.name === 'correo' && (!patronCorreo.test(valor) || campo.validity.typeMismatch)) {
        return 'Escribe un correo válido, por ejemplo ana@correo.com.';
    }
    if ((campo.name === 'nombre' || campo.name === 'apellidos') && !patronNombre.test(valor)) {
        return 'Escribe un nombre con letras. Puedes usar espacios, guiones y apóstrofos.';
    }
    if (campo.name === 'telefono' && !/^\d{10}$/.test(valor)) {
        return 'Escribe un teléfono de 10 dígitos.';
    }
    if (campo.name === 'nacimiento' && campo.validity.rangeOverflow) {
        return 'La fecha de nacimiento no puede ser futura.';
    }
    return '';
}

// Mensajes junto al campo que se debe corregir
function mostrarError(campo, mensaje) {
    const contenedor = campo.parentElement;
    let aviso = contenedor.querySelector('.error-campo');
    if (mensaje === '') {
        if (aviso) aviso.remove();
        campo.removeAttribute('aria-invalid');
        campo.removeAttribute('aria-describedby');
        return;
    }

    if (!aviso) {
        aviso = document.createElement('p');
        aviso.classList.add('error-campo');
        aviso.setAttribute('role', 'alert');
        contenedor.appendChild(aviso);
    }
    if (campo.id) {
        aviso.id = 'error-' + campo.id;
        campo.setAttribute('aria-describedby', aviso.id);
    }
    campo.setAttribute('aria-invalid', 'true');
    aviso.textContent = mensaje;
}

document.querySelectorAll('form[method="post"]').forEach(function(formulario) {
    const campos = formulario.querySelectorAll('input[required], select[required], input[name="id_plan"]');
    // Activar los mensajes propios cuando JavaScript está disponible.
    formulario.noValidate = true;
    formulario.addEventListener('submit', function(e) {
        let primerError;
        campos.forEach(function(campo) {
            const mensaje = revisarCampo(campo);
            mostrarError(campo, mensaje);
            if (mensaje && !primerError) primerError = campo;
        });
        if (primerError) {
            e.preventDefault();
            if (primerError.type === 'hidden') {
                formulario.querySelector('button[type="submit"]').focus();
            } else {
                primerError.focus();
            }
        }
    });

    formulario.addEventListener('input', function() {
        campos.forEach(function(campo) {
            if (campo.hasAttribute('aria-invalid')) mostrarError(campo, revisarCampo(campo));
        });
    });
});

// Mostrar u ocultar la contraseña del inicio de sesión
const botonClave = document.querySelector('#ver-clave');
if (botonClave) {
    const clave = document.querySelector('#contrasena');
    botonClave.hidden = false;
    botonClave.addEventListener('click', function() {
        const mostrar = clave.type === 'password';
        clave.type = mostrar ? 'text' : 'password';
        botonClave.textContent = mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña';
    });
}

// Buscar clientes del directorio mientras se escribe
const buscador = document.querySelector('#buscar-cliente');
if (buscador) {
    const filas = document.querySelectorAll('#directorio .fila-cliente');
    const resultado = document.querySelector('#resultado-busqueda');
    document.querySelector('#buscador').hidden = filas.length === 0;

    buscador.addEventListener('input', function() {
        const texto = buscador.value.trim().toLowerCase();
        let visibles = 0;
        filas.forEach(function(fila) {
            const nombre = fila.cells[1].textContent.toLowerCase();
            const correo = fila.cells[2].textContent.toLowerCase();
            fila.hidden = !nombre.includes(texto) && !correo.includes(texto);
            if (!fila.hidden) visibles++;
        });
        resultado.textContent = texto ? 'Coincidencias: ' + visibles : '';
    });
}
