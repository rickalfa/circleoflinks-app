<x-admindashboard>
<div class="container-fluid py-2 qr-module">
    {{-- Encabezado + Badges de Plan y Cuota --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3 bg-white p-3 rounded-3 shadow-sm">
        <div>
            <h3 class="fw-bold mb-0 d-flex align-items-center gap-2">
                <i class="bi bi-qr-code-scan text-primary"></i>
                <span>Códigos QR Dinámicos</span>
            </h3>
            <p class="text-muted small mb-0 mt-1">
                Genera códigos QR con caducidad configurable para compartir contenido web o iniciar conversaciones en WhatsApp.
            </p>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="badge {{ $canUseWhatsappQr ? 'bg-success' : 'bg-primary' }} px-3 py-2">
                <i class="bi {{ $canUseWhatsappQr ? 'bi-gem' : 'bi-shield-check' }} me-1"></i>
                Plan: {{ strtoupper($userPlan) }}
            </span>

            @php
                $quotaPercent = $maxQrs > 0 ? min(100, (int) round(($currentQrCount / $maxQrs) * 100)) : 0;
            @endphp
            <div class="bg-light border rounded-3 px-3 py-2" style="min-width: 170px;">
                <div class="d-flex justify-content-between align-items-center small fw-semibold mb-1">
                    <span class="text-muted">Cuota QR</span>
                    <span class="{{ $currentQrCount >= $maxQrs && $maxQrs !== -1 ? 'text-danger' : 'text-dark' }}">
                        {{ $currentQrCount }} / {{ $maxQrs === -1 ? '∞' : $maxQrs }}
                    </span>
                </div>
                @if($maxQrs > 0)
                    <div class="qr-quota-bar">
                        <div class="h-100 {{ $quotaPercent >= 90 ? 'bg-danger' : ($quotaPercent >= 70 ? 'bg-warning' : 'bg-primary') }}"
                             style="width: {{ $quotaPercent }}%;"></div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Alertas de sesión --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    @endif

    {{-- Barra de acciones --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            @if($canCreateMore)
                <a href="{{ route('qr-codes.create') }}" class="btn btn-primary shadow-sm fw-semibold">
                    <i class="bi bi-plus-circle me-1"></i> Crear Código QR
                </a>
            @else
                <button type="button" class="btn btn-secondary disabled" title="Has alcanzado el límite de códigos QR de tu plan">
                    <i class="bi bi-lock-fill me-1"></i> Límite de QRs Alcanzado ({{ $currentQrCount }}/{{ $maxQrs }})
                </button>
                <small class="text-dark d-block mt-1">
                    Elimina un código QR existente o mejora tu plan para ampliar tu cuota.
                </small>
            @endif
        </div>

        <div class="d-flex align-items-center gap-2">
            @if(!$canUseWhatsappQr)
                <span class="badge bg-white text-dark border shadow-sm px-3 py-2">
                    <i class="bi bi-whatsapp text-success me-1"></i>
                    QR directo a WhatsApp: <strong class="text-warning-emphasis ms-1"><i class="bi bi-lock-fill"></i> Plan Premium</strong>
                </span>
            @else
                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2">
                    <i class="bi bi-whatsapp me-1"></i> QR Web + WhatsApp Directo habilitados
                </span>
            @endif
        </div>
    </div>

    {{-- Listado de códigos QR --}}
    <div class="card shadow-sm border-0 rounded-3 overflow-hidden">
        @if($qrCodes->isEmpty())
            <div class="card-body text-center py-5">
                <div class="mb-3 text-primary" style="font-size: 3rem;">
                    <i class="bi bi-qr-code"></i>
                </div>
                <h5 class="fw-bold mb-1">Aún no tienes códigos QR creados</h5>
                <p class="text-muted mb-3">
                    Crea tu primer código QR para compartir contenido dinámico con fecha de caducidad
                    @if($canUseWhatsappQr) o conectar directamente con tu número de WhatsApp @endif.
                </p>
                @if($canCreateMore)
                    <a href="{{ route('qr-codes.create') }}" class="btn btn-primary">
                        <i class="bi bi-plus-circle me-1"></i> Crear mi primer QR
                    </a>
                @endif
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th scope="col" style="width: 78px;">QR</th>
                            <th scope="col">Nombre y Descripción de Uso</th>
                            <th scope="col">Tipo</th>
                            <th scope="col">Estado y Caducidad</th>
                            <th scope="col" class="text-center">Escaneos</th>
                            <th scope="col" class="text-end" style="width: 210px;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($qrCodes as $qr)
                            @php
                                $publicUrl = $qr->publicUrl();
                                $isValid = $qr->isCurrentlyValid();
                            @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('qr-codes.show', $qr) }}" class="text-decoration-none" title="Ver detalle del QR">
                                        <div class="qr-thumb-box" data-qr-render data-qr-url="{{ $publicUrl }}">
                                            <span class="spinner-border spinner-border-sm text-secondary" role="status"></span>
                                        </div>
                                    </a>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark">
                                        <a href="{{ route('qr-codes.show', $qr) }}" class="text-decoration-none text-dark">
                                            {{ $qr->name }}
                                        </a>
                                    </div>
                                    <div class="small text-muted qr-description-clamp" title="{{ $qr->description }}">
                                        {{ $qr->description }}
                                    </div>
                                    <div class="small font-monospace text-primary mt-1">
                                        /q/{{ $qr->code }}
                                    </div>
                                </td>
                                <td>
                                    @if($qr->type === \App\Models\WhatsappApi\QrCode::TYPE_WHATSAPP)
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                            <i class="bi bi-whatsapp me-1"></i> {{ $qr->typeLabel() }}
                                        </span>
                                    @elseif($qr->type === \App\Models\WhatsappApi\QrCode::TYPE_WEB_REDIRECT)
                                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle px-2 py-1">
                                            <i class="bi bi-box-arrow-up-right me-1"></i> {{ $qr->typeLabel() }}
                                        </span>
                                    @else
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                                            <i class="bi bi-file-earmark-richtext me-1"></i> {{ $qr->typeLabel() }}
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    @if($isValid)
                                        <span class="badge bg-success mb-1">
                                            <i class="bi bi-check-circle me-1"></i> Vigente
                                        </span>
                                    @else
                                        <span class="badge bg-danger mb-1">
                                            <i class="bi bi-clock-history me-1"></i> Caducado
                                        </span>
                                    @endif
                                    <div class="small text-muted">
                                        <i class="bi bi-calendar-event me-1"></i>
                                        {{ $qr->expires_at->format('d/m/Y H:i') }}
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="badge rounded-pill bg-light text-dark border px-3 py-2 fw-bold">
                                        <i class="bi bi-bar-chart-fill text-primary me-1"></i> {{ $qr->scan_count }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <a href="{{ route('qr-codes.show', $qr) }}"
                                           class="btn btn-sm btn-outline-primary"
                                           title="Ver detalle">
                                            <i class="bi bi-eye"></i> Ver
                                        </a>
                                        <button type="button"
                                                class="btn btn-sm btn-outline-dark"
                                                data-qr-download-png
                                                data-qr-url="{{ $publicUrl }}"
                                                data-qr-filename="qr-{{ $qr->code }}"
                                                title="Descargar QR en PNG">
                                            <i class="bi bi-download"></i>
                                        </button>
                                        <form method="POST"
                                              action="{{ route('qr-codes.destroy', $qr) }}"
                                              class="d-inline"
                                              onsubmit="return confirm('¿Seguro que deseas eliminar el código QR «{{ addslashes($qr->name) }}»? El enlace dejará de funcionar inmediatamente.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Eliminar QR">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($qrCodes->hasPages())
                <div class="card-footer bg-white border-top">
                    {{ $qrCodes->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
</x-admindashboard>
