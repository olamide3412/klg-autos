<script setup>
import { computed, watch } from 'vue';
import { useForm, usePage, Link } from '@inertiajs/vue3';
import Layout from '@/Layouts/Layout.vue';
import SeoHead from '@/Components/SeoHead.vue';
import PageHeroBanner from '@/Components/Common/PageHeroBanner.vue';
import { formatNGN } from '@/Utils/formatCurrency';

defineOptions({ layout: Layout });

const props = defineProps({
    selectedCar: { type: Object, default: null },
    makes: { type: Array, default: () => [] },
    models: { type: Array, default: () => [] },
    seo: { type: Object, default: () => ({}) },
});

const page = usePage();
const isLight = computed(() => page.props.site?.public_theme === 'light');
const requestReference = computed(() => page.props.flash?.request_reference || '');
const whatsappLink = computed(() => page.props.flash?.whatsapp_link || '');

const form = useForm({
    website: '', // honeypot
    car_id: props.selectedCar?.id || null,
    name: '',
    email: '',
    phone: '',
    make: props.selectedCar?.make?.name || '',
    model: props.selectedCar?.car_model?.name || '',
    year_from: props.selectedCar?.year || '',
    year_to: props.selectedCar?.year || '',
    color: props.selectedCar?.exterior_color || '',
    condition: props.selectedCar?.condition || 'any',
    budget_min: '',
    budget_max: props.selectedCar?.price || '',
    transmission: props.selectedCar?.transmission || '',
    fuel_type: props.selectedCar?.fuel_type || '',
    timeline: 'flexible',
    notes: props.selectedCar ? `I am interested in the listed ${props.selectedCar.title}.` : '',
});

const suggestedModels = computed(() => {
    const makeObj = props.makes.find((m) => m.name.toLowerCase() === form.make.toLowerCase());
    if (!makeObj) return [];
    return props.models.filter((m) => m.make_id === makeObj.id);
});

watch(requestReference, (refVal) => {
    if (refVal) {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
});

const submit = () => {
    form.post('/request-a-car', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('name', 'email', 'phone', 'notes', 'color', 'budget_min', 'budget_max');
        },
    });
};
</script>

