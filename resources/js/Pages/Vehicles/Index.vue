<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import PlateInput from '@/Components/PlateInput.vue';
import Icon from '@/Components/Icon.vue';

const props = defineProps({
    vehicles: { type: Array, default: () => [] },
    users: { type: Array, default: () => [] },
    sites: { type: Array, default: () => [] },
    statuses: { type: Array, default: () => [] },
    vehicleTypes: { type: Array, default: () => [] },
    vehicleModels: { type: Array, default: () => [] },
});

// Intégrations externes actives (config/integrations.php) : champs liés masqués sinon.
const integrations = computed(() => usePage().props.integrations || {});
const siteWord = computed(() => usePage().props.tenant?.profile?.site_label || 'Site');
// Types proposés : le catalogue + la valeur courante si elle n'y figure plus
// (on ne perd pas un type hérité lors d'une modification).
const typeOptions = computed(() => {
    const list = [...props.vehicleTypes];
    if (form.type && !list.includes(form.type)) list.unshift(form.type);
    return list;
});
// Mode multi-site : aucun site actif sélectionné et plusieurs sites accessibles.
const siteContext = computed(() => usePage().props.siteContext || { options: [], current: null });
const multiSite = computed(() => !siteContext.value.current && siteContext.value.options.length > 1);

const statusStyles = {
    disponible: 'bg-green-100 text-green-800',
    indisponible: 'bg-gray-200 text-gray-700',
    maintenance: 'bg-amber-100 text-amber-800',
    reparation: 'bg-orange-100 text-orange-800',
    reforme: 'bg-red-100 text-red-800',
};

// Formulaire véhicule (création / édition)
const showForm = ref(false);
const editingId = ref(null);
const form = useForm({
    name: '', type: '', vehicle_model_id: '', vehicle_motorization_id: '', callsign: '', registration: '', vin: '', telematics_imei: '', site_id: '',
    status: 'disponible', commissioned_at: '', mileage: '', observations: '',
});

// Motorisations proposées pour le modèle sélectionné.
const availableMotorizations = computed(() => {
    const m = props.vehicleModels.find((vm) => vm.id === form.vehicle_model_id);
    return m?.motorizations ?? [];
});

function openCreate() {
    editingId.value = null;
    form.reset();
    form.clearErrors();
    showForm.value = true;
}
function openEdit(v) {
    editingId.value = v.id;
    form.clearErrors();
    Object.assign(form, {
        name: v.name, type: v.type ?? '', vehicle_model_id: v.vehicle_model_id ?? '', vehicle_motorization_id: v.vehicle_motorization_id ?? '', callsign: v.callsign ?? '', registration: v.registration ?? '', vin: v.vin ?? '', telematics_imei: v.telematics_imei ?? '',
        site_id: v.site_id ?? '', status: v.status, commissioned_at: v.commissioned_at ?? '',
        mileage: v.mileage ?? '', observations: v.observations ?? '',
    });
    showForm.value = true;
}
function submit() {
    const opts = { preserveScroll: true, onSuccess: () => (showForm.value = false) };
    form.transform((d) => ({ ...d, site_id: d.site_id || null, vehicle_model_id: d.vehicle_model_id || null, vehicle_motorization_id: d.vehicle_motorization_id || null }));
    if (editingId.value) {
        form.patch(`/vehicles/${editingId.value}`, opts);
    } else {
        form.post('/vehicles', opts);
    }
}
function remove(v) {
    if (confirm(`Supprimer « ${v.name} » ?`)) {
        router.delete(`/vehicles/${v.id}`, { preserveScroll: true });
    }
}
// Génération rétroactive depuis le modèle : équipements et/ou plan d'entretien.
const genEquipment = ref(true);
const genMaintenance = ref(true);
function applyModel() {
    if (!editingId.value) return;
    if (!genEquipment.value && !genMaintenance.value) return;
    // On enregistre d'abord le modèle/motorisation choisi, puis on génère.
    form.transform((d) => ({ ...d, site_id: d.site_id || null, vehicle_model_id: d.vehicle_model_id || null, vehicle_motorization_id: d.vehicle_motorization_id || null }));
    const id = editingId.value;
    const payload = { equipment: genEquipment.value, maintenance: genMaintenance.value };
    form.patch(`/vehicles/${id}`, {
        preserveScroll: true,
        onSuccess: () => router.post(`/vehicles/${id}/apply-model`, payload, { preserveScroll: true }),
    });
}

