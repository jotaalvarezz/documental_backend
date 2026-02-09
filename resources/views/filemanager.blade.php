<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestor de archivos - Laravel File Manager</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Estilos simples usando Bootstrap CDN solo para que se vea decente -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
        crossorigin="anonymous"
    >

    <style>
        body {
            background-color: #f3f4f6;
        }
        .lfm-wrapper {
            min-height: 100vh;
            padding-top: 2rem;
            padding-bottom: 2rem;
        }
        .lfm-card {
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.15);
            border-radius: 0.75rem;
            overflow: hidden;
        }
        .lfm-iframe {
            width: 100%;
            height: 80vh;
            border: none;
        }
    </style>
</head>
<body>
    <div class="container lfm-wrapper">
        <div class="row justify-content-center">
            <div class="col-12 col-lg-10">
                <div class="lfm-card bg-white">
                    <div class="p-3 p-md-4 border-bottom d-flex justify-content-between align-items-center">
                        <div>
                            <h1 class="h4 mb-1">Gestor de archivos</h1>
                            <p class="mb-0 text-muted">
                                Vista Blade usando Laravel File Manager (UniSharp).
                            </p>
                        </div>
                        <a href="{{ url('/') }}" class="btn btn-sm btn-outline-secondary">
                            Volver al inicio
                        </a>
                    </div>

                    <iframe
                        src="{{ url(config('lfm.url_prefix')) }}"
                        class="lfm-iframe"
                        title="Laravel File Manager"
                    ></iframe>
                </div>
            </div>
        </div>
    </div>

    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"
    ></script>
</body>
</html>

