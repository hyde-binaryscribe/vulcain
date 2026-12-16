<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import SearchPalette from '@/Components/SearchPalette.vue';
import InstallPrompt from '@/Components/InstallPrompt.vue';
import Logo from '@/Components/Logo.vue';
import Icon from '@/Components/Icon.vue';

const page = usePage();
const user = computed(() => page.props.auth?.user);
const tenant = computed(() => page.props.tenant);
const profile = computed(() => tenant.value?.profile);
const brand = computed(() => profile.value?.theme || '#991b1b');
const flash = computed(() => page.props.flash?.status || page.props.status);
const flashError = computed(() => page.props.flash?.error);
const impersonator = computed(() => page.props.impersonator);
function stopImpersonation() {
    router.post('/impersonation/stop');
}

const permissions = computed(() => user.value?.permissions || []);

function can(permission) {
    return !permission || permissions.value.includes(permission);
}

const sidebarOpen = ref(false);

// Navigation groupée. Chaque entrée peut exiger une permission (menu adapté au
// rôle, revérifié côté serveur). Un groupe vide est masqué.
const navGroups = computed(() =>
    [
        {
            label: 'Exploitation',
            items: [
                { label: 'Tableau de bord', href: '/dashboard', icon: 'dashboard', permission: null },
                { label: 'Application terrain', href: '/t', icon: 'vehicle', permission: null },
                { label: 'Protocoles', href: '/protocols', icon: 'protocol', permission: 'protocols.perform' },
                { label: 'Événements', href: '/events/tableau-de-bord', icon: 'events', permission: 'anomalies.manage' },
                { label: 'Suivi de service', href: '/suivi-service', icon: 'clock', permission: 'vehicles.manage' },
            ],
        },
        {
            label: 'Parc & véhicules',
            items: [
                { label: 'Tableau de bord parc', href: '/parc', icon: 'dashboard', permission: 'vehicles.manage' },
                { label: 'Véhicules', href: '/vehicles', icon: 'vehicle', permission: 'vehicles.manage' },
                // Télématique : éteinte par défaut sur la plateforme (config/integrations.php).
                ...(page.props.integrations?.telematics
                    ? [{ label: 'Suivi flotte', href: '/suivi-flotte', icon: 'pin', permission: 'vehicles.manage' }]
                    : []),
                { label: 'Oxygène', href: '/oxygene/tableau-de-bord', icon: 'pharmacy', permission: 'vehicles.manage' },
                { label: profile.value?.site_label_plural || 'Sites', href: '/sites', icon: 'building', permission: 'sites.manage' },
            ],
        },
        {
            label: 'Matériel & pharmacie',
            items: [
                { label: 'Pharmacie', href: '/pharmacy/tableau-de-bord', icon: 'pharmacy', permission: 'pharmacy.manage' },
                { label: 'Matériel', href: '/materials', icon: 'materials', permission: 'catalog.manage' },
                { label: 'Emplacements', href: '/locations', icon: 'pin', permission: 'locations.manage' },
                ...(tenant.value?.settings?.bags_enabled
                    ? [{ label: 'Sacs', href: '/sacs', icon: 'materials', permission: 'locations.manage' }]
                    : []),
            ],
        },
        {
            label: 'RH',
            items: [
                { label: 'Tableau de bord RH', href: '/leave/tableau-de-bord', icon: 'dashboard', permission: 'leave.manage' },
                { label: 'Congés & absences', href: '/leave', icon: 'calendar', permission: null },
            ],
        },
        {
            label: 'Mon compte',
            items: [
                { label: 'Profil', href: '/profile', icon: 'user', permission: null },
            ],
        },
    ]
        .map((group) => ({ ...group, items: group.items.filter((item) => can(item.permission)) }))
        .filter((group) => group.items.length > 0),
);

