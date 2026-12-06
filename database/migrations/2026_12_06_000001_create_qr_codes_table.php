<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('qr_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->cascadeOnDelete();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();

            // Identificador único de la URL dinámica (/q/{code})
            $table->string('code', 64)->unique();
            $table->string('name', 150);
            $table->text('description'); // Descripción de para qué se utilizará el QR

            // Tipo de QR: micro-página web propia, redirección URL externa o WhatsApp del proyecto (Premium)
            $table->enum('type', ['web_page', 'web_redirect', 'whatsapp'])->default('web_page');

            // Datos para contenido web / plantilla estática y redirección
            $table->string('target_url', 2048)->nullable();
            $table->string('template_key', 50)->default('clean_card');
            $table->string('content_title', 180)->nullable();
            $table->text('content_body')->nullable();
            $table->string('cta_label', 80)->nullable();

            // Mensaje inicial prellenado para QR de WhatsApp (exclusivo Premium)
            $table->string('whatsapp_message', 500)->nullable();

            // Control de caducidad, estado y analítica básica de uso
            // Se usa dateTime en lugar de timestamp para evitar que MySQL/MariaDB agregue ON UPDATE CURRENT_TIMESTAMP
            $table->dateTime('expires_at');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('scan_count')->default(0);
            $table->dateTime('last_scanned_at')->nullable();

            $table->timestamps();

            $table->index(['project_id', 'expires_at']);
            $table->index(['company_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('qr_codes');
    }
};
