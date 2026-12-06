<?php

namespace App\Models\WhatsappApi;

use App\Models\Company;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class QrCode extends Model
{
    use HasFactory;

    public const TYPE_WEB_PAGE = 'web_page';
    public const TYPE_WEB_REDIRECT = 'web_redirect';
    public const TYPE_WHATSAPP = 'whatsapp';

    public const TEMPLATES = [
        'clean_card' => [
            'label' => 'Tarjeta Limpia',
            'description' => 'Fondo claro minimalista ideal para fichas informativas, catálogos y menús.',
        ],
        'corporate_dark' => [
            'label' => 'Corporativo Oscuro',
            'description' => 'Estética ejecutiva oscura con alto contraste para presentaciones y eventos.',
        ],
        'promo_highlight' => [
            'label' => 'Promoción Destacada',
            'description' => 'Encabezado vibrante pensado para campañas, descuentos y llamados a la acción.',
        ],
    ];

    protected $table = 'qr_codes';

    protected $fillable = [
        'user_id',
        'company_id',
        'project_id',
        'code',
        'name',
        'description',
        'type',
        'target_url',
        'template_key',
        'content_title',
        'content_body',
        'cta_label',
        'whatsapp_message',
        'expires_at',
        'is_active',
        'scan_count',
        'last_scanned_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'last_scanned_at' => 'datetime',
        'is_active' => 'boolean',
        'scan_count' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * Genera un código corto único para la URL dinámica /q/{code}.
     */
    public static function generateUniqueCode(int $length = 10): string
    {
        do {
            $code = Str::lower(Str::random($length));
        } while (self::where('code', $code)->exists());

        return $code;
    }

    /**
     * Indica si el QR ya superó su fecha de caducidad.
     */
    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * Indica si el QR está activo y dentro de su periodo de vigencia.
     */
    public function isCurrentlyValid(): bool
    {
        return (bool) $this->is_active && !$this->isExpired();
    }

    /**
     * URL pública dinámica que se codifica dentro de la imagen QR.
     */
    public function publicUrl(): string
    {
        return route('qr.public.resolve', ['code' => $this->code]);
    }

    /**
     * Construye el enlace wa.me usando el teléfono del proyecto y el mensaje inicial opcional.
     */
    public function whatsappDestinationUrl(): ?string
    {
        $rawPhone = $this->project?->phone_number;
        if (empty($rawPhone)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $rawPhone);
        if (empty($digits)) {
            return null;
        }

        $url = 'https://wa.me/' . $digits;

        if (!empty($this->whatsapp_message)) {
            $url .= '?text=' . rawurlencode($this->whatsapp_message);
        }

        return $url;
    }

    /**
     * Etiqueta legible del tipo de QR.
     */
    public function typeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_WEB_PAGE => 'Página Web (Plantilla)',
            self::TYPE_WEB_REDIRECT => 'Redirección URL',
            self::TYPE_WHATSAPP => 'WhatsApp Directo',
            default => ucfirst((string) $this->type),
        };
    }

    /**
     * Nombre legible de la plantilla estática asociada.
     */
    public function templateLabel(): string
    {
        return self::TEMPLATES[$this->template_key]['label'] ?? 'Tarjeta Limpia';
    }
}
