<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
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
const uploadingField = ref('');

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

const saveSettings = () => {
    form.post('/admin/settings', { preserveScroll: true });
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

const uploadImageTo = async (event, group, field, folder = 'branding') => {
    const file = event.target.files?.[0];
    if (!file) return;
    uploadingField.value = `${group}.${field}`;
    try {
        const fd = new FormData();
        fd.append('image', file);
        fd.append('folder', folder);
        const { data } = await axios.post('/admin/upload-image', fd, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
        form[group][field] = data.url;
        toast.success('Uploaded. Click Save Settings to apply.');
    } catch (e) {
        toast.error(e.response?.data?.message || 'Upload failed.');
    } finally {
        uploadingField.value = '';
        event.target.value = '';
    }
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

const uploadSlideImage = async (event) => {
    const file = event.target.files?.[0];
    if (!file) return;
    uploadingField.value = 'slide.image';
    try {
        const fd = new FormData();
        fd.append('image', file);
        fd.append('folder', 'hero');
        const { data } = await axios.post('/admin/upload-image', fd, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
        slideForm.image = data.url;
        toast.success('Slide image uploaded.');
    } catch (e) {
        toast.error('Upload failed.');
    } finally {
        uploadingField.value = '';
        event.target.value = '';
    }
};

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
            <div class="flex flex-wrap gap-1.5 bg-white p-1.5 rounded-2xl border border-slate-200">
                <button
                    v-for="t in tabs"
                    :key="t.key"
                    type="button"
                    @click="activeTab = t.key"
                    :class="[
                        'inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-bold transition-colors',
                        activeTab === t.key ? 'bg-navy-900 text-gold-400' : 'text-navy-900 hover:bg-navy-50',
                    ]"
                >
                    <font-awesome-icon :icon="['fas', t.icon]" />
                    <span>{{ t.label }}</span>
                </button>
            </div>

            <form @submit.prevent="saveSettings" class="bg-white rounded-2xl border border-slate-200 p-6 space-y-5">
                <!-- General -->
                <div v-show="activeTab === 'general'" class="space-y-4">
                    <h2 class="font-display font-bold text-navy-900 border-b border-slate-100 pb-2">General &amp; Branding</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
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

                        <div>
                            <label class="mb-1">Logo (Light background)</label>
                            <div class="flex gap-2">
                                <input v-model="form.general.logo_url" type="text" placeholder="Leave blank for KLG AUTOS wordmark" />
                                <label class="btn-secondary text-xs shrink-0 cursor-pointer">
                                    Upload
                                    <input type="file" accept="image/*" class="hidden" @change="uploadImageTo($event, 'general', 'logo_url')" />
                                </label>
                            </div>
                        </div>
                        <div>
                            <label class="mb-1">Logo (Dark background / Footer)</label>
                            <div class="flex gap-2">
                                <input v-model="form.general.logo_light_url" type="text" placeholder="Optional white/light logo" />
                                <label class="btn-secondary text-xs shrink-0 cursor-pointer">
                                    Upload
                                    <input type="file" accept="image/*" class="hidden" @change="uploadImageTo($event, 'general', 'logo_light_url')" />
                                </label>
                            </div>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1">Favicon URL</label>
                            <div class="flex gap-2">
                                <input v-model="form.general.favicon_url" type="text" placeholder="Optional PNG/ICO favicon" />
                                <label class="btn-secondary text-xs shrink-0 cursor-pointer">
                                    Upload
                                    <input type="file" accept="image/*,.ico" class="hidden" @change="uploadImageTo($event, 'general', 'favicon_url')" />
                                </label>
                            </div>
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
                            <label class="mb-1">Photo</label>
                            <div class="flex gap-2">
                                <input v-model="form.about.ceo_photo" type="text" placeholder="/storage/avatars/..." />
                                <label class="btn-secondary text-xs shrink-0 cursor-pointer">
                                    Upload
                                    <input type="file" accept="image/*" class="hidden" @change="uploadImageTo($event, 'about', 'ceo_photo', 'avatars')" />
                                </label>
                            </div>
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
                    <div>
                        <label class="mb-1">Default OG Image (1200&times;630)</label>
                        <div class="flex gap-2">
                            <input v-model="form.seo.default_og_image" type="text" />
                            <label class="btn-secondary text-xs shrink-0 cursor-pointer">
                                Upload
                                <input type="file" accept="image/*" class="hidden" @change="uploadImageTo($event, 'seo', 'default_og_image')" />
                            </label>
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex justify-end">
                    <button type="submit" :disabled="form.processing" class="btn-gold px-8">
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
                        <div class="sm:col-span-2 flex gap-2">
                            <input v-model="slideForm.image" type="text" placeholder="Background image URL (optional)" />
                            <label class="btn-secondary text-xs shrink-0 cursor-pointer">
                                Upload
                                <input type="file" accept="image/*" class="hidden" @change="uploadSlideImage" />
                            </label>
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
