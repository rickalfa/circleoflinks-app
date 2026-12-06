<?php

namespace App\Http\Requests;

use App\Models\WhatsappApi\QrCode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreQrCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->can('create', QrCode::class);
    }

    public function rules(): array
    {
        $type = $this->input('type');

        return [
            'name' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:1000'],
            'type' => [
                'required',
                Rule::in([
                    QrCode::TYPE_WEB_PAGE,
                    QrCode::TYPE_WEB_REDIRECT,
                    QrCode::TYPE_WHATSAPP,
                ]),
            ],
            'custom_code' => [
                'nullable',
                'string',
                'min:4',
                'max:60',
                'regex:/^[a-zA-Z0-9_-]+$/',
                Rule::unique('qr_codes', 'code'),
            ],
            'expires_at' => ['required', 'date', 'after:now'],

            // Campos para contenido web / redirección
            'target_url' => [
                $type === QrCode::TYPE_WEB_REDIRECT ? 'required' : 'nullable',
                'url:http,https',
                'max:2048',
            ],
            'template_key' => [
                $type === QrCode::TYPE_WEB_PAGE ? 'required' : 'nullable',
                Rule::in(array_keys(QrCode::TEMPLATES)),
            ],
            'content_title' => [
                $type === QrCode::TYPE_WEB_PAGE ? 'required' : 'nullable',
                'string',
                'max:180',
            ],
            'content_body' => [
                $type === QrCode::TYPE_WEB_PAGE ? 'required' : 'nullable',
                'string',
                'max:5000',
            ],
            'cta_label' => ['nullable', 'string', 'max:80'],

            // Campo exclusivo para QR de WhatsApp (Premium)
            'whatsapp_message' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Debes indicar un nombre para identificar el código QR.',
            'description.required' => 'Debes escribir una descripción indicando para qué se utilizará este código QR.',
            'type.required' => 'Debes seleccionar el tipo de destino del código QR.',
            'type.in' => 'El tipo de código QR seleccionado no es válido.',
            'custom_code.regex' => 'El código personalizado solo puede contener letras, números, guiones (-) y guiones bajos (_).',
            'custom_code.unique' => 'Ese código personalizado ya está en uso. Prueba con otro.',
            'expires_at.required' => 'Debes configurar una fecha y hora de caducidad.',
            'expires_at.after' => 'La fecha de caducidad debe ser posterior al momento actual.',
            'target_url.required' => 'Debes ingresar una URL de destino válida (http:// o https://).',
            'target_url.url' => 'La URL de destino debe iniciar con http:// o https://.',
            'content_title.required' => 'Debes ingresar un título para la plantilla de contenido.',
            'content_body.required' => 'Debes escribir el contenido que verán los usuarios al escanear el QR.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $user = $this->user();
            if (!$user) {
                return;
            }

            if ($this->input('type') === QrCode::TYPE_WHATSAPP) {
                if (!$user->can('createWhatsappQr', QrCode::class)) {
                    $validator->errors()->add(
                        'type',
                        'Los códigos QR con acceso directo al servicio de WhatsApp son exclusivos del Plan Premium.'
                    );
                }

                $project = $user->currentProject();
                if (!$project || empty($project->phone_number)) {
                    $validator->errors()->add(
                        'type',
                        'Tu proyecto actual no tiene un número de WhatsApp configurado. Configúralo en "Configurar Proyecto" antes de crear un QR de WhatsApp.'
                    );
                }
            }
        });
    }
}
