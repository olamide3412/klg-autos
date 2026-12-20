<script setup>
import { ref, computed, onUnmounted } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { formatNGN } from '@/Utils/formatCurrency';

const props = defineProps({
    pages:       { type: Array, default: () => [] },
    daily_trend: { type: Array, default: () => [] },
    top_cars:    { type: Array, default: () => [] },
    summary:     { type: Object, default: () => ({}) },
    filters:     { type: Object, default: () => ({}) },
});

const searchFilter      = ref(props.filters?.search || '');
const selectedPortal    = ref(props.filters?.portal ?? 'public');
const selectedDevice    = ref(props.filters?.device_type || '');
const startDate         = ref(props.filters?.start_date || '');
const endDate           = ref(props.filters?.end_date || '');
const activePreset      = ref(props.filters?.preset || '7d');
const showMobileFilters = ref(false);

const fmtLocalDate = (d) => {
    const year = d.getFullYear();
    const month = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
};

const activeFilterCount = computed(() => {
    let count = 0;
    if (selectedPortal.value !== 'public') count++;
    if (selectedDevice.value) count++;
    if (activePreset.value === 'custom') count++;
    return count;
});

const maxDailyVisits = computed(() => {
    if (!props.daily_trend.length) return 1;
    return Math.max(...props.daily_trend.map((d) => d.visits), 1);
});

let searchTimer = null;
const onSearchInput = () => {
    if (searchTimer) clearTimeout(searchTimer);
    searchTimer = setTimeout(() => applyFilters(), 500);
};

onUnmounted(() => {
    if (searchTimer) clearTimeout(searchTimer);
});

const clearSearch = () => {
    searchFilter.value = '';
    if (searchTimer) clearTimeout(searchTimer);
    applyFilters();
};

const setPreset = (preset) => {
    activePreset.value = preset;
    const today = new Date();

    if (preset === 'today') {
        startDate.value = fmtLocalDate(today);
        endDate.value   = fmtLocalDate(today);
    } else if (preset === '7d') {
        const d = new Date();
        d.setDate(d.getDate() - 6);
        startDate.value = fmtLocalDate(d);
        endDate.value   = fmtLocalDate(today);
    } else if (preset === '30d') {
        const d = new Date();
        d.setDate(d.getDate() - 29);
        startDate.value = fmtLocalDate(d);
        endDate.value   = fmtLocalDate(today);
    } else if (preset === 'month') {
        const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
        startDate.value = fmtLocalDate(firstDay);
        endDate.value   = fmtLocalDate(today);
    } else if (preset === 'all') {
        startDate.value = '';
        endDate.value   = '';
    }

    applyFilters();
};

function applyFilters() {
    router.get('/admin/analytics', {
        search:      searchFilter.value || undefined,
        portal:      selectedPortal.value,
        device_type: selectedDevice.value || undefined,
        start_date:  startDate.value || undefined,
        end_date:    endDate.value || undefined,
        preset:      activePreset.value || undefined,
    }, { preserveState: true, preserveScroll: true });
}

function resetFilters() {
    if (searchTimer) clearTimeout(searchTimer);
    const today = new Date();
    const d = new Date();
    d.setDate(d.getDate() - 6);

    searchFilter.value   = '';
    selectedPortal.value = 'public';
    selectedDevice.value = '';
    startDate.value      = fmtLocalDate(d);
    endDate.value        = fmtLocalDate(today);
    activePreset.value   = '7d';
    applyFilters();
}

const portalBadgeClass = (portal) =>
    portal === 'admin'
        ? 'bg-navy-100 text-navy-800 border-navy-200'
        : 'bg-emerald-100 text-emerald-800 border-emerald-200';
</script>

