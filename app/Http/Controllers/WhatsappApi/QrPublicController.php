<?php

namespace App\Http\Controllers\WhatsappApi;

use App\Http\Controllers\Controller;
use App\Models\WhatsappApi\QrCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

class QrPublicController extends Controller
{
    /**
     * Resuelve un código QR escaneado (/q/{code}).
     * Valida vigencia, registra el escaneo y redirige o renderiza la plantilla configurada.
     */
    public function resolve(string $code): View|RedirectResponse|Response
    {
        $qrCode = QrCode::with(['project.company.user', 'company'])
            ->where('code', $code)
            ->firstOrFail();

        if (!$qrCode->isCurrentlyValid()) {
            return response()->view('whatsapp_service.qr.public_expired', [
                'qrCode' => $qrCode,
                'reason' => 'expired',
            ], 410);
        }

        if ($qrCode->type === QrCode::TYPE_WHATSAPP) {
            if (!$qrCode->project || !$qrCode->project->allowsWhatsappQr()) {
                return response()->view('whatsapp_service.qr.public_expired', [
                    'qrCode' => $qrCode,
                    'reason' => 'plan_unavailable',
                ], 403);
            }

            $whatsappUrl = $qrCode->whatsappDestinationUrl();
            if (!$whatsappUrl) {
                return response()->view('whatsapp_service.qr.public_expired', [
                    'qrCode' => $qrCode,
                    'reason' => 'unconfigured',
                ], 410);
            }

            $this->recordScan($qrCode);

            return redirect()->away($whatsappUrl);
        }

        if ($qrCode->type === QrCode::TYPE_WEB_REDIRECT) {
            if (empty($qrCode->target_url) || !preg_match('/^https?:\/\//i', $qrCode->target_url)) {
                return response()->view('whatsapp_service.qr.public_expired', [
                    'qrCode' => $qrCode,
                    'reason' => 'unconfigured',
                ], 410);
            }

            $this->recordScan($qrCode);

            return redirect()->away($qrCode->target_url);
        }

        // Tipo web_page: renderiza plantilla estática con los datos almacenados en BD
        $this->recordScan($qrCode);

        return view('whatsapp_service.qr.public_page', compact('qrCode'));
    }

    /**
     * Incrementa el contador de escaneos y guarda la última fecha de acceso
     * en una sola consulta atómica sin tocar expires_at.
     */
    protected function recordScan(QrCode $qrCode): void
    {
        QrCode::whereKey($qrCode->id)->update([
            'scan_count' => \Illuminate\Support\Facades\DB::raw('scan_count + 1'),
            'last_scanned_at' => now(),
        ]);
    }
}
