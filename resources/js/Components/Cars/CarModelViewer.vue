<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import { usePage } from '@inertiajs/vue3';

const props = defineProps({
    src: { type: String, required: true },
    poster: { type: String, default: '' },
    alt: { type: String, default: 'Interactive 3D vehicle model' },
    heightClass: { type: String, default: 'h-[360px] sm:h-[460px]' },
    variant: { type: String, default: 'card' }, // 'hero' | 'card'
    surface: { type: String, default: 'auto' }, // 'auto' | 'dark'
    smartAutoLoad: { type: Boolean, default: false },
    eager: { type: Boolean, default: false },
});

const page = usePage();
const isDaylight = computed(() => props.surface === 'auto' && page.props.site?.public_theme === 'light');

const containerRef = ref(null);
const viewerRef = ref(null);
const isActivated = ref(false);
const isLibraryReady = ref(false);
const isLoaded = ref(false);
const hasError = ref(false);
const autoRotate = ref(true);
const variants = ref([]);
const selectedVariant = ref('');
const activeAngle = ref('hero');

let observer = null;
let idleHandle = null;
let deferTimer = null;

const cameraPresets = [
    { key: 'hero', label: '3/4 View', orbit: '38deg 74deg 105%' },
    { key: 'side', label: 'Side', orbit: '90deg 80deg 108%' },
    { key: 'rear', label: 'Rear', orbit: '215deg 74deg 105%' },
    { key: 'top', label: 'Top', orbit: '30deg 32deg 112%' },
];

const swatchColor = (name) => {
    const lower = String(name || '').toLowerCase();
    if (lower.includes('carmine') || lower.includes('red') || lower.includes('crimson')) return '#b91c1c';
    if (lower.includes('pearl') || lower.includes('white') || lower.includes('silver')) return '#e2e8f0';
    if (lower.includes('graphite') || lower.includes('black') || lower.includes('dark') || lower.includes('carbon')) return '#334155';
    if (lower.includes('blue') || lower.includes('navy')) return '#1c54d4';
    if (lower.includes('gold') || lower.includes('yellow')) return '#f6c71f';
    return '#94a3b8';
};

const shouldAutoLoadNow = () => {
    if (typeof window === 'undefined') return false;
    const isDesktop = window.innerWidth >= 768;
    const conn = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
    const saveData = Boolean(conn?.saveData);
    const slowNet = ['slow-2g', '2g'].includes(conn?.effectiveType || '');
    return isDesktop && !saveData && !slowNet;
};

const activate = async () => {
    if (isActivated.value) return;
    isActivated.value = true;
    hasError.value = false;
    try {
        await import('@google/model-viewer');
        isLibraryReady.value = true;
    } catch (e) {
        hasError.value = true;
    }
};

const onModelLoad = () => {
    isLoaded.value = true;
    hasError.value = false;
    const el = viewerRef.value;
    if (el && Array.isArray(el.availableVariants) && el.availableVariants.length > 0) {
        variants.value = el.availableVariants;
        selectedVariant.value = el.variantName || el.availableVariants[0];
    } else {
        variants.value = [];
        selectedVariant.value = '';
    }
};

const onModelError = () => {
    hasError.value = true;
    isLoaded.value = false;
};

const setCameraPreset = (preset) => {
    const el = viewerRef.value;
    if (!el) return;
    activeAngle.value = preset.key;
    el.cameraOrbit = preset.orbit;
};

const selectVariant = (name) => {
    const el = viewerRef.value;
    selectedVariant.value = name;
    if (el) {
        el.variantName = name || null;
    }
};

const resetView = () => {
    const el = viewerRef.value;
    if (!el) return;
    activeAngle.value = 'hero';
    el.cameraOrbit = '38deg 74deg 105%';
    el.cameraTarget = 'auto auto auto';
    el.fieldOfView = 'auto';
};

watch(() => props.src, () => {
    isLoaded.value = false;
    hasError.value = false;
    variants.value = [];
    selectedVariant.value = '';
});

