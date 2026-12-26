<button type="button" class="btn btn-outline-primary btn-sm mt-2" id="consultar-cuit"
    data-url="{{ route('clientes.consultar-cuit') }}">
    <i class="bx bx-search me-1"></i> Consultar CUIT en ARCA
</button>
<div class="small mt-2" id="resultado-padron" aria-live="polite"></div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const boton = document.getElementById('consultar-cuit');

        if (!boton) {
            return;
        }

        boton.addEventListener('click', async function() {
            const formulario = boton.closest('form');
            const cuit = formulario.querySelector('#numero_documento').value.trim();
            const resultado = document.getElementById('resultado-padron');

            boton.disabled = true;
            resultado.className = 'small mt-2 text-muted';
            resultado.textContent = 'Consultando el Padrón de ARCA...';

            try {
                const respuesta = await fetch(boton.dataset.url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': formulario.querySelector('input[name="_token"]').value,
                    },
                    body: JSON.stringify({ cuit }),
                });
                const contenido = await respuesta.json().catch(() => ({}));

                if (!respuesta.ok) {
                    const diagnostico = contenido.diagnostico;
                    const errorValidacion = Object.values(contenido.errors ?? {}).flat()[0];
                    const mensaje = diagnostico
                        ? `${diagnostico.code ?? diagnostico.name}: ${diagnostico.message}`
                        : errorValidacion || contenido.message;

                    throw new Error(
                        mensaje || `No se pudo consultar el Padrón (HTTP ${respuesta.status}).`
                    );
                }

                const contribuyente = contenido.data;

                if (contribuyente.name) {
                    formulario.querySelector('#nombre').value = contribuyente.name;
                }

                if (contribuyente.address) {
                    formulario.querySelector('#direccion').value = contribuyente.address;
                }

                formulario.querySelector('#tipo_documento').value = 'CUIT';
                formulario.querySelector('#numero_documento').value = contribuyente.taxId;

                resultado.className = 'small mt-2 text-success';
                resultado.textContent = 'Datos encontrados. Revisalos antes de guardar.';
            } catch (error) {
                resultado.className = 'small mt-2 text-danger';
                resultado.textContent = error.message;
            } finally {
                boton.disabled = false;
            }
        });
    });
</script>
