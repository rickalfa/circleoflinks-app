<?php

namespace App\Policies;

use App\Enums\PermissionEnum;
use App\Models\User;
use App\Models\WhatsappApi\QrCode;
use Illuminate\Auth\Access\HandlesAuthorization;

class QrCodePolicy
{
    use HandlesAuthorization;

    /**
     * Determina si el usuario puede listar códigos QR de su proyecto.
     */
    public function viewAny(User $user): bool
    {
        return $user->can(PermissionEnum::WHATSAPP_VIEW->value)
            || $user->can(PermissionEnum::WHATSAPP_MANAGE->value);
    }

    /**
     * Determina si el usuario puede ver el detalle de un QR específico.
     */
    public function view(User $user, QrCode $qrCode): bool
    {
        if (!$this->viewAny($user)) {
            return false;
        }

        return $this->ownsQrProject($user, $qrCode);
    }

    /**
     * Determina si el usuario puede crear un nuevo QR.
     * Combina permiso de rol (Spatie) + límite de plan (config/plans.php).
     */
    public function create(User $user): bool
    {
        if (!$user->can(PermissionEnum::WHATSAPP_MANAGE->value)) {
            return false;
        }

        $project = $user->currentProject();
        if (!$project) {
            return false;
        }

        $currentQrCount = QrCode::where('project_id', $project->id)->count();

        return $user->canCreateMoreQrs($currentQrCount);
    }

    /**
     * Determina si el usuario puede crear un QR con acceso directo a WhatsApp.
     * Exclusivo del plan Premium (whatsapp_qr = true).
     */
    public function createWhatsappQr(User $user): bool
    {
        if (!$user->can(PermissionEnum::WHATSAPP_MANAGE->value)) {
            return false;
        }

        return $user->canUseWhatsappQr();
    }

    /**
     * Determina si el usuario puede eliminar un QR de su proyecto.
     */
    public function delete(User $user, QrCode $qrCode): bool
    {
        if (!$user->can(PermissionEnum::WHATSAPP_MANAGE->value)) {
            return false;
        }

        return $this->ownsQrProject($user, $qrCode);
    }

    /**
     * Verifica aislamiento multi-tenant: el QR debe pertenecer a un proyecto del usuario.
     */
    protected function ownsQrProject(User $user, QrCode $qrCode): bool
    {
        if (empty($qrCode->project_id)) {
            return false;
        }

        return $user->accessibleProjectIds()->contains($qrCode->project_id);
    }
}
