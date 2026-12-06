import QRCode from 'qrcode';

/**
 * Componente TypeScript del módulo de Códigos QR Dinámicos (CU-13).
 * - Renderiza vistas previas SVG de cada código QR.
 * - Gestiona descargas en alta resolución (PNG y SVG).
 * - Copia enlaces públicos al portapapeles.
 * - Controla la interactividad y vista previa en vivo del formulario de creación.
 */
export class QrCodesManager {
    public init(): void {
        this.renderQrContainers();
        this.bindDownloadButtons();
        this.bindCopyButtons();
        this.initCreateForm();
    }

    /**
     * Renderiza todos los contenedores [data-qr-render] con el SVG del código QR.
     */
    private renderQrContainers(): void {
        const containers = document.querySelectorAll<HTMLElement>('[data-qr-render]');
        containers.forEach((container) => {
            const url = container.dataset.qrUrl;
            if (!url) {
                return;
            }
            this.renderSvgInto(container, url);
        });
    }

    private async renderSvgInto(container: HTMLElement, url: string): Promise<void> {
        try {
            const svg = await QRCode.toString(url, {
                type: 'svg',
                margin: 2,
                errorCorrectionLevel: 'M',
                color: {
                    dark: '#0f172a',
                    light: '#ffffff',
                },
            });
            container.innerHTML = svg;
        } catch (error) {
            console.error('Error al renderizar el código QR:', error);
            container.innerHTML = '<span class="text-danger small">No se pudo generar el QR</span>';
        }
    }

