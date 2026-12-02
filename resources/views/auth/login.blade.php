<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>PISApp - Iniciar sesión</title>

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
            background: #f4f6f9;
            font-family:
                Arial,
                Helvetica,
                sans-serif;
            color: #1f2937;
        }

        .login-wrapper {
            width: 100%;
            max-width: 420px;
        }

        .login-card {
            padding: 32px;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            background: #ffffff;
            box-shadow:
                0 10px 30px
                rgba(15, 23, 42, 0.08);
        }

        .brand {
            margin-bottom: 28px;
            text-align: center;
        }

        .brand h1 {
            margin: 0 0 8px 0;
            color: #17233c;
            font-size: 30px;
        }

        .brand p {
            margin: 0;
            color: #6b7280;
            font-size: 14px;
            line-height: 1.5;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 7px;
            color: #374151;
            font-size: 13px;
            font-weight: 700;
        }

        .form-control {
            width: 100%;
            padding: 11px 12px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            background: #ffffff;
            color: #1f2937;
            font-size: 14px;
            outline: none;
        }

        .form-control:focus {
            border-color: #17233c;
            box-shadow:
                0 0 0 3px
                rgba(23, 35, 60, 0.08);
        }

        .remember-row {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 20px;
            color: #4b5563;
            font-size: 13px;
        }

        .remember-row input {
            width: 16px;
            height: 16px;
        }

        .btn-login {
            width: 100%;
            padding: 12px 16px;
            border: 0;
            border-radius: 8px;
            background: #17233c;
            color: #ffffff;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
        }

        .btn-login:hover {
            background: #223452;
        }

        .error-box {
            margin-bottom: 20px;
            padding: 13px 15px;
            border: 1px solid #fecaca;
            border-radius: 8px;
            background: #fef2f2;
            color: #991b1b;
            font-size: 13px;
        }

        .error-box ul {
            margin: 0;
            padding-left: 20px;
        }

        .footer-text {
            margin-top: 20px;
            color: #9ca3af;
            font-size: 12px;
            text-align: center;
        }
    </style>
</head>

<body>

    <div class="login-wrapper">

        <div class="login-card">

            <div class="brand">

                <h1>
                    PISApp
                </h1>

                <p>
                    Sistema de Gestión de Capacitación
                </p>

            </div>


            @if ($errors->any())

                <div class="error-box">

                    <ul>

                        @foreach ($errors->all() as $error)

                            <li>
                                {{ $error }}
                            </li>

                        @endforeach

                    </ul>

                </div>

            @endif


            <form
                method="POST"
                action="{{ route('login.store') }}"
            >

                @csrf


                <div class="form-group">

                    <label for="email">
                        Correo electrónico
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="form-control"
                        value="{{ old('email') }}"
                        autocomplete="email"
                        required
                        autofocus
                    >

                </div>


                <div class="form-group">

                    <label for="password">
                        Contraseña
                    </label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control"
                        autocomplete="current-password"
                        required
                    >

                </div>


                <label class="remember-row">

                    <input
                        type="checkbox"
                        name="remember"
                        value="1"
                    >

                    Mantener sesión iniciada

                </label>


                <button
                    type="submit"
                    class="btn-login"
                >
                    Iniciar sesión
                </button>

            </form>

        </div>


        <div class="footer-text">
            Acceso exclusivo para usuarios autorizados.
        </div>

    </div>

</body>

</html>