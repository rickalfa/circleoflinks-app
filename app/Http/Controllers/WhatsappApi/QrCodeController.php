<?php

namespace App\Http\Controllers\WhatsappApi;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreQrCodeRequest;
use App\Models\WhatsappApi\QrCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class QrCodeController extends Controller
{
    /**
     * Listado de todos los códigos QR del proyecto activo.
     */
    public function index(): View
    {
        $this->authorize('viewAny', QrCode::class);

        $user = auth()->user();
        $project = $user->currentProject();
        $projectId = $project?->id;

        $currentQrCount = $projectId
            ? QrCode::where('project_id', $projectId)->count()
            : 0;

        $maxQrs = $user->getMaxQrs();
        $canCreateMore = $user->can('create', QrCode::class);
        $canUseWhatsappQr = $user->can('createWhatsappQr', QrCode::class);
        $userPlan = $user->plan ?? 'free';

        $qrCodes = $projectId
            ? QrCode::with(['project', 'company', 'user'])
                ->where('project_id', $projectId)
                ->latest()
                ->paginate(10)
            : QrCode::whereRaw('1 = 0')->paginate(10);

        return view('whatsapp_service.qr.index', compact(
            'qrCodes',
            'project',
            'currentQrCount',
            'maxQrs',
            'canCreateMore',
            'canUseWhatsappQr',
            'userPlan'
        ));
    }

    /**
     * Formulario para crear un nuevo código QR.
     */
    public function create(): View|RedirectResponse
    {
        $this->authorize('viewAny', QrCode::class);

        $user = auth()->user();
        $project = $user->currentProject();

        if (!$project) {
            return redirect()->route('onboarding.setup')
                ->with('error', 'Debes tener un proyecto activo para crear códigos QR.');
        }

        $currentQrCount = QrCode::where('project_id', $project->id)->count();
        $maxQrs = $user->getMaxQrs();
        $userPlan = $user->plan ?? 'free';

        if (!$user->can('create', QrCode::class)) {
            return redirect()->route('qr-codes.index')
                ->with(
                    'error',
                    "Has alcanzado el límite máximo de códigos QR ({$maxQrs}) permitidos en tu plan " . ucfirst($userPlan) . '.'
                );
        }

        $canUseWhatsappQr = $user->can('createWhatsappQr', QrCode::class);
        $templates = QrCode::TEMPLATES;

        return view('whatsapp_service.qr.create', compact(
            'project',
            'currentQrCount',
            'maxQrs',
            'canUseWhatsappQr',
            'userPlan',
            'templates'
        ));
    }

    /**
     * Almacena un nuevo código QR validando plan, rol y aislamiento multi-tenant.
     */
    public function store(StoreQrCodeRequest $request): RedirectResponse
    {
        $this->authorize('create', QrCode::class);

        $user = $request->user();
        $project = $user->currentProject();

        if (!$project) {
            return redirect()->route('onboarding.setup')
                ->with('error', 'No se encontró un proyecto activo asociado a tu cuenta.');
        }

        $validated = $request->validated();

        if ($validated['type'] === QrCode::TYPE_WHATSAPP) {
            $this->authorize('createWhatsappQr', QrCode::class);
        }

        $code = !empty($validated['custom_code'])
            ? Str::lower(trim($validated['custom_code']))
            : QrCode::generateUniqueCode();

        $qrCode = QrCode::create([
            'user_id' => $user->id,
            'company_id' => $project->company_id,
            'project_id' => $project->id,
            'code' => $code,
            'name' => $validated['name'],
            'description' => $validated['description'],
            'type' => $validated['type'],
            'target_url' => $validated['type'] !== QrCode::TYPE_WHATSAPP
                ? ($validated['target_url'] ?? null)
                : null,
            'template_key' => $validated['type'] === QrCode::TYPE_WEB_PAGE
                ? ($validated['template_key'] ?? 'clean_card')
                : 'clean_card',
            'content_title' => $validated['type'] === QrCode::TYPE_WEB_PAGE
                ? ($validated['content_title'] ?? null)
                : null,
            'content_body' => $validated['type'] === QrCode::TYPE_WEB_PAGE
                ? ($validated['content_body'] ?? null)
                : null,
            'cta_label' => $validated['type'] === QrCode::TYPE_WEB_PAGE
                ? ($validated['cta_label'] ?? null)
                : null,
            'whatsapp_message' => $validated['type'] === QrCode::TYPE_WHATSAPP
                ? ($validated['whatsapp_message'] ?? null)
                : null,
            'expires_at' => $validated['expires_at'],
            'is_active' => true,
        ]);

        return redirect()->route('qr-codes.show', $qrCode)
            ->with('success', 'Código QR creado exitosamente. Ya puedes descargarlo o compartir su enlace.');
    }

    /**
     * Muestra el detalle completo del código QR, vista previa, analítica y descarga.
     */
    public function show(QrCode $qrCode): View
    {
        $this->authorize('view', $qrCode);

        $qrCode->load(['project', 'company', 'user']);

        return view('whatsapp_service.qr.show', compact('qrCode'));
    }

    /**
     * Elimina un código QR perteneciente al proyecto del usuario.
     */
    public function destroy(QrCode $qrCode): RedirectResponse
    {
        $this->authorize('delete', $qrCode);

        $name = $qrCode->name;
        $qrCode->delete();

        return redirect()->route('qr-codes.index')
            ->with('success', "El código QR \"{$name}\" fue eliminado correctamente.");
    }
}
