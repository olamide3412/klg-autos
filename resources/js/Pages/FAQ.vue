<script setup>
import { ref, computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import Layout from '@/Layouts/Layout.vue';
import SeoHead from '@/Components/SeoHead.vue';
import PageHeroBanner from '@/Components/Common/PageHeroBanner.vue';

defineOptions({ layout: Layout });

const props = defineProps({
    faqs: { type: Array, default: () => [] },
    seo: { type: Object, default: () => ({}) },
});

const openId = ref(props.faqs[0]?.id || null);

const grouped = computed(() => {
    const map = {};
    props.faqs.forEach((f) => {
        const cat = f.category || 'General';
        if (!map[cat]) map[cat] = [];
        map[cat].push(f);
    });
    return map;
});

const toggle = (id) => {
    openId.value = openId.value === id ? null : id;
};
</script>

<template>
    <SeoHead :seo="seo" />

    <PageHeroBanner
        eyebrow="Help & Support"
        title="Frequently Asked Questions"
        subtitle="Clear answers on buying a car, showroom inspections, payment methods, documentation, and warranty."
    />

    <section class="py-14 sm:py-20 bg-obsidian">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
            <div v-for="(items, category) in grouped" :key="category" class="space-y-3">
                <h2 class="font-display text-xl font-black text-white flex items-center gap-2.5">
                    <span class="h-2.5 w-2.5 rounded-full bg-gold-500 shadow-[0_0_10px_rgba(246,199,31,0.7)]" />
                    <span>{{ category }}</span>
                </h2>
                <div class="space-y-3">
                    <div
                        v-for="faq in items"
                        :key="faq.id"
                        class="card-dark overflow-hidden"
                    >
                        <button
                            type="button"
                            @click="toggle(faq.id)"
                            :aria-expanded="openId === faq.id"
                            class="w-full flex items-center justify-between gap-4 px-6 py-4 text-left font-display font-bold text-white hover:bg-white/5 transition-colors"
                        >
                            <span>{{ faq.question }}</span>
                            <font-awesome-icon
                                :icon="['fas', 'chevron-down']"
                                :class="['text-xs text-gold-400 shrink-0 transition-transform duration-200', openId === faq.id ? 'rotate-180' : '']"
                            />
                        </button>
                        <div v-if="openId === faq.id" class="px-6 pb-5 text-sm text-slate-300 leading-relaxed whitespace-pre-line border-t border-white/10 pt-3">
                            {{ faq.answer }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="rounded-3xl bg-gradient-to-r from-navy-900 via-navy-800 to-navy-900 border border-gold-500/30 text-white p-8 text-center">
                <h3 class="font-display text-2xl font-black">Still Have a Question?</h3>
                <p class="mt-2 text-sm text-slate-300">Our team is happy to help via phone, WhatsApp, or email.</p>
                <div class="mt-6 flex flex-wrap justify-center gap-3">
                    <Link href="/contact" class="btn-gold text-sm">Contact Us</Link>
                    <Link href="/request-a-car" class="btn-outline-light text-sm">Request a Car</Link>
                </div>
            </div>
        </div>
    </section>
</template>
