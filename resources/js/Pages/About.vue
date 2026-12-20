<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import Layout from '@/Layouts/Layout.vue';
import SeoHead from '@/Components/SeoHead.vue';
import PageHeroBanner from '@/Components/Common/PageHeroBanner.vue';

defineOptions({ layout: Layout });

defineProps({
    stats: { type: Object, default: () => ({}) },
    seo: { type: Object, default: () => ({}) },
});

const page = usePage();
const site = computed(() => page.props.site || {});
const ceo = computed(() => site.value.ceo || {});
</script>

<template>
    <SeoHead :seo="seo" />

    <PageHeroBanner
        eyebrow="About Us"
        :title="`About ${site.name || 'KLG Autos'}`"
        subtitle="A trusted automobile dealership under KLG Limited, offering brand new, foreign used, and Nigerian used vehicles."
    />

    <!-- Story & Mission -->
    <section class="py-16 sm:py-20 bg-obsidian">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-12 items-start">
            <div class="lg:col-span-7 space-y-5">
                <span class="text-xs font-bold uppercase tracking-[0.22em] text-gold-400">Who We Are</span>
                <h2 class="font-display text-3xl sm:text-4xl font-black text-white">
                    Quality Vehicles. Honest Dealings.
                </h2>
                <div class="gold-divider" />
                <p class="text-slate-300 leading-relaxed">
                    <strong class="text-white">{{ site.name || 'KLG Autos' }}</strong> operates as part of
                    <strong class="text-white">{{ site.parent_brand || "KLG Limited (King Leo's Grandeur Limited)" }}</strong>,
                    bringing a modern, trustworthy experience to buying automobiles in Nigeria.
                </p>
                <p class="text-slate-300 leading-relaxed">
                    We stock a carefully selected range of <strong class="text-white">brand new</strong>, <strong class="text-white">foreign used</strong>,
                    and <strong class="text-white">Nigerian used</strong> cars across leading global makes and models. Whether you are buying
                    your first saloon or upgrading to a luxury SUV, our team focuses on verified specifications, transparent
                    Naira pricing, and relaxed in-person inspections.
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 pt-4">
                    <div class="card-dark p-6">
                        <h3 class="font-display font-bold text-gold-400 text-lg">Our Mission</h3>
                        <p class="mt-2 text-sm text-slate-300 leading-relaxed">
                            To make owning a dependable, quality vehicle straightforward and transparent through inspected inventory, clear communication, and attentive showroom support.
                        </p>
                    </div>
                    <div class="card-dark p-6">
                        <h3 class="font-display font-bold text-gold-400 text-lg">Our Vision</h3>
                        <p class="mt-2 text-sm text-slate-300 leading-relaxed">
                            To be one of Nigeria&rsquo;s most respected automobile dealerships, recognized for integrity, modern digital showcasing, and lasting customer relationships.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Stats -->
            <div class="lg:col-span-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-4">
                <div class="rounded-2xl bg-gradient-to-br from-navy-800 to-navy-950 text-white p-7 border border-gold-500/35 gold-glow-sm">
                    <p class="font-display text-4xl font-black text-gold-400">3</p>
                    <p class="mt-1 font-display font-bold text-lg">Vehicle Conditions</p>
                    <p class="mt-1 text-sm text-slate-300">Brand New, Foreign Used, and Nigerian Used options under one roof.</p>
                </div>
                <div class="card-dark p-7">
                    <p class="font-display text-4xl font-black text-gold-400">{{ stats.makes_count || '10+' }}</p>
                    <p class="mt-1 font-display font-bold text-lg text-white">Trusted Global Makes</p>
                    <p class="mt-1 text-sm text-slate-300">Toyota, Lexus, Mercedes-Benz, Honda, Hyundai, Kia, and more.</p>
                </div>
                <div class="card-dark p-7">
                    <p class="font-display text-4xl font-black text-gold-400">100%</p>
                    <p class="mt-1 font-display font-bold text-lg text-white">Inspection Welcome</p>
                    <p class="mt-1 text-sm text-slate-300">Visit our showroom and bring your mechanic before you buy.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- CEO / MD Block (editable in Settings -> About / CEO) -->
    <section class="py-16 sm:py-20 bg-showroom border-t border-white/10">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="card-dark border-gold-500/25 p-8 sm:p-12 grid grid-cols-1 md:grid-cols-12 gap-8 items-center">
                <div class="md:col-span-4 flex justify-center">
                    <div class="w-56 aspect-[4/5] rounded-2xl overflow-hidden bg-navy-950 border-2 border-gold-500/45 shadow-2xl flex items-center justify-center">
                        <img
                            v-if="ceo.photo"
                            :src="ceo.photo"
                            :alt="ceo.name || 'CEO / MD'"
                            class="h-full w-full object-cover object-top"
                            loading="lazy"
                        />
                        <div v-else class="flex flex-col items-center justify-center text-gold-400/70 gap-2 p-4 text-center">
                            <font-awesome-icon :icon="['fas', 'user-tie']" class="text-6xl" />
                            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">CEO Photo</span>
                        </div>
                    </div>
                </div>
                <div class="md:col-span-8 text-center md:text-left">
                    <span class="text-xs font-bold uppercase tracking-[0.22em] text-gold-400">Leadership</span>
                    <h2 class="mt-2 font-display text-3xl font-black text-white">
                        {{ ceo.name || 'Name Surname' }}
                    </h2>
                    <p class="text-sm font-bold text-gold-400/90 mt-0.5">
                        {{ ceo.title || 'CEO / MD' }}
                    </p>
                    <div class="mt-4 mx-auto md:mx-0 gold-divider" />
                    <p class="mt-5 text-slate-300 leading-relaxed whitespace-pre-line">
                        {{ ceo.bio || 'Dedicated to delivering quality, thoroughly inspected automobiles and a straightforward, trustworthy buying experience across Nigeria.' }}
                    </p>
                    <div class="mt-7 flex flex-wrap justify-center md:justify-start gap-3">
                        <Link href="/cars" class="btn-gold text-sm">Browse Inventory</Link>
                        <Link href="/contact" class="btn-secondary text-sm">Contact Our Team</Link>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
