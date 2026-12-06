<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $qrCode->content_title ?: $qrCode->name }} — {{ $qrCode->company?->name ?? config('app.name') }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    @vite(['resources/css/stylesapp/app.scss'])
</head>
<body class="qr-public-shell qr-template--{{ $qrCode->template_key ?: 'clean_card' }}">
    <article class="qr-public-card">
        <header class="qr-public-header px-4 py-4">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                    <i class="bi bi-building me-1"></i>
                    {{ $qrCode->company?->name ?? $qrCode->project?->name ?? config('app.name') }}
                </span>
                <span class="small opacity-75">
                    <i class="bi bi-qr-code me-1"></i> Contenido verificado
                </span>
            </div>
            <h1 class="h3 fw-bold mb-0">{{ $qrCode->content_title ?: $qrCode->name }}</h1>
        </header>

        <section class="p-4">
            <div class="qr-public-body mb-4">{{ $qrCode->content_body }}</div>

            @if(!empty($qrCode->target_url))
                <div class="d-grid">
                    <a href="{{ $qrCode->target_url }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="btn btn-primary btn-lg fw-semibold rounded-3">
                        <i class="bi bi-box-arrow-up-right me-2"></i>
                        {{ $qrCode->cta_label ?: 'Continuar al enlace' }}
                    </a>
                </div>
            @endif
        </section>

        <footer class="px-4 py-3 border-top small text-muted d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>
                <i class="bi bi-clock me-1"></i>
                Vigente hasta {{ $qrCode->expires_at->format('d/m/Y H:i') }}
            </span>
            <span>{{ config('app.name', 'Circle of Links') }}</span>
        </footer>
    </article>
</body>
</html>
