<script setup>
import Layout from '@/Layouts/Layout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineOptions({ layout: Layout });
</script>

<template>
    <Head title="Page Not Found" />
    <section class="py-24 sm:py-32 bg-obsidian relative overflow-hidden">
        <div class="absolute inset-0 showroom-grid-bg opacity-60 pointer-events-none" />
        <div class="relative max-w-xl mx-auto px-4 text-center">
            <span class="inline-flex h-16 w-16 items-center justify-center rounded-2xl bg-gold-500/15 border border-gold-500/35 text-gold-400 text-2xl mb-6 gold-glow-sm">
                <font-awesome-icon :icon="['fas', 'car-side']" />
            </span>
            <p class="text-sm font-bold uppercase tracking-widest text-gold-400">Error 404</p>
            <h1 class="mt-2 font-display text-4xl sm:text-5xl font-black text-white">Page Not Found</h1>
            <p class="mt-4 text-slate-300">
                The page or vehicle you are looking for may have been moved, sold, or removed.
            </p>
            <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                <Link href="/cars" class="btn-gold">Browse Inventory</Link>
                <Link href="/" class="btn-secondary">Back to Home</Link>
            </div>
        </div>
    </section>
</template>
