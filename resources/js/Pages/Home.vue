<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import Layout from '@/Layouts/Layout.vue';
import SeoHead from '@/Components/SeoHead.vue';
import CarCard from '@/Components/Cars/CarCard.vue';
import CarModelViewer from '@/Components/Cars/CarModelViewer.vue';
import { formatNGN } from '@/Utils/formatCurrency';
import { generateWhatappLink } from '@/Utils/whatsappLinkGen';

defineOptions({ layout: Layout });

const props = defineProps({
    heroSlides: { type: Array, default: () => [] },
    featuredCars: { type: Array, default: () => [] },
    latestCars: { type: Array, default: () => [] },
    makes: { type: Array, default: () => [] },
    testimonials: { type: Array, default: () => [] },
    conditionCounts: { type: Object, default: () => ({ new: 0, foreign_used: 0, nigerian_used: 0 }) },
    bodyTypes: { type: Array, default: () => [] },
    faqs: { type: Array, default: () => [] },
    stats: { type: Object, default: () => ({ available_cars: 0, makes_count: 0, models_3d_count: 0 }) },
    showcase3d: { type: Object, default: () => ({ enabled: false }) },
    seo: { type: Object, default: () => ({}) },
});

const page = usePage();
const site = computed(() => page.props.site || {});
const isLight = computed(() => site.value.public_theme === 'light');

// ── Hero Slider ─────────────────────────────────────────────────────────────
const activeSlide = ref(0);
const isHeroHovered = ref(false);
const isHeroFocused = ref(false);
let slideTimer = null;

const slides = computed(() => {
    if (props.heroSlides.length > 0) return props.heroSlides;
    return [{
        id: 'default',
        title: 'Drive Home Quality You Can Trust',
        subtitle: 'Explore brand new, foreign used, and Nigerian used vehicles — inspected and ready for viewing at KLG Autos.',
        image: '',
        cta_label: 'Browse Cars',
        cta_url: '/cars',
        secondary_cta_label: 'Request a Car',
        secondary_cta_url: '/request-a-car',
    }];
});

const currentSlide = computed(() => slides.value[activeSlide.value] || slides.value[0]);
const has3dHero = computed(() => Boolean(props.showcase3d?.enabled && props.showcase3d?.model_url));

const stopSlideTimer = () => {
    if (slideTimer) {
        clearInterval(slideTimer);
        slideTimer = null;
    }
};

const startSlideTimer = () => {
    stopSlideTimer();
    if (slides.value.length > 1 && !isHeroHovered.value && !isHeroFocused.value) {
        slideTimer = setInterval(() => {
            activeSlide.value = (activeSlide.value + 1) % slides.value.length;
        }, 7000);
    }
};

const onHeroMouseEnter = () => {
    isHeroHovered.value = true;
    stopSlideTimer();
};

const onHeroMouseLeave = () => {
    isHeroHovered.value = false;
    startSlideTimer();
};

const onHeroFocusIn = () => {
    isHeroFocused.value = true;
    stopSlideTimer();
};

const onHeroFocusOut = (e) => {
    if (e.currentTarget?.contains(e.relatedTarget)) return;
    isHeroFocused.value = false;
    startSlideTimer();
};

const nextSlide = () => {
    activeSlide.value = (activeSlide.value + 1) % slides.value.length;
    startSlideTimer();
};

const prevSlide = () => {
    activeSlide.value = (activeSlide.value - 1 + slides.value.length) % slides.value.length;
    startSlideTimer();
};

const goToSlide = (idx) => {
    activeSlide.value = idx;
    startSlideTimer();
};

onMounted(() => {
    startSlideTimer();
});

onUnmounted(() => {
    stopSlideTimer();
});

// ── Quick Vehicle Finder ────────────────────────────────────────────────────
const finder = ref({
    search: '',
    make: '',
    condition: '',
    price_max: '',
});

const submitFinder = () => {
    const params = {};
    if (finder.value.search.trim()) params.search = finder.value.search.trim();
    if (finder.value.make) params.make = finder.value.make;
    if (finder.value.condition) params.condition = finder.value.condition;
    if (finder.value.price_max) params.price_max = finder.value.price_max;
    router.get('/cars', params);
};

const quickBodyTypes = computed(() => (
    props.bodyTypes.length > 0 ? props.bodyTypes.slice(0, 4) : ['SUV', 'Sedan', 'Pickup']
));

const budgetPresets = [
    { label: 'Under ₦15M', href: '/cars?price_max=15000000' },
    { label: '₦15M – ₦35M', href: '/cars?price_min=15000000&price_max=35000000' },
    { label: '₦35M+', href: '/cars?price_min=35000000' },
];

