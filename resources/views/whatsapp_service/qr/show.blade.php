<x-admindashboard>
<div class="container-fluid py-2 qr-module">
    @php
        $publicUrl = $qrCode->publicUrl();
        $isValid = $qrCode->isCurrentlyValid();
    @endphp

    {{-- Encabezado --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3 bg-white p-3 rounded-3 shadow-sm">
        <div>
            <a href="{{ route('qr-codes.index') }}" class="text-decoration-none small text-muted d-inline-block mb-1">
                <i class="bi bi-arrow-left me-1"></i> Volver al listado de Códigos QR
            </a>
            <h3 class="fw-bold mb-0 d-flex flex-wrap align-items-center gap-2">
                <span>{{ $qrCode->name }}</span>
                @if($isValid)
                    <span class="badge bg-success fs-6">
                        <i class="bi bi-check-circle me-1"></i> Vigente
                    </span>
                @else
                    <span class="badge bg-danger fs-6">
                        <i class="bi bi-clock-history me-1"></i> Caducado
                    </span>
                @endif
            </h3>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ $publicUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary">
                <i class="bi bi-box-arrow-up-right me-1"></i> Probar Enlace
            </a>
            <form method="POST"
                  action="{{ route('qr-codes.destroy', $qrCode) }}"
                  onsubmit="return confirm('¿Seguro que deseas eliminar este código QR? El enlace dejará de funcionar permanentemente.');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger">
                    <i class="bi bi-trash me-1"></i> Eliminar QR
                </button>
            </form>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    @endif

    <div class="row g-3">
        {{-- Columna izquierda: Imagen QR + Descarga + Copiar URL --}}
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body text-center p-4 d-flex flex-column justify-content-between">
                    <div>
                        <span class="badge {{ $qrCode->type === 'whatsapp' ? 'bg-success' : ($qrCode->type === 'web_redirect' ? 'bg-info text-dark' : 'bg-primary') }} mb-3 px-3 py-2">
                            @if($qrCode->type === 'whatsapp')
                                <i class="bi bi-whatsapp me-1"></i>
                            @elseif($qrCode->type === 'web_redirect')
                                <i class="bi bi-box-arrow-up-right me-1"></i>
                            @else
                                <i class="bi bi-file-earmark-richtext me-1"></i>
                            @endif
                            {{ $qrCode->typeLabel() }}
                        </span>

                        <div class="qr-preview-frame mb-3" data-qr-render data-qr-url="{{ $publicUrl }}">
                            <span class="spinner-border text-primary" role="status"></span>
                        </div>

                        <div class="small text-muted mb-1">URL Dinámica del QR:</div>
                        <div class="input-group input-group-sm mb-3">
                            <input type="text" class="form-control font-monospace bg-light" value="{{ $publicUrl }}" readonly>
                            <button type="button" class="btn btn-outline-secondary" data-qr-copy="{{ $publicUrl }}">
                                <i class="bi bi-clipboard me-1"></i> Copiar
                            </button>
                        </div>
                    </div>

                    {{-- Botones de descarga --}}
                    <div class="d-grid gap-2 mt-2">
                        <button type="button"
                                class="btn btn-primary fw-semibold"
                                data-qr-download-png
                                data-qr-url="{{ $publicUrl }}"
                                data-qr-filename="qr-{{ $qrCode->code }}">
                            <i class="bi bi-file-earmark-image me-1"></i> Descargar PNG (Alta Resolución)
                        </button>
                        <button type="button"
                                class="btn btn-outline-dark fw-semibold"
                                data-qr-download-svg
                                data-qr-url="{{ $publicUrl }}"
                                data-qr-filename="qr-{{ $qrCode->code }}">
                            <i class="bi bi-filetype-svg me-1"></i> Descargar SVG (Vectorial para Impresión)
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Columna derecha: Información detallada, descripción y destino --}}
        <div class="col-lg-7">
            {{-- Descripción y Métricas --}}
            <div class="card border-0 shadow-sm rounded-3 mb-3">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-info-circle-fill text-primary me-1"></i> Detalle y Propósito del Código QR
                    </h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="small text-uppercase text-muted fw-bold mb-1">Descripción de uso</div>
                        <p class="mb-0 bg-light border rounded-3 p-3">{{ $qrCode->description }}</p>
                    </div>

                    <div class="row g-3">
                        <div class="col-sm-4">
                            <div class="border rounded-3 p-3 text-center bg-light">
                                <div class="small text-muted">Total Escaneos</div>
                                <div class="fs-3 fw-bold text-primary">{{ $qrCode->scan_count }}</div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="border rounded-3 p-3 text-center bg-light">
                                <div class="small text-muted">Caducidad</div>
                                <div class="fw-bold {{ $isValid ? 'text-dark' : 'text-danger' }} mt-1">
                                    {{ $qrCode->expires_at->format('d/m/Y H:i') }}
                                </div>
                                <div class="small text-muted">{{ $qrCode->expires_at->diffForHumans() }}</div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="border rounded-3 p-3 text-center bg-light">
                                <div class="small text-muted">Último Escaneo</div>
                                <div class="fw-semibold mt-1">
                                    {{ $qrCode->last_scanned_at ? $qrCode->last_scanned_at->format('d/m/Y H:i') : 'Sin escaneos aún' }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr class="my-3">

                    <div class="row g-2 small text-muted">
                        <div class="col-sm-6">
                            <strong>Empresa:</strong> {{ $qrCode->company?->name ?? 'Sin empresa' }}
                        </div>
                        <div class="col-sm-6">
                            <strong>Proyecto:</strong> {{ $qrCode->project?->name ?? 'Sin proyecto' }}
                        </div>
                        <div class="col-sm-6">
                            <strong>Creado por:</strong> {{ $qrCode->user?->name ?? 'Usuario' }}
                        </div>
                        <div class="col-sm-6">
                            <strong>Fecha de creación:</strong> {{ $qrCode->created_at->format('d/m/Y H:i') }}
                        </div>
                    </div>
                </div>
            </div>

            {{-- Configuración del destino según tipo --}}
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-sliders text-primary me-1"></i> Configuración del Destino
                    </h6>
                </div>
                <div class="card-body">
                    @if($qrCode->type === \App\Models\WhatsappApi\QrCode::TYPE_WHATSAPP)
                        <div class="mb-2">
                            <span class="small text-muted d-block">Número de WhatsApp del proyecto:</span>
                            <strong class="font-monospace fs-5 text-success">
                                {{ $qrCode->project?->phone_number ?? 'No configurado' }}
                            </strong>
                        </div>
                        <div class="mb-3">
                            <span class="small text-muted d-block">Mensaje inicial prellenado:</span>
                            <div class="bg-light border rounded-3 p-3 mt-1">
                                {{ $qrCode->whatsapp_message ?: 'Sin mensaje inicial configurado (abre el chat vacío).' }}
                            </div>
                        </div>
                        @if($qrCode->whatsappDestinationUrl())
                            <div class="small text-muted">
                                <strong>Destino final:</strong>
                                <span class="font-monospace text-break">{{ $qrCode->whatsappDestinationUrl() }}</span>
                            </div>
                        @endif
                    @elseif($qrCode->type === \App\Models\WhatsappApi\QrCode::TYPE_WEB_REDIRECT)
                        <div class="mb-2">
                            <span class="small text-muted d-block">URL externa de redirección:</span>
                            <a href="{{ $qrCode->target_url }}" target="_blank" rel="noopener noreferrer" class="fw-semibold text-break">
                                {{ $qrCode->target_url }}
                            </a>
                        </div>
                        <p class="small text-muted mb-0">
                            Mientras el QR esté vigente redirigirá automáticamente a esta dirección. Cuando caduque, mostrará la pantalla de expiración.
                        </p>
                    @else
                        <div class="row g-2 mb-3">
                            <div class="col-sm-6">
                                <span class="small text-muted d-block">Plantilla aplicada:</span>
                                <span class="badge bg-secondary">{{ $qrCode->templateLabel() }}</span>
                            </div>
                            <div class="col-sm-6">
                                <span class="small text-muted d-block">Título público:</span>
                                <strong>{{ $qrCode->content_title }}</strong>
                            </div>
                        </div>
                        <div class="mb-3">
                            <span class="small text-muted d-block mb-1">Contenido estático almacenado:</span>
                            <div class="bg-light border rounded-3 p-3" style="white-space: pre-line;">{{ $qrCode->content_body }}</div>
                        </div>
                        @if($qrCode->target_url)
                            <div class="small">
                                <strong>Botón de acción:</strong>
                                <span class="badge bg-primary me-1">{{ $qrCode->cta_label ?: 'Abrir enlace' }}</span>
                                <a href="{{ $qrCode->target_url }}" target="_blank" rel="noopener noreferrer" class="text-break">
                                    {{ $qrCode->target_url }}
                                </a>
                            </div>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
</x-admindashboard>
