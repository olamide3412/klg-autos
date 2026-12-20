<script setup>
import { computed } from 'vue';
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
const logoUrl = computed(() => {
    if (props.variant === 'light' && page.props.site?.logo_light_url) {
        return page.props.site.logo_light_url;
    }
    return page.props.site?.logo_url || '';
});
const siteName = computed(() => page.props.site?.name || 'KLG Autos');

const imgHeight = computed(() => ({
    sm: 'h-8',
    md: 'h-10',
    lg: 'h-12',
}[props.size] || 'h-10'));

const textSize = computed(() => ({
    sm: 'text-lg',
    md: 'text-2xl',
    lg: 'text-3xl',
}[props.size] || 'text-2xl'));
</script>

<template>
    <img
        v-if="logoUrl && !compact"
        :src="logoUrl"
        :alt="siteName"
        :class="[imgHeight, 'w-auto object-contain']"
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
