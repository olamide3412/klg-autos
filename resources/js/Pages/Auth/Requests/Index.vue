<script setup>
import { ref, reactive, computed, onMounted, onUnmounted } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { formatNGN, conditionLabel } from '@/Utils/formatCurrency';

const props = defineProps({
    requests: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    counts: { type: Object, default: () => ({}) },
});

const search = ref(props.filters.search || '');
const selected = ref(null);
const editForm = reactive({ status: 'new', internal_notes: '' });
const saving = ref(false);

const statuses = computed(() => [
    { key: '', label: 'All', count: props.counts.all },
    { key: 'new', label: 'New', count: props.counts.new },
    { key: 'contacted', label: 'Contacted', count: props.counts.contacted },
    { key: 'in_progress', label: 'In Progress', count: props.counts.in_progress },
    { key: 'closed_won', label: 'Closed Won', count: props.counts.closed_won },
    { key: 'closed_lost', label: 'Closed Lost', count: props.counts.closed_lost },
]);

const filterBy = (status) => {
    router.get('/admin/requests', { status: status || undefined, search: search.value || undefined }, { preserveState: true });
};

const openDetail = (req) => {
    selected.value = req;
    editForm.status = req.status;
    editForm.internal_notes = req.internal_notes || '';
};

const saveUpdate = () => {
    if (!selected.value) return;
    saving.value = true;
    router.patch(`/admin/requests/${selected.value.id}`, editForm, {
        preserveScroll: true,
        onFinish: () => { saving.value = false; },
        onSuccess: () => { selected.value = null; },
    });
};

const destroy = (req) => {
    if (!confirm(`Delete request ${req.reference}?`)) return;
    router.delete(`/admin/requests/${req.id}`, {
        preserveScroll: true,
        onSuccess: () => { if (selected.value?.id === req.id) selected.value = null; },
    });
};

const onKeydown = (e) => {
    if (e.key === 'Escape' && selected.value) {
        selected.value = null;
    }
};

onMounted(() => window.addEventListener('keydown', onKeydown));
onUnmounted(() => window.removeEventListener('keydown', onKeydown));

const badgeClass = (st) => ({
    new: 'bg-gold-100 text-gold-800',
    contacted: 'bg-blue-100 text-blue-800',
    in_progress: 'bg-indigo-100 text-indigo-800',
    closed_won: 'bg-emerald-100 text-emerald-800',
    closed_lost: 'bg-slate-200 text-slate-700',
}[st] || 'bg-slate-100 text-slate-700');
</script>