<template>
    <SeoHead :seo="seo" />

    <PageHeroBanner
        eyebrow="Car Request"
        title="Request a Specific Car"
        subtitle="Tell us the exact make, model, condition, and budget you want. Our sales team will respond promptly."
    />

    <section class="py-12 sm:py-16 pub-canvas">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Success Screen -->
            <div v-if="requestReference" class="card-dark border-emerald-500/40 p-8 sm:p-10 text-center">
                <span class="inline-flex h-16 w-16 items-center justify-center rounded-full bg-emerald-500/15 border border-emerald-500/40 text-emerald-500 text-3xl mb-4">
                    <font-awesome-icon :icon="['fas', 'circle-check']" />
                </span>
                <h2 class="font-display text-2xl sm:text-3xl font-black pub-heading">Request Received!</h2>
                <p class="mt-2 pub-body">
                    Your reference number is <strong class="pub-price">{{ requestReference }}</strong>.
                    Our sales team has been notified and will reach out to you shortly.
                </p>
                <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
                    <a v-if="whatsappLink" :href="whatsappLink" target="_blank" rel="noopener noreferrer" class="btn-gold">
                        <font-awesome-icon :icon="['fab', 'whatsapp']" class="text-lg" />
                        <span>Chat on WhatsApp</span>
                    </a>
                    <Link href="/cars" class="btn-secondary">Browse Inventory</Link>
                </div>
            </div>

            <!-- Request Form -->
            <div v-else class="card-dark p-6 sm:p-8">
                <div
                    v-if="selectedCar"
                    :class="[
                        'mb-6 flex items-center gap-4 rounded-xl border p-4',
                        isLight ? 'bg-navy-50 border-gold-500/40' : 'bg-navy-900/80 border-gold-500/30',
                    ]"
                >
                    <img
                        v-if="selectedCar.primary_image_url"
                        :src="selectedCar.primary_image_url"
                        :alt="selectedCar.title"
                        class="h-16 w-24 rounded-lg object-cover shrink-0"
                    />
                    <div class="min-w-0">
                        <p class="text-xs font-bold uppercase tracking-wider pub-accent">Requesting Listed Vehicle</p>
                        <p class="font-display font-bold pub-heading truncate">{{ selectedCar.title }}</p>
                        <p class="text-sm font-extrabold pub-price">{{ formatNGN(selectedCar.price) }}</p>
                    </div>
                </div>

                <form @submit.prevent="submit" class="space-y-6">
                    <!-- Honeypot -->
                    <div class="hidden" aria-hidden="true">
                        <label for="website">Website</label>
                        <input id="website" v-model="form.website" type="text" tabindex="-1" autocomplete="off" />
                    </div>

                    <div>
                        <h2 class="font-display text-lg font-bold pub-heading border-b pub-border pb-2 mb-4">Your Contact Details</h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="sm:col-span-2">
                                <label class="mb-1">Full Name <span class="pub-accent">*</span></label>
                                <input v-model="form.name" type="text" required placeholder="e.g. Chinedu Okafor" />
                                <p v-if="form.errors.name" class="error">{{ form.errors.name }}</p>
                            </div>
                            <div>
                                <label class="mb-1">Phone / WhatsApp <span class="pub-accent">*</span></label>
                                <input v-model="form.phone" type="tel" required placeholder="+234 800 000 0000" />
                                <p v-if="form.errors.phone" class="error">{{ form.errors.phone }}</p>
                            </div>
                            <div>
                                <label class="mb-1">Email (optional)</label>
                                <input v-model="form.email" type="email" placeholder="you@example.com" />
                                <p v-if="form.errors.email" class="error">{{ form.errors.email }}</p>
                            </div>
                        </div>
                    </div>

                    <div>
                        <h2 class="font-display text-lg font-bold pub-heading border-b pub-border pb-2 mb-4">Vehicle Preferences</h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="mb-1">Make <span class="pub-accent">*</span></label>
                                <input v-model="form.make" type="text" list="make-options" required placeholder="e.g. Toyota" />
                                <datalist id="make-options">
                                    <option v-for="m in makes" :key="m.id" :value="m.name" />
                                </datalist>
                                <p v-if="form.errors.make" class="error">{{ form.errors.make }}</p>
                            </div>
                            <div>
                                <label class="mb-1">Model <span class="pub-accent">*</span></label>
                                <input v-model="form.model" type="text" list="model-options" required placeholder="e.g. Camry" />
                                <datalist id="model-options">
                                    <option v-for="m in suggestedModels" :key="m.id" :value="m.name" />
                                </datalist>
                                <p v-if="form.errors.model" class="error">{{ form.errors.model }}</p>
                            </div>
                            <div>
                                <label class="mb-1">Condition <span class="pub-accent">*</span></label>
                                <select v-model="form.condition" required>
                                    <option value="any">Any Condition</option>
                                    <option value="new">Brand New</option>
                                    <option value="foreign_used">Foreign Used</option>
                                    <option value="nigerian_used">Nigerian Used</option>
                                </select>
                                <p v-if="form.errors.condition" class="error">{{ form.errors.condition }}</p>
                            </div>
                            <div>
                                <label class="mb-1">Preferred Color(s)</label>
                                <input v-model="form.color" type="text" placeholder="e.g. Black, Silver, White" />
                            </div>
                            <div>
                                <label class="mb-1">Year From</label>
                                <input v-model="form.year_from" type="number" min="1980" :max="new Date().getFullYear() + 2" placeholder="e.g. 2018" />
                            </div>
                            <div>
                                <label class="mb-1">Year To</label>
                                <input v-model="form.year_to" type="number" min="1980" :max="new Date().getFullYear() + 2" placeholder="e.g. 2024" />
                                <p v-if="form.errors.year_to" class="error">{{ form.errors.year_to }}</p>
                            </div>
                            <div>
                                <label class="mb-1">Minimum Budget (NGN ₦)</label>
                                <input v-model="form.budget_min" type="number" min="0" step="500000" placeholder="e.g. 15000000" />
                            </div>
                            <div>
                                <label class="mb-1">Maximum Budget (NGN ₦)</label>
                                <input v-model="form.budget_max" type="number" min="0" step="500000" placeholder="e.g. 30000000" />
                                <p v-if="form.errors.budget_max" class="error">{{ form.errors.budget_max }}</p>
                            </div>
                            <div>
                                <label class="mb-1">Transmission (optional)</label>
                                <select v-model="form.transmission">
                                    <option value="">Any</option>
                                    <option value="Automatic">Automatic</option>
                                    <option value="Manual">Manual</option>
                                    <option value="CVT">CVT</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1">Fuel Type (optional)</label>
                                <select v-model="form.fuel_type">
                                    <option value="">Any</option>
                                    <option value="Petrol">Petrol</option>
                                    <option value="Diesel">Diesel</option>
                                    <option value="Hybrid">Hybrid</option>
                                    <option value="Electric">Electric</option>
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="mb-1">Timeline <span class="pub-accent">*</span></label>
                                <select v-model="form.timeline" required>
                                    <option value="asap">ASAP</option>
                                    <option value="within_1_month">Within 1 Month</option>
                                    <option value="flexible">Flexible</option>
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="mb-1">Additional Notes</label>
                                <textarea v-model="form.notes" rows="4" placeholder="Any specific trim, interior, or must-have features..." />
                            </div>
                        </div>
                    </div>

                    <div class="pt-2">
                        <button type="submit" :disabled="form.processing" class="btn-gold w-full py-3.5 text-base">
                            <font-awesome-icon v-if="form.processing" :icon="['fas', 'spinner']" class="animate-spin" />
                            <span>{{ form.processing ? 'Submitting Request...' : 'Submit Car Request' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>
</template>