// Affectations
const showAssign = ref(false);
const assignForm = useForm({ user_ids: [] });
const assignVehicle = ref(null);
function openAssign(v) {
    assignVehicle.value = v;
    assignForm.user_ids = [...v.assigned_user_ids];
    showAssign.value = true;
}
function saveAssign() {
    assignForm.put(`/vehicles/${assignVehicle.value.id}/assignments`, {
        preserveScroll: true,
        onSuccess: () => (showAssign.value = false),
    });
}
</script>

<template>
    <AppLayout>
        <Head title="Véhicules" />
        <template #title>Véhicules</template>

        <div class="mb-4 flex justify-end">
            <button class="rounded-lg bg-[var(--brand)] px-4 py-2 text-sm font-semibold text-white hover:brightness-110" @click="openCreate">
                + Ajouter un véhicule
            </button>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <article v-for="v in vehicles" :key="v.id" class="flex flex-col rounded-2xl border border-gray-200 bg-white shadow-sm transition hover:shadow-md">
                <!-- En-tête : le nom du véhicule prime, le type devient un badge discret -->
                <div class="flex items-start justify-between gap-3 border-b border-gray-100 p-5">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <Link :href="`/vehicles/${v.id}`" class="truncate text-lg font-bold text-gray-900 hover:text-[var(--brand)] hover:underline">{{ v.callsign || v.name }}</Link>
                            <span v-if="v.type" class="shrink-0 rounded-md bg-[var(--brand)]/10 px-2 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-[var(--brand)]">{{ v.type }}</span>
                        </div>
                        <p class="mt-1 truncate text-xs text-gray-500">
                            <!-- Nom affiché seulement s'il diffère de l'indicatif (sinon doublon). -->
                            <span v-if="v.callsign && v.name && v.name !== v.callsign">{{ v.name }} · </span>
                            <span class="inline-flex items-center gap-1"><Icon name="tag" :size="14" /> {{ v.registration || '—' }}</span>
                        </p>
                    </div>
                    <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-medium" :class="statusStyles[v.status]">{{ v.status_label }}</span>
                </div>

                <div class="flex flex-1 flex-col p-5 pt-4">
                    <div class="flex flex-wrap gap-1.5">
                        <span
                            v-if="v.site"
                            class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium"
                            :class="multiSite ? 'bg-[var(--brand)]/10 text-[var(--brand)] ring-1 ring-[var(--brand)]/30' : 'bg-gray-100 text-gray-600'"
                        ><Icon name="building" :size="14" /> {{ v.site }}</span>
                        <span v-else-if="multiSite" class="rounded-full bg-gray-100 px-2 py-0.5 text-xs italic text-gray-400">Sans {{ siteWord.toLowerCase() }}</span>
                        <span v-if="v.mileage" class="rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-600">{{ Number(v.mileage).toLocaleString('fr-FR') }} km</span>
                    </div>

                    <p class="mt-3 text-xs text-gray-500">
                        <span class="font-medium text-gray-700">{{ v.assigned_names.length }}</span> utilisateur(s) autorisé(s)
                        <span v-if="v.assigned_names.length"> : {{ v.assigned_names.join(', ') }}</span>
                    </p>

                    <div class="mt-4 flex flex-wrap gap-2 pt-2">
                        <Link :href="`/vehicles/${v.id}`" class="rounded-lg bg-gray-900 px-3 py-1.5 text-xs font-medium text-white hover:bg-gray-800">Voir la fiche</Link>
                        <button class="rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50" @click="openEdit(v)">Modifier</button>
                        <button class="rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50" @click="openAssign(v)">Affecter</button>
                        <button class="ml-auto rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50" @click="remove(v)">Supprimer</button>
                    </div>
                </div>
            </article>

            <p v-if="vehicles.length === 0" class="col-span-full rounded-2xl border border-dashed border-gray-300 p-10 text-center text-gray-500">
                Aucun véhicule. Cliquez sur « Ajouter un véhicule ».
            </p>
        </div>

        <!-- Modal formulaire -->
        <div v-if="showForm" class="fixed inset-0 z-40 flex items-center justify-center overflow-y-auto bg-black/40 p-4" @click.self="showForm = false">
            <div class="my-8 w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="text-lg font-semibold text-gray-900">{{ editingId ? 'Modifier le véhicule' : 'Nouveau véhicule' }}</h3>
                <form class="mt-4 grid grid-cols-2 gap-4" @submit.prevent="submit">
                    <div class="col-span-2">
                        <InputLabel value="Nom" /><TextInput v-model="form.name" /><InputError :message="form.errors.name" />
                    </div>
                    <div>
                        <InputLabel value="Type" />
                        <select v-model="form.type" class="block w-full rounded-lg border border-gray-300 px-3 py-2.5 focus:border-[var(--brand)] focus:ring-2 focus:ring-black/10">
                            <option value="">—</option>
                            <option v-for="t in typeOptions" :key="t" :value="t">{{ t }}</option>
                        </select>
                        <p class="mt-1 text-xs text-gray-400">
                            Géré dans <Link href="/vehicle-types" class="text-[var(--brand)] hover:underline">Types de véhicule</Link>.
                        </p>
                    </div>
                    <div v-if="vehicleModels.length" class="col-span-2 rounded-lg border border-gray-200 bg-gray-50 p-3">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <InputLabel value="Modèle" />
                                <select v-model="form.vehicle_model_id" class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2.5 focus:border-[var(--brand)] focus:ring-2 focus:ring-black/10" @change="form.vehicle_motorization_id = ''">
                                    <option value="">Aucun — véhicule vide</option>
                                    <option v-for="m in vehicleModels" :key="m.id" :value="m.id">{{ m.name }} ({{ m.emplacements_count }} empl.)</option>
                                </select>
                            </div>
                            <div>
                                <InputLabel value="Motorisation" />
                                <select v-model="form.vehicle_motorization_id" :disabled="!availableMotorizations.length" class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2.5 focus:border-[var(--brand)] focus:ring-2 focus:ring-black/10 disabled:bg-gray-100 disabled:text-gray-400">
                                    <option value="">{{ availableMotorizations.length ? '—' : 'Aucune' }}</option>
                                    <option v-for="mo in availableMotorizations" :key="mo.id" :value="mo.id">{{ mo.name }}<template v-if="mo.plans_count"> · {{ mo.plans_count }} plan(s)</template></option>
                                </select>
                            </div>
                        </div>
                        <p class="mt-2 text-xs text-gray-500">
                            <template v-if="!editingId">À la création, les emplacements (modèle) et les échéances d'entretien (motorisation) sont générés automatiquement.</template>
                            <template v-else>Affectez un modèle puis cliquez « Appliquer » pour générer emplacements et entretien manquants.</template>
                            Géré dans <Link href="/vehicle-models" class="text-[var(--brand)] hover:underline">Modèles de véhicule</Link>.
                        </p>
                        <div v-if="editingId && form.vehicle_model_id" class="mt-3 rounded-xl border border-gray-200 bg-gray-50 p-3">
                            <p class="text-xs font-semibold text-gray-700">Générer depuis le modèle (rétroactif)</p>
                            <div class="mt-2 flex flex-wrap gap-x-5 gap-y-1.5">
                                <label class="flex items-center gap-2 text-sm text-gray-700">
                                    <input v-model="genEquipment" type="checkbox" class="h-4 w-4 rounded border-gray-300" /> Équipements (emplacements)
                                </label>
                                <label class="flex items-center gap-2 text-sm text-gray-700">
                                    <input v-model="genMaintenance" type="checkbox" class="h-4 w-4 rounded border-gray-300" /> Plan d'entretien
                                </label>
                            </div>
                            <button type="button" :disabled="(!genEquipment && !genMaintenance) || form.processing" class="mt-2 inline-flex items-center gap-1.5 rounded-lg bg-[var(--brand)] px-3 py-1.5 text-xs font-semibold text-white hover:brightness-110 disabled:opacity-60" @click="applyModel">
                                <Icon name="settings" :size="14" /> Générer
                            </button>
                            <p class="mt-1.5 text-[11px] text-gray-400">Les emplacements ne sont générés que si le véhicule n'en a aucun. Les échéances d'entretien sont ajoutées sans doublon.</p>
                        </div>
                    </div>
                    <div><InputLabel value="Indicatif" /><TextInput v-model="form.callsign" /></div>
                    <div>
                        <InputLabel value="Immatriculation" />
                        <PlateInput v-model="form.registration" />
                        <InputError :message="form.errors.registration" />
                    </div>
                    <div>
                        <InputLabel value="Numéro de série (VIN)" />
                        <TextInput v-model="form.vin" maxlength="17" class="font-mono uppercase" placeholder="VF1MA000000000000" />
                        <p class="mt-1 text-xs text-gray-400">Optionnel — 17 caractères<span v-if="integrations.itineris">, sert au rapprochement avec Itineris</span>.</p>
                        <InputError :message="form.errors.vin" />
                    </div>
                    <div v-if="integrations.telematics">
                        <InputLabel value="IMEI boîtier télématique" />
                        <TextInput v-model="form.telematics_imei" placeholder="862272081619456" />
                        <p class="mt-1 text-xs text-gray-400">Optionnel — pour le suivi géoloc / OBD (FMC003).</p>
                        <InputError :message="form.errors.telematics_imei" />
                    </div>
                    <div v-if="sites.length">
                        <InputLabel :value="siteWord" />
                        <select v-model="form.site_id" class="block w-full rounded-lg border border-gray-300 px-3 py-2.5 focus:border-[var(--brand)] focus:ring-2 focus:ring-black/10">
                            <option value="">—</option>
                            <option v-for="s in sites" :key="s.id" :value="s.id">{{ s.name }}</option>
                        </select>
                    </div>
                    <div>
                        <InputLabel value="Statut" />
                        <select v-model="form.status" class="block w-full rounded-lg border border-gray-300 px-3 py-2.5 focus:border-[var(--brand)] focus:ring-2 focus:ring-black/10">
                            <option v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</option>
                        </select>
                    </div>
                    <div><InputLabel value="Mise en service" /><TextInput v-model="form.commissioned_at" type="date" /></div>
                    <div><InputLabel value="Kilométrage" /><TextInput v-model="form.mileage" type="number" /></div>
                    <div class="col-span-2">
                        <InputLabel value="Observations" />
                        <textarea v-model="form.observations" rows="2" class="block w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-[var(--brand)] focus:ring-2 focus:ring-black/10"></textarea>
                    </div>
                    <div class="col-span-2 flex justify-end gap-2 pt-2">
                        <button type="button" class="rounded-lg border border-gray-300 px-4 py-2 text-sm" @click="showForm = false">Annuler</button>
                        <button type="submit" :disabled="form.processing" class="rounded-lg bg-[var(--brand)] px-4 py-2 text-sm font-semibold text-white hover:brightness-110 disabled:opacity-60">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal affectations -->
        <div v-if="showAssign" class="fixed inset-0 z-40 flex items-center justify-center overflow-y-auto bg-black/40 p-4" @click.self="showAssign = false">
            <div class="my-8 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="text-lg font-semibold text-gray-900">Affecter — {{ assignVehicle?.name }}</h3>
                <p class="mt-1 text-sm text-gray-500">Utilisateurs autorisés sur ce véhicule.</p>
                <div class="mt-4 max-h-72 space-y-2 overflow-y-auto">
                    <label v-for="u in users" :key="u.id" class="flex items-center gap-2 rounded-lg border border-gray-200 px-3 py-2 text-sm">
                        <input v-model="assignForm.user_ids" type="checkbox" :value="u.id" class="rounded border-gray-300" />
                        <span>{{ u.name }}<span v-if="u.grade" class="text-gray-400"> · {{ u.grade }}</span></span>
                    </label>
                    <p v-if="users.length === 0" class="text-sm text-gray-500">Aucun utilisateur actif.</p>
                </div>
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" class="rounded-lg border border-gray-300 px-4 py-2 text-sm" @click="showAssign = false">Annuler</button>
                    <button type="button" :disabled="assignForm.processing" class="rounded-lg bg-[var(--brand)] px-4 py-2 text-sm font-semibold text-white hover:brightness-110 disabled:opacity-60" @click="saveAssign">Enregistrer</button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
