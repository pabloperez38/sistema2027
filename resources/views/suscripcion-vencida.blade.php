<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Suscripción no disponible | VentaNexo</title>

    <link rel="icon" type="image/png" href="https://www.ventanexo.com.ar/images/ventanexo.png">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/boxicons@2.1.4/css/boxicons.min.css">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            font-family: 'Segoe UI', Arial, sans-serif;
            background: linear-gradient(135deg, #eef0ff 0%, #f5f5f9 50%, #e9edff 100%);
            color: #566a7f;
        }

        .card-suscripcion {
            width: 100%;
            max-width: 540px;
            background: #fff;
            border-radius: 20px;
            padding: 45px 40px;
            text-align: center;
            box-shadow: 0 12px 40px rgba(105, 108, 255, .10);
        }

        .logo {
            width: 190px;
            max-width: 100%;
            margin-bottom: 30px;
        }

        .icono {
            width: 100px;
            height: 100px;
            margin: 0 auto 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #fff0ed;
            color: #e55353;
            font-size: 55px;
        }

        h1 {
            color: #384551;
            font-size: 26px;
            font-weight: 700;
            margin-bottom: 15px;
        }

        .descripcion {
            font-size: 15px;
            line-height: 1.7;
            margin-bottom: 25px;
        }

        .aviso {
            background: #fff8e5;
            border: 1px solid #ffe4a3;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 25px;
            color: #806323;
            font-size: 14px;
            line-height: 1.6;
        }

        .contacto {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #696cff;
            color: white;
            text-decoration: none;
            padding: 13px 24px;
            border-radius: 8px;
            font-weight: 600;
            transition: .2s;
        }

        .contacto:hover {
            background: #5558e8;
            color: white;
            transform: translateY(-2px);
        }

        .pie {
            margin-top: 30px;
            font-size: 12px;
            color: #a1acb8;
        }

        @media (max-width: 480px) {
            .card-suscripcion {
                padding: 35px 22px;
            }

            h1 {
                font-size: 22px;
            }
        }
    </style>
</head>

<body>

    <main class="card-suscripcion">

        <img src="https://www.ventanexo.com.ar/images/ventanexo.png" alt="VentaNexo" class="logo">

        <div class="icono">
            <i class="bx bx-lock-alt"></i>
        </div>

        <h1>¡Tu suscripción no está activa!</h1>

        <p class="descripcion">
            Actualmente, esta tienda no puede acceder a las funcionalidades
            de VentaNexo porque su suscripción se encuentra vencida o inactiva.
        </p>

        <div class="aviso">
            <i class="bx bx-info-circle"></i>
            Para recuperar el acceso a tu tienda, comunicate con el
            administrador de VentaNexo y solicitá la renovación del servicio.
        </div>

        <a href="https://www.ventanexo.com.ar" class="contacto">
            <i class="bx bx-envelope"></i>
            Contactar a VentaNexo
        </a>

        <div class="pie">
            © {{ date('Y') }} VentaNexo. Todos los derechos reservados.
        </div>

    </main>

</body>

</html>
