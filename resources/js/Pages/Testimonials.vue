<script setup>
import { ref, computed } from 'vue';
import Layout from '@/Layouts/Layout.vue';
import SeoHead from '@/Components/SeoHead.vue';
import PageHeroBanner from '@/Components/Common/PageHeroBanner.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';

defineOptions({ layout: Layout });

const isLight = computed(() => usePage().props.site?.public_theme === 'light');

defineProps({
    testimonials: {
        type: Object,
        default: () => ({ data: [], links: [] }),
    },
    seo: {
        type: Object,
        default: () => ({}),
    },
});

const submitted = ref(false);

const form = useForm({
    name: '',
    occupation: '',
    rating: 5,
    message: '',
    b_field: '',
});

const submit = () => {
    submitted.value = false;
    form.post('/testimonials', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            submitted.value = true;
        },
    });
};
</script>

<template>
    <SeoHead :seo="seo" />

    <div>
        <PageHeroBanner
            title="Client Reviews"
            eyebrow="Testimonials"
            subtitle="Read approved client experiences or share your own feedback with KLG Autos."
        />

        <section class="py-14 sm:py-20 pub-canvas">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-14">
                <!-- Approved Reviews Grid -->
                <div v-if="testimonials.data && testimonials.data.length" class="space-y-8">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <article
                            v-for="item in testimonials.data"
                            :key="item.id"
                            class="card-dark p-6 flex flex-col justify-between"
                        >
                            <div>
                                <div class="flex items-center gap-1 text-gold-500 text-sm mb-3">
                                    <font-awesome-icon v-for="n in (item.rating || 5)" :key="n" :icon="['fas', 'star']" />
                                </div>
                                <p class="text-sm sm:text-base pub-body leading-relaxed italic">&ldquo;{{ item.message }}&rdquo;</p>
                            </div>
                            <div class="mt-5 pt-4 border-t pub-border">
                                <p class="text-sm font-bold pub-heading">{{ item.name }}</p>
                                <p v-if="item.occupation" class="text-xs pub-muted">{{ item.occupation }}</p>
                            </div>
                        </article>
                    </div>

                    <div v-if="testimonials.links?.length > 3" class="flex flex-wrap justify-center gap-1.5">
                        <template v-for="(link, i) in testimonials.links" :key="i">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                preserve-scroll
                                v-html="link.label"
                                :class="link.active ? 'pub-page-link-active' : 'pub-page-link'"
                            />
                            <span v-else v-html="link.label" class="pub-page-disabled" />
                        </template>
                    </div>
                </div>

                <!-- Share Your Experience Form -->
                <form @submit.prevent="submit" class="card-dark p-7 sm:p-9 space-y-5 max-w-2xl mx-auto">
                    <div class="hidden" aria-hidden="true">
                        <input v-model="form.b_field" type="text" tabindex="-1" autocomplete="off" />
                    </div>
                    <div>
                        <h2 class="font-display text-2xl sm:text-3xl font-black pub-heading">Share Your Experience</h2>
                        <p class="text-sm pub-body mt-1">Submitted reviews are checked and approved by our team before being published.</p>
                    </div>

                    <div
                        v-if="submitted"
                        :class="[
                            'rounded-xl bg-emerald-500/15 border border-emerald-500/35 px-4 py-3 text-sm',
                            isLight ? 'text-emerald-800' : 'text-emerald-300',
                        ]"
                    >
                        Thank you! Your review has been submitted for approval.
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="mb-1">Your Name *</label>
                            <input v-model="form.name" type="text" required placeholder="e.g. Chidi Nwosu" />
                            <p v-if="form.errors.name" class="error">{{ form.errors.name }}</p>
                        </div>
                        <div>
                            <label class="mb-1">Role / City (optional)</label>
                            <input v-model="form.occupation" type="text" placeholder="e.g. Lagos" />
                        </div>
                    </div>

                    <div>
                        <label class="mb-1">Rating</label>
                        <select v-model="form.rating">
                            <option :value="5">5 Stars — Excellent</option>
                            <option :value="4">4 Stars — Very Good</option>
                            <option :value="3">3 Stars — Good</option>
                            <option :value="2">2 Stars — Fair</option>
                            <option :value="1">1 Star — Needs Improvement</option>
                        </select>
                    </div>

                    <div>
                        <label class="mb-1">Your Review *</label>
                        <textarea v-model="form.message" rows="4" required placeholder="Tell others about your experience with KLG Autos..." />
                        <p v-if="form.errors.message" class="error">{{ form.errors.message }}</p>
                    </div>

                    <button type="submit" :disabled="form.processing" class="btn-gold">
                        {{ form.processing ? 'Submitting...' : 'Submit Review' }}
                    </button>
                </form>
            </div>
        </section>
    </div>
</template>
