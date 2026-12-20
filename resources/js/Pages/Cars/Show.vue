<script setup>
import { ref, computed, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import Layout from '@/Layouts/Layout.vue';
import SeoHead from '@/Components/SeoHead.vue';
import CarCard from '@/Components/Cars/CarCard.vue';
import CarModelViewer from '@/Components/Cars/CarModelViewer.vue';
import { formatNGN, formatMileage, conditionLabel, statusLabel } from '@/Utils/formatCurrency';
import { generateWhatappLink } from '@/Utils/whatsappLinkGen';

defineOptions({ layout: Layout });

const props = defineProps({
    car: { type: Object, required: true },
    relatedCars: { type: Array, default: () => [] },
    seo: { type: Object, default: () => ({}) },
});

const page = usePage();
const site = computed(() => page.props.site || {});

const has3d = computed(() => Boolean(props.car.model_3d_path));
const activeTab = ref(has3d.value && !(props.car.images?.length) ? '3d' : 'photos');
const activeImageIndex = ref(0);

const images = computed(() => props.car.images || []);
const activeImage = computed(() => images.value[activeImageIndex.value] || null);
const posterFor3d = computed(() => props.car.primary_image_url || '/models/sample-car-poster.webp');

watch(() => props.car.id, () => {
    activeImageIndex.value = 0;
    activeTab.value = props.car.model_3d_path && !(props.car.images?.length) ? '3d' : 'photos';
});

const specs = computed(() => [
    { label: 'Make', value: props.car.make?.name },
    { label: 'Model', value: props.car.car_model?.name },
    { label: 'Variant / Trim', value: props.car.variant },
    { label: 'Year', value: props.car.year },
    { label: 'Condition', value: conditionLabel(props.car.condition) },
    { label: 'Mileage', value: formatMileage(props.car.mileage) },
    { label: 'Body Type', value: props.car.body_type },
    { label: 'Transmission', value: props.car.transmission },
    { label: 'Fuel Type', value: props.car.fuel_type },
    { label: 'Engine', value: props.car.engine },
    { label: 'Drivetrain', value: props.car.drivetrain },
    { label: 'Exterior Color', value: props.car.exterior_color },
    { label: 'Interior Color', value: props.car.interior_color },
    { label: 'VIN', value: props.car.vin },
].filter((s) => s.value !== null && s.value !== undefined && s.value !== '' && s.value !== '—'));

const whatsappHref = computed(() => {
    const msg = `Hello KLG Autos, I am interested in the ${props.car.title} listed at ${formatNGN(props.car.price)}. Is it still available?`;
    return generateWhatappLink(site.value.whatsapp_digits || site.value.whatsapp, msg);
});

const statusClass = computed(() => ({
    available: 'bg-emerald-500/15 text-emerald-300 border-emerald-500/35',
    reserved: 'bg-amber-500/15 text-amber-300 border-amber-500/35',
    sold: 'bg-rose-500/15 text-rose-300 border-rose-500/35',
}[props.car.status] || 'bg-white/10 text-slate-200 border-white/15'));
</script>

<template>
    <SeoHead :seo="seo" />

    <section class="bg-obsidian py-8 sm:py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Breadcrumb -->
            <nav class="flex items-center gap-2 text-xs font-medium text-slate-400 mb-6" aria-label="Breadcrumb">
                <Link href="/" class="hover:text-gold-400">Home</Link>
                <span>/</span>
                <Link href="/cars" class="hover:text-gold-400">Inventory</Link>
                <span>/</span>
                <span class="text-white font-semibold truncate">{{ car.title }}</span>
            </nav>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <!-- Left: Gallery & 3D Viewer -->
                <div class="lg:col-span-7 space-y-5">
                    <!-- Tab switcher (only shown when 3D model exists) -->
                    <div v-if="has3d" class="inline-flex rounded-xl bg-panel p-1 border border-white/15">
                        <button
                            type="button"
                            @click="activeTab = 'photos'"
                            :class="[
                                'inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-bold transition-colors',
                                activeTab === 'photos' ? 'bg-navy-500 text-white' : 'text-slate-300 hover:text-white hover:bg-white/5',
                            ]"
                        >
                            <font-awesome-icon :icon="['fas', 'images']" />
                            <span>Photos ({{ images.length }})</span>
                        </button>
                        <button
                            type="button"
                            @click="activeTab = '3d'"
                            :class="[
                                'inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-bold transition-colors',
                                activeTab === '3d' ? 'bg-gold-500 text-navy-950' : 'text-gold-400 hover:bg-gold-500/10',
                            ]"
                        >
                            <font-awesome-icon :icon="['fas', 'cube']" />
                            <span>Interactive 3D</span>
                        </button>
                    </div>

                    <!-- 3D Viewer Tab -->
                    <CarModelViewer
                        v-if="has3d && activeTab === '3d'"
                        :src="car.model_3d_path"
                        :poster="posterFor3d"
                        :alt="`${car.title} 3D model`"
                        :smart-auto-load="true"
                        :eager="true"
                        height-class="h-[380px] sm:h-[480px]"
                    />

                    <!-- Photo Gallery -->
                    <div v-else class="space-y-3">
                        <div class="relative aspect-[16/10] w-full overflow-hidden rounded-2xl bg-panel border border-white/10 shadow-2xl">
                            <img
                                v-if="activeImage"
                                :src="activeImage.path"
                                :alt="activeImage.alt || car.title"
                                class="h-full w-full object-cover"
                            />
                            <div v-else class="h-full w-full flex flex-col items-center justify-center bg-gradient-to-br from-navy-900 via-showroom to-obsidian text-gold-500/35 gap-3">
                                <font-awesome-icon :icon="['fas', 'car-side']" class="text-6xl" />
                                <span class="text-sm font-semibold text-slate-400">Photos Coming Soon</span>
                                <button v-if="has3d" type="button" @click="activeTab = '3d'" class="btn-gold text-xs mt-1">
                                    <font-awesome-icon :icon="['fas', 'cube']" />
                                    <span>View in 3D Instead</span>
                                </button>
                            </div>

                            <template v-if="images.length > 1">
                                <button
                                    type="button"
                                    @click="activeImageIndex = (activeImageIndex - 1 + images.length) % images.length"
                                    aria-label="Previous photo"
                                    class="absolute left-3 top-1/2 -translate-y-1/2 h-10 w-10 rounded-full bg-obsidian/80 hover:bg-gold-500 hover:text-navy-950 text-white border border-white/15 flex items-center justify-center transition-colors"
                                >
                                    <font-awesome-icon :icon="['fas', 'chevron-left']" />
                                </button>
                                <button
                                    type="button"
                                    @click="activeImageIndex = (activeImageIndex + 1) % images.length"
                                    aria-label="Next photo"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 h-10 w-10 rounded-full bg-obsidian/80 hover:bg-gold-500 hover:text-navy-950 text-white border border-white/15 flex items-center justify-center transition-colors"
                                >
                                    <font-awesome-icon :icon="['fas', 'chevron-right']" />
                                </button>
                            </template>
                        </div>

                        <div v-if="images.length > 1" class="flex gap-2.5 overflow-x-auto pb-1 scrollbar-hide">
                            <button
                                v-for="(img, idx) in images"
                                :key="img.id || idx"
                                type="button"
                                @click="activeImageIndex = idx"
                                :class="[
                                    'shrink-0 h-20 w-28 rounded-xl overflow-hidden border-2 transition-all',
                                    idx === activeImageIndex ? 'border-gold-500 ring-2 ring-gold-500/30' : 'border-white/10 opacity-65 hover:opacity-100',
                                ]"
                            >
                                <img :src="img.path" :alt="img.alt || car.title" class="h-full w-full object-cover" loading="lazy" />
                            </button>
                        </div>
                    </div>

                    <!-- Description -->
                    <div v-if="car.description" class="card-dark p-6">
                        <h2 class="font-display text-xl font-bold text-white mb-3">Overview</h2>
                        <p class="text-slate-300 leading-relaxed whitespace-pre-line">{{ car.description }}</p>
                    </div>

                    <!-- Features -->
                    <div v-if="car.features?.length" class="card-dark p-6">
                        <h2 class="font-display text-xl font-bold text-white mb-4">Key Features</h2>
                        <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <li v-for="feat in car.features" :key="feat" class="flex items-center gap-2 text-sm text-slate-200">
                                <font-awesome-icon :icon="['fas', 'circle-check']" class="text-gold-400 shrink-0" />
                                <span>{{ feat }}</span>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Right: Pricing, CTAs & Specs -->
                <div class="lg:col-span-5 space-y-5 lg:sticky lg:top-24">
                    <div class="card-dark p-6 border-gold-500/25">
                        <div class="flex flex-wrap items-center gap-2 mb-3">
                            <span :class="['inline-flex items-center rounded-full border px-3 py-1 text-xs font-bold uppercase', statusClass]">
                                {{ statusLabel(car.status) }}
                            </span>
                            <span class="badge-navy">{{ conditionLabel(car.condition) }}</span>
                            <span v-if="car.is_featured" class="badge-gold">Featured</span>
                        </div>

                        <h1 class="font-display text-2xl sm:text-3xl font-black text-white leading-tight">
                            {{ car.title }}
                        </h1>

                        <p class="mt-3 font-display text-3xl sm:text-4xl font-black text-gold-400">
                            {{ formatNGN(car.price) }}
                        </p>

                        <div class="mt-6 space-y-3">
                            <Link :href="`/request-a-car?car=${car.slug}`" class="btn-gold w-full py-3.5 text-base">
                                <font-awesome-icon :icon="['fas', 'car']" />
                                <span>Request This Car</span>
                            </Link>
                            <a :href="whatsappHref" target="_blank" rel="noopener noreferrer" class="btn-navy w-full py-3 text-base">
                                <font-awesome-icon :icon="['fab', 'whatsapp']" class="text-[#25D366] text-lg" />
                                <span>Chat on WhatsApp</span>
                            </a>
                            <a v-if="site.phone" :href="`tel:${site.phone_international || site.phone}`" class="btn-secondary w-full py-2.5 text-sm">
                                <font-awesome-icon :icon="['fas', 'phone']" class="text-gold-400" />
                                <span>Call {{ site.phone }}</span>
                            </a>
                        </div>
                    </div>

                    <!-- Specifications -->
                    <div class="card-dark p-6">
                        <h2 class="font-display text-lg font-bold text-white mb-4">Specifications</h2>
                        <dl class="divide-y divide-white/10 text-sm">
                            <div v-for="spec in specs" :key="spec.label" class="py-2.5 flex items-center justify-between gap-4">
                                <dt class="text-slate-400 font-medium">{{ spec.label }}</dt>
                                <dd class="text-white font-bold text-right">{{ spec.value }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </div>

            <!-- Related Cars -->
            <div v-if="relatedCars.length" class="mt-16 pt-12 border-t border-white/10">
                <div class="flex items-end justify-between gap-4 mb-8">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-[0.22em] text-gold-400">More Options</span>
                        <h2 class="mt-1 font-display text-2xl sm:text-3xl font-black text-white">Related Vehicles</h2>
                    </div>
                    <Link href="/cars" class="text-link text-sm">View all &rarr;</Link>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    <CarCard v-for="rc in relatedCars" :key="rc.id" :car="rc" />
                </div>
            </div>
        </div>
    </section>
</template>
