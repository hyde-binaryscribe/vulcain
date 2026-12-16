<?php

namespace App\Http\Middleware;

use App\Models\Site;
use App\Support\Integrations;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    /**
     * Sites accessibles (pour le sélecteur d'en-tête) + site actif.
     *
     * @return array<string, mixed>
     */
    private function siteContext(Request $request, $user): array
    {
        if ($user === null) {
            return ['options' => [], 'current' => null];
        }

        $accessible = $user->accessibleSiteIds(); // null = tout

        $options = Site::query()
            ->where('is_active', true)
            ->when($accessible !== null, fn ($q) => $q->whereIn('id', $accessible))
            ->orderBy('name')
            ->get(['id', 'name']);

        return [
            'options' => $options,
            'current' => $request->session()->get('current_site_id'),
        ];
    }

    public function share(Request $request): array
    {
        $tenant = app(TenantContext::class)->organisation();
        // Toujours l'utilisateur métier (guard web), jamais l'exploitant plateforme.
        $user = Auth::guard('web')->user();

        return [
            ...parent::share($request),
            // Utilisateur authentifié (données minimales, jamais de secret).
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'grade' => $user->grade,
                    'roles' => $user->getRoleNames(),
                    'permissions' => $user->getAllPermissions()->pluck('name'),
                ] : null,
            ],
            // Organisation courante (personnalisation + branding par secteur).
            'tenant' => $tenant ? [
                'name' => $tenant->name,
                'slug' => $tenant->slug,
                'settings' => $tenant->settings,
                'profile' => $tenant->profile()->toArray(),
            ] : null,
            // Exploitant plateforme (Desk) — guard séparé du métier.
            'platformAuth' => [
                'admin' => Auth::guard('platform')->check() ? [
                    'id' => Auth::guard('platform')->id(),
                    'name' => Auth::guard('platform')->user()->name,
                    'email' => Auth::guard('platform')->user()->email,
                    'is_group_manager' => Auth::guard('platform')->user()->isGroupManager(),
                ] : null,
            ],
            // Intégrations externes actives sur la plateforme (config/integrations.php).
            'integrations' => Integrations::toArray(),
            // Contexte multi-sites : options accessibles + site actif (switcher).
            'siteContext' => $this->siteContext($request, $user),
            // Notifications in-app de l'utilisateur métier.
            'notifications' => $user ? [
                'unread' => $user->unreadNotifications()->count(),
                // Événements ouverts qui impliquent l'agent (badge « Mes événements »).
                'myOpenEvents' => \App\Models\Event::query()
                    ->where(fn ($q) => $q->where('created_by', $user->id)->orWhere('assigned_to', $user->id))
                    ->whereIn('status', ['a_traiter', 'en_cours'])
                    ->count(),
                'items' => $user->notifications()->latest()->limit(8)->get()->map(fn ($n) => [
                    'id' => $n->id,
                    'message' => $n->data['message'] ?? '',
                    'url' => $n->data['url'] ?? null,
                    'read' => $n->read_at !== null,
                    'at' => $n->created_at?->diffForHumans(),
                    'level' => $n->data['level'] ?? 'watch',
                ]),
            ] : ['unread' => 0, 'items' => []],
            // Incarnation en cours (support Desk) : bannière + retour.
            'impersonator' => $request->session()->get('impersonator'),
            // Messages flash (confirmation / erreur).
            'flash' => [
                'status' => fn () => $request->session()->get('status'),
                'error' => fn () => $request->session()->get('error'),
                // Identifiants générés depuis le Desk (affichage unique, copiable).
                'credentials' => fn () => $request->session()->get('credentials'),
                // Lien d'invitation généré (affichage unique, copiable) : dépannage
                // si l'e-mail n'arrive pas (SMTP indisponible, spam…).
                'inviteLink' => fn () => $request->session()->get('inviteLink'),
                // Lien de réinitialisation généré par l'admin (idem, copiable).
                'resetLink' => fn () => $request->session()->get('resetLink'),
            ],
        ];
    }
}
