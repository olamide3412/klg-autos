<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { formatNGN, formatMileage, conditionLabel } from '@/Utils/formatCurrency';

const props = defineProps({
    car: { type: Object, required: true },
});

const isLight = computed(() => usePage().props.site?.public_theme === 'light');

const imageUrl = computed(() => {
    if (props.car.primary_image_url) return props.car.primary_image_url;
    if (props.car.images?.length) return props.car.images[0].path;
    return '';
});

const photoCount = computed(() => props.car.images?.length || 0);

const conditionBadgeClass = computed(() => ({
    new: 'bg-emerald-500/95 text-white',
    foreign_used: 'bg-navy-600/95 text-white border border-white/15',
    nigerian_used: 'bg-slate-800/95 text-slate-100 border border-white/15',
}[props.car.condition] || 'bg-navy-800 text-white'));
</script>

<template>
    <Link
        :href="`/cars/${car.slug}`"
        :class="[
            'group flex flex-col rounded-2xl border overflow-hidden hover:-translate-y-1.5 transition-all duration-300',
            isLight
                ? 'bg-white border-slate-200/90 shadow-[0_8px_28px_rgba(5,10,48,0.06)] hover:border-gold-500 hover:shadow-[0_16px_40px_rgba(5,10,48,0.12)]'
                : 'bg-panel/85 border-white/10 shadow-[0_12px_36px_rgba(0,0,0,0.4)] hover:border-gold-500/50 hover:shadow-[0_18px_48px_rgba(246,199,31,0.12)]',
        ]"
    >
        <!-- Thumbnail -->
        <div :class="['relative aspect-[16/10] overflow-hidden', isLight ? 'bg-slate-100' : 'bg-showroom']">
            <img
                v-if="imageUrl"
                :src="imageUrl"
                :alt="car.title"
                loading="lazy"
                width="640"
                height="400"
                class="h-full w-full object-cover group-hover:scale-105 transition-transform duration-500"
            />
            <div
                v-else
                :class="[
                    'h-full w-full flex flex-col items-center justify-center bg-gradient-to-br gap-2',
                    isLight
                        ? 'from-navy-50 via-slate-100 to-navy-100 text-navy-300'
                        : 'from-navy-900 via-showroom to-obsidian text-gold-500/30',
                ]"
            >
                <font-awesome-icon :icon="['fas', 'car-side']" class="text-5xl" />
                <span :class="['text-[11px] font-semibold uppercase tracking-widest', isLight ? 'text-slate-500' : 'text-slate-400']">
                    Photo Coming Soon
                </span>
            </div>

            <div
                v-if="!isLight"
                class="absolute inset-x-0 bottom-0 h-16 bg-gradient-to-t from-panel/90 to-transparent pointer-events-none"
            />

            <!-- Top-left badges -->
            <div class="absolute top-3 left-3 flex flex-wrap gap-1.5">
                <span :class="['rounded-md px-2.5 py-1 text-[11px] font-bold tracking-wide uppercase backdrop-blur-sm', conditionBadgeClass]">
                    {{ conditionLabel(car.condition) }}
                </span>
                <span v-if="car.is_featured" class="rounded-md bg-gold-500 px-2 py-1 text-[11px] font-extrabold text-navy-950 uppercase shadow-xs">
                    Featured
                </span>
            </div>

            <!-- Top-right 3D badge -->
            <span
                v-if="car.model_3d_path"
                class="absolute top-3 right-3 inline-flex items-center gap-1 rounded-md bg-obsidian/85 border border-gold-500/40 text-gold-400 px-2.5 py-1 text-[11px] font-bold backdrop-blur-sm"
            >
                <font-awesome-icon :icon="['fas', 'cube']" />
                <span>3D</span>
            </span>

            <!-- Bottom-right photo count badge -->
            <span
                v-if="photoCount > 1"
                class="absolute bottom-2.5 right-2.5 inline-flex items-center gap-1 rounded-md bg-obsidian/80 border border-white/15 px-2 py-0.5 text-[11px] font-semibold text-slate-200 backdrop-blur-sm"
            >
                <font-awesome-icon :icon="['fas', 'images']" class="text-gold-400 text-[10px]" />
                <span>{{ photoCount }}</span>
            </span>

            <!-- Status overlay -->
            <div
                v-if="car.status !== 'available'"
                class="absolute inset-0 bg-obsidian/70 backdrop-blur-[2px] flex items-center justify-center"
            >
                <span class="rounded-full bg-gold-500 text-navy-950 px-4 py-1 text-xs font-extrabold uppercase tracking-widest shadow-lg">
                    {{ car.status }}
                </span>
            </div>
        </div>

        <!-- Details -->
        <div class="flex flex-1 flex-col p-5">
            <p :class="['text-[11px] font-bold uppercase tracking-widest', isLight ? 'text-gold-700' : 'text-gold-400/90']">
                {{ car.make?.name }} <span v-if="car.body_type" :class="isLight ? 'text-slate-500' : 'text-slate-400'">&bull; {{ car.body_type }}</span>
            </p>
            <h3 :class="['mt-1 font-display text-lg font-bold transition-colors line-clamp-1', isLight ? 'text-navy-900 group-hover:text-navy-600' : 'text-white group-hover:text-gold-300']">
                {{ car.title }}
            </h3>
            <p :class="['mt-2 font-display text-2xl font-black', isLight ? 'text-navy-900' : 'text-gold-400']">
                {{ formatNGN(car.price) }}
            </p>

            <!-- Quick specs -->
            <div :class="['mt-4 pt-3.5 border-t grid grid-cols-3 gap-2 text-xs', isLight ? 'border-slate-100 text-slate-600' : 'border-white/10 text-slate-300']">
                <div class="flex items-center gap-1.5 truncate">
                    <font-awesome-icon :icon="['fas', 'calendar']" :class="['shrink-0', isLight ? 'text-gold-600' : 'text-gold-400/80']" />
                    <span class="truncate">{{ car.year }}</span>
                </div>
                <div class="flex items-center gap-1.5 truncate">
                    <font-awesome-icon :icon="['fas', 'road']" :class="['shrink-0', isLight ? 'text-gold-600' : 'text-gold-400/80']" />
                    <span class="truncate">{{ formatMileage(car.mileage) }}</span>
                </div>
                <div class="flex items-center gap-1.5 truncate">
                    <font-awesome-icon :icon="['fas', 'gears']" :class="['shrink-0', isLight ? 'text-gold-600' : 'text-gold-400/80']" />
                    <span class="truncate">{{ car.transmission || 'Auto' }}</span>
                </div>
            </div>
        </div>
    </Link>
</template>
