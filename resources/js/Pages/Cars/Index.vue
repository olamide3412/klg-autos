<script setup>
import { ref, reactive, computed, watch, onMounted, onUnmounted } from 'vue';
import { router, Link, usePage } from '@inertiajs/vue3';
import Layout from '@/Layouts/Layout.vue';
import SeoHead from '@/Components/SeoHead.vue';
import PageHeroBanner from '@/Components/Common/PageHeroBanner.vue';
import CarCard from '@/Components/Cars/CarCard.vue';

defineOptions({ layout: Layout });

const props = defineProps({
    cars: { type: Object, required: true },
    makes: { type: Array, default: () => [] },
    models: { type: Array, default: () => [] },
    filterOptions: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({}) },
    seo: { type: Object, default: () => ({}) },
});

const page = usePage();
const isLight = computed(() => page.props.site?.public_theme === 'light');
const showMobileFilters = ref(false);

const form = reactive({
    search: props.filters.search || '',
    make: props.filters.make || '',
    model: props.filters.model || '',
    condition: props.filters.condition || '',
    body_type: props.filters.body_type || '',
    fuel_type: props.filters.fuel_type || '',
    transmission: props.filters.transmission || '',
    year_from: props.filters.year_from || '',
    year_to: props.filters.year_to || '',
    price_min: props.filters.price_min || '',
    price_max: props.filters.price_max || '',
    sort: props.filters.sort || 'newest',
    has_3d: Boolean(props.filters.has_3d),
});

const filteredModels = computed(() => {
    if (!form.make) return props.models;
    const makeObj = props.makes.find((m) => String(m.id) === String(form.make) || m.slug === form.make);
    if (!makeObj) return props.models;
    return props.models.filter((m) => m.make_id === makeObj.id);
});

watch(() => form.make, () => {
    const valid = filteredModels.value.some((m) => String(m.id) === String(form.model) || m.slug === form.model);
    if (!valid) form.model = '';
});

const applyFilters = () => {
    const params = {};
    Object.entries(form).forEach(([k, v]) => {
        if (k === 'has_3d') {
            if (v) params[k] = 1;
        } else if (v !== '' && v !== null && v !== undefined) {
            params[k] = v;
        }
    });
    showMobileFilters.value = false;
    router.get('/cars', params, { preserveState: true, preserveScroll: true });
};

const resetFilters = () => {
    Object.keys(form).forEach((k) => {
        form[k] = k === 'sort' ? 'newest' : (k === 'has_3d' ? false : '');
    });
    showMobileFilters.value = false;
    router.get('/cars', {}, { preserveState: true });
};

const activeFilterCount = computed(() =>
    Object.entries(form).filter(([k, v]) => k !== 'sort' && v !== '' && v !== false && v !== null && v !== undefined).length
);

const hasActiveFilters = computed(() => activeFilterCount.value > 0);

const onFilterKeydown = (e) => {
    if (e.key === 'Escape' && showMobileFilters.value) {
        showMobileFilters.value = false;
    }
};

onMounted(() => window.addEventListener('keydown', onFilterKeydown));
onUnmounted(() => window.removeEventListener('keydown', onFilterKeydown));

const bodyTypes = computed(() => props.filterOptions.body_types?.length ? props.filterOptions.body_types : ['Sedan', 'SUV', 'Hatchback', 'Coupe', 'Pickup', 'Van', 'Wagon']);
const fuelTypes = computed(() => props.filterOptions.fuel_types?.length ? props.filterOptions.fuel_types : ['Petrol', 'Diesel', 'Hybrid', 'Electric']);
const transmissions = computed(() => props.filterOptions.transmissions?.length ? props.filterOptions.transmissions : ['Automatic', 'Manual', 'CVT']);
</script>

