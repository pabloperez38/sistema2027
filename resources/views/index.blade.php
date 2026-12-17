<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- SEO PRINCIPAL -->
    <title>VentaNexo | Sistema de Gestión para Comercios</title>

    <meta name="description"
        content="Administrá tu comercio con VentaNexo. Gestioná productos, ventas, compras, clientes, proveedores y caja desde una plataforma online, segura y fácil de usar.">

    <meta name="keywords"
        content="VentaNexo, sistema de ventas, sistema de gestión comercial, software para comercios, gestión de stock, control de ventas, sistema de inventario">

    <meta name="author" content="VentaNexo">
    <meta name="robots" content="index, follow">
    <meta name="language" content="Spanish">

    <!-- URL CANÓNICA -->
    <link rel="canonical" href="https://ventanexo.com.ar/">

    <!-- FAVICON -->
    <link rel="icon" type="image/png" href="{{ asset('images/ventanexo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/ventanexo.png') }}">

    <!-- COLOR DEL NAVEGADOR -->
    <meta name="theme-color" content="#092d60">

    <!-- OPEN GRAPH: WHATSAPP, FACEBOOK, LINKEDIN -->
    <meta property="og:type" content="website">
    <meta property="og:locale" content="es_AR">
    <meta property="og:site_name" content="VentaNexo">
    <meta property="og:title" content="VentaNexo | Tu negocio, conectado">
    <meta property="og:description"
        content="Simplificá la gestión de tu comercio. Controlá productos, ventas, compras, clientes y caja desde un solo lugar.">
    <meta property="og:url" content="https://ventanexo.com.ar/">
    <meta property="og:image" content="https://ventanexo.com.ar/images/ventanexo.png">
    <meta property="og:image:alt" content="VentaNexo - Tu negocio, conectado">

    <!-- TWITTER / X -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="VentaNexo | Tu negocio, conectado">
    <meta name="twitter:description" content="Gestioná tu comercio de forma simple y organizada con VentaNexo.">
    <meta name="twitter:image" content="https://ventanexo.com.ar/images/ventanexo.png">

    <!-- DATOS ESTRUCTURADOS -->
    <script type="application/ld+json">
@verbatim
{
    "@context": "https://schema.org",
    "@type": "SoftwareApplication",
    "name": "VentaNexo",
    "applicationCategory": "BusinessApplication",
    "operatingSystem": "Web",
    "description": "Sistema online de gestión comercial para administrar productos, ventas, compras, clientes, proveedores y caja.",
    "url": "https://ventanexo.com.ar/",
    "image": "https://ventanexo.com.ar/images/ventanexo.png",
    "inLanguage": "es-AR"
}
@endverbatim
</script>

    <!-- ESTILOS -->
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>

