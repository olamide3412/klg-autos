<script setup>
import { ref, reactive, computed, watch } from 'vue';
import { router, Link } from '@inertiajs/vue3';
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
    router.get('/cars', params, { preserveState: true, preserveScroll: true });
};

const resetFilters = () => {
    Object.keys(form).forEach((k) => {
        form[k] = k === 'sort' ? 'newest' : (k === 'has_3d' ? false : '');
    });
    router.get('/cars', {}, { preserveState: true });
};

const hasActiveFilters = computed(() =>
    Object.entries(form).some(([k, v]) => k !== 'sort' && v !== '' && v !== false)
);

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

    <section class="py-10 sm:py-14 bg-obsidian">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Top toolbar -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                <p class="text-sm font-medium text-slate-300">
                    Showing <strong class="text-gold-400">{{ cars.total }}</strong> {{ cars.total === 1 ? 'vehicle' : 'vehicles' }}
                </p>
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        @click="showMobileFilters = !showMobileFilters"
                        class="lg:hidden btn-secondary text-sm py-2 px-4"
                    >
                        <font-awesome-icon :icon="['fas', 'sliders']" />
                        <span>Filters</span>
                    </button>
                    <select v-model="form.sort" @change="applyFilters" aria-label="Sort vehicles" class="!w-auto text-sm">
                        <option value="newest">Sort: Featured &amp; Newest</option>
                        <option value="price_asc">Price: Low to High</option>
                        <option value="price_desc">Price: High to Low</option>
                        <option value="year_desc">Year: Newest First</option>
                        <option value="mileage_asc">Mileage: Lowest First</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <!-- Filter Sidebar -->
                <aside :class="['lg:col-span-3', showMobileFilters ? 'block' : 'hidden lg:block']">
                    <form @submit.prevent="applyFilters" class="card-dark p-5 space-y-4 lg:sticky lg:top-24">
                        <div class="flex items-center justify-between border-b border-white/10 pb-3">
                            <h2 class="font-display font-bold text-white flex items-center gap-2">
                                <font-awesome-icon :icon="['fas', 'filter']" class="text-gold-400 text-sm" />
                                <span>Filter Cars</span>
                            </h2>
                            <button v-if="hasActiveFilters" type="button" @click="resetFilters" class="text-xs font-semibold text-gold-400 hover:underline">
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
                            <input v-model="form.has_3d" type="checkbox" class="rounded border-white/25 bg-obsidian text-gold-500 focus:ring-gold-500" />
                            <span class="text-sm font-medium text-slate-200">Has 3D View only</span>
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
                        <font-awesome-icon :icon="['fas', 'magnifying-glass']" class="text-4xl text-gold-500/40 mb-4" />
                        <h3 class="font-display text-xl font-bold text-white">No Matching Vehicles Found</h3>
                        <p class="mt-2 text-sm text-slate-300 max-w-md mx-auto">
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
                                :class="[
                                    'px-3.5 py-2 rounded-lg text-sm font-semibold border transition-colors',
                                    link.active
                                        ? 'bg-gold-500 text-navy-950 border-gold-500 font-bold'
                                        : 'bg-panel text-slate-200 border-white/15 hover:border-gold-500/50 hover:text-white',
                                ]"
                            />
                            <span
                                v-else
                                v-html="link.label"
                                class="px-3.5 py-2 rounded-lg text-sm text-slate-500 border border-white/5 bg-showroom"
                            />
                        </template>
                    </nav>
                </div>
            </div>
        </div>
    </section>
</template>
