<script setup>
import { computed } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import Layout from '@/Layouts/Layout.vue';
import SeoHead from '@/Components/SeoHead.vue';
import PageHeroBanner from '@/Components/Common/PageHeroBanner.vue';
import { generateWhatappLink } from '@/Utils/whatsappLinkGen';

defineOptions({ layout: Layout });

defineProps({
    seo: { type: Object, default: () => ({}) },
});

const page = usePage();
const site = computed(() => page.props.site || {});

const whatsappHref = computed(() =>
    generateWhatappLink(site.value.whatsapp_digits || site.value.whatsapp, 'Hello KLG Autos, I have an enquiry.')
);

const mapEmbedSrc = computed(() => {
    const raw = (site.value.map_embed || '').trim();
    if (!raw) return '';
    const match = raw.match(/src=["']([^"']+)["']/i);
    const url = match ? match[1] : raw;
    if (url.startsWith('https://www.google.com/maps/embed') || url.startsWith('https://maps.google.com/')) {
        return url;
    }
    return '';
});

const form = useForm({
    website: '', // honeypot
    name: '',
    email: '',
    phone: '',
    subject: '',
    message: '',
});

const submit = () => {
    form.post('/contact', {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};
</script>

<template>
    <SeoHead :seo="seo" />

    <PageHeroBanner
        eyebrow="Get in Touch"
        title="Contact Us"
        subtitle="Have a question about a vehicle or want to schedule a showroom viewing? Reach out to our team."
    />

    <section class="py-14 sm:py-20 bg-obsidian">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
            <!-- Contact Info Cards -->
            <div class="lg:col-span-5 space-y-4">
                <div class="card-dark p-5 flex items-start gap-4">
                    <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-gold-500/15 border border-gold-500/30 text-gold-400 shrink-0">
                        <font-awesome-icon :icon="['fas', 'phone']" />
                    </span>
                    <div>
                        <h3 class="font-display font-bold text-white">Phone</h3>
                        <a v-if="site.phone" :href="`tel:${site.phone_international || site.phone}`" class="block text-sm text-gold-400 font-semibold hover:underline mt-0.5">
                            {{ site.phone }}
                        </a>
                        <a v-if="site.phone_secondary" :href="`tel:${site.phone_secondary}`" class="block text-sm text-gold-400 font-semibold hover:underline">
                            {{ site.phone_secondary }}
                        </a>
                    </div>
                </div>

                <div class="card-dark p-5 flex items-start gap-4">
                    <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-[#25D366]/20 border border-[#25D366]/40 text-[#25D366] shrink-0">
                        <font-awesome-icon :icon="['fab', 'whatsapp']" class="text-xl" />
                    </span>
                    <div>
                        <h3 class="font-display font-bold text-white">WhatsApp</h3>
                        <p class="text-sm text-slate-300 mt-0.5">{{ site.whatsapp || site.phone }}</p>
                        <a :href="whatsappHref" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 text-sm font-bold text-gold-400 hover:underline mt-1">
                            <span>Start a WhatsApp chat</span>
                            <font-awesome-icon :icon="['fas', 'arrow-up-right-from-square']" class="text-xs" />
                        </a>
                    </div>
                </div>

                <div class="card-dark p-5 flex items-start gap-4">
                    <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-gold-500/15 border border-gold-500/30 text-gold-400 shrink-0">
                        <font-awesome-icon :icon="['fas', 'envelope']" />
                    </span>
                    <div>
                        <h3 class="font-display font-bold text-white">Email</h3>
                        <a :href="`mailto:${site.email}`" class="text-sm text-gold-400 font-semibold hover:underline mt-0.5 break-all">
                            {{ site.email }}
                        </a>
                    </div>
                </div>

                <div class="card-dark p-5 flex items-start gap-4">
                    <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-gold-500/15 border border-gold-500/30 text-gold-400 shrink-0">
                        <font-awesome-icon :icon="['fas', 'location-dot']" />
                    </span>
                    <div>
                        <h3 class="font-display font-bold text-white">Showroom Address</h3>
                        <p class="text-sm text-slate-300 mt-0.5">{{ site.address }}</p>
                        <a v-if="site.map_link" :href="site.map_link" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 text-sm font-bold text-gold-400 hover:underline mt-1">
                            <span>Open in Google Maps</span>
                            <font-awesome-icon :icon="['fas', 'arrow-up-right-from-square']" class="text-xs" />
                        </a>
                    </div>
                </div>

                <div class="card-dark p-5 flex items-start gap-4">
                    <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-gold-500/15 border border-gold-500/30 text-gold-400 shrink-0">
                        <font-awesome-icon :icon="['fas', 'clock']" />
                    </span>
                    <div>
                        <h3 class="font-display font-bold text-white">Opening Hours</h3>
                        <p class="text-sm text-slate-300 mt-0.5 whitespace-pre-line">{{ site.hours }}</p>
                    </div>
                </div>
            </div>

            <!-- Form -->
            <div class="lg:col-span-7 space-y-6">
                <div class="card-dark p-6 sm:p-8">
                    <h2 class="font-display text-2xl font-black text-white">Send Us a Message</h2>
                    <p class="text-sm text-slate-300 mt-1 mb-6">Fill in the form below and we will reply as soon as possible.</p>

                    <form @submit.prevent="submit" class="space-y-4">
                        <div class="hidden" aria-hidden="true">
                            <input v-model="form.website" type="text" tabindex="-1" autocomplete="off" />
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="mb-1">Full Name <span class="text-gold-400">*</span></label>
                                <input v-model="form.name" type="text" required placeholder="Your full name" />
                                <p v-if="form.errors.name" class="error">{{ form.errors.name }}</p>
                            </div>
                            <div>
                                <label class="mb-1">Phone / WhatsApp <span class="text-gold-400">*</span></label>
                                <input v-model="form.phone" type="tel" required placeholder="+234 800 000 0000" />
                                <p v-if="form.errors.phone" class="error">{{ form.errors.phone }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="mb-1">Email (optional)</label>
                                <input v-model="form.email" type="email" placeholder="you@example.com" />
                                <p v-if="form.errors.email" class="error">{{ form.errors.email }}</p>
                            </div>
                            <div>
                                <label class="mb-1">Subject</label>
                                <input v-model="form.subject" type="text" placeholder="e.g. Showroom Viewing" />
                            </div>
                        </div>

                        <div>
                            <label class="mb-1">Message <span class="text-gold-400">*</span></label>
                            <textarea v-model="form.message" rows="5" required placeholder="How can we help you?" />
                            <p v-if="form.errors.message" class="error">{{ form.errors.message }}</p>
                        </div>

                        <button type="submit" :disabled="form.processing" class="btn-gold w-full sm:w-auto px-8 py-3">
                            <font-awesome-icon v-if="form.processing" :icon="['fas', 'spinner']" class="animate-spin" />
                            <font-awesome-icon v-else :icon="['fas', 'paper-plane']" class="text-xs" />
                            <span>{{ form.processing ? 'Sending...' : 'Send Message' }}</span>
                        </button>
                    </form>
                </div>

                <!-- Optional Embedded Map -->
                <div v-if="mapEmbedSrc" class="rounded-2xl overflow-hidden border border-white/15 bg-panel shadow-2xl">
                    <iframe
                        :src="mapEmbedSrc"
                        class="w-full h-72 border-0"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                        title="KLG Autos Showroom Location"
                    />
                </div>
            </div>
        </div>
    </section>
</template>
