<x-admindashboard>
<div class="container-fluid py-2 qr-module">
    {{-- Encabezado --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 bg-white p-3 rounded-3 shadow-sm">
        <div>
            <a href="{{ route('qr-codes.index') }}" class="text-decoration-none small text-muted d-inline-block mb-1">
                <i class="bi bi-arrow-left me-1"></i> Volver a Códigos QR
            </a>
            <h3 class="fw-bold mb-0 d-flex align-items-center gap-2">
                <i class="bi bi-plus-square-dotted text-primary"></i>
                <span>Crear Nuevo Código QR</span>
            </h3>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge {{ $canUseWhatsappQr ? 'bg-success' : 'bg-primary' }} px-3 py-2">
                Plan: {{ strtoupper($userPlan) }}
            </span>
            <span class="badge bg-secondary px-3 py-2">
                Uso actual: {{ $currentQrCount }} / {{ $maxQrs === -1 ? '∞' : $maxQrs }}
            </span>
        </div>
    </div>

    {{-- Errores de validación --}}
    @if ($errors->any())
        <div class="alert alert-danger shadow-sm" role="alert">
            <div class="fw-bold mb-1">
                <i class="bi bi-exclamation-octagon-fill me-1"></i> Revisa los siguientes campos antes de guardar:
            </div>
            <ul class="mb-0 small">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php
        $selectedType = old('type', \App\Models\WhatsappApi\QrCode::TYPE_WEB_PAGE);
        $defaultExpiry = old('expires_at', now()->addDays(7)->format('Y-m-d\TH:i'));
        $minExpiry = now()->addMinutes(5)->format('Y-m-d\TH:i');
    @endphp

    <form id="qr-create-form"
          method="POST"
          action="{{ route('qr-codes.store') }}"
          data-base-public-url="{{ url('/q') }}">
        @csrf
        <input type="hidden" name="type" value="{{ $selectedType }}">

        <div class="row g-3">
            {{-- Columna izquierda: Formulario --}}
            <div class="col-lg-8">
                {{-- Paso 1: Selector de Tipo de QR --}}
                <div class="card border-0 shadow-sm rounded-3 mb-3">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold mb-0">
                            <i class="bi bi-1-circle-fill text-primary me-1"></i> Selecciona el Tipo de Código QR
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="qr-type-selector">
                            {{-- Tipo 1: Página Web (Plantilla) --}}
                            <div class="qr-type-card {{ $selectedType === 'web_page' ? 'is-selected' : '' }}"
                                 data-qr-type-card="web_page">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <span class="qr-type-icon bg-primary-subtle text-primary">
                                        <i class="bi bi-file-earmark-richtext"></i>
                                    </span>
                                    <span class="badge bg-light text-dark border">Free & PRO</span>
                                </div>
                                <h6 class="fw-bold mb-1">Página Web (Plantilla)</h6>
                                <p class="small text-muted mb-0">
                                    Crea una micro-página alojada con tu contenido estático, plantilla visual y botón opcional.
                                </p>
                            </div>

                            {{-- Tipo 2: Redirección URL Externa --}}
                            <div class="qr-type-card {{ $selectedType === 'web_redirect' ? 'is-selected' : '' }}"
                                 data-qr-type-card="web_redirect">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <span class="qr-type-icon bg-info-subtle text-info-emphasis">
                                        <i class="bi bi-box-arrow-up-right"></i>
                                    </span>
                                    <span class="badge bg-light text-dark border">Free & PRO</span>
                                </div>
                                <h6 class="fw-bold mb-1">Redirección URL</h6>
                                <p class="small text-muted mb-0">
                                    Redirige a una URL externa mientras esté vigente y muestra aviso al caducar.
                                </p>
                            </div>

                            {{-- Tipo 3: WhatsApp Directo (Exclusivo Premium) --}}
                            <div class="qr-type-card qr-type-card--whatsapp {{ !$canUseWhatsappQr ? 'qr-type-card--locked' : '' }} {{ $selectedType === 'whatsapp' && $canUseWhatsappQr ? 'is-selected' : '' }}"
                                 data-qr-type-card="whatsapp"
                                 data-locked="{{ $canUseWhatsappQr ? 'false' : 'true' }}"
                                 title="{{ $canUseWhatsappQr ? 'Abre una conversación con tu número de WhatsApp del proyecto' : 'Exclusivo del Plan Premium' }}">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <span class="qr-type-icon bg-success-subtle text-success">
                                        <i class="bi bi-whatsapp"></i>
                                    </span>
                                    @if($canUseWhatsappQr)
                                        <span class="badge bg-success">Premium</span>
                                    @else
                                        <span class="badge bg-warning text-dark">
                                            <i class="bi bi-lock-fill me-1"></i> Solo PRO
                                        </span>
                                    @endif
                                </div>
                                <h6 class="fw-bold mb-1">WhatsApp Directo</h6>
                                <p class="small text-muted mb-0">
                                    Inicia una conversación directa con el número de WhatsApp del proyecto y mensaje prellenado.
                                </p>
                            </div>
                        </div>

                        @if(!$canUseWhatsappQr)
                            <div class="alert alert-warning border-warning-subtle small d-flex align-items-center gap-2 mt-3 mb-0 py-2">
                                <i class="bi bi-gem fs-5 text-warning-emphasis"></i>
                                <div>
                                    <strong>Plan Free activo:</strong> puedes crear hasta <strong>{{ $maxQrs }}</strong> códigos QR web (plantilla o redirección).
                                    Actualiza a <strong>Plan Premium</strong> para crear hasta 30 QRs y habilitar el <strong>QR con acceso directo a WhatsApp</strong>.
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Paso 2: Información General y Caducidad --}}
                <div class="card border-0 shadow-sm rounded-3 mb-3">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold mb-0">
                            <i class="bi bi-2-circle-fill text-primary me-1"></i> Información General y Caducidad
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="qr_name" class="form-label fw-semibold">
                                    Nombre del Código QR <span class="text-danger">*</span>
                                </label>
                                <input type="text"
                                       id="qr_name"
                                       name="name"
                                       class="form-control @error('name') is-invalid @enderror"
                                       value="{{ old('name') }}"
                                       placeholder="Ej: Promo Feria Laboral 2026"
                                       maxlength="150"
                                       required>
                            </div>

                            <div class="col-md-6">
                                <label for="qr_expires_at" class="form-label fw-semibold">
                                    Fecha y Hora de Caducidad <span class="text-danger">*</span>
                                </label>
                                <input type="datetime-local"
                                       id="qr_expires_at"
                                       name="expires_at"
                                       class="form-control @error('expires_at') is-invalid @enderror"
                                       value="{{ $defaultExpiry }}"
                                       min="{{ $minExpiry }}"
                                       required>
                                <div class="form-text">Pasada esta fecha, el QR dejará de redirigir y mostrará aviso de expiración.</div>
                            </div>

                            <div class="col-12">
                                <label for="qr_description" class="form-label fw-semibold">
                                    Descripción de uso <span class="text-danger">*</span>
                                </label>
                                <textarea id="qr_description"
                                          name="description"
                                          rows="2"
                                          class="form-control @error('description') is-invalid @enderror"
                                          placeholder="Describe para qué se utilizará este código QR (ej. volantes impresos en recepción, enlace de catálogo digital, campaña en redes...)"
                                          maxlength="1000"
                                          required>{{ old('description') }}</textarea>
                            </div>

                            <div class="col-12">
                                <label for="qr_custom_code" class="form-label fw-semibold">
                                    Código de URL Dinámica <span class="text-muted fw-normal">(Opcional)</span>
                                </label>
                                <div class="input-group input-group-lg qr-slug-input-group">
                                    <span class="input-group-text bg-light font-monospace fw-semibold text-secondary">/q/</span>
                                    <input type="text"
                                           id="qr_custom_code"
                                           name="custom_code"
                                           class="form-control font-monospace @error('custom_code') is-invalid @enderror"
                                           value="{{ old('custom_code') }}"
                                           placeholder="ej: promo-navidad-2026 (déjalo vacío para generarlo automáticamente)"
                                           maxlength="60">
                                </div>
                                <div class="form-text d-flex flex-wrap justify-content-between gap-2 mt-1">
                                    <span>Solo letras, números, guiones (-) y guiones bajos (_). Mínimo 4 caracteres.</span>
                                    <span class="font-monospace text-primary text-break">
                                        URL base: <strong id="qr-inline-url-preview">{{ url('/q') }}/ejemplo-qr</strong>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Paso 3A: Configuración Página Web con Plantilla --}}
                <div id="section-web-page" class="card border-0 shadow-sm rounded-3 mb-3 {{ $selectedType !== 'web_page' ? 'd-none' : '' }}">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold mb-0">
                            <i class="bi bi-3-circle-fill text-primary me-1"></i> Contenido y Plantilla de la Página Web
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="template_key" class="form-label fw-semibold">
                                    Plantilla Visual <span class="text-danger">*</span>
                                </label>
                                <select id="template_key" name="template_key" class="form-select @error('template_key') is-invalid @enderror">
                                    @foreach($templates as $key => $tpl)
                                        <option value="{{ $key }}" {{ old('template_key', 'clean_card') === $key ? 'selected' : '' }}>
                                            {{ $tpl['label'] }} — {{ $tpl['description'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label for="content_title" class="form-label fw-semibold">
                                    Título Visible al Usuario <span class="text-danger">*</span>
                                </label>
                                <input type="text"
                                       id="content_title"
                                       name="content_title"
                                       class="form-control @error('content_title') is-invalid @enderror"
                                       value="{{ old('content_title') }}"
                                       placeholder="Ej: ¡Bienvenido a nuestra oferta especial!"
                                       maxlength="180">
                            </div>

                            <div class="col-12">
                                <label for="content_body" class="form-label fw-semibold">
                                    Contenido Estático <span class="text-danger">*</span>
                                </label>
                                <textarea id="content_body"
                                          name="content_body"
                                          rows="5"
                                          class="form-control @error('content_body') is-invalid @enderror"
                                          placeholder="Escribe aquí la información, instrucciones, horarios, beneficios o texto que verán quienes escaneen este código QR..."
                                          maxlength="5000">{{ old('content_body') }}</textarea>
                            </div>

                            <div class="col-md-7">
                                <label for="page_target_url" class="form-label fw-semibold">
                                    Enlace del Botón de Acción <span class="text-muted fw-normal">(Opcional)</span>
                                </label>
                                <input type="url"
                                       id="page_target_url"
                                       name="target_url"
                                       class="form-control @error('target_url') is-invalid @enderror"
                                       value="{{ $selectedType === 'web_page' ? old('target_url') : '' }}"
                                       placeholder="https://tu-sitio.com/catalogo">
                            </div>

                            <div class="col-md-5">
                                <label for="cta_label" class="form-label fw-semibold">
                                    Texto del Botón <span class="text-muted fw-normal">(Opcional)</span>
                                </label>
                                <input type="text"
                                       id="cta_label"
                                       name="cta_label"
                                       class="form-control @error('cta_label') is-invalid @enderror"
                                       value="{{ old('cta_label') }}"
                                       placeholder="Ej: Ver más información"
                                       maxlength="80">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Paso 3B: Configuración Redirección Externa --}}
                <div id="section-web-redirect" class="card border-0 shadow-sm rounded-3 mb-3 {{ $selectedType !== 'web_redirect' ? 'd-none' : '' }}">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold mb-0">
                            <i class="bi bi-3-circle-fill text-info me-1"></i> URL Externa de Redirección
                        </h6>
                    </div>
                    <div class="card-body">
                        <label for="redirect_target_url" class="form-label fw-semibold">
                            URL de Destino <span class="text-danger">*</span>
                        </label>
                        <input type="url"
                               id="redirect_target_url"
                               name="target_url"
                               class="form-control @error('target_url') is-invalid @enderror"
                               value="{{ $selectedType === 'web_redirect' ? old('target_url') : '' }}"
                               placeholder="https://ejemplo.com/landing-campana">
                        <div class="form-text">
                            Al escanear el QR, validaremos la fecha de caducidad en <code>/q/...</code> y redirigiremos automáticamente a esta URL.
                        </div>
                    </div>
                </div>

                {{-- Paso 3C: Configuración WhatsApp Directo (Premium) --}}
                <div id="section-whatsapp" class="card border-0 shadow-sm rounded-3 mb-3 {{ $selectedType !== 'whatsapp' ? 'd-none' : '' }}">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold mb-0 text-success">
                            <i class="bi bi-whatsapp me-1"></i> Configuración de Acceso Directo a WhatsApp (Premium)
                        </h6>
                    </div>
                    <div class="card-body">
                        @if(!empty($project->phone_number))
                            <div class="alert alert-success-subtle border border-success-subtle d-flex align-items-center gap-2 mb-3">
                                <i class="bi bi-telephone-fill text-success fs-5"></i>
                                <div>
                                    <div class="small text-muted">Número de WhatsApp del proyecto activo ({{ $project->name }}):</div>
                                    <strong class="font-monospace">{{ $project->phone_number }}</strong>
                                </div>
                            </div>
                        @else
                            <div class="alert alert-danger d-flex align-items-center gap-2 mb-3">
                                <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                                <div>
                                    Tu proyecto aún no tiene número de WhatsApp configurado.
                                    <a href="{{ route('project.settings') }}" class="alert-link">Configúralo aquí</a> antes de crear un QR de WhatsApp.
                                </div>
                            </div>
                        @endif

                        <label for="whatsapp_message" class="form-label fw-semibold">
                            Mensaje Inicial Prellenado <span class="text-muted fw-normal">(Opcional)</span>
                        </label>
                        <textarea id="whatsapp_message"
                                  name="whatsapp_message"
                                  rows="3"
                                  class="form-control @error('whatsapp_message') is-invalid @enderror"
                                  placeholder="Ej: Hola, escaneé el código QR y quiero conocer más sobre sus servicios."
                                  maxlength="500">{{ old('whatsapp_message') }}</textarea>
                        <div class="form-text">
                            Tip: usa una palabra clave configurada en tus <strong>Logic Responses</strong> (<code>key_trigger</code>) para activar una respuesta automática del bot al instante.
                        </div>
                    </div>
                </div>

                {{-- Botones finales --}}
                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('qr-codes.index') }}" class="btn btn-light border">Cancelar</a>
                    <button type="submit" class="btn btn-primary px-4 fw-semibold shadow-sm">
                        <i class="bi bi-qr-code me-1"></i> Generar y Guardar Código QR
                    </button>
                </div>
            </div>

            {{-- Columna derecha: Vista previa en vivo --}}
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-3 qr-live-preview-card">
                    <div class="card-header bg-dark text-white py-3">
                        <h6 class="mb-0 fw-semibold">
                            <i class="bi bi-eye me-1"></i> Vista Previa en Vivo
                        </h6>
                    </div>
                    <div class="card-body text-center">
                        <div class="mb-3">
                            <span id="qr-live-type-badge" class="badge bg-primary">
                                <i class="bi bi-file-earmark-richtext me-1"></i> Página Web (Plantilla)
                            </span>
                        </div>

                        <div class="qr-preview-frame mb-3" id="qr-live-svg">
                            <span class="spinner-border text-primary" role="status"></span>
                        </div>

                        <div class="small text-muted mb-1">Enlace dinámico que codificará el QR:</div>
                        <div id="qr-live-url" class="font-monospace small bg-light border rounded p-2 text-break mb-3">
                            {{ url('/q/ejemplo-qr') }}
                        </div>

                        <p id="qr-live-summary" class="small text-muted mb-0">
                            Completa el formulario para previsualizar el destino de tu código QR.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
</x-admindashboard>
