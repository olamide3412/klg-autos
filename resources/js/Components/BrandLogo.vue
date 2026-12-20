<script setup>
import { ref, computed, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';

const props = defineProps({
    variant: {
        type: String,
        default: 'dark', // 'dark' (navy text for light bg) | 'light' (white text for dark bg)
    },
    size: {
        type: String,
        default: 'md', // 'sm' | 'md' | 'lg'
    },
    compact: {
        type: Boolean,
        default: false,
    },
});

const page = usePage();
const imgError = ref(false);

const logoUrl = computed(() => {
    const site = page.props.site || {};
    if (props.variant === 'light') {
        return site.logo_light_url || site.logo_url || '';
    }
    return site.logo_url || site.logo_light_url || '';
});

watch(logoUrl, () => {
    imgError.value = false;
});

const siteName = computed(() => page.props.site?.name || 'KLG Autos');

const circleSize = computed(() => {
    if (props.compact) {
        return 'h-9 w-9 p-1';
    }
    return ({
        sm: 'h-10 w-10 p-1',
        md: 'h-12 w-12 sm:h-14 sm:w-14 p-1.5',
        lg: 'h-20 w-20 p-2',
    }[props.size] || 'h-12 w-12 sm:h-14 sm:w-14 p-1.5');
});

const textSize = computed(() => ({
    sm: 'text-lg',
    md: 'text-2xl',
    lg: 'text-3xl',
}[props.size] || 'text-2xl'));
</script>

<template>
    <span
        v-if="logoUrl && !imgError"
        :class="[
            circleSize,
            'inline-flex items-center justify-center rounded-full bg-white overflow-hidden shrink-0 transition-transform',
            variant === 'light'
                ? 'ring-2 ring-gold-500/45 shadow-md'
                : 'ring-1 ring-slate-200/90 shadow-sm',
        ]"
    >
        <img
            :src="logoUrl"
            :alt="siteName"
            @error="imgError = true"
            class="h-full w-full object-contain rounded-full"
        />
    </span>
    <span
        v-else
        :class="[textSize, 'inline-flex items-center gap-1.5 font-display font-black tracking-tight leading-none select-none']"
    >
        <span
            class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-navy-900 text-gold-500 ring-1 ring-gold-500/40"
            :class="{ 'bg-gold-500/15': variant === 'light' }"
        >
            <font-awesome-icon :icon="['fas', 'crown']" class="text-xs" />
        </span>
        <span v-if="!compact" class="inline-flex items-baseline gap-1">
            <span :class="variant === 'light' ? 'text-white' : 'text-navy-900'">KLG</span>
            <span :class="variant === 'light' ? 'text-gold-500' : 'text-gold-600'">AUTOS</span>
        </span>
    </span>
</template>
