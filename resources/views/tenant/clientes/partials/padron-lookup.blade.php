<button type="button" class="btn btn-outline-primary btn-sm mt-2" id="consultar-cuit"
    data-url="{{ route('clientes.consultar-cuit') }}">
    <i class="bx bx-search me-1"></i> Consultar DNI / CUIT en ARCA
</button>

<div id="resultado-padron" class="mt-3" aria-live="polite"></div>

<div id="datos-padron" class="card border shadow-none mt-3 d-none mb-3">
    <div class="card-header bg-label-primary py-3">
        <div class="d-flex align-items-center justify-content-between">
            <h6 class="mb-0 fw-bold">
                <i class="bx bx-buildings me-1"></i>
                Información fiscal de ARCA
            </h6>
            <span class="badge bg-success">Consulta exitosa</span>
        </div>
    </div>

    <div class="card-body">
        <h6 class="fw-bold mb-3">Datos del contribuyente</h6>

        <div class="row">
            <div class="col-md-6 mb-3">
                <small class="text-muted d-block">CUIT</small>
                <strong id="padron-cuit">-</strong>
            </div>

            <div class="col-md-6 mb-3">
                <small class="text-muted d-block">Nombre / Razón social</small>
                <strong id="padron-nombre">-</strong>
            </div>

            <div class="col-md-12 mb-3">
                <small class="text-muted d-block">Domicilio fiscal</small>
                <strong id="padron-direccion">No informado</strong>
            </div>

            <div class="col-md-6 mb-3">
                <small class="text-muted d-block">Condición frente al IVA</small>
                <span class="badge bg-label-primary fs-6" id="padron-condicion">
                    No informada
                </span>
            </div>

            <div class="col-md-6 mb-3">
                <small class="text-muted d-block">Tipo de contribuyente</small>
                <strong id="padron-tipo">No informado</strong>
            </div>
        </div>

        <hr>

        <h6 class="fw-bold mb-3">
            <i class="bx bx-receipt me-1"></i>
            Impuestos registrados
        </h6>

        <div id="padron-impuestos">
            <span class="text-muted">Sin información de impuestos.</span>
        </div>

        <hr>

        <h6 class="fw-bold mb-3">
            <i class="bx bx-briefcase me-1"></i>
            Actividades económicas
        </h6>

        <div id="padron-actividades">
            <span class="text-muted">Sin información de actividades.</span>
        </div>

        <div id="padron-observaciones" class="d-none mt-3">
            <hr>
            <h6 class="fw-bold text-warning">
                <i class="bx bx-info-circle me-1"></i>
                Observaciones de ARCA
            </h6>
            <ul class="mb-0" id="padron-lista-observaciones"></ul>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const boton = document.getElementById('consultar-cuit');

        if (!boton || boton.dataset.initialized) return;

        boton.dataset.initialized = 'true';

        const formulario = boton.closest('form');
        const resultado = document.getElementById('resultado-padron');
        const panel = document.getElementById('datos-padron');

        const campo = id => document.getElementById(id);

        function mostrarTexto(id, valor, defecto = 'No informado') {
            campo(id).textContent = valor || defecto;
        }

        function crearElemento(etiqueta, texto, clase = '') {
            const elemento = document.createElement(etiqueta);
            elemento.textContent = texto;
            if (clase) elemento.className = clase;
            return elemento;
        }

        function mostrarImpuestos(impuestos) {
            const contenedor = campo('padron-impuestos');
            contenedor.replaceChildren();

            if (!Array.isArray(impuestos) || impuestos.length === 0) {
                contenedor.appendChild(
                    crearElemento('span', 'ARCA no informó impuestos.', 'text-muted')
                );
                return;
            }

            const lista = document.createElement('div');
            lista.className = 'row';

            impuestos.forEach(impuesto => {
                const columna = document.createElement('div');
                columna.className = 'col-md-6 mb-2';

                const item = document.createElement('div');
                item.className = 'border rounded p-2 h-100';

                const nombre = crearElemento(
                    'div',
                    impuesto.description || 'Impuesto sin descripción',
                    'fw-semibold'
                );

                const detalle = crearElemento(
                    'small',
                    `Código: ${impuesto.id ?? '-'} | Estado: ${impuesto.state ?? '-'} | Régimen: ${impuesto.regime ?? '-'}`,
                    'text-muted'
                );

                item.append(nombre, detalle);
                columna.appendChild(item);
                lista.appendChild(columna);
            });

            contenedor.appendChild(lista);
        }

        function mostrarActividades(actividades) {
            const contenedor = campo('padron-actividades');
            contenedor.replaceChildren();

            if (!Array.isArray(actividades) || actividades.length === 0) {
                contenedor.appendChild(
                    crearElemento('span', 'ARCA no informó actividades económicas.', 'text-muted')
                );
                return;
            }

            const lista = document.createElement('div');
            lista.className = 'list-group list-group-flush';

            actividades.forEach(actividad => {
                const item = document.createElement('div');
                item.className = 'list-group-item px-0';

                const titulo = document.createElement('div');
                titulo.className = 'd-flex justify-content-between align-items-start gap-2';

                const descripcion = crearElemento(
                    'strong',
                    actividad.description || 'Actividad sin descripción'
                );

                const codigo = crearElemento(
                    'span',
                    actividad.id ? `Código ${actividad.id}` : '',
                    'badge bg-label-secondary'
                );

                titulo.append(descripcion, codigo);
                item.appendChild(titulo);

                const detalles = [];

                if (actividad.order) {
                    detalles.push(`Orden: ${actividad.order}`);
                }

                if (actividad.since) {
                    detalles.push(`Desde: ${actividad.since}`);
                }

                if (detalles.length) {
                    item.appendChild(
                        crearElemento('small', detalles.join(' · '), 'text-muted')
                    );
                }

                lista.appendChild(item);
            });

            contenedor.appendChild(lista);
        }

        function mostrarObservaciones(errores) {
            const bloque = campo('padron-observaciones');
            const lista = campo('padron-lista-observaciones');

            lista.replaceChildren();
            bloque.classList.add('d-none');

            if (!Array.isArray(errores) || errores.length === 0) return;

            errores.forEach(error => {
                lista.appendChild(crearElemento('li', error));
            });

            bloque.classList.remove('d-none');
        }

        function mostrarDatos(datos) {
            mostrarTexto('padron-cuit', datos.taxId);
            mostrarTexto('padron-nombre', datos.name);
            mostrarTexto('padron-direccion', datos.address);

            const condiciones = {
                responsable_inscripto: 'Responsable inscripto',
                monotributo: 'Monotributista',
                exento: 'IVA exento',
                consumidor_final: 'Consumidor final',
                no_alcanzado: 'No alcanzado'
            };

            mostrarTexto(
                'padron-condicion',
                condiciones[datos.condition] || datos.condition,
                'No informada'
            );

            mostrarTexto(
                'padron-tipo',
                datos.personType,
                'No informado'
            );

            mostrarImpuestos(datos.taxes);
            mostrarActividades(datos.activities);
            mostrarObservaciones(datos.errors);

            // Completar los campos del formulario.
            if (datos.name) {
                formulario.querySelector('#nombre').value = datos.name;
            }

            if (datos.address) {
                formulario.querySelector('#direccion').value = datos.address;
            }

            const tipoDocumento = formulario.querySelector('#tipo_documento').value;
            if (tipoDocumento === 'CUIT') {
                formulario.querySelector('#numero_documento').value =
                    datos.taxId || formulario.querySelector('#numero_documento').value;
            }

            panel.classList.remove('d-none');
        }

        async function consultarPadron(cuitSeleccionado = null) {
            const numero = formulario.querySelector('#numero_documento').value.trim();
            const numeroNormalizado = numero.replace(/\D/g, '');
            const selectorTipo = formulario.querySelector('#tipo_documento');

            if (!numeroNormalizado) {
                resultado.className = 'small text-danger';
                resultado.textContent = 'Ingresá un DNI o CUIT para realizar la consulta.';
                return;
            }

            // Detectar el tipo en cada consulta para no reutilizar el valor
            // seleccionado en una búsqueda anterior.
            let tipoDocumento;

            if (numeroNormalizado.length === 11) {
                tipoDocumento = 'CUIT';
            } else if ([7, 8].includes(numeroNormalizado.length)) {
                tipoDocumento = 'DNI';
            } else {
                resultado.className = 'small text-danger';
                resultado.textContent = 'El documento debe tener 7 u 8 dígitos (DNI) o 11 dígitos (CUIT).';
                return;
            }

            selectorTipo.value = tipoDocumento;

            boton.disabled = true;
            panel.classList.add('d-none');
            resultado.className = 'small text-muted';
            resultado.textContent = 'Consultando el Padrón de ARCA...';

            try {
                const respuesta = await fetch(boton.dataset.url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': formulario.querySelector('input[name="_token"]').value,
                    },
                    body: JSON.stringify({
                        tipo_documento: tipoDocumento,
                        numero_documento: numero,
                        selected_tax_id: cuitSeleccionado,
                    }),
                });

                const contenido = await respuesta.json();

                if (respuesta.status === 409 && contenido.multiple && Array.isArray(contenido.taxIds)) {
                    resultado.replaceChildren();
                    resultado.className = 'mt-3';
                    resultado.appendChild(crearElemento('p',
                        'ARCA encontró más de un CUIT asociado. Seleccioná cuál querés consultar:',
                        'small text-warning'));

                    const selector = document.createElement('select');
                    selector.className = 'form-select form-select-sm mb-2';
                    contenido.taxIds.forEach(id => {
                        const opcion = document.createElement('option');
                        opcion.value = id;
                        opcion.textContent = id;
                        selector.appendChild(opcion);
                    });

                    const elegir = crearElemento('button', 'Consultar CUIT seleccionado', 'btn btn-sm btn-primary');
                    elegir.type = 'button';
                    elegir.addEventListener('click', () => consultarPadron(selector.value));
                    resultado.append(selector, elegir);
                    return;
                }

                if (!respuesta.ok) {
                    const errorValidacion = Object.values(contenido.errors ?? {}).flat()[0];
                    throw new Error(errorValidacion || contenido.message ||
                        `Error al consultar ARCA (HTTP ${respuesta.status}).`);
                }

                if (!contenido.data) {
                    throw new Error('ARCA no devolvió información del contribuyente.');
                }

                mostrarDatos(contenido.data);
                resultado.className = 'small text-success';
                resultado.textContent =
                    'Consulta realizada. Revisá los datos antes de guardar el cliente.';
            } catch (error) {
                resultado.className = 'small text-danger';
                resultado.textContent = error.message;
            } finally {
                boton.disabled = false;
            }
        }

        boton.addEventListener('click', () => consultarPadron());
    });
</script>
