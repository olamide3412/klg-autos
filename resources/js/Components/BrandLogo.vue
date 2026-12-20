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

const imgHeight = computed(() => ({
    sm: 'h-9 max-w-[150px]',
    md: 'h-11 sm:h-12 max-w-[190px]',
    lg: 'h-16 max-w-[220px]',
}[props.size] || 'h-11 sm:h-12 max-w-[190px]'));

const textSize = computed(() => ({
    sm: 'text-lg',
    md: 'text-2xl',
    lg: 'text-3xl',
}[props.size] || 'text-2xl'));
</script>

<template>
    <img
        v-if="logoUrl && !imgError && !compact"
        :src="logoUrl"
        :alt="siteName"
        @error="imgError = true"
        :class="[imgHeight, 'w-auto shrink-0 object-contain']"
    />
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