// ── Trust Stats ─────────────────────────────────────────────────────────────
const heroStats = computed(() => {
    const availableCount = props.stats?.available_cars || 0;
    const makesCount = props.stats?.makes_count || props.makes.length || 0;

    return [
        availableCount > 0
            ? { value: `${availableCount}+`, label: 'Vehicles Ready', accent: true }
            : { value: '360°', label: '3D Preview', accent: true },
        makesCount > 0
            ? { value: `${makesCount}+`, label: 'Top Brands', accent: false }
            : { value: 'NGN ₦', label: 'Clear Pricing', accent: false },
        availableCount > 0
            ? { value: '360°', label: '3D Showroom', accent: false }
            : { value: '100%', label: 'Inspectable', accent: false },
    ];
});

// ── Condition Cards ─────────────────────────────────────────────────────────
const conditionCards = [
    { key: 'new', label: 'Brand New', desc: 'Factory-fresh models', href: '/cars?condition=new', icon: 'award' },
    { key: 'foreign_used', label: 'Foreign Used', desc: 'Clean Tokunbo vehicles', href: '/cars?condition=foreign_used', icon: 'car' },
    { key: 'nigerian_used', label: 'Nigerian Used', desc: 'Inspected local pre-owned', href: '/cars?condition=nigerian_used', icon: 'car-side' },
];

// ── Tabbed Showroom Grid ────────────────────────────────────────────────────
const allShowroomCars = computed(() => {
    const seen = new Set();
    const combined = [];
    for (const car of [...props.featuredCars, ...props.latestCars]) {
        if (!seen.has(car.id)) {
            seen.add(car.id);
            combined.push(car);
        }
    }
    return combined;
});

const activeShowroomTab = ref(props.featuredCars.length > 0 ? 'featured' : 'latest');

const showroomTabs = computed(() => {
    if (allShowroomCars.value.length === 0) return [];
    const tabs = [];
    if (props.featuredCars.length > 0) {
        tabs.push({ key: 'featured', label: 'Featured' });
    }
    tabs.push({ key: 'latest', label: 'Latest Arrivals' });
    if (allShowroomCars.value.some((c) => c.condition === 'new')) {
        tabs.push({ key: 'new', label: 'Brand New' });
    }
    if (allShowroomCars.value.some((c) => c.condition === 'foreign_used')) {
        tabs.push({ key: 'foreign_used', label: 'Foreign Used' });
    }
    if (allShowroomCars.value.some((c) => c.condition === 'nigerian_used')) {
        tabs.push({ key: 'nigerian_used', label: 'Nigerian Used' });
    }
    return tabs;
});

const resolvedShowroomTab = computed(() => (
    showroomTabs.value.some((t) => t.key === activeShowroomTab.value)
        ? activeShowroomTab.value
        : (showroomTabs.value[0]?.key || 'latest')
));

const showroomHeading = computed(() => ({
    featured: 'Featured Vehicles',
    latest: 'Latest Arrivals',
    new: 'Brand New Vehicles',
    foreign_used: 'Foreign Used Vehicles',
    nigerian_used: 'Nigerian Used Vehicles',
}[resolvedShowroomTab.value] || 'Explore Our Inventory'));

const displayCars = computed(() => {
    const tab = resolvedShowroomTab.value;
    if (tab === 'featured' && props.featuredCars.length > 0) {
        return props.featuredCars.slice(0, 6);
    }
    if (tab === 'latest') {
        return props.latestCars.slice(0, 6);
    }
    if (['new', 'foreign_used', 'nigerian_used'].includes(tab)) {
        return allShowroomCars.value.filter((c) => c.condition === tab).slice(0, 6);
    }
    return (props.featuredCars.length > 0 ? props.featuredCars : props.latestCars).slice(0, 6);
});

// ── Static Content Blocks ───────────────────────────────────────────────────
const whatsappHref = computed(() =>
    generateWhatappLink(site.value.whatsapp_digits || site.value.whatsapp, 'Hello KLG Autos, I would like to view your available cars.')
);

const whyChooseUs = [
    {
        icon: 'shield-halved',
        title: 'Inspected Vehicles',
        desc: 'Every brand new, foreign used, and Nigerian used car is reviewed for condition and reliability before listing.',
    },
    {
        icon: 'tag',
        title: 'Transparent NGN Pricing',
        desc: 'Clear, straightforward pricing in Nigerian Naira with honest specifications and verified mileage.',
    },
    {
        icon: 'cube',
        title: 'Interactive 3D Previews',
        desc: 'Spin, zoom, and switch paint finishes right from your screen before visiting our showroom in person.',
    },
    {
        icon: 'headset',
        title: 'Dedicated Showroom Support',
        desc: 'Friendly, responsive sales specialists ready to guide your selection, inspection, and paperwork.',
    },
];

const buyingSteps = [
    {
        number: '01',
        icon: 'cube',
        title: 'Browse & Spin in 3D',
        desc: 'Filter by make, condition, or budget and inspect available vehicles in 360° 3D from your phone or desktop.',
    },
    {
        number: '02',
        icon: 'calendar-check',
        title: 'Request or Book a Viewing',
        desc: 'Submit a car request or chat with our team on WhatsApp to confirm availability and schedule your showroom visit.',
    },
    {
        number: '03',
        icon: 'key',
        title: 'Inspect & Drive Home',
        desc: 'Inspect your vehicle in person with our specialists, complete transparent documentation, and drive away with confidence.',
    },
];

