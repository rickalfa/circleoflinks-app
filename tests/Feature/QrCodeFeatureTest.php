<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\Company;
use App\Models\Project;
use App\Models\User;
use App\Models\WhatsappApi\QrCode;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class QrCodeFeatureTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        // Asegura que roles/permisos existan sin borrar datos existentes
        $this->seed(RoleAndPermissionSeeder::class);
    }

    /**
     * Crea un usuario reclutador con empresa y proyecto activo para pruebas aisladas.
     */
    private function createReclutadorWithProject(string $plan = 'free', ?string $phone = '+56912345678'): array
    {
        $user = User::factory()->create([
            'plan' => $plan,
            'onboarding_completed' => true,
        ]);
        $user->assignRole(RoleEnum::RECLUTADOR->value);

        $company = Company::create([
            'user_id' => $user->id,
            'name' => 'Empresa QR ' . $user->id,
        ]);

        $project = Project::create([
            'company_id' => $company->id,
            'name' => 'Proyecto QR ' . $user->id,
            'description' => 'Proyecto de prueba QR',
            'phone_number' => $phone,
        ]);

        return [$user, $company, $project];
    }

    public function test_free_user_can_create_web_page_and_web_redirect_qrs_and_resolve_publicly(): void
    {
        [$user, $company, $project] = $this->createReclutadorWithProject('free');

        // 1. Crear QR tipo página web (plantilla estática)
        $response = $this->actingAs($user)->post(route('qr-codes.store'), [
            'name' => 'Catálogo Verano',
            'description' => 'Para folletos entregados en tienda física.',
            'type' => QrCode::TYPE_WEB_PAGE,
            'template_key' => 'clean_card',
            'content_title' => 'Ofertas de Verano 2026',
            'content_body' => 'Descuentos del 20% en todos los servicios.',
            'target_url' => 'https://example.com/verano',
            'cta_label' => 'Ver catálogo completo',
            'expires_at' => now()->addDays(5)->format('Y-m-d H:i:s'),
        ]);

        $qrPage = QrCode::where('project_id', $project->id)->where('name', 'Catálogo Verano')->first();
        $this->assertNotNull($qrPage);
        $this->assertEquals($company->id, $qrPage->company_id);
        $this->assertEquals($user->id, $qrPage->user_id);
        $response->assertRedirect(route('qr-codes.show', $qrPage));

        // Verificar vistas index y show
        $this->actingAs($user)->get(route('qr-codes.index'))
            ->assertOk()
            ->assertSee('Catálogo Verano')
            ->assertSee('Para folletos entregados en tienda física.');

        $this->actingAs($user)->get(route('qr-codes.show', $qrPage))
            ->assertOk()
            ->assertSee('Ofertas de Verano 2026')
            ->assertSee('Descargar PNG');

        $originalExpiresAt = $qrPage->fresh()->expires_at->toDateTimeString();

        // Resolver públicamente /q/{code} varias veces y verificar que expires_at NO cambie
        $this->get(route('qr.public.resolve', $qrPage->code))
            ->assertOk()
            ->assertSee('Ofertas de Verano 2026')
            ->assertSee('Descuentos del 20%');

        $this->get(route('qr.public.resolve', $qrPage->code))
            ->assertOk();

        $qrPageFresh = $qrPage->fresh();
        $this->assertEquals(2, $qrPageFresh->scan_count);
        $this->assertEquals($originalExpiresAt, $qrPageFresh->expires_at->toDateTimeString());
        $this->assertTrue($qrPageFresh->isCurrentlyValid());

        // 2. Crear QR tipo redirección URL externa
        $this->actingAs($user)->post(route('qr-codes.store'), [
            'name' => 'Landing Externa',
            'description' => 'Redirección a formulario de registro externo.',
            'type' => QrCode::TYPE_WEB_REDIRECT,
            'target_url' => 'https://example.com/registro',
            'expires_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
        ])->assertRedirect();

        $qrRedirect = QrCode::where('project_id', $project->id)->where('name', 'Landing Externa')->first();
        $this->assertNotNull($qrRedirect);

        $this->get(route('qr.public.resolve', $qrRedirect->code))
            ->assertRedirect('https://example.com/registro');

        $this->assertEquals(1, $qrRedirect->fresh()->scan_count);
    }

    public function test_free_user_cannot_create_whatsapp_qr(): void
    {
        [$user, , $project] = $this->createReclutadorWithProject('free', '+56988887777');

        $response = $this->actingAs($user)->post(route('qr-codes.store'), [
            'name' => 'QR WhatsApp No Permitido',
            'description' => 'Intento de crear QR de WhatsApp desde plan Free.',
            'type' => QrCode::TYPE_WHATSAPP,
            'whatsapp_message' => 'Hola desde Free',
            'expires_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
        ]);

        $response->assertSessionHasErrors('type');
        $this->assertDatabaseMissing('qr_codes', [
            'project_id' => $project->id,
            'name' => 'QR WhatsApp No Permitido',
        ]);
    }

    public function test_free_user_cannot_exceed_max_qrs_limit(): void
    {
        [$user, $company, $project] = $this->createReclutadorWithProject('free');
        $limit = config('plans.free.max_qrs'); // 5

        for ($i = 1; $i <= $limit; $i++) {
            QrCode::create([
                'user_id' => $user->id,
                'company_id' => $company->id,
                'project_id' => $project->id,
                'code' => QrCode::generateUniqueCode(),
                'name' => "QR {$i}",
                'description' => "Uso de prueba #{$i}",
                'type' => QrCode::TYPE_WEB_REDIRECT,
                'target_url' => 'https://example.com/' . $i,
                'expires_at' => now()->addDays(5),
            ]);
        }

        // El 6to QR debe ser bloqueado por Policy (403)
        $this->actingAs($user)->post(route('qr-codes.store'), [
            'name' => 'QR Excedido',
            'description' => 'Supera el límite del plan Free.',
            'type' => QrCode::TYPE_WEB_REDIRECT,
            'target_url' => 'https://example.com/extra',
            'expires_at' => now()->addDays(5)->format('Y-m-d H:i:s'),
        ])->assertForbidden();
    }

    public function test_premium_user_can_create_whatsapp_qr_and_resolve_to_wa_me(): void
    {
        [$user, , $project] = $this->createReclutadorWithProject('premium', '+56 9 5555-4444');

        $response = $this->actingAs($user)->post(route('qr-codes.store'), [
            'name' => 'Soporte WhatsApp VIP',
            'description' => 'Para tarjetas de presentación del equipo comercial.',
            'type' => QrCode::TYPE_WHATSAPP,
            'whatsapp_message' => 'Hola, vengo desde el QR',
            'expires_at' => now()->addDays(10)->format('Y-m-d H:i:s'),
        ]);

        $qrWsp = QrCode::where('project_id', $project->id)->where('name', 'Soporte WhatsApp VIP')->first();
        $this->assertNotNull($qrWsp);
        $response->assertRedirect(route('qr-codes.show', $qrWsp));

        $expectedUrl = 'https://wa.me/56955554444?text=' . rawurlencode('Hola, vengo desde el QR');
        $this->get(route('qr.public.resolve', $qrWsp->code))
            ->assertRedirect($expectedUrl);

        $this->assertEquals(1, $qrWsp->fresh()->scan_count);
    }

    public function test_expired_qr_returns_410_and_does_not_redirect(): void
    {
        [$user, $company, $project] = $this->createReclutadorWithProject('free');

        $expiredQr = QrCode::create([
            'user_id' => $user->id,
            'company_id' => $company->id,
            'project_id' => $project->id,
            'code' => QrCode::generateUniqueCode(),
            'name' => 'Promo Vencida',
            'description' => 'Campaña de prueba ya vencida.',
            'type' => QrCode::TYPE_WEB_REDIRECT,
            'target_url' => 'https://example.com/vencida',
            'expires_at' => now()->subHour(),
        ]);

        $this->get(route('qr.public.resolve', $expiredQr->code))
            ->assertStatus(410)
            ->assertSee('Este código QR ha caducado');

        $this->assertEquals(0, $expiredQr->fresh()->scan_count);
    }

    public function test_multi_tenant_isolation_and_delete_permissions(): void
    {
        [$userA, $companyA, $projectA] = $this->createReclutadorWithProject('free');
        [$userB] = $this->createReclutadorWithProject('free');

        $qrA = QrCode::create([
            'user_id' => $userA->id,
            'company_id' => $companyA->id,
            'project_id' => $projectA->id,
            'code' => QrCode::generateUniqueCode(),
            'name' => 'QR Privado A',
            'description' => 'Pertenece únicamente a Empresa A.',
            'type' => QrCode::TYPE_WEB_REDIRECT,
            'target_url' => 'https://example.com/a',
            'expires_at' => now()->addDays(4),
        ]);

        // Usuario B no puede ver ni eliminar el QR de Usuario A
        $this->actingAs($userB)->get(route('qr-codes.show', $qrA))->assertForbidden();
        $this->actingAs($userB)->delete(route('qr-codes.destroy', $qrA))->assertForbidden();
        $this->assertDatabaseHas('qr_codes', ['id' => $qrA->id]);

        // Usuario A sí puede eliminarlo
        $this->actingAs($userA)->delete(route('qr-codes.destroy', $qrA))
            ->assertRedirect(route('qr-codes.index'));
        $this->assertDatabaseMissing('qr_codes', ['id' => $qrA->id]);
    }
}