// Panel d'administration : navigation dédiée (le paramétrage sort du menu
// quotidien et se regroupe ici).
const adminGroups = computed(() =>
    [
        {
            label: 'Flotte',
            items: [
                { label: "Vue d'ensemble", href: '/administration', icon: 'dashboard', permission: null },
                { label: 'Types de véhicule', href: '/vehicle-types', icon: 'tag', permission: 'vehicles.manage' },
                { label: 'Modèles de véhicule', href: '/vehicle-models', icon: 'vehicle', permission: 'vehicles.manage' },
                { label: 'Protocoles de service', href: '/protocoles-service', icon: 'clock', permission: 'vehicles.manage' },
                ...(profile.value?.sector === 'ambulance_privee'
                    ? [{ label: 'Protocoles de désinfection', href: '/disinfection-protocols', icon: 'protocol', permission: 'vehicles.manage' }]
                    : []),
            ],
        },
        {
            label: 'Matériel',
            items: [
                { label: 'Types de matériel', href: '/material-types', icon: 'tag', permission: 'catalog.manage' },
                { label: 'Catégories de matériel', href: '/material-categories', icon: 'bookmark', permission: 'catalog.manage' },
                { label: 'Modèles de protocole', href: '/templates', icon: 'template', permission: 'templates.manage' },
            ],
        },
        {
            label: 'Organisation',
            items: [
                { label: 'Réglages', href: '/settings', icon: 'settings', permission: 'settings.manage' },
            ],
        },
        {
            label: 'Accès',
            items: [
                { label: 'Utilisateurs & rôles', href: '/users', icon: 'users', permission: 'users.manage' },
            ],
        },
        {
            label: 'Journal',
            items: [
                { label: 'Historique', href: '/activity', icon: 'clock', permission: 'history.view' },
            ],
        },
    ]
        .map((group) => ({ ...group, items: group.items.filter((item) => can(item.permission)) }))
        .filter((group) => group.items.length > 0),
);

// A-t-on accès à au moins un paramétrage ? (affiche l'entrée « Administration »)
const adminPermissions = ['vehicles.manage', 'catalog.manage', 'templates.manage', 'users.manage', 'settings.manage', 'history.view'];
const canAdmin = computed(() => adminPermissions.some((p) => permissions.value.includes(p)));

// Routes appartenant au panel d'administration (bascule la barre latérale).
const adminPaths = ['/administration', '/vehicle-types', '/vehicle-models', '/protocoles-service', '/disinfection-protocols', '/templates', '/material-types', '/material-categories', '/settings', '/users', '/activity'];
const isAdminArea = computed(() => adminPaths.some((p) => page.url.startsWith(p)));

// Groupes affichés dans la barre selon le contexte (app ou admin).
const displayedGroups = computed(() => (isAdminArea.value ? adminGroups.value : navGroups.value));

function isActive(href) {
    return page.url.startsWith(href);
}

function logout() {
    router.post('/logout');
}

// Multi-sites : sélecteur de site actif.
const siteContext = computed(() => page.props.siteContext || { options: [], current: null });
function switchSite(e) {
    router.post('/site-switch', { site_id: e.target.value || null });
}

// Palette de recherche (temps réel, Ctrl/Cmd+K).
const paletteOpen = ref(false);
function onGlobalKey(e) {
    if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        paletteOpen.value = true;
    }
}
onMounted(() => window.addEventListener('keydown', onGlobalKey));
onUnmounted(() => window.removeEventListener('keydown', onGlobalKey));

// Notifications
const notifications = computed(() => page.props.notifications || { unread: 0, items: [] });
const showNotifs = ref(false);
function openNotif(item) {
    showNotifs.value = false;
    router.post(`/notifications/${item.id}/read`, {}, { preserveScroll: true });
}
function markAllRead() {
    router.post('/notifications/read-all', {}, { preserveScroll: true, onSuccess: () => (showNotifs.value = false) });
}

// Couleur de la pastille de notification selon le niveau d'urgence.
const levelDot = { critical: 'bg-red-500', warning: 'bg-orange-500', watch: 'bg-yellow-400' };

const initials = computed(() => {
    const name = user.value?.name || '';
    return name.split(' ').map((p) => p[0]).slice(0, 2).join('').toUpperCase();
});
</script>