<body>

    <!-- NAVEGACIÓN -->
    <header class="navbar">
        <div class="container nav-content">

            <a href="{{ url('/') }}">
                <img src="{{ asset('images/ventanexo.png') }}" alt="VentaNexo" class="logo">
            </a>

            <nav class="nav-links">
                <a href="#inicio">Inicio</a>
                <a href="#funcionalidades">Funcionalidades</a>
                <a href="#como-funciona">Cómo funciona</a>
                <a href="#planes">Planes</a>
                <a href="#contacto">Contacto</a>
            </nav>

            <div class="nav-actions">
                <a href="{{ route('login') }}" class="btn btn-outline">
                    Ingresar
                </a>

                <a href="#contacto" class="btn btn-primary">
                    Consultar
                </a>
            </div>

        </div>
    </header>

    <main>

        <!-- HERO -->
        <section class="hero" id="inicio">
            <div class="container hero-content">

                <div>
                    <span class="eyebrow">GESTIÓN COMERCIAL INTELIGENTE</span>

                    <h1>
                        Tu negocio merece
                        <span>crecer.</span>
                        Nosotros te ayudamos.
                    </h1>

                    <p>
                        Organizá tus ventas, compras, productos, clientes
                        y stock desde un solo lugar. Simplificá la gestión
                        diaria de tu negocio con VentaNexo.
                    </p>

                    <div class="hero-buttons">
                        <a href="#contacto" class="btn btn-primary">
                            Solicitar información →
                        </a>

                        <a href="#funcionalidades" class="btn btn-outline">
                            Conocer el sistema
                        </a>
                    </div>

                    <div class="hero-note">
                        Tu espacio de trabajo, configurado especialmente para tu negocio.
                    </div>
                </div>

                <div class="hero-visual">
                    <img src="{{ asset('images/ventanexo.png') }}" alt="VentaNexo - Tu negocio conectado"
                        class="hero-logo">

                    <div class="visual-caption">
                        Tu negocio, conectado.
                    </div>
                </div>

            </div>
        </section>

        <!-- BENEFICIOS -->
        <section class="benefits">
            <div class="container benefits-grid">

                <div class="benefit-item">
                    <strong>Todo en un solo lugar</strong>
                    <span>Centralizá la información de tu negocio.</span>
                </div>

                <div class="benefit-item">
                    <strong>Gestión simplificada</strong>
                    <span>Optimizá tus tareas cotidianas.</span>
                </div>

                <div class="benefit-item">
                    <strong>Preparado para crecer</strong>
                    <span>Una plataforma que acompaña tu negocio.</span>
                </div>

            </div>
        </section>

        <!-- FUNCIONALIDADES -->
        <section class="section" id="funcionalidades">
            <div class="container">

                <div class="section-heading">
                    <span>FUNCIONALIDADES</span>
                    <h2>Todo lo que necesitás para administrar tu negocio</h2>
                    <p>
                        Reuní las principales herramientas de gestión comercial
                        en una plataforma sencilla y organizada.
                    </p>
                </div>

                <div class="features-grid">

                    <div class="feature-card">
                        <div class="feature-icon">🛒</div>
                        <h3>Ventas</h3>
                        <p>Registrá operaciones, administrá pagos y consultá
                            el historial de ventas de tu negocio.</p>
                    </div>

                    <div class="feature-card">
                        <div class="feature-icon">📦</div>
                        <h3>Productos y stock</h3>
                        <p>Organizá tus productos, categorías, precios
                            y disponibilidad de mercadería.</p>
                    </div>

                    <div class="feature-card">
                        <div class="feature-icon">🧾</div>
                        <h3>Compras</h3>
                        <p>Registrá compras y mantené organizada
                            la información de tus proveedores.</p>
                    </div>

                    <div class="feature-card">
                        <div class="feature-icon">👥</div>
                        <h3>Clientes</h3>
                        <p>Administrá tus clientes, sus operaciones
                            y los saldos pendientes.</p>
                    </div>

                    <div class="feature-card">
                        <div class="feature-icon">💰</div>
                        <h3>Caja</h3>
                        <p>Controlá los movimientos de caja y organizá
                            los ingresos y egresos.</p>
                    </div>

                    <div class="feature-card">
                        <div class="feature-icon">📊</div>
                        <h3>Gestión y control</h3>
                        <p>Accedé a la información de tu actividad
                            para tomar mejores decisiones.</p>
                    </div>

                </div>
            </div>
        </section>

        <!-- COMO FUNCIONA -->
        <section class="section section-light" id="como-funciona">
            <div class="container">

                <div class="section-heading">
                    <span>ASÍ FUNCIONA</span>
                    <h2>Tu negocio, listo para trabajar</h2>
                    <p>
                        En VentaNexo nos encargamos de preparar tu espacio
                        de trabajo para que puedas concentrarte en tu negocio.
                    </p>
                </div>

                <div class="steps-grid">

                    <div class="step">
                        <div class="step-number">1</div>
                        <h3>Contactanos</h3>
                        <p>Nos contás sobre tu negocio y te asesoramos
                            para elegir el plan adecuado.</p>
                    </div>

                    <div class="step">
                        <div class="step-number">2</div>
                        <h3>Preparamos tu cuenta</h3>
                        <p>Configuramos tu espacio de trabajo y
                            creamos el acceso independiente de tu comercio.</p>
                    </div>

                    <div class="step">
                        <div class="step-number">3</div>
                        <h3>Recibís tus accesos</h3>
                        <p>Te enviamos un correo con tu dirección
                            de acceso y las instrucciones para ingresar.</p>
                    </div>

                </div>
            </div>
        </section>


        <!-- PLANES -->
        <section class="section" id="planes">
            <div class="container">

                <div class="section-heading">
                    <span>NUESTROS PLANES</span>
                    <h2>Un plan para cada etapa de tu negocio</h2>
                    <p>
                        Elegí la capacidad que necesitás.
                        Nosotros nos encargamos de preparar tu espacio de trabajo.
                    </p>
                </div>

                <div class="plans-grid">

                    @forelse ($planes as $plan)
                        <div class="plan-card {{ $plan->destacado ? 'plan-featured' : '' }}">

                            @if ($plan->destacado)
                                <div class="plan-ribbon">MÁS ELEGIDO</div>
                            @endif

                            <div class="plan-icon">
                                @if ($plan->destacado)
                                    ⭐
                                @elseif ($plan->limite_productos === null)
                                    ♾️
                                @elseif ($plan->limite_productos <= 10)
                                    🌱
                                @else
                                    📦
                                @endif
                            </div>
                            <h3>{{ $plan->nombre }}</h3>

                            <p class="plan-description">
                                {{ $plan->descripcion ?? 'Una solución para organizar y simplificar la gestión de tu negocio.' }}
                            </p>

                            <div class="plan-limit">
                                <strong>
                                    {{ $plan->limite_productos === null ? '∞' : number_format($plan->limite_productos, 0, ',', '.') }}
                                </strong>

                                <span>
                                    {{ $plan->limite_productos === null ? 'productos ilimitados' : 'productos como máximo' }}
                                </span>
                            </div>

                            <div class="plan-divider"></div>

                            <ul class="plan-features">

                                <li>
                                    ✓
                                    {{ $plan->limite_productos === null
                                        ? 'Productos ilimitados'
                                        : 'Hasta ' . number_format($plan->limite_productos, 0, ',', '.') . ' productos' }}
                                </li>

                                <li>
                                    ✓
                                    {{ $plan->limite_categorias === null
                                        ? 'Categorías ilimitadas'
                                        : 'Hasta ' . number_format($plan->limite_categorias, 0, ',', '.') . ' categorías' }}
                                </li>

                                <li>✓ Gestión de ventas</li>
                                <li>✓ Gestión de compras</li>
                                <li>✓ Clientes y proveedores</li>
                                <li>✓ Control de caja</li>
                                <li>✓ Base de datos independiente</li>

                                <li>
                                    @if ($plan->soporte_whatsapp)
                                        ✓ Soporte directo por WhatsApp
                                    @else
                                        <span class="text-muted">✕ Sin soporte por WhatsApp</span>
                                    @endif
                                </li>

                            </ul>

                            <a href="#contacto"
                                class="btn {{ $plan->destacado ? 'btn-primary' : 'btn-outline' }} plan-button">
                                Consultar
                            </a>

                        </div>

                    @empty

                        <div class="plan-card">
                            <h3>Planes próximamente</h3>
                            <p>
                                Estamos preparando nuestras opciones de suscripción.
                                Contactanos para obtener información.
                            </p>
                            <a href="#contacto" class="btn btn-primary plan-button">
                                Contactar
                            </a>
                        </div>
                    @endforelse

                </div>

                <p class="plans-note">
                    ¿No sabés qué plan elegir? Contactanos y te ayudamos
                    a encontrar la opción adecuada para tu negocio.
                </p>

            </div>
        </section>



        <!-- CTA -->
        <section class="cta" id="contacto">
            <div class="container">

                <h2>¿Querés incorporar VentaNexo a tu negocio?</h2>

                <p>
                    Contactanos para conocer los planes disponibles
                    y solicitar la creación de tu cuenta.
                </p>

                <a href="mailto:contacto@ventanexo.com.ar" class="btn">
                    Contactar a VentaNexo →
                </a>

            </div>
        </section>

        <!-- FAQ -->
        <section class="section section-light">
            <div class="container">

                <div class="section-heading">
                    <span>PREGUNTAS FRECUENTES</span>
                    <h2>¿Tenés alguna duda?</h2>
                    <p>Algunas respuestas para conocer mejor VentaNexo.</p>
                </div>

                <div class="faq-list">

                    <div class="faq-item">
                        <h3>¿Qué es VentaNexo?</h3>
                        <p>
                            Es una plataforma de gestión comercial que permite
                            administrar las principales operaciones de un negocio
                            desde un mismo sistema.
                        </p>
                    </div>

                    <div class="faq-item">
                        <h3>¿Cómo puedo contratar VentaNexo?</h3>
                        <p>
                            Contactanos para conocer los planes disponibles.
                            Nuestro equipo se encargará de gestionar el alta
                            y preparar tu cuenta.
                        </p>
                    </div>

                    <div class="faq-item">
                        <h3>¿Cómo recibo mis datos de acceso?</h3>
                        <p>
                            Una vez creada tu cuenta, recibirás un correo
                            electrónico con la dirección de tu tienda
                            y las instrucciones para establecer tu contraseña.
                        </p>
                    </div>

                    <div class="faq-item">
                        <h3>¿Cada negocio tiene su propio espacio?</h3>
                        <p>
                            Sí. Cada comercio dispone de su propio entorno
                            de trabajo y una base de datos independiente.
                        </p>
                    </div>

                    <div class="faq-item">
                        <h3>¿Necesito instalar un programa?</h3>
                        <p>
                            No. VentaNexo está pensado para utilizarse
                            desde un navegador web.
                        </p>
                    </div>

                    <div class="faq-item">
                        <h3>¿Puedo cambiar de plan?</h3>
                        <p>
                            Podés consultar las alternativas disponibles
                            para adaptar el servicio a las necesidades
                            de tu negocio.
                        </p>
                    </div>

                </div>
            </div>
        </section>

    </main>

    <!-- FOOTER -->
    <footer class="footer">
        <div class="container">

            <div class="footer-content">

                <div class="footer-brand">
                    <img src="{{ asset('images/ventanexo.png') }}" alt="VentaNexo">

                    <p>
                        Una plataforma de gestión comercial para organizar,
                        simplificar y acompañar el crecimiento de tu negocio.
                    </p>
                </div>

                <div class="footer-links">
                    <h4>Plataforma</h4>
                    <a href="#funcionalidades">Funcionalidades</a>
                    <a href="#como-funciona">Cómo funciona</a>
                    <a href="#planes">Planes</a>
                </div>

                <div class="footer-links">
                    <h4>Acceso</h4>
                    <a href="{{ route('login') }}">Ingresar</a>
                    <a href="#contacto">Solicitar información</a>
                </div>

            </div>

            <div class="copyright">
                © {{ date('Y') }} VentaNexo. Todos los derechos reservados.
                Tu negocio, conectado.
            </div>

        </div>
    </footer>
    {{-- SweetAlert2 --}}
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    {{-- Mensajes de sesión --}}
    @if (session('swal'))
        <script>
            Swal.fire({
                icon: @json(session('swal.icon')),
                title: @json(session('swal.title')),
                text: @json(session('swal.text')),
                confirmButtonText: 'Entendido',
                confirmButtonColor: '#696cff'
            });
        </script>
    @endif
</body>

</html>
