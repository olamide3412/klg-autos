<script setup>
import { ref, computed } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import MediaUploadCard from '@/Components/Forms/MediaUploadCard.vue';
import { useToast } from 'vue-toastification';

const toast = useToast();

const props = defineProps({
    settings: { type: Object, required: true },
    heroSlides: { type: Array, default: () => [] },
    carsWith3d: { type: Array, default: () => [] },
});

const activeTab = ref('general');
const newRequestEmail = ref('');
const newContactEmail = ref('');

const tabs = [
    { key: 'general', label: 'General', icon: 'building' },
    { key: 'contact', label: 'Contact', icon: 'phone' },
    { key: 'notifications', label: 'Notifications', icon: 'bell' },
    { key: 'social', label: 'Social Media', icon: 'share-nodes' },
    { key: 'about', label: 'About / CEO', icon: 'user-tie' },
    { key: 'homepage', label: 'Homepage', icon: 'house' },
    { key: 'seo', label: 'SEO', icon: 'globe' },
];

const form = useForm({
    general: { ...props.settings.general },
    contact: { ...props.settings.contact },
    notifications: {
        request_emails: [...(props.settings.notifications?.request_emails || [])],
        contact_emails: [...(props.settings.notifications?.contact_emails || [])],
    },
    social: { ...props.settings.social },
    about: { ...props.settings.about },
    homepage: { ...props.settings.homepage },
    seo: { ...props.settings.seo },
});

const errorList = computed(() => Object.values(form.errors).filter(Boolean));

let pendingPersistCallbacks = [];
let saveRequestId = 0;

const saveSettings = (callbacks = {}) => {
    if (callbacks && (typeof callbacks.onSuccess === 'function' || typeof callbacks.onError === 'function')) {
        pendingPersistCallbacks.push(callbacks);
    }
    const reqId = ++saveRequestId;
    let settled = false;

    const flushCallbacks = (fn) => {
        const queued = pendingPersistCallbacks;
        pendingPersistCallbacks = [];
        queued.forEach(fn);
    };

    form.post('/admin/settings', {
        preserveScroll: true,
        onSuccess: () => {
            settled = true;
            flushCallbacks((cb) => cb.onSuccess?.());
        },
        onError: (errors) => {
            settled = true;
            const firstError = Object.values(errors)[0];
            toast.error(firstError || 'Could not save settings. Please check the highlighted errors.');
            flushCallbacks((cb) => cb.onError?.(firstError));
        },
        onFinish: () => {
            if (!settled && reqId === saveRequestId) {
                flushCallbacks((cb) => cb.onError?.('Could not save settings. Please try again.'));
            }
        },
    });
};

const addEmail = (listName) => {
    const inputRef = listName === 'request_emails' ? newRequestEmail : newContactEmail;
    const val = inputRef.value.trim().toLowerCase();
    if (!val || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
        toast.error('Please enter a valid email address.');
        return;
    }
    if (!form.notifications[listName].includes(val)) {
        form.notifications[listName].push(val);
    }
    inputRef.value = '';
};

const removeEmail = (listName, idx) => {
    form.notifications[listName].splice(idx, 1);
};

// Hero Slides
const slideForm = useForm({
    title: '',
    subtitle: '',
    image: '',
    cta_label: 'Browse Cars',
    cta_url: '/cars',
    secondary_cta_label: 'Request a Car',
    secondary_cta_url: '/request-a-car',
    sort_order: props.heroSlides.length + 1,
    is_active: true,
});

const addSlide = () => {
    slideForm.post('/admin/settings/slides', {
        preserveScroll: true,
        onSuccess: () => slideForm.reset('title', 'subtitle', 'image'),
    });
};

const toggleSlide = (slide) => {
    router.put(`/admin/settings/slides/${slide.id}`, { ...slide, is_active: !slide.is_active }, { preserveScroll: true });
};

const deleteSlide = (slide) => {
    if (!confirm(`Delete slide "${slide.title}"?`)) return;
    router.delete(`/admin/settings/slides/${slide.id}`, { preserveScroll: true });
};
</script>