<template>
    <div class="flex min-h-screen bg-gray-50" :style="{ '--brand': brand }">
        <!-- Sidebar -->
        <aside
            class="fixed inset-y-0 left-0 z-30 flex w-64 -translate-x-full transform flex-col bg-gray-950 text-gray-200 transition-transform lg:static lg:translate-x-0"
            :class="{ 'translate-x-0': sidebarOpen }"
        >
            <div class="flex h-16 shrink-0 items-center gap-3 border-b border-white/10 px-5">
                <Logo :size="36" />
                <div class="leading-tight">
                    <p class="font-display text-sm font-bold tracking-wide text-white">VULKAIN</p>
                    <p class="text-xs text-gray-400">{{ profile?.label || 'Protocole' }}</p>
                </div>
            </div>

            <nav class="flex-1 space-y-4 overflow-y-auto p-3">
                <!-- Panel admin : retour à l'application -->
                <Link
                    v-if="isAdminArea"
                    href="/dashboard"
                    class="flex items-center gap-2.5 rounded-lg border border-white/10 bg-white/5 px-3 py-2 text-sm font-semibold text-gray-200 transition hover:bg-white/10 hover:text-white"
                    @click="sidebarOpen = false"
                >
                    <Icon name="arrow-left" :size="16" class="shrink-0" />
                    Retour à l'application
                </Link>
                <p v-if="isAdminArea" class="px-3 pt-1 text-[11px] font-bold uppercase tracking-wider text-[var(--brand)]">Administration</p>

                <div v-for="group in displayedGroups" :key="group.label">
                    <p class="px-3 pb-1 text-[10px] font-semibold uppercase tracking-wider text-gray-500">{{ group.label }}</p>
                    <div class="space-y-0.5">
                        <Link
                            v-for="item in group.items"
                            :key="item.href"
                            :href="item.href"
                            class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium transition"
                            :class="isActive(item.href) ? 'bg-[var(--brand)] text-white' : 'text-gray-300 hover:bg-white/5 hover:text-white'"
                            @click="sidebarOpen = false"
                        >
                            <Icon :name="item.icon" :size="17" class="shrink-0 opacity-90" />
                            {{ item.label }}
                        </Link>
                    </div>
                </div>
            </nav>

            <div class="shrink-0 space-y-0.5 border-t border-white/10 p-3">
                <Link
                    v-if="canAdmin && !isAdminArea"
                    href="/administration"
                    class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium text-gray-300 transition hover:bg-white/5 hover:text-white"
                    @click="sidebarOpen = false"
                >
                    <Icon name="settings" :size="17" class="shrink-0 opacity-90" />
                    Administration
                </Link>
                <button
                    type="button"
                    class="w-full rounded-lg px-3 py-2 text-left text-sm font-medium text-gray-300 transition hover:bg-white/5 hover:text-white"
                    @click="logout"
                >
                    Se déconnecter
                </button>
            </div>
        </aside>

        <div v-if="sidebarOpen" class="fixed inset-0 z-20 bg-black/40 lg:hidden" @click="sidebarOpen = false" />

        <!-- Main -->
        <div class="flex min-h-full min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-10 flex h-16 items-center justify-between border-b border-gray-200 bg-white px-4 lg:px-6">
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        class="rounded-lg p-2 text-gray-500 hover:bg-gray-100 lg:hidden"
                        @click="sidebarOpen = !sidebarOpen"
                    >
                        <span class="block h-0.5 w-5 bg-current"></span>
                        <span class="mt-1 block h-0.5 w-5 bg-current"></span>
                        <span class="mt-1 block h-0.5 w-5 bg-current"></span>
                    </button>
                    <div>
                        <p class="text-xs uppercase tracking-wide" :style="{ color: brand }">Inventaire opérationnel</p>
                        <h1 class="text-lg font-semibold text-gray-900"><slot name="title">Tableau de bord</slot></h1>
                    </div>
                    <select
                        v-if="siteContext.options.length"
                        :value="siteContext.options.length === 1 ? siteContext.options[0].id : (siteContext.current ?? '')"
                        :disabled="siteContext.options.length === 1"
                        class="ml-2 hidden rounded-lg border border-gray-300 px-2 py-1.5 text-sm text-gray-700 disabled:cursor-default disabled:bg-gray-50 disabled:text-gray-500 sm:block"
                        title="Site actif"
                        @change="switchSite"
                    >
                        <option v-if="siteContext.options.length > 1" value="">Tous les {{ (profile?.site_label_plural || 'sites').toLowerCase() }}</option>
                        <option v-for="s in siteContext.options" :key="s.id" :value="s.id">{{ s.name }}</option>
                    </select>
                </div>

                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        class="hidden items-center gap-2 rounded-lg border border-gray-300 px-3 py-1.5 text-sm text-gray-400 hover:bg-gray-50 md:flex"
                        @click="paletteOpen = true"
                    >
                        <Icon name="search" :size="16" />
                        <span>Rechercher…</span>
                        <kbd class="rounded border border-gray-200 px-1.5 py-0.5 text-[10px] text-gray-400">⌘K</kbd>
                    </button>
                    <div class="relative">
                        <button type="button" class="relative rounded-lg p-2 text-gray-500 hover:bg-gray-100" @click="showNotifs = !showNotifs">
                            <Icon name="bell" :size="20" />
                            <span v-if="notifications.unread > 0" class="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold text-white">{{ notifications.unread }}</span>
                        </button>
                        <div v-if="showNotifs" class="fixed inset-0 z-20" @click="showNotifs = false" />
                        <div v-if="showNotifs" class="absolute right-0 z-30 mt-2 w-80 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-lg">
                            <div class="flex items-center justify-between border-b border-gray-100 px-4 py-2">
                                <span class="text-sm font-semibold text-gray-900">Notifications</span>
                                <button v-if="notifications.unread > 0" class="text-xs text-[var(--brand)] hover:underline" @click="markAllRead">Tout marquer lu</button>
                            </div>
                            <div class="max-h-80 overflow-y-auto">
                                <button
                                    v-for="n in notifications.items"
                                    :key="n.id"
                                    type="button"
                                    class="flex w-full items-start gap-2.5 border-b border-gray-50 px-4 py-2.5 text-left hover:bg-gray-50"
                                    :class="n.read ? 'opacity-60' : ''"
                                    @click="openNotif(n)"
                                >
                                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full" :class="levelDot[n.level] || levelDot.watch"></span>
                                    <span class="min-w-0">
                                        <span class="block text-sm text-gray-800">{{ n.message }}</span>
                                        <span class="mt-0.5 block text-[11px] text-gray-400">{{ n.at }}</span>
                                    </span>
                                </button>
                                <p v-if="notifications.items.length === 0" class="px-4 py-6 text-center text-xs text-gray-400">Aucune notification.</p>
                            </div>
                        </div>
                    </div>
                    <div class="hidden text-right sm:block">
                        <p class="text-sm font-semibold text-gray-900">{{ user?.name }}</p>
                        <p class="text-xs text-gray-500">{{ tenant?.name }}</p>
                    </div>
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-[var(--brand)] text-sm font-semibold text-white">{{ initials }}</span>
                </div>
            </header>

            <main class="flex-1 p-4 lg:p-6">
                <div
                    v-if="impersonator"
                    class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900"
                >
                    <span class="flex items-center gap-2"><Icon name="eye" :size="16" /> Session support en cours sur cette organisation ({{ impersonator.name }}).</span>
                    <button class="rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-700" @click="stopImpersonation">Revenir au Desk</button>
                </div>
                <div
                    v-if="flash"
                    class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800"
                >
                    {{ flash }}
                </div>
                <div
                    v-if="flashError"
                    class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
                >
                    {{ flashError }}
                </div>

                <slot />
            </main>
        </div>

        <SearchPalette :open="paletteOpen" @close="paletteOpen = false" />
        <InstallPrompt />
    </div>
</template>
