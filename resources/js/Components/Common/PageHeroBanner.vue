<script setup>
defineProps({
    eyebrow: { type: String, default: '' },
    title: { type: String, required: true },
    subtitle: { type: String, default: '' },
});
</script>

<template>
    <section class="relative bg-gradient-to-b from-navy-950 via-showroom to-obsidian text-white overflow-hidden border-b border-white/10">
        <div class="absolute inset-0 showroom-grid-bg opacity-70 pointer-events-none" />
        <div class="absolute -top-24 right-0 h-80 w-80 rounded-full bg-gold-500/12 blur-3xl pointer-events-none" />
        <div class="absolute -bottom-24 left-1/4 h-72 w-72 rounded-full bg-navy-500/20 blur-3xl pointer-events-none" />
        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20">
            <div class="max-w-3xl">
                <span v-if="eyebrow" class="inline-flex items-center gap-2 rounded-full bg-gold-500/10 border border-gold-500/30 px-3.5 py-1 text-xs font-bold uppercase tracking-[0.22em] text-gold-400 mb-4">
                    <span class="h-1.5 w-1.5 rounded-full bg-gold-400" />
                    <span>{{ eyebrow }}</span>
                </span>
                <h1 class="font-display text-3xl sm:text-5xl font-black tracking-tight leading-tight text-white">
                    {{ title }}
                </h1>
                <div class="mt-4 gold-divider" />
                <p v-if="subtitle" class="mt-4 text-base sm:text-lg text-slate-300 leading-relaxed">
                    {{ subtitle }}
                </p>
            </div>
        </div>
    </section>
</template>