<template>
    <Head title="Site Settings" />
    <AuthenticatedLayout>
        <template #header>
            <h1 class="font-display text-lg font-bold text-navy-900">Site Settings</h1>
        </template>

        <div class="max-w-5xl space-y-6">
            <!-- Tabs -->
            <div class="flex overflow-x-auto flex-nowrap sm:flex-wrap gap-1.5 scrollbar-hide bg-white p-1.5 rounded-2xl border border-slate-200">
                <button
                    v-for="t in tabs"
                    :key="t.key"
                    type="button"
                    @click="activeTab = t.key"
                    :class="[
                        'shrink-0 whitespace-nowrap inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-bold transition-colors',
                        activeTab === t.key ? 'bg-navy-900 text-gold-400' : 'text-navy-900 hover:bg-navy-50',
                    ]"
                >
                    <font-awesome-icon :icon="['fas', t.icon]" />
                    <span>{{ t.label }}</span>
                </button>
            </div>

            <form @submit.prevent="saveSettings()" novalidate class="bg-white rounded-2xl border border-slate-200 p-6 space-y-5">
                <div
                    v-if="errorList.length > 0"
                    class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800 space-y-1.5"
                    role="alert"
                >
                    <p class="font-bold flex items-center gap-2">
                        <font-awesome-icon :icon="['fas', 'triangle-exclamation']" />
                        <span>Could not save settings. Please fix the following:</span>
                    </p>
                    <ul class="list-disc pl-5 text-xs space-y-0.5">
                        <li v-for="(err, i) in errorList" :key="i">{{ err }}</li>
                    </ul>
                </div>

                <!-- General -->
                <div v-show="activeTab === 'general'" class="space-y-5">
                    <h2 class="font-display font-bold text-navy-900 border-b border-slate-100 pb-2">General &amp; Branding</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Public Website Theme Picker -->
                        <div class="sm:col-span-2 space-y-2 pb-2 border-b border-slate-100">
                            <label class="text-sm font-bold text-navy-900">Public Website Theme</label>
                            <p class="text-xs text-slate-500">
                                Controls the public website appearance for all visitors (the admin dashboard remains light).
                            </p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                                <!-- Dark Mode Card -->
                                <button
                                    type="button"
                                    @click="form.general.public_theme = 'dark'"
                                    :class="[
                                        'text-left rounded-2xl border-2 p-3.5 transition-all cursor-pointer',
                                        (form.general.public_theme || 'dark') === 'dark'
                                            ? 'border-navy-900 ring-2 ring-gold-500/40 bg-navy-50/40'
                                            : 'border-slate-200 hover:border-slate-300 bg-white',
                                    ]"
                                >
                                    <!-- Miniature Dark Preview -->
                                    <div class="rounded-xl overflow-hidden border border-slate-800 bg-[#030714] h-20 flex flex-col mb-3">
                                        <div class="h-4 bg-[#071029] border-b border-white/10 px-2 flex items-center justify-between">
                                            <span class="h-1.5 w-8 rounded-full bg-[#f6c71f]" />
                                            <span class="flex gap-1">
                                                <span class="h-1 w-3 rounded-full bg-white/40" />
                                                <span class="h-1 w-3 rounded-full bg-white/40" />
                                            </span>
                                        </div>
                                        <div class="flex-1 p-2 flex items-center gap-2">
                                            <div class="flex-1 space-y-1">
                                                <div class="h-2 w-16 rounded bg-white/90" />
                                                <div class="h-1.5 w-12 rounded bg-white/35" />
                                                <div class="h-2.5 w-9 rounded bg-[#f6c71f]" />
                                            </div>
                                            <div class="w-12 h-10 rounded-lg bg-[#0b1636] border border-[#f6c71f]/30" />
                                        </div>
                                    </div>
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="font-display font-bold text-sm text-navy-900">Midnight Showroom (Dark)</p>
                                        <span
                                            v-if="(form.general.public_theme || 'dark') === 'dark'"
                                            class="rounded-full bg-navy-900 text-gold-400 px-2 py-0.5 text-[10px] font-bold uppercase"
                                        >
                                            Active
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-500 mt-0.5">
                                        Cinematic obsidian &amp; deep navy showroom with bright gold spotlights.
                                    </p>
                                </button>

                                <!-- Light Mode Card -->
                                <button
                                    type="button"
                                    @click="form.general.public_theme = 'light'"
                                    :class="[
                                        'text-left rounded-2xl border-2 p-3.5 transition-all cursor-pointer',
                                        form.general.public_theme === 'light'
                                            ? 'border-navy-900 ring-2 ring-gold-500/40 bg-navy-50/40'
                                            : 'border-slate-200 hover:border-slate-300 bg-white',
                                    ]"
                                >
                                    <!-- Miniature Light Preview (White nav + Royal Navy hero + Pearl/White cards) -->
                                    <div class="rounded-xl overflow-hidden border border-slate-300 bg-[#f6f8fc] h-20 flex flex-col mb-3">
                                        <div class="h-3.5 bg-white border-b border-slate-200 px-2 flex items-center justify-between">
                                            <span class="h-1.5 w-8 rounded-full bg-[#050a30]" />
                                            <span class="h-1.5 w-5 rounded-full bg-[#f6c71f]" />
                                        </div>
                                        <div class="h-7 bg-gradient-to-r from-[#050a30] to-[#031e57] px-2 flex items-center justify-between">
                                            <span class="h-1.5 w-14 rounded bg-white/90" />
                                            <span class="h-2.5 w-7 rounded bg-[#f6c71f]" />
                                        </div>
                                        <div class="flex-1 px-2 py-1.5 grid grid-cols-3 gap-1.5">
                                            <div class="rounded bg-white border border-slate-200" />
                                            <div class="rounded bg-white border border-slate-200" />
                                            <div class="rounded bg-white border border-slate-200" />
                                        </div>
                                    </div>
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="font-display font-bold text-sm text-navy-900">Executive Daylight (Light)</p>
                                        <span
                                            v-if="form.general.public_theme === 'light'"
                                            class="rounded-full bg-navy-900 text-gold-400 px-2 py-0.5 text-[10px] font-bold uppercase"
                                        >
                                            Active
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-500 mt-0.5">
                                        Crisp white &amp; pearl showroom paired with KLG royal navy headers and burnished gold accents.
                                    </p>
                                </button>
                            </div>
                        </div>

                        <div>
                            <label class="mb-1">Company Name</label>
                            <input v-model="form.general.company_name" type="text" />
                        </div>
                        <div>
                            <label class="mb-1">Parent / Sibling Brand</label>
                            <input v-model="form.general.parent_brand" type="text" />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1">Tagline</label>
                            <input v-model="form.general.tagline" type="text" />
                        </div>
                        <div>
                            <label class="mb-1">Website URL</label>
                            <input v-model="form.general.website_url" type="url" placeholder="https://klgautos.com" />
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="mb-1">Currency Code</label>
                                <input v-model="form.general.currency" type="text" />
                            </div>
                            <div>
                                <label class="mb-1">Symbol</label>
                                <input v-model="form.general.currency_symbol" type="text" />
                            </div>
                        </div>

                        <div class="sm:col-span-2 pt-2 border-t border-slate-100">
                            <h3 class="font-display text-sm font-bold text-navy-900">Brand Logos &amp; Favicon</h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Drag &amp; drop or browse to upload. Changes save and appear across the site automatically.
                            </p>
                        </div>

                        <MediaUploadCard
                            v-model="form.general.logo_url"
                            label="Logo (Light background)"
                            description="Displayed on the Light-mode navbar and Staff Login page."
                            folder="branding"
                            surface="light"
                            variant="logo"
                            empty-label="Using default KLG AUTOS wordmark"
                            @persist="saveSettings"
                        />

                        <MediaUploadCard
                            v-model="form.general.logo_light_url"
                            :fallback-url="form.general.logo_url"
                            label="Logo (Dark background / Footer & Sidebar)"
                            description="Displayed on the Footer, Admin Sidebar, and Dark-mode navbar. Use light/white text on transparent background."
                            folder="branding"
                            surface="dark"
                            variant="logo"
                            empty-label="Using default KLG AUTOS wordmark"
                            @persist="saveSettings"
                        />

                        <div class="sm:col-span-2">
                            <MediaUploadCard
                                v-model="form.general.favicon_url"
                                label="Site Favicon"
                                description="Small icon shown in browser tabs and bookmarks."
                                folder="branding"
                                accept="image/*,.ico"
                                hint="PNG, ICO or SVG · Square 64×64+ recommended"
                                surface="light"
                                variant="favicon"
                                :site-name="form.general.company_name || 'KLG Autos'"
                                empty-label="Using default KLG monogram icon"
                                @persist="saveSettings"
                            />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1">Footer Text</label>
                            <textarea v-model="form.general.footer_text" rows="2" />
                        </div>
                        <div>
                            <label class="mb-1">Developer Credit (optional, leave blank to hide)</label>
                            <input v-model="form.general.developer_credit" type="text" />
                        </div>
                        <div>
                            <label class="mb-1">Developer Credit URL</label>
                            <input v-model="form.general.developer_credit_url" type="url" />
                        </div>
                    </div>
                </div>

                <!-- Contact -->
                <div v-show="activeTab === 'contact'" class="space-y-4">
                    <h2 class="font-display font-bold text-navy-900 border-b border-slate-100 pb-2">Contact Information</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="mb-1">Primary Phone</label>
                            <input v-model="form.contact.phone" type="text" placeholder="+234 800 000 0000" />
                        </div>
                        <div>
                            <label class="mb-1">Secondary Phone (optional)</label>
                            <input v-model="form.contact.phone_secondary" type="text" />
                        </div>
                        <div>
                            <label class="mb-1">WhatsApp Number</label>
                            <input v-model="form.contact.whatsapp" type="text" placeholder="+234 800 000 0000" />
                        </div>
                        <div>
                            <label class="mb-1">Public Contact Email</label>
                            <input v-model="form.contact.email" type="email" placeholder="info@klgautos.com" />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1">Showroom Address</label>
                            <input v-model="form.contact.address" type="text" />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1">Opening Hours</label>
                            <input v-model="form.contact.hours" type="text" placeholder="Mon–Sat: 8:00 AM – 6:00 PM" />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1">Google Maps Link</label>
                            <input v-model="form.contact.map_link" type="url" placeholder="https://maps.google.com/..." />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1">Google Maps Embed URL (or &lt;iframe&gt;)</label>
                            <textarea v-model="form.contact.map_embed" rows="2" placeholder="https://www.google.com/maps/embed?..." />
                        </div>
                    </div>
                </div>

                <!-- Notifications -->
                <div v-show="activeTab === 'notifications'" class="space-y-6">
                    <h2 class="font-display font-bold text-navy-900 border-b border-slate-100 pb-2">Notification Email Recipients</h2>
                    <p class="text-xs text-slate-600">
                        Every address below receives an email when a customer submits a form. If a list is empty, the system falls back to the public contact email and logs a warning.
                    </p>

                    <!-- Car Request Emails -->
                    <div class="space-y-2.5">
                        <label>Car Request Recipients</label>
                        <div class="flex gap-2">
                            <input v-model="newRequestEmail" type="email" placeholder="sales@klgautos.com" @keydown.enter.prevent="addEmail('request_emails')" />
                            <button type="button" @click="addEmail('request_emails')" class="btn-secondary text-sm shrink-0">Add</button>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <span v-for="(email, idx) in form.notifications.request_emails" :key="email" class="inline-flex items-center gap-2 rounded-full bg-navy-50 border border-navy-200 px-3 py-1 text-xs font-semibold text-navy-900">
                                <span>{{ email }}</span>
                                <button type="button" @click="removeEmail('request_emails', idx)" class="text-slate-400 hover:text-red-600">&times;</button>
                            </span>
                        </div>
                    </div>

                    <!-- Contact Form Emails -->
                    <div class="space-y-2.5">
                        <label>Contact Form Recipients</label>
                        <div class="flex gap-2">
                            <input v-model="newContactEmail" type="email" placeholder="info@klgautos.com" @keydown.enter.prevent="addEmail('contact_emails')" />
                            <button type="button" @click="addEmail('contact_emails')" class="btn-secondary text-sm shrink-0">Add</button>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <span v-for="(email, idx) in form.notifications.contact_emails" :key="email" class="inline-flex items-center gap-2 rounded-full bg-navy-50 border border-navy-200 px-3 py-1 text-xs font-semibold text-navy-900">
                                <span>{{ email }}</span>
                                <button type="button" @click="removeEmail('contact_emails', idx)" class="text-slate-400 hover:text-red-600">&times;</button>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Social -->
                <div v-show="activeTab === 'social'" class="space-y-4">
                    <h2 class="font-display font-bold text-navy-900 border-b border-slate-100 pb-2">Social Media (blank links are hidden)</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div v-for="net in ['facebook', 'instagram', 'twitter', 'tiktok', 'youtube', 'linkedin']" :key="net">
                            <label class="mb-1 capitalize">{{ net === 'twitter' ? 'X (Twitter)' : net }}</label>
                            <input v-model="form.social[net]" type="url" :placeholder="`https://${net}.com/klgautos`" />
                        </div>
                    </div>
                </div>

                <!-- About / CEO -->
                <div v-show="activeTab === 'about'" class="space-y-4">
                    <h2 class="font-display font-bold text-navy-900 border-b border-slate-100 pb-2">About Page — CEO / MD Profile</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="mb-1">Full Name</label>
                            <input v-model="form.about.ceo_name" type="text" />
                        </div>
                        <div>
                            <label class="mb-1">Title</label>
                            <input v-model="form.about.ceo_title" type="text" />
                        </div>
                        <div class="sm:col-span-2">
                            <MediaUploadCard
                                v-model="form.about.ceo_photo"
                                label="CEO / MD Photo"
                                description="Shown in the leadership section on the About page."
                                folder="avatars"
                                surface="light"
                                variant="avatar"
                                empty-label="No portrait uploaded"
                                @persist="saveSettings"
                            />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1">Short Bio</label>
                            <textarea v-model="form.about.ceo_bio" rows="4" />
                        </div>
                    </div>
                </div>

                <!-- Homepage 3D -->
                <div v-show="activeTab === 'homepage'" class="space-y-4">
                    <h2 class="font-display font-bold text-navy-900 border-b border-slate-100 pb-2">Homepage 3D Showcase</h2>
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input v-model="form.homepage.show_3d_section" type="checkbox" class="rounded border-slate-300 text-navy-500" />
                        <span class="text-sm font-semibold">Show 3D showcase section on homepage (when a valid model exists)</span>
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="mb-1">Featured Car with 3D Model</label>
                            <select v-model="form.homepage.featured_3d_car_id">
                                <option value="">Use custom model URL below</option>
                                <option v-for="c in carsWith3d" :key="c.id" :value="String(c.id)">{{ c.title }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1">Fallback / Direct .glb Model URL</label>
                            <input v-model="form.homepage.featured_3d_model_url" type="text" placeholder="/models/sample-car.glb" />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1">Section Title</label>
                            <input v-model="form.homepage.featured_3d_title" type="text" />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1">Section Subtitle</label>
                            <textarea v-model="form.homepage.featured_3d_subtitle" rows="2" />
                        </div>
                    </div>
                </div>

                <!-- SEO -->
                <div v-show="activeTab === 'seo'" class="space-y-4">
                    <h2 class="font-display font-bold text-navy-900 border-b border-slate-100 pb-2">Default SEO &amp; Open Graph</h2>
                    <div>
                        <label class="mb-1">Default Meta Title</label>
                        <input v-model="form.seo.default_title" type="text" />
                    </div>
                    <div>
                        <label class="mb-1">Default Meta Description</label>
                        <textarea v-model="form.seo.default_description" rows="2" />
                    </div>
                    <div>
                        <label class="mb-1">Default Keywords</label>
                        <textarea v-model="form.seo.default_keywords" rows="2" />
                    </div>
                    <MediaUploadCard
                        v-model="form.seo.default_og_image"
                        label="Default Social Share Image (Open Graph)"
                        description="Shown when links to your website are shared on WhatsApp, Facebook, X, or LinkedIn."
                        folder="branding"
                        hint="Recommended 1200×630 JPG/PNG/WebP · Max 10 MB"
                        surface="light"
                        variant="wide"
                        empty-label="No social preview image uploaded"
                        @persist="saveSettings"
                    />
                </div>

                <div class="pt-4 border-t border-slate-100 flex justify-end">
                    <button type="submit" :disabled="form.processing" class="btn-gold w-full sm:w-auto px-8">
                        <font-awesome-icon v-if="form.processing" :icon="['fas', 'spinner']" class="animate-spin" />
                        <span>Save Settings</span>
                    </button>
                </div>
            </form>

            <!-- Hero Slides Management (shown under Homepage tab) -->
            <div v-show="activeTab === 'homepage'" class="bg-white rounded-2xl border border-slate-200 p-6 space-y-5">
                <h2 class="font-display font-bold text-navy-900 border-b border-slate-100 pb-2">Hero Slides</h2>

                <div class="space-y-3">
                    <div v-for="slide in heroSlides" :key="slide.id" class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-slate-200 p-4">
                        <div class="flex items-center gap-3 min-w-0">
                            <img v-if="slide.image" :src="slide.image" :alt="slide.title" class="h-14 w-24 rounded-lg object-cover shrink-0" />
                            <div v-else class="h-14 w-24 rounded-lg bg-navy-900 text-gold-500 flex items-center justify-center text-xs font-bold shrink-0">Navy BG</div>
                            <div class="min-w-0">
                                <p class="font-bold text-navy-900 truncate">{{ slide.title }}</p>
                                <p class="text-xs text-slate-500 truncate">{{ slide.subtitle }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" @click="toggleSlide(slide)" :class="['rounded-full px-2.5 py-0.5 text-xs font-bold', slide.is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600']">
                                {{ slide.is_active ? 'Active' : 'Hidden' }}
                            </button>
                            <button type="button" @click="deleteSlide(slide)" class="text-xs font-semibold text-red-600 hover:underline">Delete</button>
                        </div>
                    </div>
                </div>

                <form @submit.prevent="addSlide" class="rounded-xl bg-surface border border-slate-200 p-4 space-y-3">
                    <h3 class="font-display font-bold text-sm text-navy-900">Add Hero Slide</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <input v-model="slideForm.title" type="text" required placeholder="Slide headline *" />
                        <input v-model="slideForm.subtitle" type="text" placeholder="Short subtitle" />
                        <div class="sm:col-span-2">
                            <MediaUploadCard
                                v-model="slideForm.image"
                                label="Slide Background Image (optional)"
                                description="Leave empty to use the KLG Royal Navy gradient background."
                                folder="hero"
                                surface="dark"
                                variant="wide"
                                :auto-save="false"
                                empty-label="Using KLG Royal Navy gradient"
                            />
                        </div>
                        <input v-model="slideForm.cta_label" type="text" placeholder="Primary CTA label" />
                        <input v-model="slideForm.cta_url" type="text" placeholder="/cars" />
                        <input v-model="slideForm.secondary_cta_label" type="text" placeholder="Secondary CTA label" />
                        <input v-model="slideForm.secondary_cta_url" type="text" placeholder="/request-a-car" />
                    </div>
                    <button type="submit" :disabled="slideForm.processing" class="btn-navy text-xs py-2 px-4">Add Slide</button>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