<template>
    <SeoHead :seo="seo" />

    <PageHeroBanner
        eyebrow="Showroom"
        title="Car Inventory"
        subtitle="Browse brand new, foreign used, and Nigerian used vehicles. Filter by make, model, condition, year, and price."
    />

    <section class="py-10 sm:py-14 pub-canvas">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Top toolbar -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 mb-6">
                <p class="text-sm font-medium pub-body">
                    Showing <strong class="pub-price">{{ cars.total }}</strong> {{ cars.total === 1 ? 'vehicle' : 'vehicles' }}
                </p>
                <div class="flex items-center gap-2.5 w-full sm:w-auto">
                    <button
                        type="button"
                        @click="showMobileFilters = true"
                        class="lg:hidden btn-secondary text-sm py-2.5 px-4 flex-1 sm:flex-none justify-center"
                    >
                        <font-awesome-icon :icon="['fas', 'sliders']" />
                        <span>Filters</span>
                        <span
                            v-if="activeFilterCount > 0"
                            class="inline-flex items-center justify-center rounded-full bg-gold-500 text-navy-950 text-[10px] font-extrabold min-w-[18px] h-[18px] px-1"
                        >
                            {{ activeFilterCount }}
                        </span>
                    </button>
                    <select v-model="form.sort" @change="applyFilters" aria-label="Sort vehicles" class="flex-1 sm:flex-none sm:!w-auto text-sm">
                        <option value="newest">Sort: Featured &amp; Newest</option>
                        <option value="price_asc">Price: Low to High</option>
                        <option value="price_desc">Price: High to Low</option>
                        <option value="year_desc">Year: Newest First</option>
                        <option value="mileage_asc">Mileage: Lowest First</option>
                    </select>
                </div>
            </div>

            <!-- Mobile Filter Slide-Over Drawer -->
            <transition
                enter-active-class="transition-opacity duration-200"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="transition-opacity duration-150"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="showMobileFilters"
                    class="fixed inset-0 z-[60] lg:hidden flex"
                    role="dialog"
                    aria-modal="true"
                    aria-label="Filter cars"
                >
                    <div :class="['fixed inset-0 backdrop-blur-xs', isLight ? 'bg-navy-950/50' : 'bg-obsidian/75']" @click="showMobileFilters = false" />
                    <form
                        @submit.prevent="applyFilters"
                        :class="[
                            'relative z-10 ml-auto w-full max-w-sm h-dvh border-l flex flex-col shadow-2xl',
                            isLight ? 'bg-white border-slate-200' : 'bg-showroom border-white/15',
                        ]"
                    >
                        <div class="flex items-center justify-between px-5 py-4 border-b pub-border shrink-0">
                            <h2 class="font-display font-bold pub-heading flex items-center gap-2">
                                <font-awesome-icon :icon="['fas', 'filter']" class="pub-accent text-sm" />
                                <span>Filter Cars</span>
                                <span
                                    v-if="activeFilterCount > 0"
                                    class="rounded-full bg-gold-500 text-navy-950 text-[10px] font-extrabold px-2 py-0.5"
                                >
                                    {{ activeFilterCount }}
                                </span>
                            </h2>
                            <button
                                type="button"
                                @click="showMobileFilters = false"
                                :class="['p-2 -mr-2 rounded-lg', isLight ? 'text-navy-900 hover:bg-slate-100' : 'text-slate-300 hover:text-white hover:bg-white/10']"
                                aria-label="Close filters"
                            >
                                <font-awesome-icon :icon="['fas', 'xmark']" class="text-lg" />
                            </button>
                        </div>

                        <div class="flex-1 overflow-y-auto overscroll-contain px-5 py-4 space-y-4">
                            <div>
                                <label class="text-xs mb-1">Search</label>
                                <input v-model="form.search" type="search" placeholder="Make, model, color..." />
                            </div>
                            <div>
                                <label class="text-xs mb-1">Condition</label>
                                <select v-model="form.condition">
                                    <option value="">All Conditions</option>
                                    <option value="new">Brand New</option>
                                    <option value="foreign_used">Foreign Used</option>
                                    <option value="nigerian_used">Nigerian Used</option>
                                </select>
                            </div>
                            <div>
                                <label class="text-xs mb-1">Make</label>
                                <select v-model="form.make">
                                    <option value="">All Makes</option>
                                    <option v-for="m in makes" :key="m.id" :value="m.slug">{{ m.name }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="text-xs mb-1">Model</label>
                                <select v-model="form.model">
                                    <option value="">All Models</option>
                                    <option v-for="m in filteredModels" :key="m.id" :value="m.slug">{{ m.name }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="text-xs mb-1">Body Type</label>
                                <select v-model="form.body_type">
                                    <option value="">All Body Types</option>
                                    <option v-for="b in bodyTypes" :key="b" :value="b">{{ b }}</option>
                                </select>
                            </div>
                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label class="text-xs mb-1">Year From</label>
                                    <input v-model="form.year_from" type="number" min="1980" :max="new Date().getFullYear() + 1" placeholder="e.g. 2016" />
                                </div>
                                <div>
                                    <label class="text-xs mb-1">Year To</label>
                                    <input v-model="form.year_to" type="number" min="1980" :max="new Date().getFullYear() + 1" placeholder="e.g. 2025" />
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label class="text-xs mb-1">Min Price (₦)</label>
                                    <input v-model="form.price_min" type="number" min="0" step="500000" placeholder="5000000" />
                                </div>
                                <div>
                                    <label class="text-xs mb-1">Max Price (₦)</label>
                                    <input v-model="form.price_max" type="number" min="0" step="500000" placeholder="50000000" />
                                </div>
                            </div>
                            <div>
                                <label class="text-xs mb-1">Fuel Type</label>
                                <select v-model="form.fuel_type">
                                    <option value="">Any Fuel</option>
                                    <option v-for="f in fuelTypes" :key="f" :value="f">{{ f }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="text-xs mb-1">Transmission</label>
                                <select v-model="form.transmission">
                                    <option value="">Any Transmission</option>
                                    <option v-for="t in transmissions" :key="t" :value="t">{{ t }}</option>
                                </select>
                            </div>
                            <label class="flex items-center gap-2.5 cursor-pointer pt-1">
                                <input v-model="form.has_3d" type="checkbox" :class="['rounded focus:ring-gold-500', isLight ? 'border-slate-300 bg-white text-navy-700' : 'border-white/25 bg-obsidian text-gold-500']" />
                                <span class="text-sm font-medium pub-body">Has 3D View only</span>
                            </label>
                        </div>

                        <div :class="['px-5 py-4 border-t pub-border pb-[calc(1rem+env(safe-area-inset-bottom))] flex items-center gap-3 shrink-0', isLight ? 'bg-slate-50' : 'bg-obsidian/90']">
                            <button type="button" @click="resetFilters" class="btn-secondary text-sm flex-1 py-2.5">
                                Clear
                            </button>
                            <button type="submit" class="btn-gold text-sm flex-[2] py-2.5">
                                Apply Filters
                            </button>
                        </div>
                    </form>
                </div>
            </transition>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <!-- Desktop Filter Sidebar -->
                <aside class="hidden lg:block lg:col-span-3">
                    <form @submit.prevent="applyFilters" class="card-dark p-5 space-y-4 lg:sticky lg:top-24">
                        <div class="flex items-center justify-between border-b pub-border pb-3">
                            <h2 class="font-display font-bold pub-heading flex items-center gap-2">
                                <font-awesome-icon :icon="['fas', 'filter']" class="pub-accent text-sm" />
                                <span>Filter Cars</span>
                            </h2>
                            <button v-if="hasActiveFilters" type="button" @click="resetFilters" class="text-xs font-semibold pub-accent hover:underline">
                                Clear all
                            </button>
                        </div>

                        <div>
                            <label class="text-xs mb-1">Search</label>
                            <input v-model="form.search" type="search" placeholder="Make, model, color..." />
                        </div>

                        <div>
                            <label class="text-xs mb-1">Condition</label>
                            <select v-model="form.condition">
                                <option value="">All Conditions</option>
                                <option value="new">Brand New</option>
                                <option value="foreign_used">Foreign Used</option>
                                <option value="nigerian_used">Nigerian Used</option>
                            </select>
                        </div>

                        <div>
                            <label class="text-xs mb-1">Make</label>
                            <select v-model="form.make">
                                <option value="">All Makes</option>
                                <option v-for="m in makes" :key="m.id" :value="m.slug">{{ m.name }}</option>
                            </select>
                        </div>

                        <div>
                            <label class="text-xs mb-1">Model</label>
                            <select v-model="form.model">
                                <option value="">All Models</option>
                                <option v-for="m in filteredModels" :key="m.id" :value="m.slug">{{ m.name }}</option>
                            </select>
                        </div>

                        <div>
                            <label class="text-xs mb-1">Body Type</label>
                            <select v-model="form.body_type">
                                <option value="">All Body Types</option>
                                <option v-for="b in bodyTypes" :key="b" :value="b">{{ b }}</option>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="text-xs mb-1">Year From</label>
                                <input v-model="form.year_from" type="number" min="1980" :max="new Date().getFullYear() + 1" placeholder="e.g. 2016" />
                            </div>
                            <div>
                                <label class="text-xs mb-1">Year To</label>
                                <input v-model="form.year_to" type="number" min="1980" :max="new Date().getFullYear() + 1" placeholder="e.g. 2025" />
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="text-xs mb-1">Min Price (₦)</label>
                                <input v-model="form.price_min" type="number" min="0" step="500000" placeholder="5000000" />
                            </div>
                            <div>
                                <label class="text-xs mb-1">Max Price (₦)</label>
                                <input v-model="form.price_max" type="number" min="0" step="500000" placeholder="50000000" />
                            </div>
                        </div>

                        <div>
                            <label class="text-xs mb-1">Fuel Type</label>
                            <select v-model="form.fuel_type">
                                <option value="">Any Fuel</option>
                                <option v-for="f in fuelTypes" :key="f" :value="f">{{ f }}</option>
                            </select>
                        </div>

                        <div>
                            <label class="text-xs mb-1">Transmission</label>
                            <select v-model="form.transmission">
                                <option value="">Any Transmission</option>
                                <option v-for="t in transmissions" :key="t" :value="t">{{ t }}</option>
                            </select>
                        </div>

                        <label class="flex items-center gap-2 cursor-pointer pt-1">
                            <input v-model="form.has_3d" type="checkbox" :class="['rounded focus:ring-gold-500', isLight ? 'border-slate-300 bg-white text-navy-700' : 'border-white/25 bg-obsidian text-gold-500']" />
                            <span class="text-sm font-medium pub-body">Has 3D View only</span>
                        </label>

                        <button type="submit" class="btn-gold w-full text-sm">
                            Apply Filters
                        </button>
                    </form>
                </aside>

                <!-- Results Grid -->
                <div class="lg:col-span-9">
                    <div v-if="cars.data?.length" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-6">
                        <CarCard v-for="car in cars.data" :key="car.id" :car="car" />
                    </div>

                    <div v-else class="card-dark p-12 text-center">
                        <font-awesome-icon :icon="['fas', 'magnifying-glass']" :class="['text-4xl mb-4', isLight ? 'text-navy-200' : 'text-gold-500/40']" />
                        <h3 class="font-display text-xl font-bold pub-heading">No Matching Vehicles Found</h3>
                        <p class="mt-2 text-sm pub-body max-w-md mx-auto">
                            Try adjusting your filters or submit a car request and our team will let you know when a matching vehicle is available.
                        </p>
                        <div class="mt-6 flex flex-wrap justify-center gap-3">
                            <button v-if="hasActiveFilters" type="button" @click="resetFilters" class="btn-secondary text-sm">Reset Filters</button>
                            <Link href="/request-a-car" class="btn-gold text-sm">Request a Car</Link>
                        </div>
                    </div>

                    <!-- Pagination -->
                    <nav v-if="cars.links?.length > 3" class="mt-10 flex flex-wrap items-center justify-center gap-1.5" aria-label="Pagination">
                        <template v-for="(link, i) in cars.links" :key="i">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                preserve-scroll
                                v-html="link.label"
                                :class="link.active ? 'pub-page-link-active' : 'pub-page-link'"
                            />
                            <span
                                v-else
                                v-html="link.label"
                                class="pub-page-disabled"
                            />
                        </template>
                    </nav>
                </div>
            </div>
        </div>
    </section>
</template>