<template>
    <Head title="Page View Analytics" />
    <AuthenticatedLayout>
        <template #header>
            <h1 class="font-display text-lg font-bold text-navy-900">Page View Analytics</h1>
        </template>

        <div class="max-w-7xl mx-auto space-y-5">
            <!-- Top header -->
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-sm text-slate-600">
                        Most accessed pages and vehicles across desktop, mobile, and tablet — tracked after response flush with 5-minute deduplication.
                    </p>
                </div>
                <button type="button" @click="resetFilters" class="btn-secondary text-xs py-2 px-4 shrink-0">
                    Reset Filters
                </button>
            </div>

            <!-- Summary KPI Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Total Page Views</span>
                    <div class="text-2xl font-display font-black text-navy-900 mt-1">
                        {{ (summary.total_visits || 0).toLocaleString() }}
                    </div>
                    <span class="text-[11px] text-slate-500 mt-0.5 block">
                        {{ (summary.desktop_visits || 0).toLocaleString() }} desktop &middot; {{ ((summary.mobile_visits || 0) + (summary.tablet_visits || 0)).toLocaleString() }} mobile/tablet
                    </span>
                </div>

                <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs min-w-0">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Most Accessed Page</span>
                    <div class="text-sm sm:text-base font-display font-black text-navy-500 mt-1 truncate" :title="summary.top_page?.label || '—'">
                        {{ summary.top_page?.label || 'No data yet' }}
                    </div>
                    <span class="text-[11px] text-slate-500 mt-0.5 block truncate">
                        {{ summary.top_page ? `${summary.top_page.total_visits.toLocaleString()} views (${summary.top_page.share_percent}%)` : 'Visits appear as users browse' }}
                    </span>
                </div>

                <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Mobile / Tablet Share</span>
                    <div class="text-2xl font-display font-black text-emerald-600 mt-1">
                        {{ summary.mobile_share || 0 }}%
                    </div>
                    <span class="text-[11px] text-slate-500 mt-0.5 block">
                        {{ (summary.mobile_visits || 0).toLocaleString() }} phone &middot; {{ (summary.tablet_visits || 0).toLocaleString() }} tablet
                    </span>
                </div>

                <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Active Pages Tracked</span>
                    <div class="text-2xl font-display font-black text-navy-900 mt-1">
                        {{ (summary.unique_pages || 0).toLocaleString() }}
                    </div>
                    <span class="text-[11px] text-slate-500 mt-0.5 block">
                        Distinct routes in range
                    </span>
                </div>
            </div>

            <!-- Filter Bar -->
            <div class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-5 shadow-2xs space-y-4">
                <!-- Date Presets -->
                <div class="flex items-center gap-1.5 sm:gap-2 border-b border-slate-100 pb-3 overflow-x-auto sm:flex-wrap">
                    <span class="text-xs font-bold text-slate-500 mr-1 shrink-0 hidden sm:inline">Date Range:</span>
                    <button
                        v-for="opt in [
                            { key: 'today', label: 'Today' },
                            { key: '7d', label: 'Last 7 Days' },
                            { key: '30d', label: 'Last 30 Days' },
                            { key: 'month', label: 'This Month' },
                            { key: 'all', label: 'All Time' },
                        ]"
                        :key="opt.key"
                        type="button"
                        @click="setPreset(opt.key)"
                        :class="activePreset === opt.key
                            ? 'bg-navy-900 text-gold-400 shadow-xs'
                            : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer shrink-0 whitespace-nowrap"
                    >
                        {{ opt.label }}
                    </button>
                </div>

                <!-- Mobile Search + Filters Toggle -->
                <div class="flex items-center gap-2 md:hidden">
                    <div class="relative flex-1 min-w-0">
                        <input
                            type="text"
                            v-model="searchFilter"
                            @input="onSearchInput"
                            @keyup.enter="applyFilters"
                            placeholder="Search page name or path..."
                            class="!py-2 !pr-7 text-xs"
                        />
                        <button v-if="searchFilter" type="button" @click="clearSearch" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 font-bold">
                            &times;
                        </button>
                    </div>
                    <button
                        type="button"
                        @click="showMobileFilters = !showMobileFilters"
                        class="btn-secondary text-xs py-2 px-3 shrink-0"
                    >
                        <font-awesome-icon :icon="['fas', 'filter']" />
                        <span>Filters</span>
                        <span v-if="activeFilterCount > 0" class="rounded-full bg-navy-900 text-gold-400 px-1.5 py-0.5 text-[10px]">{{ activeFilterCount }}</span>
                    </button>
                </div>

                <!-- Filter Fields -->
                <div :class="[showMobileFilters ? 'grid' : 'hidden md:grid', 'grid-cols-2 md:grid-cols-5 gap-3']">
                    <div class="hidden md:block">
                        <label class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Search Page</label>
                        <div class="relative">
                            <input
                                type="text"
                                v-model="searchFilter"
                                @input="onSearchInput"
                                @keyup.enter="applyFilters"
                                placeholder="e.g. Inventory, Request..."
                                class="!py-2 !pr-7 text-xs"
                            />
                            <button v-if="searchFilter" type="button" @click="clearSearch" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 font-bold">
                                &times;
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Portal</label>
                        <select v-model="selectedPortal" @change="applyFilters" class="!py-2 text-xs">
                            <option value="public">Public Showroom</option>
                            <option value="admin">Admin Portal</option>
                            <option value="all">All Portals</option>
                        </select>
                    </div>

                    <div>
                        <label class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Device</label>
                        <select v-model="selectedDevice" @change="applyFilters" class="!py-2 text-xs">
                            <option value="">All Devices</option>
                            <option value="desktop">Desktop</option>
                            <option value="mobile">Mobile</option>
                            <option value="tablet">Tablet</option>
                        </select>
                    </div>

                    <div>
                        <label class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Start Date</label>
                        <input type="date" v-model="startDate" @change="activePreset = 'custom'; applyFilters()" class="!py-2 text-xs" />
                    </div>

                    <div>
                        <label class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">End Date</label>
                        <input type="date" v-model="endDate" @change="activePreset = 'custom'; applyFilters()" class="!py-2 text-xs" />
                    </div>
                </div>
            </div>

            <!-- Daily Trend Bar Chart (shown when data exists) -->
            <div v-if="daily_trend.length" class="bg-white border border-slate-200 rounded-2xl p-5 shadow-2xs">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-display font-bold text-sm text-navy-900">Daily Page Views Trend</h2>
                    <span class="text-xs text-slate-500">{{ daily_trend.length }} {{ daily_trend.length === 1 ? 'day' : 'days' }} with activity</span>
                </div>
                <div class="flex items-end gap-2 h-32 overflow-x-auto pb-1">
                    <div
                        v-for="day in daily_trend"
                        :key="day.date"
                        class="flex-1 min-w-[36px] flex flex-col items-center gap-1.5 group"
                    >
                        <span class="text-[10px] font-bold text-navy-900">{{ day.visits }}</span>
                        <div class="w-full max-w-[36px] bg-navy-50 rounded-t-lg h-20 flex items-end overflow-hidden">
                            <div
                                class="w-full bg-navy-500 group-hover:bg-gold-500 rounded-t-lg transition-all"
                                :style="{ height: Math.max(Math.round((day.visits / maxDailyVisits) * 100), 8) + '%' }"
                            />
                        </div>
                        <span class="text-[10px] text-slate-500 whitespace-nowrap">{{ day.date.slice(5) }}</span>
                    </div>
                </div>
            </div>

            <!-- Top Viewed Cars (shown when cars have views) -->
            <div v-if="top_cars.length" class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-2xs">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="font-display font-bold text-navy-900">Most Viewed Vehicles</h2>
                    <span class="text-xs text-slate-500">Top {{ top_cars.length }} cars in selected range</span>
                </div>
                <div class="divide-y divide-slate-100">
                    <div
                        v-for="(car, idx) in top_cars"
                        :key="car.id"
                        class="px-5 py-3 flex items-center justify-between gap-4 hover:bg-slate-50/70"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="text-xs font-bold text-slate-400 w-5 shrink-0">#{{ idx + 1 }}</span>
                            <img v-if="car.image" :src="car.image" :alt="car.title" class="h-10 w-16 rounded-lg object-cover shrink-0" />
                            <div v-else class="h-10 w-16 rounded-lg bg-navy-50 flex items-center justify-center text-navy-300 shrink-0">
                                <font-awesome-icon :icon="['fas', 'car']" />
                            </div>
                            <div class="min-w-0">
                                <Link :href="`/admin/cars/${car.id}/edit`" class="font-bold text-sm text-navy-900 hover:text-navy-500 truncate block">
                                    {{ car.title }}
                                </Link>
                                <p class="text-xs text-slate-500">{{ formatNGN(car.price) }} &bull; {{ car.desktop_visits }} desktop &middot; {{ car.mobile_visits }} mobile</p>
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <p class="font-display font-black text-navy-900">{{ car.total_visits.toLocaleString() }}</p>
                            <p class="text-[10px] text-slate-500 uppercase font-semibold">views</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Ranked Pages List (Mobile Cards + Desktop Table) -->
            <div class="bg-white border border-slate-200 rounded-2xl shadow-2xs overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100">
                    <h2 class="font-display font-bold text-navy-900">Ranked Pages</h2>
                </div>

                <!-- Mobile Card View -->
                <div class="lg:hidden divide-y divide-slate-100">
                    <div v-if="!pages.length" class="py-12 px-4 text-center text-slate-400 text-xs">
                        No page visits recorded for the selected filters yet.
                    </div>
                    <div v-for="(item, idx) in pages" :key="`m-${item.portal}-${item.route_name}`" class="p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-mono text-[10px] font-bold">#{{ idx + 1 }}</span>
                                <span :class="['px-2 py-0.5 rounded-full text-[10px] font-bold uppercase border', portalBadgeClass(item.portal)]">
                                    {{ item.portal }}
                                </span>
                            </div>
                            <span class="text-sm font-black text-navy-900">
                                {{ item.total_visits.toLocaleString() }}
                                <span class="text-[10px] font-semibold text-slate-400">({{ item.share_percent }}%)</span>
                            </span>
                        </div>
                        <div>
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="text-xs font-bold text-navy-900">{{ item.label }}</span>
                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 text-[9px] font-bold uppercase">{{ item.category }}</span>
                            </div>
                            <div class="text-[11px] font-mono text-slate-400 truncate mt-0.5">{{ item.path }}</div>
                        </div>
                        <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full bg-navy-500 rounded-full" :style="{ width: Math.max(item.share_percent, 2) + '%' }" />
                        </div>
                        <div class="grid grid-cols-3 gap-2 bg-slate-50 border border-slate-100 rounded-xl p-2 text-center text-[11px]">
                            <div>
                                <span class="block text-[9px] font-bold uppercase text-slate-400">Desktop</span>
                                <span class="font-bold text-slate-700">{{ item.desktop_visits.toLocaleString() }}</span>
                            </div>
                            <div>
                                <span class="block text-[9px] font-bold uppercase text-slate-400">Mobile</span>
                                <span class="font-bold text-emerald-600">{{ item.mobile_visits.toLocaleString() }}</span>
                            </div>
                            <div>
                                <span class="block text-[9px] font-bold uppercase text-slate-400">Tablet</span>
                                <span class="font-bold text-sky-600">{{ item.tablet_visits.toLocaleString() }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Desktop Table View -->
                <div class="hidden lg:block overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase text-slate-500 tracking-wider">
                                <th class="py-3 px-4 w-12">#</th>
                                <th class="py-3 px-4">Page</th>
                                <th class="py-3 px-4">Portal</th>
                                <th class="py-3 px-4 text-right">Visits</th>
                                <th class="py-3 px-4 w-44">Traffic Share</th>
                                <th class="py-3 px-4 text-right">Desktop</th>
                                <th class="py-3 px-4 text-right">Mobile</th>
                                <th class="py-3 px-4 text-right">Tablet</th>
                                <th class="py-3 px-4 text-right">Last Visited</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            <tr v-if="!pages.length">
                                <td colspan="9" class="py-12 text-center text-slate-400">
                                    No page visits recorded for the selected filters yet.
                                </td>
                            </tr>
                            <tr v-for="(item, idx) in pages" :key="`${item.portal}-${item.route_name}`" class="hover:bg-slate-50/70">
                                <td class="py-3 px-4 font-mono font-bold text-slate-400">{{ idx + 1 }}</td>
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-navy-900">{{ item.label }}</span>
                                        <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 text-[9px] font-bold uppercase">{{ item.category }}</span>
                                    </div>
                                    <div class="text-[11px] font-mono text-slate-400 mt-0.5">{{ item.path }}</div>
                                </td>
                                <td class="py-3 px-4">
                                    <span :class="['px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase border', portalBadgeClass(item.portal)]">
                                        {{ item.portal }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-black text-navy-900">{{ item.total_visits.toLocaleString() }}</td>
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-2">
                                        <div class="flex-1 h-2 bg-slate-100 rounded-full overflow-hidden">
                                            <div class="h-full bg-navy-500 rounded-full" :style="{ width: Math.max(item.share_percent, 2) + '%' }" />
                                        </div>
                                        <span class="font-mono text-[11px] font-bold text-slate-600 w-10 text-right">{{ item.share_percent }}%</span>
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-right font-mono text-slate-700">{{ item.desktop_visits.toLocaleString() }}</td>
                                <td class="py-3 px-4 text-right font-mono font-semibold text-emerald-600">{{ item.mobile_visits.toLocaleString() }}</td>
                                <td class="py-3 px-4 text-right font-mono text-sky-600">{{ item.tablet_visits.toLocaleString() }}</td>
                                <td class="py-3 px-4 text-right font-mono text-[11px] text-slate-500 whitespace-nowrap">{{ item.last_visited }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
