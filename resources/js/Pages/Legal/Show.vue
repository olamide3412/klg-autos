<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import Layout from '@/Layouts/Layout.vue';
import SeoHead from '@/Components/SeoHead.vue';
import PageHeroBanner from '@/Components/Common/PageHeroBanner.vue';

defineOptions({ layout: Layout });

const props = defineProps({
    slug: { type: String, required: true },
    title: { type: String, required: true },
    seo: { type: Object, default: () => ({}) },
});

const page = usePage();
const site = computed(() => page.props.site || {});
const isPrivacy = computed(() => props.slug === 'privacy-policy');
</script>

<template>
    <SeoHead :seo="seo" />

    <PageHeroBanner eyebrow="Legal" :title="title" />

    <section class="py-14 sm:py-20 pub-canvas">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="card-dark p-7 sm:p-10 space-y-6 text-sm sm:text-base pub-body leading-relaxed">
                <template v-if="isPrivacy">
                    <p>
                        <strong class="pub-heading">{{ site.name || 'KLG Autos' }}</strong> (part of {{ site.parent_brand || 'KLG Limited' }}) respects your privacy and is committed to protecting the personal information you share with us.
                    </p>
                    <div>
                        <h2 class="font-display text-xl font-bold pub-heading mb-2">1. Information We Collect</h2>
                        <p>When you submit a car request, contact form, or review, we may collect your name, phone/WhatsApp number, email address, and vehicle preferences.</p>
                    </div>
                    <div>
                        <h2 class="font-display text-xl font-bold pub-heading mb-2">2. How We Use Your Information</h2>
                        <p>We use your details solely to respond to your enquiries, check vehicle availability, arrange showroom viewings, and send confirmation messages. We do not sell your personal data to third parties.</p>
                    </div>
                    <div>
                        <h2 class="font-display text-xl font-bold pub-heading mb-2">3. Contact</h2>
                        <p>For privacy requests or questions, email us at <a :href="`mailto:${site.email}`" class="text-link">{{ site.email }}</a> or call {{ site.phone }}.</p>
                    </div>
                </template>
                <template v-else>
                    <p>
                        By accessing <strong class="pub-heading">{{ site.name || 'KLG Autos' }}</strong>, you agree to these Terms of Use.
                    </p>
                    <div>
                        <h2 class="font-display text-xl font-bold pub-heading mb-2">1. Vehicle Listings &amp; Availability</h2>
                        <p>We strive to keep all vehicle specifications, photos, and NGN prices accurate and up to date. However, inventory is subject to prior sale, and details should be confirmed in person at our showroom before payment.</p>
                    </div>
                    <div>
                        <h2 class="font-display text-xl font-bold pub-heading mb-2">2. Interactive 3D Models</h2>
                        <p>Where a 3D model is displayed, it is provided for visual illustration alongside actual vehicle photographs. Always rely on physical inspection and official documentation.</p>
                    </div>
                    <div>
                        <h2 class="font-display text-xl font-bold pub-heading mb-2">3. Payments</h2>
                        <p>Only make payments to verified company accounts provided directly by authorized {{ site.name || 'KLG Autos' }} representatives.</p>
                    </div>
                </template>
            </div>
        </div>
    </section>
</template>
