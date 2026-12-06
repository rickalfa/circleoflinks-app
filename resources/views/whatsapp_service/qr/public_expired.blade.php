<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Código QR no disponible — {{ config('app.name') }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    @vite(['resources/css/stylesapp/app.scss'])
</head>
<body class="qr-public-shell qr-public-expired">
    <article class="qr-public-card bg-white p-5 text-center">
        <div class="qr-expired-icon mb-3">
            <i class="bi bi-clock-history"></i>
        </div>

        @if(($reason ?? 'expired') === 'plan_unavailable')
            <h1 class="h4 fw-bold text-dark mb-2">Acceso temporalmente no disponible</h1>
            <p class="text-muted mb-4">
                Este código QR de acceso directo a WhatsApp se encuentra pausado por el plan actual de la cuenta.
            </p>
        @elseif(($reason ?? 'expired') === 'unconfigured')
            <h1 class="h4 fw-bold text-dark mb-2">Destino no configurado</h1>
            <p class="text-muted mb-4">
                El enlace de destino de este código QR no está disponible en este momento.
            </p>
        @else
            <h1 class="h4 fw-bold text-dark mb-2">Este código QR ha caducado</h1>
            <p class="text-muted mb-3">
                El código QR <strong>{{ $qrCode->name }}</strong> venció el
                <strong>{{ $qrCode->expires_at->format('d/m/Y \a \l\a\s H:i') }}</strong> y ya no se encuentra disponible.
            </p>
        @endif

        <div class="small text-muted border-top pt-3">
            {{ $qrCode->company?->name ?? config('app.name', 'Circle of Links') }}
        </div>
    </article>
</body>
</html>