<template>
    <Head title="Car Requests Inbox" />
    <AuthenticatedLayout>
        <template #header>
            <h1 class="font-display text-lg font-bold text-navy-900">Car Requests Inbox</h1>
        </template>

        <div class="space-y-5">
            <!-- Status tabs -->
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="flex overflow-x-auto flex-nowrap sm:flex-wrap gap-1.5 scrollbar-hide pb-1">
                    <button
                        v-for="s in statuses"
                        :key="s.key"
                        type="button"
                        @click="filterBy(s.key)"
                        :class="[
                            'shrink-0 whitespace-nowrap rounded-lg px-3 py-1.5 text-xs font-bold border transition-colors',
                            (filters.status || '') === s.key
                                ? 'bg-navy-900 text-gold-400 border-navy-900'
                                : 'bg-white text-navy-900 border-slate-200 hover:bg-navy-50',
                        ]"
                    >
                        {{ s.label }} <span class="ml-1 opacity-75">({{ s.count ?? 0 }})</span>
                    </button>
                </div>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 w-full lg:w-auto">
                    <form @submit.prevent="filterBy(filters.status || '')" class="flex gap-2 flex-1 sm:flex-none">
                        <input v-model="search" type="search" placeholder="Search ref, name, car..." class="flex-1 sm:flex-none sm:!w-52 !py-1.5 text-xs" />
                        <button type="submit" class="btn-secondary text-xs py-1.5 px-3 shrink-0">Search</button>
                    </form>
                    <a :href="`/admin/requests/export${filters.status ? '?status=' + filters.status : ''}`" class="btn-gold text-xs py-2 sm:py-1.5 px-3 justify-center shrink-0">
                        <font-awesome-icon :icon="['fas', 'download']" />
                        <span>Export CSV</span>
                    </a>
                </div>
            </div>

            <!-- Custom Mobile Card View -->
            <div class="md:hidden space-y-3">
                <div
                    v-for="req in requests.data"
                    :key="`m-${req.id}`"
                    class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3 shadow-2xs"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-bold text-navy-900 text-xs">{{ req.reference }}</p>
                            <p class="text-[11px] text-slate-500">{{ new Date(req.created_at).toLocaleDateString() }}</p>
                        </div>
                        <span :class="['shrink-0 inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold capitalize', badgeClass(req.status)]">
                            {{ req.status.replace('_', ' ') }}
                        </span>
                    </div>

                    <div class="space-y-1">
                        <p class="font-display font-bold text-navy-900 text-base leading-tight">{{ req.name }}</p>
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-600">
                            <a :href="`tel:${req.phone}`" class="font-semibold text-navy-600 hover:underline inline-flex items-center gap-1">
                                <font-awesome-icon :icon="['fas', 'phone']" class="text-[10px]" />
                                <span>{{ req.phone }}</span>
                            </a>
                            <span v-if="req.email" class="truncate">{{ req.email }}</span>
                        </div>
                    </div>

                    <div class="bg-surface rounded-xl p-3 space-y-1 text-xs">
                        <p class="font-bold text-navy-900 text-sm">{{ req.make }} {{ req.model }}</p>
                        <p class="text-slate-600">
                            {{ conditionLabel(req.condition) }}
                            <span v-if="req.year_from || req.year_to">&bull; {{ req.year_from || 'Any' }}–{{ req.year_to || 'Any' }}</span>
                        </p>
                        <p class="text-slate-700 font-semibold pt-0.5">
                            <template v-if="req.budget_min || req.budget_max">
                                Budget: {{ req.budget_min ? formatNGN(req.budget_min) : 'Any' }} – {{ req.budget_max ? formatNGN(req.budget_max) : 'Any' }}
                            </template>
                            <span v-else class="text-slate-400 font-normal">Budget: Not specified</span>
                        </p>
                    </div>

                    <div class="grid grid-cols-2 gap-2 pt-1 border-t border-slate-100">
                        <button type="button" @click="openDetail(req)" class="btn-navy text-xs py-2 justify-center">
                            Manage
                        </button>
                        <button type="button" @click="destroy(req)" class="inline-flex items-center justify-center rounded-xl bg-red-50 hover:bg-red-100 text-red-600 font-semibold text-xs py-2 transition-colors">
                            Delete
                        </button>
                    </div>
                </div>
                <p v-if="!requests.data?.length" class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-sm text-slate-500">
                    No car requests found.
                </p>
            </div>

            <!-- Desktop Table View -->
            <div class="hidden md:block bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-bold uppercase text-slate-600">
                            <tr>
                                <th class="px-4 py-3">Ref / Date</th>
                                <th class="px-4 py-3">Customer</th>
                                <th class="px-4 py-3">Vehicle</th>
                                <th class="px-4 py-3">Budget (NGN)</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="req in requests.data" :key="req.id" class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <p class="font-bold text-navy-900 text-xs">{{ req.reference }}</p>
                                    <p class="text-[11px] text-slate-500">{{ new Date(req.created_at).toLocaleDateString() }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-navy-900">{{ req.name }}</p>
                                    <p class="text-xs text-slate-500">{{ req.phone }} <span v-if="req.email">&bull; {{ req.email }}</span></p>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-navy-900">{{ req.make }} {{ req.model }}</p>
                                    <p class="text-xs text-slate-500">
                                        {{ conditionLabel(req.condition) }}
                                        <span v-if="req.year_from || req.year_to">&bull; {{ req.year_from || 'Any' }}–{{ req.year_to || 'Any' }}</span>
                                    </p>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-700 whitespace-nowrap">
                                    <template v-if="req.budget_min || req.budget_max">
                                        {{ req.budget_min ? formatNGN(req.budget_min) : 'Any' }} – {{ req.budget_max ? formatNGN(req.budget_max) : 'Any' }}
                                    </template>
                                    <span v-else class="text-slate-400">Not specified</span>
                                </td>
                                <td class="px-4 py-3">
                                    <span :class="['inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold capitalize', badgeClass(req.status)]">
                                        {{ req.status.replace('_', ' ') }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                    <button type="button" @click="openDetail(req)" class="text-xs font-bold text-navy-500 hover:underline">Manage</button>
                                    <button type="button" @click="destroy(req)" class="text-xs font-semibold text-red-600 hover:underline">Delete</button>
                                </td>
                            </tr>
                            <tr v-if="!requests.data?.length">
                                <td colspan="6" class="px-4 py-10 text-center text-slate-500">No car requests found.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination -->
            <nav v-if="requests.links?.length > 3" class="flex flex-wrap gap-1.5 justify-center">
                <template v-for="(link, i) in requests.links" :key="i">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        preserve-scroll
                        v-html="link.label"
                        :class="['px-3 py-1.5 rounded-lg text-xs font-semibold border', link.active ? 'bg-navy-900 text-gold-400 border-navy-900' : 'bg-white text-navy-900 border-slate-200']"
                    />
                    <span v-else v-html="link.label" class="px-3 py-1.5 rounded-lg text-xs text-slate-400" />
                </template>
            </nav>

            <!-- Detail Modal (Bottom-sheet on mobile) -->
            <div
                v-if="selected"
                class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-navy-950/60 backdrop-blur-xs p-0 sm:p-4"
                role="dialog"
                aria-modal="true"
                @click.self="selected = null"
            >
                <div class="bg-white rounded-t-2xl sm:rounded-2xl max-w-xl w-full max-h-[90dvh] overflow-y-auto p-5 sm:p-6 pb-[calc(1.25rem+env(safe-area-inset-bottom))] sm:pb-6 space-y-4 shadow-2xl">
                    <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-3">
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-gold-700">{{ selected.reference }}</p>
                            <h2 class="font-display text-xl font-extrabold text-navy-900 truncate">{{ selected.name }}</h2>
                            <p class="text-xs text-slate-500 break-words">{{ selected.phone }} &bull; {{ selected.email || 'No email' }}</p>
                        </div>
                        <button type="button" @click="selected = null" class="p-1.5 rounded-lg text-slate-400 hover:text-navy-900 hover:bg-slate-100 shrink-0" aria-label="Close">
                            <font-awesome-icon :icon="['fas', 'xmark']" />
                        </button>
                    </div>

                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm bg-surface rounded-xl p-4">
                        <div><dt class="text-xs text-slate-500">Vehicle</dt><dd class="font-bold text-navy-900">{{ selected.make }} {{ selected.model }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Condition</dt><dd class="font-bold text-navy-900">{{ conditionLabel(selected.condition) }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Years</dt><dd class="font-semibold">{{ selected.year_from || 'Any' }} – {{ selected.year_to || 'Any' }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Timeline</dt><dd class="font-semibold capitalize">{{ (selected.timeline || '').replace('_', ' ') }}</dd></div>
                        <div v-if="selected.color"><dt class="text-xs text-slate-500">Color</dt><dd class="font-semibold">{{ selected.color }}</dd></div>
                        <div v-if="selected.transmission || selected.fuel_type"><dt class="text-xs text-slate-500">Trans / Fuel</dt><dd class="font-semibold">{{ selected.transmission || 'Any' }} / {{ selected.fuel_type || 'Any' }}</dd></div>
                        <div v-if="selected.car" class="sm:col-span-2">
                            <dt class="text-xs text-slate-500">Linked Car</dt>
                            <dd><a :href="`/cars/${selected.car.slug}`" target="_blank" class="text-link text-xs">{{ selected.car.title }}</a></dd>
                        </div>
                        <div v-if="selected.notes" class="sm:col-span-2">
                            <dt class="text-xs text-slate-500">Customer Notes</dt>
                            <dd class="text-slate-700 whitespace-pre-line">{{ selected.notes }}</dd>
                        </div>
                    </dl>

                    <div class="space-y-3">
                        <div>
                            <label class="mb-1">Status</label>
                            <select v-model="editForm.status">
                                <option value="new">New</option>
                                <option value="contacted">Contacted</option>
                                <option value="in_progress">In Progress</option>
                                <option value="closed_won">Closed (Won)</option>
                                <option value="closed_lost">Closed (Lost)</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1">Internal Notes</label>
                            <textarea v-model="editForm.internal_notes" rows="3" placeholder="Follow-up notes for the sales team..." />
                        </div>
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 pt-2">
                        <button type="button" @click="selected = null" class="btn-secondary text-sm w-full sm:w-auto">Cancel</button>
                        <button type="button" @click="saveUpdate" :disabled="saving" class="btn-gold text-sm w-full sm:w-auto">
                            {{ saving ? 'Saving...' : 'Update Request' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
