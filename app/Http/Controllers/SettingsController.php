<?php

namespace App\Http\Controllers;

use App\Models\ApiToken;
use App\Models\KanbanBoard;
use App\Models\KanbanColumn;
use App\Models\WebhookEndpoint;
use App\Support\Integrations;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function index(): Response
    {
        $org = $this->tenant->organisation();
        KanbanBoard::ensureSeeded($org);

        return Inertia::render('Settings/Index', [
            'settings' => [
                'track_expiry_in_mobile' => $org->tracksExpiryInMobile(),
                'bags_enabled' => $org->bagsEnabled(),
                'vehicle_access_qr_only' => $org->vehicleAccessQrOnly(),
                'fuel_tracking_enabled' => $org->fuelTrackingEnabled(),
                'body_inspection_enabled' => $org->bodyInspectionEnabled(),
                'maintenance_alert_days' => $org->maintenanceAlertDays(),
                'maintenance_alert_km' => $org->maintenanceAlertKm(),
                'expiry_alert_days' => $org->expiryAlertDays(),
                'anomaly_entry_column_id' => $org->anomalyEntryColumnId(),
                'service_start_steps' => $org->serviceStartSteps(),
            ],
            // Colonnes Kanban (préfixées du tableau) pour désigner l'entrée des anomalies.
            'kanbanColumns' => KanbanColumn::query()->with('board:id,name')
                ->orderBy('kanban_board_id')->orderBy('display_order')->get()
                ->map(fn (KanbanColumn $c) => [
                    'id' => $c->id,
                    'label' => ($c->board?->name ? $c->board->name.' — ' : '').$c->name,
                ]),
            // Jetons de l'API v1 (liens Itineris / intra-Chatel, transport sanitaire seulement,
            // intégration active) : jamais leur valeur.
            'itineris' => Integrations::api() && ApiTokenController::available($this->tenant) ? [
                'tokens' => ApiToken::query()->with('creator:id,name')->latest()->get()
                    ->map(fn (ApiToken $t) => [
                        'id' => $t->id,
                        'name' => $t->name,
                        'last_four' => $t->last_four,
                        'created_by' => $t->creator?->name,
                        'created_at' => $t->created_at?->toIso8601String(),
                        'last_used_at' => $t->last_used_at?->toIso8601String(),
                        'revoked_at' => $t->revoked_at?->toIso8601String(),
                    ]),
                'new_token' => session('api_token_plain'),
                'api_url' => url('/api/v1'),
            ] : null,
            // Lien intra-Chatel : notifications sortantes, jamais le secret (sauf juste après création).
            'webhooks' => Integrations::intraChatel() && ApiTokenController::available($this->tenant) ? [
                'endpoints' => WebhookEndpoint::query()->latest()->get()
                    ->map(fn (WebhookEndpoint $e) => [
                        'id' => $e->id,
                        'name' => $e->name,
                        'url' => $e->url,
                        'events' => $e->events ?: WebhookEndpoint::EVENTS,
                        'last_success_at' => $e->last_success_at?->toIso8601String(),
                        'last_failure_at' => $e->last_failure_at?->toIso8601String(),
                        'last_error' => $e->last_error,
                    ]),
                'new_secret' => session('webhook_secret_plain'),
            ] : null,
            'status' => session('status'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'track_expiry_in_mobile' => ['boolean'],
            'bags_enabled' => ['boolean'],
            'vehicle_access_qr_only' => ['boolean'],
            'fuel_tracking_enabled' => ['boolean'],
            'body_inspection_enabled' => ['boolean'],
            'maintenance_alert_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'maintenance_alert_km' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'expiry_alert_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'anomaly_entry_column_id' => ['nullable', Rule::exists('kanban_columns', 'id')->where('organisation_id', $this->tenant->id())],
            'service_start_steps' => ['nullable', 'array', 'max:50'],
            'service_start_steps.*' => ['nullable', 'string', 'max:500'],
        ]);

        // Nettoyage des étapes de prise de service (lignes vides ignorées).
        $steps = array_values(array_filter(
            array_map(fn ($s) => trim((string) $s), $validated['service_start_steps'] ?? []),
            fn ($s) => $s !== '',
        ));

        $org = $this->tenant->organisation();
        $org->settings = array_merge($org->settings ?? [], [
            'track_expiry_in_mobile' => (bool) ($validated['track_expiry_in_mobile'] ?? false),
            'bags_enabled' => (bool) ($validated['bags_enabled'] ?? false),
            'vehicle_access_qr_only' => (bool) ($validated['vehicle_access_qr_only'] ?? false),
            'fuel_tracking_enabled' => (bool) ($validated['fuel_tracking_enabled'] ?? false),
            'body_inspection_enabled' => (bool) ($validated['body_inspection_enabled'] ?? false),
            'maintenance_alert_days' => $validated['maintenance_alert_days'] ?? 14,
            'maintenance_alert_km' => $validated['maintenance_alert_km'] ?? 500,
            'expiry_alert_days' => $validated['expiry_alert_days'] ?? 30,
            'anomaly_entry_column_id' => $validated['anomaly_entry_column_id'] ?? null,
            'service_start_steps' => $steps,
        ]);
        $org->save();

        return back()->with('status', 'Réglages enregistrés.');
    }
}
