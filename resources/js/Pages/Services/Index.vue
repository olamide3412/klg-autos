<script setup>
import { Link } from '@inertiajs/vue3';
import Layout from '@/Layouts/Layout.vue';
import SeoHead from '@/Components/SeoHead.vue';
import PageHeroBanner from '@/Components/Common/PageHeroBanner.vue';

defineOptions({ layout: Layout });

defineProps({
    services: { type: Array, default: () => [] },
    seo: { type: Object, default: () => ({}) },
});
</script>

<template>
    <SeoHead :seo="seo" />

    <PageHeroBanner
        eyebrow="What We Do"
        title="Our Services"
        subtitle="Focused strictly on what we do best: quality car sales, interactive showroom viewing, and dedicated customer support."
    />

    <section class="py-16 sm:py-20 bg-obsidian">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <div
                v-for="service in services"
                :key="service.id"
                class="card-dark p-7 sm:p-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start hover:border-gold-500/35 transition-colors"
            >
                <div class="lg:col-span-7">
                    <span class="inline-flex h-12 w-12 items-center justify-center rounded-xl bg-gold-500/15 border border-gold-500/35 text-gold-400 text-xl mb-4">
                        <font-awesome-icon :icon="['fas', service.icon || 'car']" />
                    </span>
                    <h2 class="font-display text-2xl sm:text-3xl font-black text-white">
                        {{ service.name }}
                    </h2>
                    <div class="mt-3 gold-divider" />
                    <p class="mt-4 text-slate-300 leading-relaxed">
                        {{ service.body || service.summary }}
                    </p>
                    <div v-if="service.benefits?.length" class="mt-6">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-gold-400 mb-3">What&rsquo;s Included</h3>
                        <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <li v-for="b in service.benefits" :key="b" class="flex items-start gap-2 text-sm text-slate-200">
                                <font-awesome-icon :icon="['fas', 'circle-check']" class="text-gold-400 mt-0.5 shrink-0" />
                                <span>{{ b }}</span>
                            </li>
                        </ul>
                    </div>
                </div>
                <div v-if="service.process?.length" class="lg:col-span-5 rounded-2xl bg-showroom border border-white/10 p-6">
                    <h3 class="font-display font-bold text-white mb-4">How It Works</h3>
                    <ol class="space-y-3.5">
                        <li v-for="(step, sIdx) in service.process" :key="step" class="flex items-start gap-3 text-sm text-slate-300">
                            <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-gold-500 text-navy-950 text-xs font-extrabold shrink-0">
                                {{ sIdx + 1 }}
                            </span>
                            <span>{{ step }}</span>
                        </li>
                    </ol>
                </div>
            </div>

            <div class="rounded-3xl bg-gradient-to-r from-navy-900 via-navy-800 to-navy-900 border border-gold-500/30 text-white p-8 sm:p-12 flex flex-col md:flex-row items-center justify-between gap-6 text-center md:text-left">
                <div>
                    <h2 class="font-display text-2xl sm:text-3xl font-black">Ready to Find Your Next Car?</h2>
                    <p class="mt-2 text-slate-300">Explore our showroom inventory or tell us the exact car you want.</p>
                </div>
                <div class="flex flex-wrap justify-center gap-3 shrink-0">
                    <Link href="/cars" class="btn-gold">Browse Cars</Link>
                    <Link href="/request-a-car" class="btn-outline-light">Request a Car</Link>
                </div>
            </div>
        </div>
    </section>
</template>