onMounted(() => {
    if (!props.smartAutoLoad) return;
    if (!shouldAutoLoadNow()) return;

    if (props.eager) {
        if (typeof window !== 'undefined' && typeof window.requestIdleCallback === 'function') {
            idleHandle = window.requestIdleCallback(() => {
                idleHandle = null;
                activate();
            }, { timeout: 900 });
        } else {
            deferTimer = setTimeout(() => {
                deferTimer = null;
                activate();
            }, 250);
        }
        return;
    }

    if (containerRef.value && typeof IntersectionObserver !== 'undefined') {
        observer = new IntersectionObserver((entries) => {
            if (entries.some((e) => e.isIntersecting)) {
                activate();
                observer?.disconnect();
            }
        }, { rootMargin: '120px' });
        observer.observe(containerRef.value);
    }
});

onUnmounted(() => {
    observer?.disconnect();
    if (idleHandle !== null && typeof window !== 'undefined' && typeof window.cancelIdleCallback === 'function') {
        window.cancelIdleCallback(idleHandle);
        idleHandle = null;
    }
    if (deferTimer !== null) {
        clearTimeout(deferTimer);
        deferTimer = null;
    }
});

const isHero = computed(() => props.variant === 'hero');
</script>

<template>
    <div
        ref="containerRef"
        :class="[
            'relative w-full overflow-hidden select-none',
            isDaylight
                ? 'rounded-2xl bg-gradient-to-b from-slate-100 via-white to-navy-50 border border-slate-200 shadow-xl'
                : (isHero
                    ? 'rounded-3xl bg-gradient-to-b from-navy-900/70 via-showroom/80 to-obsidian border border-gold-500/25 shadow-[0_24px_80px_rgba(0,0,0,0.65)]'
                    : 'rounded-2xl bg-gradient-to-b from-navy-900/80 via-showroom to-obsidian border border-gold-500/20 shadow-2xl'),
            heightClass,
        ]"
    >
        <!-- Ambient showroom spotlights -->
        <div
            :class="[
                'absolute -top-24 left-1/2 -translate-x-1/2 h-64 w-3/4 rounded-full blur-3xl pointer-events-none',
                isDaylight ? 'bg-navy-100/60' : 'bg-navy-400/20',
            ]"
        />
        <div
            :class="[
                'absolute -bottom-16 left-1/2 -translate-x-1/2 h-40 w-4/5 rounded-full blur-3xl pointer-events-none',
                isDaylight ? 'bg-gold-200/40' : 'bg-gold-500/18',
            ]"
        />
        <!-- Subtle floor turntable ring -->
        <div
            :class="[
                'absolute bottom-8 left-1/2 -translate-x-1/2 w-[72%] h-14 rounded-[100%] border bg-gradient-to-r from-transparent to-transparent pointer-events-none',
                isDaylight ? 'border-gold-500/35 via-gold-500/10' : 'border-gold-500/20 via-gold-500/5',
            ]"
        />

        <!-- Poster / Tap-to-Load state (mobile, slow network, or non-auto) -->
        <div
            v-if="!isActivated"
            class="absolute inset-0 flex flex-col items-center justify-center text-center p-6"
        >
            <img
                v-if="poster"
                :src="poster"
                :alt="alt"
                :loading="eager ? 'eager' : 'lazy'"
                :fetchpriority="eager ? 'high' : 'auto'"
                class="absolute inset-0 h-full w-full object-cover opacity-75 transition-transform duration-700 hover:scale-105"
            />
            <div
                v-if="poster || !isDaylight"
                class="absolute inset-0 bg-gradient-to-t from-obsidian/90 via-obsidian/40 to-obsidian/30"
            />
            <div class="relative z-10 flex flex-col items-center max-w-sm">
                <span class="inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-gold-500 text-navy-950 text-2xl gold-glow mb-3">
                    <font-awesome-icon :icon="['fas', 'cube']" />
                </span>
                <p
                    :class="[
                        'font-display text-lg sm:text-xl font-extrabold',
                        isDaylight && !poster ? 'text-navy-900' : 'text-white drop-shadow',
                    ]"
                >
                    Interactive 3D Showroom
                </p>
                <p
                    :class="[
                        'mt-1 text-xs sm:text-sm',
                        isDaylight && !poster ? 'text-slate-600' : 'text-slate-200/90',
                    ]"
                >
                    Tap to load the 3D model, switch paint colours, and spin 360&deg;.
                </p>
                <button type="button" @click="activate" class="btn-gold mt-4 text-sm px-6 py-2.5">
                    <font-awesome-icon :icon="['fas', 'play']" class="text-xs" />
                    <span>Explore in 3D</span>
                </button>
            </div>
        </div>

        <!-- Active 3D Stage -->
        <template v-else>
            <!-- Smooth loading overlay showing poster underneath -->
            <div
                v-if="!isLoaded && !hasError"
                :class="[
                    'absolute inset-0 z-10 flex flex-col items-center justify-center backdrop-blur-xs gap-3 transition-opacity duration-300',
                    isDaylight ? 'bg-white/75 text-navy-900' : 'bg-obsidian/70 text-white',
                ]"
            >
                <img
                    v-if="poster"
                    :src="poster"
                    :alt="alt"
                    class="absolute inset-0 h-full w-full object-cover opacity-35"
                />
                <div class="relative z-10 flex flex-col items-center gap-2.5">
                    <span
                        :class="[
                            'inline-flex h-12 w-12 items-center justify-center rounded-full border',
                            isDaylight ? 'bg-white/95 border-gold-500/60 shadow-md' : 'bg-navy-900/90 border-gold-500/40',
                        ]"
                    >
                        <font-awesome-icon :icon="['fas', 'spinner']" :class="['text-xl animate-spin', isDaylight ? 'text-navy-900' : 'text-gold-400']" />
                    </span>
                    <span :class="['text-xs sm:text-sm font-semibold tracking-wide', isDaylight ? 'text-navy-900' : 'text-slate-100']">
                        Loading 3D Showroom&hellip;
                    </span>
                </div>
            </div>

            <!-- Error fallback -->
            <div
                v-if="hasError"
                :class="['absolute inset-0 z-10 flex flex-col items-center justify-center text-center p-6', isDaylight ? 'text-slate-700' : 'text-slate-200']"
            >
                <font-awesome-icon :icon="['fas', 'triangle-exclamation']" :class="['text-3xl mb-3', isDaylight ? 'text-gold-600' : 'text-gold-400']" />
                <p :class="['font-display font-bold', isDaylight ? 'text-navy-900' : 'text-white']">3D Model Unavailable</p>
                <p :class="['mt-1 text-sm max-w-sm', isDaylight ? 'text-slate-600' : 'text-slate-300']">
                    The 3D file could not be loaded right now. Please inspect the photo gallery instead.
                </p>
            </div>

            <!-- Top-left live drag hint -->
            <div
                v-if="isLoaded && !hasError"
                :class="[
                    'absolute top-3.5 left-3.5 z-20 inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-[11px] font-semibold backdrop-blur-md pointer-events-none',
                    isDaylight ? 'bg-white/85 border-slate-200 text-navy-900 shadow-xs' : 'bg-obsidian/75 border-white/15 text-slate-200',
                ]"
            >
                <span :class="['h-2 w-2 rounded-full animate-pulse', isDaylight ? 'bg-gold-600' : 'bg-gold-400']" />
                <span>Drag to rotate &bull; Scroll to zoom</span>
            </div>

            <!-- Top-right paint variant swatches -->
            <div
                v-if="isLoaded && !hasError && variants.length > 0"
                :class="[
                    'absolute top-3.5 right-3.5 z-20 flex items-center gap-1.5 rounded-full border px-2.5 py-1.5 backdrop-blur-md',
                    isDaylight ? 'bg-white/90 border-slate-200 shadow-xs' : 'bg-obsidian/80 border-white/15',
                ]"
            >
                <span :class="['hidden sm:inline text-[11px] font-semibold pl-1 pr-0.5', isDaylight ? 'text-slate-600' : 'text-slate-300']">Paint:</span>
                <button
                    v-for="v in variants"
                    :key="v"
                    type="button"
                    @click="selectVariant(v)"
                    :title="v"
                    :aria-label="`Switch paint to ${v}`"
                    :class="[
                        'inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[11px] font-semibold transition-all',
                        selectedVariant === v
                            ? 'bg-gold-500 text-navy-950 shadow-xs'
                            : (isDaylight ? 'text-navy-900 hover:bg-slate-100' : 'text-slate-200 hover:bg-white/10'),
                    ]"
                >
                    <span
                        :class="['h-3 w-3 rounded-full border shrink-0', isDaylight ? 'border-slate-300' : 'border-white/40']"
                        :style="{ backgroundColor: swatchColor(v) }"
                    />
                    <span class="hidden md:inline">{{ v.split(' ')[0] }}</span>
                </button>
            </div>

            <model-viewer
                v-if="isLibraryReady && !hasError"
                ref="viewerRef"
                :src="src"
                :poster="poster || undefined"
                :alt="alt"
                camera-controls
                :auto-rotate="autoRotate ? '' : null"
                rotation-per-second="14deg"
                camera-orbit="38deg 74deg 105%"
                min-camera-orbit="auto 25deg auto"
                max-camera-orbit="auto 88deg auto"
                shadow-intensity="1.4"
                shadow-softness="0.85"
                environment-image="neutral"
                exposure="1.15"
                tone-mapping="aces"
                interaction-prompt="none"
                ar
                class="w-full h-full block transition-opacity duration-500"
                :class="isLoaded ? 'opacity-100' : 'opacity-0'"
                @load="onModelLoad"
                @error="onModelError"
            />

            <!-- Bottom HUD controls -->
            <div
                v-if="isLoaded && !hasError"
                class="absolute bottom-3.5 inset-x-3.5 z-20 flex flex-wrap items-center justify-between gap-2 pointer-events-none"
            >
                <!-- Camera angle pills -->
                <div
                    :class="[
                        'flex items-center gap-1 rounded-xl border p-1 backdrop-blur-md pointer-events-auto',
                        isDaylight ? 'bg-white/90 border-slate-200 shadow-xs' : 'bg-obsidian/80 border-white/15',
                    ]"
                >
                    <button
                        v-for="preset in cameraPresets"
                        :key="preset.key"
                        type="button"
                        @click="setCameraPreset(preset)"
                        :class="[
                            'rounded-lg px-2.5 py-1 text-[11px] font-bold transition-colors',
                            activeAngle === preset.key
                                ? 'bg-gold-500 text-navy-950'
                                : (isDaylight ? 'text-navy-900 hover:bg-slate-100' : 'text-slate-300 hover:text-white hover:bg-white/10'),
                        ]"
                    >
                        {{ preset.label }}
                    </button>
                </div>

                <!-- Spin & Reset -->
                <div class="flex items-center gap-1.5 pointer-events-auto">
                    <button
                        type="button"
                        @click="autoRotate = !autoRotate"
                        :class="[
                            'inline-flex items-center gap-1.5 rounded-xl px-3 py-1.5 text-[11px] font-semibold backdrop-blur-md border transition-colors',
                            isDaylight ? 'bg-white/90 hover:bg-navy-50 text-navy-900 border-slate-200 shadow-xs' : 'bg-obsidian/80 hover:bg-navy-800 text-white border-white/15',
                        ]"
                    >
                        <font-awesome-icon :icon="['fas', 'compass']" :class="autoRotate ? (isDaylight ? 'text-gold-600' : 'text-gold-400') : 'text-slate-400'" />
                        <span class="hidden sm:inline">{{ autoRotate ? 'Spin On' : 'Spin Off' }}</span>
                    </button>
                    <button
                        type="button"
                        @click="resetView"
                        :class="[
                            'inline-flex items-center gap-1.5 rounded-xl px-3 py-1.5 text-[11px] font-semibold backdrop-blur-md border transition-colors',
                            isDaylight ? 'bg-white/90 hover:bg-navy-50 text-navy-900 border-slate-200 shadow-xs' : 'bg-obsidian/80 hover:bg-navy-800 text-white border-white/15',
                        ]"
                    >
                        <font-awesome-icon :icon="['fas', 'rotate-left']" :class="isDaylight ? 'text-gold-600' : 'text-gold-400'" />
                        <span>Reset</span>
                    </button>
                </div>
            </div>
        </template>
    </div>
</template>
