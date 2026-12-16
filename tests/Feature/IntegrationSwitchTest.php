<?php

namespace Tests\Feature;

use App\Domain\Identity\Rbac;
use App\Domain\Identity\RoleProvisioner;
use App\Domain\Sectors\Sector;
use App\Domain\Webhooks\Webhooks;
use App\Models\ApiToken;
use App\Models\Organisation;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WebhookDelivery;
use App\Models\WebhookEndpoint;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * Vulkain autonome : les intégrations externes (Itineris, intra-Chatel,
 * télématique) sont éteintes par défaut et ne laissent aucune trace.
 */
class IntegrationSwitchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['tenancy.central_domains' => ['localhost']]);
        config(['security.telematics.token' => 'secret-token']);
        // Configuration de production par défaut : tout éteint.
        config(['integrations.itineris' => false, 'integrations.intra_chatel' => false, 'integrations.telematics' => false]);
    }

    protected function tearDown(): void
    {
        app(TenantContext::class)->forget();
        parent::tearDown();
    }

    private function adminOf(Organisation $org): User
    {
        return app(TenantContext::class)->runFor($org, function () use ($org) {
            app(RoleProvisioner::class)->provision($org);
            $user = User::factory()->create(['organisation_id' => $org->id]);
            $user->assignRole(Rbac::ADMIN);

            return $user;
        });
    }

    private function ambulanceOrg(): Organisation
    {
        return Organisation::factory()->slug('ambu')->sector(Sector::AMBULANCE_PRIVEE)->create();
    }

    public function test_api_v1_is_not_found_even_with_a_valid_token(): void
    {
        $org = $this->ambulanceOrg();
        [, $plain] = app(TenantContext::class)->runFor($org, fn () => ApiToken::issue('Itineris', null));
        $headers = ['Authorization' => "Bearer {$plain}"];

        $this->getJson('/api/v1/vehicles', $headers)->assertNotFound();
        $this->getJson('/api/v1/vehicles/checks', $headers)->assertNotFound();
        $this->getJson('/api/v1/services/current?vehicle_callsign=A9', $headers)->assertNotFound();
        $this->getJson('/api/v1/intra-chatel/vehicles', $headers)->assertNotFound();
    }

    public function test_intra_chatel_alone_opens_its_own_api_routes(): void
    {
        config(['integrations.intra_chatel' => true]);
        $org = $this->ambulanceOrg();
        [, $plain] = app(TenantContext::class)->runFor($org, fn () => ApiToken::issue('intra-Chatel', null));
        $headers = ['Authorization' => "Bearer {$plain}"];

        $this->getJson('/api/v1/vehicles', $headers)->assertOk();
        $this->getJson('/api/v1/services', $headers)->assertOk();
    }

    public function test_settings_hide_tokens_and_webhooks_and_their_routes_are_closed(): void
    {
        $org = $this->ambulanceOrg();
        $admin = $this->adminOf($org);

        $this->actingAs($admin)->get('http://ambu.localhost/settings')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Settings/Index')
                ->where('itineris', null)
                ->where('webhooks', null)
                ->where('integrations.telematics', false)
                ->where('integrations.api', false));

        $this->actingAs($admin)->post('http://ambu.localhost/settings/api-tokens', ['name' => 'Itineris'])->assertNotFound();
        $this->actingAs($admin)->post('http://ambu.localhost/settings/webhooks', ['name' => 'x', 'url' => 'https://example.com/hook'])->assertNotFound();
        $this->actingAs($admin)->get('http://ambu.localhost/settings/intra-chatel')->assertNotFound();
    }

    public function test_telematics_ingest_and_fleet_map_are_closed(): void
    {
        $org = Organisation::factory()->slug('caserne')->create();
        $admin = $this->adminOf($org);

        $this->postJson('http://caserne.localhost/ingest/traccar/secret-token', [
            'device' => ['uniqueId' => '862272081619456'],
            'position' => ['latitude' => 45.75, 'longitude' => 4.83, 'deviceTime' => '2026-10-05T08:00:00Z'],
        ])->assertNotFound();

        $this->actingAs($admin)->get('http://caserne.localhost/suivi-flotte')->assertNotFound();
    }

    public function test_vehicle_sheet_has_no_telematics_tab(): void
    {
        $org = Organisation::factory()->slug('caserne')->create();
        $admin = $this->adminOf($org);
        $vehicle = app(TenantContext::class)->runFor($org, fn () => Vehicle::factory()->create([
            'organisation_id' => $org->id, 'telematics_imei' => '862272081619456',
        ]));

        $this->actingAs($admin)->get("http://caserne.localhost/vehicles/{$vehicle->id}")
            ->assertInertia(fn (AssertableInertia $page) => $page->where('telematics', null));
    }

    public function test_no_outgoing_notification_when_intra_chatel_is_off(): void
    {
        $org = $this->ambulanceOrg();
        app(TenantContext::class)->runFor($org, function () {
            WebhookEndpoint::query()->create([
                'name' => 'intra-Chatel',
                'url' => 'https://example.com/hook',
                'secret' => 'whsec_test',
                'is_active' => true,
            ]);
            Webhooks::dispatch('service.opened', ['test' => true]);
        });

        $this->assertSame(0, WebhookDelivery::query()->withoutGlobalScopes()->count());
    }
}