    /**
     * Asocia botones de descarga en formato PNG (1024px) y SVG vectorial.
     */
    private bindDownloadButtons(): void {
        document.querySelectorAll<HTMLButtonElement>('[data-qr-download-png]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const url = btn.dataset.qrUrl;
                const filename = this.sanitizeFilename(btn.dataset.qrFilename || 'codigo-qr');
                if (!url) return;

                try {
                    const dataUrl = await QRCode.toDataURL(url, {
                        width: 1024,
                        margin: 2,
                        errorCorrectionLevel: 'H',
                        color: {
                            dark: '#0f172a',
                            light: '#ffffff',
                        },
                    });
                    this.triggerFileDownload(dataUrl, `${filename}.png`);
                } catch (error) {
                    console.error('Error al exportar QR en PNG:', error);
                }
            });
        });

        document.querySelectorAll<HTMLButtonElement>('[data-qr-download-svg]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const url = btn.dataset.qrUrl;
                const filename = this.sanitizeFilename(btn.dataset.qrFilename || 'codigo-qr');
                if (!url) return;

                try {
                    const svgString = await QRCode.toString(url, {
                        type: 'svg',
                        margin: 2,
                        errorCorrectionLevel: 'H',
                        color: {
                            dark: '#0f172a',
                            light: '#ffffff',
                        },
                    });
                    const blob = new Blob([svgString], { type: 'image/svg+xml;charset=utf-8' });
                    const blobUrl = URL.createObjectURL(blob);
                    this.triggerFileDownload(blobUrl, `${filename}.svg`);
                    setTimeout(() => URL.revokeObjectURL(blobUrl), 1000);
                } catch (error) {
                    console.error('Error al exportar QR en SVG:', error);
                }
            });
        });
    }

    /**
     * Botones de copiado rápido de URL pública.
     */
    private bindCopyButtons(): void {
        document.querySelectorAll<HTMLButtonElement>('[data-qr-copy]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const text = btn.dataset.qrCopy;
                if (!text) return;

                try {
                    await navigator.clipboard.writeText(text);
                    const originalHtml = btn.innerHTML;
                    btn.innerHTML = '<i class="bi bi-check2 me-1"></i> ¡Copiado!';
                    btn.classList.add('btn-success');
                    btn.classList.remove('btn-outline-secondary');

                    setTimeout(() => {
                        btn.innerHTML = originalHtml;
                        btn.classList.remove('btn-success');
                        btn.classList.add('btn-outline-secondary');
                    }, 1800);
                } catch (error) {
                    console.error('No se pudo copiar el enlace:', error);
                }
            });
        });
    }

    /**
     * Controla el formulario de creación (#qr-create-form):
     * - Selección visual del tipo (web_page, web_redirect, whatsapp)
     * - Mostrar/ocultar secciones condicionales y sus atributos required
     * - Vista previa en vivo del QR y del enlace público dinámico
     */
    private initCreateForm(): void {
        const form = document.getElementById('qr-create-form') as HTMLFormElement | null;
        if (!form) {
            return;
        }

        const typeInput = form.querySelector<HTMLInputElement>('input[name="type"]');
        const typeCards = form.querySelectorAll<HTMLElement>('[data-qr-type-card]');
        const sectionWebPage = document.getElementById('section-web-page');
        const sectionWebRedirect = document.getElementById('section-web-redirect');
        const sectionWhatsapp = document.getElementById('section-whatsapp');

        const customCodeInput = form.querySelector<HTMLInputElement>('input[name="custom_code"]');
        const nameInput = form.querySelector<HTMLInputElement>('input[name="name"]');
        const contentTitleInput = form.querySelector<HTMLInputElement>('input[name="content_title"]');
        const targetUrlRedirect = document.getElementById('redirect_target_url') as HTMLInputElement | null;
        const targetUrlPage = document.getElementById('page_target_url') as HTMLInputElement | null;
        const contentBodyInput = form.querySelector<HTMLTextAreaElement>('textarea[name="content_body"]');
        const whatsappMsgInput = form.querySelector<HTMLTextAreaElement>('textarea[name="whatsapp_message"]');

        const previewQrContainer = document.getElementById('qr-live-svg');
        const previewUrlEl = document.getElementById('qr-live-url');
        const inlineUrlPreviewEl = document.getElementById('qr-inline-url-preview');
        const previewBadgeEl = document.getElementById('qr-live-type-badge');
        const previewSummaryEl = document.getElementById('qr-live-summary');
        const basePublicUrl = form.dataset.basePublicUrl || `${window.location.origin}/q`;

        const updateSections = (selectedType: string): void => {
            if (typeInput) {
                typeInput.value = selectedType;
            }

            typeCards.forEach((card) => {
                const isSelected = card.dataset.qrTypeCard === selectedType;
                card.classList.toggle('is-selected', isSelected);
            });

            const isWebPage = selectedType === 'web_page';
            const isWebRedirect = selectedType === 'web_redirect';
            const isWhatsapp = selectedType === 'whatsapp';

            sectionWebPage?.classList.toggle('d-none', !isWebPage);
            sectionWebRedirect?.classList.toggle('d-none', !isWebRedirect);
            sectionWhatsapp?.classList.toggle('d-none', !isWhatsapp);

            // Deshabilitar inputs ocultos para que no colisionen nombres ni validación HTML5
            if (targetUrlRedirect) {
                targetUrlRedirect.disabled = !isWebRedirect;
                targetUrlRedirect.required = isWebRedirect;
            }
            if (targetUrlPage) {
                targetUrlPage.disabled = !isWebPage;
            }
            if (contentTitleInput) {
                contentTitleInput.disabled = !isWebPage;
                contentTitleInput.required = isWebPage;
            }
            if (contentBodyInput) {
                contentBodyInput.disabled = !isWebPage;
                contentBodyInput.required = isWebPage;
            }
            if (whatsappMsgInput) {
                whatsappMsgInput.disabled = !isWhatsapp;
            }

            const templateSelect = form.querySelector<HTMLSelectElement>('select[name="template_key"]');
            const ctaLabelInput = form.querySelector<HTMLInputElement>('input[name="cta_label"]');
            if (templateSelect) templateSelect.disabled = !isWebPage;
            if (ctaLabelInput) ctaLabelInput.disabled = !isWebPage;

            updateLivePreview(selectedType);
        };

        const updateLivePreview = (selectedType: string): void => {
            const rawCode = (customCodeInput?.value || '').trim().toLowerCase().replace(/[^a-z0-9_-]/g, '');
            const displayCode = rawCode.length >= 4 ? rawCode : 'ejemplo-qr';
            const fullUrl = `${basePublicUrl.replace(/\/$/, '')}/${displayCode}`;

            if (previewUrlEl) {
                previewUrlEl.textContent = fullUrl;
            }

            if (inlineUrlPreviewEl) {
                inlineUrlPreviewEl.textContent = fullUrl;
            }

            if (previewQrContainer) {
                this.renderSvgInto(previewQrContainer, fullUrl);
            }

            if (previewBadgeEl) {
                if (selectedType === 'whatsapp') {
                    previewBadgeEl.className = 'badge bg-success';
                    previewBadgeEl.innerHTML = '<i class="bi bi-whatsapp me-1"></i> WhatsApp Directo (PRO)';
                } else if (selectedType === 'web_redirect') {
                    previewBadgeEl.className = 'badge bg-info text-dark';
                    previewBadgeEl.innerHTML = '<i class="bi bi-box-arrow-up-right me-1"></i> Redirección URL';
                } else {
                    previewBadgeEl.className = 'badge bg-primary';
                    previewBadgeEl.innerHTML = '<i class="bi bi-file-earmark-richtext me-1"></i> Página Web (Plantilla)';
                }
            }

            if (previewSummaryEl) {
                const title = (nameInput?.value || '').trim() || 'Sin nombre aún';
                if (selectedType === 'whatsapp') {
                    const msg = (whatsappMsgInput?.value || '').trim();
                    previewSummaryEl.textContent = msg
                        ? `${title} · Mensaje inicial: "${msg.slice(0, 70)}${msg.length > 70 ? '...' : ''}"`
                        : `${title} · Abre chat directo con el número del proyecto.`;
                } else if (selectedType === 'web_redirect') {
                    const dest = (targetUrlRedirect?.value || '').trim();
                    previewSummaryEl.textContent = dest
                        ? `${title} · Redirige a ${dest}`
                        : `${title} · Redireccionará a la URL externa configurada.`;
                } else {
                    const pageTitle = (contentTitleInput?.value || '').trim();
                    previewSummaryEl.textContent = pageTitle
                        ? `${title} · Plantilla: "${pageTitle}"`
                        : `${title} · Mostrará tu micro-página con contenido estático.`;
                }
            }
        };

        typeCards.forEach((card) => {
            card.addEventListener('click', () => {
                if (card.dataset.locked === 'true') {
                    return;
                }
                const targetType = card.dataset.qrTypeCard;
                if (targetType) {
                    updateSections(targetType);
                }
            });
        });

        [customCodeInput, nameInput, contentTitleInput, targetUrlRedirect, whatsappMsgInput].forEach((el) => {
            el?.addEventListener('input', () => {
                updateLivePreview(typeInput?.value || 'web_page');
            });
        });

        // Inicializar estado según old('type') o web_page por defecto
        updateSections(typeInput?.value || 'web_page');
    }

    private triggerFileDownload(href: string, filename: string): void {
        const link = document.createElement('a');
        link.href = href;
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }

    private sanitizeFilename(value: string): string {
        return value
            .toLowerCase()
            .replace(/[^a-z0-9_-]+/g, '-')
            .replace(/^-+|-+$/g, '') || 'codigo-qr';
    }
}

export function initQrCodesManager(): QrCodesManager {
    const manager = new QrCodesManager();
    manager.init();
    return manager;
}