// ── FAQ Accordion ───────────────────────────────────────────────────────────
const openFaqId = ref(props.faqs[0]?.id ?? null);
const toggleFaq = (id) => {
    openFaqId.value = openFaqId.value === id ? null : id;
};
</script>

<template>
    <SeoHead :seo="seo" />

    <!-- Cinematic Dark / Rich Royal Navy 3D Showroom Hero -->
    <section
        :class="[
            'relative text-white overflow-hidden border-b',
            isLight
                ? 'bg-gradient-to-br from-navy-900 via-navy-800 to-navy-700 border-gold-500/30'
                : 'bg-obsidian border-white/10',
        ]"
        @mouseenter="onHeroMouseEnter"
        @mouseleave="onHeroMouseLeave"
        @focusin="onHeroFocusIn"
        @focusout="onHeroFocusOut"
    >
        <!-- Optional background slide photo blended subtly -->
        <div
            v-if="currentSlide.image"
            class="absolute inset-0 bg-cover bg-center opacity-20 transition-all duration-700"
            :style="{ backgroundImage: `url('${currentSlide.image}')` }"
        />
        <div class="absolute inset-0 showroom-grid-bg opacity-80 pointer-events-none" />
        <div class="absolute -top-32 -left-24 h-96 w-96 rounded-full bg-navy-500/25 blur-3xl pointer-events-none" />
        <div class="absolute top-1/4 -right-24 h-[28rem] w-[28rem] rounded-full bg-gold-500/15 blur-3xl pointer-events-none" />
        <div
            :class="[
                'absolute inset-0 bg-gradient-to-b pointer-events-none',
                isLight ? 'from-navy-950/25 via-transparent to-navy-950/40' : 'from-navy-950/60 via-transparent to-obsidian',
            ]"
        />

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-14 sm:pt-20 lg:pt-24 pb-20 sm:pb-24 lg:pb-28">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-8 items-center">
                <!-- Left: Headline & CTAs -->
                <div :class="has3dHero ? 'lg:col-span-5' : 'lg:col-span-8'" data-aos="fade-up">
                    <span class="inline-flex items-center gap-2 rounded-full bg-gold-500/10 border border-gold-500/35 px-4 py-1.5 text-xs font-bold uppercase tracking-[0.2em] text-gold-400">
                        <font-awesome-icon :icon="['fas', 'crown']" class="text-[11px]" />
                        <span>{{ site.name || 'KLG Autos' }} Showroom</span>
                    </span>

                    <Transition
                        name="fade"
                        mode="out-in"
                        enter-active-class="transition duration-300 ease-out"
                        enter-from-class="opacity-0 translate-y-1"
                        enter-to-class="opacity-100 translate-y-0"
                        leave-active-class="transition duration-200 ease-in"
                        leave-from-class="opacity-100"
                        leave-to-class="opacity-0"
                    >
                        <div :key="currentSlide.id || activeSlide">
                            <h1 class="mt-5 font-display text-4xl sm:text-5xl xl:text-[3.5rem] font-black tracking-tight leading-[1.05] text-white">
                                <span class="text-gradient-gold">{{ currentSlide.title }}</span>
                            </h1>

                            <p v-if="currentSlide.subtitle" class="mt-5 text-base sm:text-lg text-slate-300 leading-relaxed max-w-xl">
                                {{ currentSlide.subtitle }}
                            </p>
                        </div>
                    </Transition>

                    <div class="mt-8 flex flex-wrap items-center gap-3.5">
                        <Link
                            :href="currentSlide.cta_url || '/cars'"
                            class="btn-gold text-sm sm:text-base px-7 py-3.5"
                        >
                            <span>{{ currentSlide.cta_label || 'Browse Cars' }}</span>
                            <font-awesome-icon :icon="['fas', 'arrow-right']" class="text-xs" />
                        </Link>
                        <Link
                            :href="currentSlide.secondary_cta_url || '/request-a-car'"
                            class="btn-outline-light text-sm sm:text-base px-7 py-3.5"
                        >
                            <span>{{ currentSlide.secondary_cta_label || 'Request a Car' }}</span>
                        </Link>
                    </div>

                    <!-- Dynamic trust micro-stats -->
                    <div class="mt-10 pt-6 border-t border-white/10 grid grid-cols-3 gap-4 max-w-md">
                        <div v-for="stat in heroStats" :key="stat.label">
                            <p :class="['font-display text-xl sm:text-2xl font-black', stat.accent ? 'text-gold-400' : 'text-white']">
                                {{ stat.value }}
                            </p>
                            <p class="text-[11px] uppercase tracking-wider text-slate-400 font-semibold">{{ stat.label }}</p>
                        </div>
                    </div>

                    <!-- Slider controls if multiple slides -->
                    <div v-if="slides.length > 1" class="mt-7 flex items-center gap-3">
                        <button type="button" @click="prevSlide" aria-label="Previous slide" class="h-9 w-9 rounded-full bg-white/10 hover:bg-gold-500 hover:text-navy-950 flex items-center justify-center transition-colors">
                            <font-awesome-icon :icon="['fas', 'chevron-left']" class="text-xs" />
                        </button>
                        <div class="flex items-center gap-2">
                            <button
                                v-for="(s, idx) in slides"
                                :key="s.id || idx"
                                type="button"
                                @click="goToSlide(idx)"
                                :aria-label="`Go to slide ${idx + 1}`"
                                :class="['h-2 rounded-full transition-all', idx === activeSlide ? 'w-8 bg-gold-500' : 'w-2 bg-white/30 hover:bg-white/60']"
                            />
                        </div>
                        <button type="button" @click="nextSlide" aria-label="Next slide" class="h-9 w-9 rounded-full bg-white/10 hover:bg-gold-500 hover:text-navy-950 flex items-center justify-center transition-colors">
                            <font-awesome-icon :icon="['fas', 'chevron-right']" class="text-xs" />
                        </button>
                    </div>
                </div>

                <!-- Right: Live 3D Hero Stage -->
                <div v-if="has3dHero" class="lg:col-span-7" data-aos="fade-left">
                    <CarModelViewer
                        :src="showcase3d.model_url"
                        :poster="showcase3d.poster_url"
                        :alt="showcase3d.car?.title || showcase3d.title"
                        variant="hero"
                        surface="dark"
                        :smart-auto-load="true"
                        :eager="true"
                        height-class="h-[340px] sm:h-[440px] lg:h-[500px]"
                    />
                    <div v-if="showcase3d.car" class="mt-3 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-panel/80 border border-white/10 px-5 py-3">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gold-400">Featured 3D Listing</p>
                            <p class="font-display font-bold text-white">{{ showcase3d.car.title }} &mdash; <span class="text-gold-400">{{ formatNGN(showcase3d.car.price) }}</span></p>
                        </div>
                        <Link :href="`/cars/${showcase3d.car.slug}`" class="text-xs font-bold text-gold-400 hover:text-gold-300 inline-flex items-center gap-1.5">
                            <span>View Car</span>
                            <font-awesome-icon :icon="['fas', 'arrow-right']" />
                        </Link>
                    </div>
                    <div v-else class="mt-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-2xl bg-panel/80 border border-white/10 px-5 py-3.5">
                        <div class="min-w-0">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gold-400 inline-flex items-center gap-1.5">
                                <font-awesome-icon :icon="['fas', 'cube']" />
                                <span>{{ showcase3d.title || 'Interactive 3D Showroom' }}</span>
                            </p>
                            <p v-if="showcase3d.subtitle" class="mt-0.5 text-xs text-slate-300 leading-relaxed line-clamp-2">
                                {{ showcase3d.subtitle }}
                            </p>
                        </div>
                        <Link
                            :href="stats.models_3d_count > 0 ? '/cars?has_3d=1' : '/cars'"
                            class="text-xs font-bold text-gold-400 hover:text-gold-300 inline-flex items-center gap-1.5 shrink-0"
                        >
                            <span>{{ stats.models_3d_count > 0 ? 'View 3D Cars' : 'Browse Inventory' }}</span>
                            <font-awesome-icon :icon="['fas', 'arrow-right']" />
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Quick Vehicle Finder Bar + Condition Strip -->
    <section class="pub-band border-b pub-border pt-px">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-8">
            <!-- Elevated Search Card -->
            <div
                :class="[
                    '-mt-8 sm:-mt-10 relative z-20 rounded-2xl border p-4 sm:p-6 backdrop-blur-xl',
                    isLight
                        ? 'bg-white border-gold-500/40 shadow-[0_20px_60px_rgba(5,10,48,0.12)]'
                        : 'bg-panel/95 border-gold-500/25 shadow-[0_20px_60px_rgba(0,0,0,0.55)]',
                ]"
            >
                <form @submit.prevent="submitFinder" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
                    <div class="lg:col-span-4">
                        <label for="finder-search" class="sr-only">Search keyword or model</label>
                        <div class="relative">
                            <font-awesome-icon :icon="['fas', 'magnifying-glass']" class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm pointer-events-none" />
                            <input
                                id="finder-search"
                                v-model="finder.search"
                                type="search"
                                placeholder="Search model, e.g. Camry, RX 350..."
                                class="pl-10"
                            />
                        </div>
                    </div>

                    <div class="lg:col-span-2">
                        <label for="finder-make" class="sr-only">Make</label>
                        <select id="finder-make" v-model="finder.make">
                            <option value="">All Makes</option>
                            <option v-for="make in makes" :key="make.id" :value="make.slug">{{ make.name }}</option>
                        </select>
                    </div>

                    <div class="lg:col-span-2">
                        <label for="finder-condition" class="sr-only">Condition</label>
                        <select id="finder-condition" v-model="finder.condition">
                            <option value="">All Conditions</option>
                            <option value="new">Brand New</option>
                            <option value="foreign_used">Foreign Used</option>
                            <option value="nigerian_used">Nigerian Used</option>
                        </select>
                    </div>

                    <div class="lg:col-span-2">
                        <label for="finder-budget" class="sr-only">Max Budget</label>
                        <select id="finder-budget" v-model="finder.price_max">
                            <option value="">Any Budget</option>
                            <option value="10000000">Under ₦10M</option>
                            <option value="20000000">Under ₦20M</option>
                            <option value="35000000">Under ₦35M</option>
                            <option value="50000000">Under ₦50M</option>
                            <option value="80000000">Under ₦80M</option>
                        </select>
                    </div>

                    <div class="lg:col-span-2 sm:col-span-2">
                        <button type="submit" class="btn-gold w-full h-full min-h-[42px] text-sm">
                            <font-awesome-icon :icon="['fas', 'magnifying-glass']" class="text-xs" />
                            <span>Find Cars</span>
                        </button>
                    </div>
                </form>

                <!-- Quick Filter Chips -->
                <div class="mt-4 pt-3.5 border-t pub-border flex items-center gap-2 overflow-x-auto flex-nowrap sm:flex-wrap scrollbar-hide pb-0.5 text-xs">
                    <span class="pub-muted font-semibold uppercase tracking-wider text-[11px] mr-1 shrink-0 whitespace-nowrap">Quick Filters:</span>
                    <Link
                        v-for="preset in budgetPresets"
                        :key="preset.href"
                        :href="preset.href"
                        class="pub-chip"
                    >
                        {{ preset.label }}
                    </Link>
                    <Link
                        v-for="bt in quickBodyTypes"
                        :key="bt"
                        :href="`/cars?body_type=${encodeURIComponent(bt)}`"
                        class="pub-chip"
                    >
                        {{ bt }}
                    </Link>
                    <Link
                        v-if="stats.models_3d_count > 0"
                        href="/cars?has_3d=1"
                        :class="[
                            'shrink-0 whitespace-nowrap inline-flex items-center gap-1.5 rounded-full border px-3 py-1 font-bold transition-colors',
                            isLight
                                ? 'bg-gold-100 hover:bg-gold-500 border-gold-400 text-navy-900'
                                : 'bg-gold-500/15 hover:bg-gold-500 border-gold-500/40 text-gold-300 hover:text-navy-950',
                        ]"
                    >
                        <font-awesome-icon :icon="['fas', 'cube']" class="text-[10px]" />
                        <span>3D Ready</span>
                    </Link>
                </div>
            </div>

            <!-- Browse by Condition Cards -->
            <div class="mt-7 grid grid-cols-1 sm:grid-cols-3 gap-4">
                <Link
                    v-for="item in conditionCards"
                    :key="item.href"
                    :href="item.href"
                    :class="[
                        'flex items-center justify-between gap-4 rounded-2xl border px-5 py-4 transition-all group',
                        isLight
                            ? 'bg-white hover:bg-gold-50/40 border-slate-200 hover:border-gold-500 shadow-xs'
                            : 'bg-panel/70 hover:bg-panel border-white/10 hover:border-gold-500/50',
                    ]"
                >
                    <div class="flex items-center gap-3.5 min-w-0">
                        <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl pub-icon-box shrink-0 group-hover:bg-gold-500 group-hover:text-navy-950 group-hover:border-gold-500 transition-colors">
                            <font-awesome-icon :icon="['fas', item.icon]" />
                        </span>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <p :class="['font-display font-bold transition-colors', isLight ? 'text-navy-900 group-hover:text-navy-700' : 'text-white group-hover:text-gold-300']">
                                    {{ item.label }}
                                </p>
                                <span
                                    v-if="(conditionCounts[item.key] || 0) > 0"
                                    :class="[
                                        'rounded-full border px-2 py-0.5 text-[10px] font-bold',
                                        isLight ? 'bg-gold-100 border-gold-300 text-gold-800' : 'bg-gold-500/15 border-gold-500/30 text-gold-300',
                                    ]"
                                >
                                    {{ conditionCounts[item.key] }} available
                                </span>
                            </div>
                            <p class="text-xs pub-muted">{{ item.desc }}</p>
                        </div>
                    </div>
                    <font-awesome-icon :icon="['fas', 'arrow-right']" :class="['text-xs group-hover:translate-x-1 transition-all shrink-0', isLight ? 'text-slate-400 group-hover:text-gold-600' : 'text-slate-500 group-hover:text-gold-400']" />
                </Link>
            </div>
        </div>
    </section>

    <!-- Tabbed Featured / Latest Showroom -->
    <section class="py-16 sm:py-24 pub-canvas relative">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-8">
                <div>
                    <span class="text-xs font-bold uppercase tracking-[0.22em] pub-accent">Our Showroom</span>
                    <h2 class="mt-2 font-display text-3xl sm:text-4xl font-black pub-heading">
                        {{ showroomHeading }}
                    </h2>
                    <div class="mt-3 gold-divider" />
                </div>
                <Link href="/cars" class="btn-secondary text-sm self-start md:self-auto">
                    <span>View All Inventory</span>
                    <font-awesome-icon :icon="['fas', 'arrow-right']" class="text-xs" />
                </Link>
            </div>

            <!-- Interactive Category Tabs -->
            <div v-if="showroomTabs.length > 1" class="mb-8 flex items-center gap-2 overflow-x-auto scrollbar-hide pb-1">
                <button
                    v-for="tab in showroomTabs"
                    :key="tab.key"
                    type="button"
                    @click="activeShowroomTab = tab.key"
                    :class="[
                        'whitespace-nowrap rounded-full px-4 py-2 text-xs sm:text-sm font-bold transition-all border',
                        resolvedShowroomTab === tab.key
                            ? 'bg-gold-500 text-navy-950 border-gold-500 shadow-[0_0_18px_rgba(246,199,31,0.28)]'
                            : (isLight
                                ? 'bg-white text-navy-900 border-slate-200 hover:border-gold-500 hover:bg-gold-50/40'
                                : 'bg-panel/70 text-slate-200 border-white/10 hover:border-gold-500/40 hover:text-white'),
                    ]"
                >
                    {{ tab.label }}
                </button>
            </div>

            <div v-if="displayCars.length" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                <CarCard v-for="car in displayCars" :key="car.id" :car="car" />
            </div>

            <div v-else class="card-dark p-12 text-center">
                <span class="inline-flex h-16 w-16 items-center justify-center rounded-2xl pub-icon-box text-2xl mb-4">
                    <font-awesome-icon :icon="['fas', 'car-side']" />
                </span>
                <h3 class="font-display text-2xl font-bold pub-heading">Inventory Updating Soon</h3>
                <p class="mt-2 text-sm pub-body max-w-md mx-auto">
                    Our latest vehicles are being prepared for the online showroom. Looking for something specific? Tell us what you want!
                </p>
                <div class="mt-6 flex flex-wrap justify-center gap-3">
                    <Link href="/request-a-car" class="btn-gold text-sm">Request a Car</Link>
                    <a :href="whatsappHref" target="_blank" rel="noopener noreferrer" class="btn-secondary text-sm">Chat on WhatsApp</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Brands Strip -->
    <section v-if="makes.length" class="py-16 pub-band border-y pub-border">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-8">
                <span class="text-xs font-bold uppercase tracking-[0.22em] pub-accent">Popular Makes</span>
                <h2 class="mt-2 font-display text-2xl sm:text-3xl font-black pub-heading">Browse by Brand</h2>
            </div>
            <div class="flex flex-wrap items-center justify-center gap-3">
                <Link
                    v-for="make in makes"
                    :key="make.id"
                    :href="`/cars?make=${make.slug}`"
                    :class="[
                        'group inline-flex items-center gap-2 rounded-xl border px-4 py-2.5 text-sm font-bold transition-all',
                        isLight
                            ? 'border-slate-200 bg-white hover:bg-navy-900 hover:text-gold-400 hover:border-navy-900 text-navy-900 shadow-2xs'
                            : 'border-white/10 bg-panel/80 hover:bg-gold-500 hover:text-navy-950 hover:border-gold-500 text-white',
                    ]"
                >
                    <img v-if="make.logo" :src="make.logo" :alt="make.name" class="h-5 w-5 object-contain" loading="lazy" />
                    <span>{{ make.name }}</span>
                    <span
                        v-if="make.cars_count"
                        :class="[
                            'text-xs font-bold rounded-full px-2 py-0.5 transition-colors',
                            isLight
                                ? 'bg-gold-100 text-navy-900 group-hover:bg-gold-500 group-hover:text-navy-950'
                                : 'bg-gold-400 text-navy-950 group-hover:bg-navy-950 group-hover:text-gold-400',
                        ]"
                    >
                        {{ make.cars_count }}
                    </span>
                </Link>
            </div>
        </div>
    </section>

    <!-- Why Choose Us -->
    <section class="py-16 sm:py-24 pub-canvas">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-12">
                <span class="text-xs font-bold uppercase tracking-[0.22em] pub-accent">The KLG Advantage</span>
                <h2 class="mt-2 font-display text-3xl sm:text-4xl font-black pub-heading">Why Buy From KLG Autos</h2>
                <div class="mt-3 mx-auto gold-divider" />
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <div
                    v-for="item in whyChooseUs"
                    :key="item.title"
                    class="card-dark p-6 hover:border-gold-500/50 transition-colors"
                    data-aos="fade-up"
                >
                    <span class="inline-flex h-12 w-12 items-center justify-center rounded-xl pub-icon-box text-lg">
                        <font-awesome-icon :icon="['fas', item.icon]" />
                    </span>
                    <h3 class="mt-4 font-display text-lg font-bold pub-heading">{{ item.title }}</h3>
                    <p class="mt-2 text-sm pub-body leading-relaxed">{{ item.desc }}</p>
                </div>
            </div>
        </div>
    </section>

    <!-- How Buying Works (3 Steps) -->
    <section class="py-16 sm:py-24 pub-band border-t pub-border">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-12">
                <span class="text-xs font-bold uppercase tracking-[0.22em] pub-accent">Simple Process</span>
                <h2 class="mt-2 font-display text-3xl sm:text-4xl font-black pub-heading">How Buying Works</h2>
                <div class="mt-3 mx-auto gold-divider" />
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div
                    v-for="step in buyingSteps"
                    :key="step.number"
                    class="card-dark p-7 relative overflow-hidden hover:border-gold-500/50 transition-colors"
                    data-aos="fade-up"
                >
                    <span
                        :class="[
                            'font-display text-5xl font-black absolute top-4 right-5 select-none pointer-events-none',
                            isLight ? 'text-navy-900/10' : 'text-gold-500/15',
                        ]"
                    >
                        {{ step.number }}
                    </span>
                    <span class="inline-flex h-12 w-12 items-center justify-center rounded-xl bg-gold-500 text-navy-950 text-lg font-bold shadow-[0_0_20px_rgba(246,199,31,0.22)]">
                        <font-awesome-icon :icon="['fas', step.icon]" />
                    </span>
                    <h3 class="mt-5 font-display text-xl font-bold pub-heading">{{ step.title }}</h3>
                    <p class="mt-2 text-sm pub-body leading-relaxed">{{ step.desc }}</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials (hidden when empty) -->
    <section v-if="testimonials.length" class="py-16 sm:py-24 pub-canvas border-t pub-border">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-12">
                <span class="text-xs font-bold uppercase tracking-[0.22em] pub-accent">Client Feedback</span>
                <h2 class="mt-2 font-display text-3xl sm:text-4xl font-black pub-heading">What Our Buyers Say</h2>
                <div class="mt-3 mx-auto gold-divider" />
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div
                    v-for="t in testimonials"
                    :key="t.id"
                    class="card-dark p-6 flex flex-col justify-between"
                >
                    <div>
                        <div class="flex items-center gap-1 text-gold-500 text-sm mb-3">
                            <font-awesome-icon v-for="n in (t.rating || 5)" :key="n" :icon="['fas', 'star']" />
                        </div>
                        <p class="text-sm pub-body leading-relaxed italic">&ldquo;{{ t.message }}&rdquo;</p>
                    </div>
                    <div class="mt-5 pt-4 border-t pub-border flex items-center gap-3">
                        <img v-if="t.avatar" :src="t.avatar" :alt="t.name" class="h-10 w-10 rounded-full object-cover ring-2 ring-gold-500/40" loading="lazy" />
                        <span v-else class="inline-flex h-10 w-10 items-center justify-center rounded-full pub-icon-box font-bold text-sm">
                            {{ t.name.charAt(0).toUpperCase() }}
                        </span>
                        <div>
                            <p class="font-display font-bold text-sm pub-heading">{{ t.name }}</p>
                            <p v-if="t.occupation" class="text-xs pub-muted">{{ t.occupation }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FAQ Preview Accordion (hidden when empty) -->
    <section
        v-if="faqs.length"
        :class="['py-16 sm:py-24 border-t pub-border', testimonials.length ? 'pub-band' : 'pub-canvas']"
    >
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10">
                <div>
                    <span class="text-xs font-bold uppercase tracking-[0.22em] pub-accent inline-flex items-center gap-1.5">
                        <font-awesome-icon :icon="['fas', 'circle-question']" />
                        <span>Common Questions</span>
                    </span>
                    <h2 class="mt-2 font-display text-3xl sm:text-4xl font-black pub-heading">Frequently Asked Questions</h2>
                    <div class="mt-3 gold-divider" />
                </div>
                <Link href="/faq" class="btn-secondary text-sm self-start sm:self-auto">
                    <span>View All FAQs</span>
                    <font-awesome-icon :icon="['fas', 'arrow-right']" class="text-xs" />
                </Link>
            </div>

            <div class="space-y-3">
                <div
                    v-for="faq in faqs"
                    :key="faq.id"
                    :class="[
                        'rounded-2xl border overflow-hidden transition-colors',
                        isLight ? 'bg-white shadow-2xs' : 'bg-panel/80',
                        openFaqId === faq.id ? 'border-gold-500/50' : (isLight ? 'border-slate-200 hover:border-slate-300' : 'border-white/10 hover:border-white/20'),
                    ]"
                >
                    <button
                        type="button"
                        @click="toggleFaq(faq.id)"
                        :aria-expanded="openFaqId === faq.id"
                        class="w-full flex items-center justify-between gap-4 px-5 sm:px-6 py-4 text-left"
                    >
                        <div class="min-w-0">
                            <span v-if="faq.category" class="block text-[10px] font-bold uppercase tracking-widest pub-accent mb-0.5">
                                {{ faq.category }}
                            </span>
                            <span class="font-display text-base sm:text-lg font-bold pub-heading">
                                {{ faq.question }}
                            </span>
                        </div>
                        <font-awesome-icon
                            :icon="['fas', 'chevron-down']"
                            class="pub-accent text-xs shrink-0 transition-transform duration-200"
                            :class="openFaqId === faq.id ? 'rotate-180' : ''"
                        />
                    </button>
                    <div
                        v-show="openFaqId === faq.id"
                        class="px-5 sm:px-6 pb-5 pt-2 text-sm pub-body leading-relaxed border-t pub-border"
                    >
                        {{ faq.answer }}
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Showroom Contact Strip (Settings-driven) -->
    <section :class="['py-12 border-t pub-border', (faqs.length && testimonials.length) ? 'pub-canvas' : 'pub-band']">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <a
                    v-if="site.phone"
                    :href="`tel:${site.phone_international || site.phone}`"
                    :class="[
                        'rounded-2xl border p-5 flex items-start gap-3.5 transition-all group',
                        isLight ? 'bg-white border-slate-200 hover:border-gold-500 shadow-2xs' : 'bg-panel/75 hover:bg-panel border-white/10 hover:border-gold-500/40',
                    ]"
                >
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl pub-icon-box shrink-0">
                        <font-awesome-icon :icon="['fas', 'phone']" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-wider pub-muted">Call Us</p>
                        <p :class="['mt-0.5 font-display font-bold transition-colors break-words', isLight ? 'text-navy-900 group-hover:text-navy-600' : 'text-white group-hover:text-gold-300']">
                            {{ site.phone }}
                        </p>
                    </div>
                </a>

                <a
                    :href="whatsappHref"
                    target="_blank"
                    rel="noopener noreferrer"
                    :class="[
                        'rounded-2xl border p-5 flex items-start gap-3.5 transition-all group',
                        isLight ? 'bg-white border-slate-200 hover:border-[#25D366] shadow-2xs' : 'bg-panel/75 hover:bg-panel border-white/10 hover:border-[#25D366]/50',
                    ]"
                >
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-[#25D366]/15 border border-[#25D366]/35 text-[#25D366] shrink-0">
                        <font-awesome-icon :icon="['fab', 'whatsapp']" class="text-lg" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-wider pub-muted">WhatsApp</p>
                        <p :class="['mt-0.5 font-display font-bold transition-colors break-words', isLight ? 'text-navy-900 group-hover:text-[#1da851]' : 'text-white group-hover:text-[#25D366]']">
                            {{ site.whatsapp || site.phone || 'Chat with Sales' }}
                        </p>
                    </div>
                </a>

                <div
                    v-if="site.address"
                    :class="[
                        'rounded-2xl border p-5 flex items-start gap-3.5',
                        isLight ? 'bg-white border-slate-200 shadow-2xs' : 'bg-panel/75 border-white/10',
                    ]"
                >
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl pub-icon-box shrink-0">
                        <font-awesome-icon :icon="['fas', 'location-dot']" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-wider pub-muted">Showroom</p>
                        <p class="mt-0.5 text-sm font-semibold pub-heading leading-snug">{{ site.address }}</p>
                        <a
                            v-if="site.map_link"
                            :href="site.map_link"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="mt-1.5 inline-flex items-center gap-1 text-xs font-bold pub-accent hover:underline"
                        >
                            <span>Get Directions</span>
                            <font-awesome-icon :icon="['fas', 'arrow-up-right-from-square']" class="text-[10px]" />
                        </a>
                    </div>
                </div>

                <div
                    v-if="site.hours"
                    :class="[
                        'rounded-2xl border p-5 flex items-start gap-3.5',
                        isLight ? 'bg-white border-slate-200 shadow-2xs' : 'bg-panel/75 border-white/10',
                    ]"
                >
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl pub-icon-box shrink-0">
                        <font-awesome-icon :icon="['fas', 'clock']" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-wider pub-muted">Opening Hours</p>
                        <p class="mt-0.5 text-sm font-semibold pub-heading leading-snug">{{ site.hours }}</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Closing CTA Banner -->
    <section class="relative py-20 bg-gradient-to-r from-navy-950 via-navy-800 to-navy-900 text-white border-t border-gold-500/25 overflow-hidden">
        <div class="absolute right-0 top-0 h-64 w-64 rounded-full bg-gold-500/15 blur-3xl pointer-events-none" />
        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col lg:flex-row items-center justify-between gap-8 text-center lg:text-left">
            <div class="max-w-2xl">
                <h2 class="font-display text-3xl sm:text-4xl font-black text-white">
                    Looking for a Specific Car?
                </h2>
                <p class="mt-3 text-slate-200/90 text-base sm:text-lg">
                    Share your preferred make, model, condition, and budget — our sales team will check availability and reach out promptly.
                </p>
            </div>
            <div class="flex flex-wrap items-center justify-center gap-3 shrink-0">
                <Link href="/request-a-car" class="btn-gold px-7 py-3.5">Request a Car</Link>
                <a :href="whatsappHref" target="_blank" rel="noopener noreferrer" class="btn-outline-light px-7 py-3.5">
                    <font-awesome-icon :icon="['fab', 'whatsapp']" class="text-[#25D366]" />
                    <span>WhatsApp Us</span>
                </a>
            </div>
        </div>
    </section>
</template>
