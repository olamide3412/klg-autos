<script setup>
import { ref, computed, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import CarPhotoUploader from '@/Components/Forms/CarPhotoUploader.vue';
import { useToast } from 'vue-toastification';

const toast = useToast();

const props = defineProps({
    car: { type: Object, default: null },
    makes: { type: Array, default: () => [] },
    models: { type: Array, default: () => [] },
});

const isEdit = computed(() => Boolean(props.car));
const newFeature = ref('');
const uploadingImages = ref(false);
const uploadingModel = ref(false);

const form = useForm({
    make_id: props.car?.make_id || '',
    car_model_id: props.car?.car_model_id || '',
    title: props.car?.title || '',
    variant: props.car?.variant || '',
    year: props.car?.year || new Date().getFullYear(),
    price: props.car?.price || '',
    mileage: props.car?.mileage ?? '',
    condition: props.car?.condition || 'foreign_used',
    body_type: props.car?.body_type || '',
    fuel_type: props.car?.fuel_type || 'Petrol',
    transmission: props.car?.transmission || 'Automatic',
    engine: props.car?.engine || '',
    drivetrain: props.car?.drivetrain || '',
    exterior_color: props.car?.exterior_color || '',
    interior_color: props.car?.interior_color || '',
    vin: props.car?.vin || '',
    description: props.car?.description || '',
    features: [...(props.car?.features || [])],
    status: props.car?.status || 'available',
    is_featured: Boolean(props.car?.is_featured),
    model_3d_path: props.car?.model_3d_path || '',
    images: (props.car?.images || []).map((img) => ({
        path: img.path,
        alt: img.alt || '',
        is_primary: Boolean(img.is_primary),
    })),
});

const availableModels = computed(() =>
    props.models.filter((m) => String(m.make_id) === String(form.make_id))
);

watch(() => form.make_id, () => {
    if (!availableModels.value.some((m) => String(m.id) === String(form.car_model_id))) {
        form.car_model_id = '';
    }
});

const addFeature = () => {
    const val = newFeature.value.trim();
    if (!val) return;
    if (!form.features.includes(val)) form.features.push(val);
    newFeature.value = '';
};

const removeFeature = (idx) => {
    form.features.splice(idx, 1);
};

const handleModelUpload = async (event) => {
    const file = event.target.files?.[0];
    if (!file) return;
    if (!file.name.toLowerCase().endsWith('.glb')) {
        toast.error('Please upload a .glb file.');
        return;
    }
    uploadingModel.value = true;
    try {
        const fd = new FormData();
        fd.append('model', file);
        const { data } = await axios.post('/admin/upload-model', fd, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
        form.model_3d_path = data.url;
        toast.success('3D model uploaded.');
    } catch (e) {
        toast.error(e.response?.data?.message || '3D model upload failed.');
    } finally {
        uploadingModel.value = false;
        event.target.value = '';
    }
};

const submit = () => {
    if (uploadingImages.value || uploadingModel.value) {
        toast.info('Please wait for uploads to finish before saving.');
        return;
    }
    if (isEdit.value) {
        form.put(`/admin/cars/${props.car.id}`);
    } else {
        form.post('/admin/cars');
    }
};
</script>

<template>
    <Head :title="isEdit ? `Edit ${car.title}` : 'Add Car'" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <Link href="/admin/cars" class="text-slate-400 hover:text-navy-900">
                    <font-awesome-icon :icon="['fas', 'arrow-left']" />
                </Link>
                <h1 class="font-display text-lg font-bold text-navy-900">
                    {{ isEdit ? 'Edit Vehicle' : 'Add New Vehicle' }}
                </h1>
            </div>
        </template>

        <form @submit.prevent="submit" class="max-w-5xl space-y-6">
            <!-- Core Info -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
                <h2 class="font-display font-bold text-navy-900 border-b border-slate-100 pb-2">Vehicle Details</h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="mb-1">Make *</label>
                        <select v-model="form.make_id" required>
                            <option value="">Select make</option>
                            <option v-for="m in makes" :key="m.id" :value="m.id">{{ m.name }}</option>
                        </select>
                        <p v-if="form.errors.make_id" class="error">{{ form.errors.make_id }}</p>
                    </div>
                    <div>
                        <label class="mb-1">Model *</label>
                        <select v-model="form.car_model_id" required :disabled="!form.make_id">
                            <option value="">Select model</option>
                            <option v-for="m in availableModels" :key="m.id" :value="m.id">{{ m.name }}</option>
                        </select>
                        <p v-if="form.errors.car_model_id" class="error">{{ form.errors.car_model_id }}</p>
                    </div>
                    <div>
                        <label class="mb-1">Variant / Trim</label>
                        <input v-model="form.variant" type="text" placeholder="e.g. XLE, AMG Line" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1">Listing Title (optional — auto-generated if blank)</label>
                        <input v-model="form.title" type="text" placeholder="e.g. 2021 Toyota Camry XLE" />
                    </div>
                    <div>
                        <label class="mb-1">Year *</label>
                        <input v-model="form.year" type="number" required min="1950" :max="new Date().getFullYear() + 2" />
                    </div>
                    <div>
                        <label class="mb-1">Price (NGN ₦) *</label>
                        <input v-model="form.price" type="number" required min="0" placeholder="26500000" />
                        <p v-if="form.errors.price" class="error">{{ form.errors.price }}</p>
                    </div>
                    <div>
                        <label class="mb-1">Mileage (km)</label>
                        <input v-model="form.mileage" type="number" min="0" placeholder="42000" />
                    </div>
                    <div>
                        <label class="mb-1">Condition *</label>
                        <select v-model="form.condition" required>
                            <option value="new">Brand New</option>
                            <option value="foreign_used">Foreign Used</option>
                            <option value="nigerian_used">Nigerian Used</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1">Body Type</label>
                        <input v-model="form.body_type" type="text" list="body-type-list" placeholder="Sedan, SUV..." />
                        <datalist id="body-type-list">
                            <option value="Sedan" /><option value="SUV" /><option value="Hatchback" />
                            <option value="Coupe" /><option value="Pickup" /><option value="Van" /><option value="Wagon" />
                        </datalist>
                    </div>
                    <div>
                        <label class="mb-1">Fuel Type</label>
                        <select v-model="form.fuel_type">
                            <option value="">Select</option>
                            <option value="Petrol">Petrol</option>
                            <option value="Diesel">Diesel</option>
                            <option value="Hybrid">Hybrid</option>
                            <option value="Electric">Electric</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1">Transmission</label>
                        <select v-model="form.transmission">
                            <option value="">Select</option>
                            <option value="Automatic">Automatic</option>
                            <option value="Manual">Manual</option>
                            <option value="CVT">CVT</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1">Engine</label>
                        <input v-model="form.engine" type="text" placeholder="e.g. 2.5L 4-Cylinder" />
                    </div>
                    <div>
                        <label class="mb-1">Drivetrain</label>
                        <input v-model="form.drivetrain" type="text" placeholder="e.g. FWD, AWD, 4WD" />
                    </div>
                    <div>
                        <label class="mb-1">Exterior Color</label>
                        <input v-model="form.exterior_color" type="text" placeholder="e.g. Pearl White" />
                    </div>
                    <div>
                        <label class="mb-1">Interior Color</label>
                        <input v-model="form.interior_color" type="text" placeholder="e.g. Beige Leather" />
                    </div>
                    <div>
                        <label class="mb-1">VIN (optional)</label>
                        <input v-model="form.vin" type="text" />
                    </div>
                    <div>
                        <label class="mb-1">Status *</label>
                        <select v-model="form.status" required>
                            <option value="available">Available</option>
                            <option value="reserved">Reserved</option>
                            <option value="sold">Sold</option>
                        </select>
                    </div>
                </div>

                <label class="inline-flex items-center gap-2 cursor-pointer pt-2">
                    <input v-model="form.is_featured" type="checkbox" class="rounded border-slate-300 text-navy-500" />
                    <span class="text-sm font-semibold text-navy-900">Feature on Homepage</span>
                </label>

                <div>
                    <label class="mb-1">Description</label>
                    <textarea v-model="form.description" rows="4" placeholder="Write a concise overview of the vehicle..." />
                </div>

                <!-- Features -->
                <div>
                    <label class="mb-1">Features</label>
                    <div class="flex gap-2">
                        <input
                            v-model="newFeature"
                            type="text"
                            placeholder="e.g. Sunroof (press Add)"
                            @keydown.enter.prevent="addFeature"
                        />
                        <button type="button" @click="addFeature" class="btn-secondary text-sm shrink-0">Add</button>
                    </div>
                    <div v-if="form.features.length" class="mt-2.5 flex flex-wrap gap-2">
                        <span
                            v-for="(f, idx) in form.features"
                            :key="f"
                            class="inline-flex items-center gap-1.5 rounded-full bg-navy-50 border border-navy-200 px-3 py-1 text-xs font-semibold text-navy-900"
                        >
                            <span>{{ f }}</span>
                            <button type="button" @click="removeFeature(idx)" class="text-slate-400 hover:text-red-600">&times;</button>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Photos (drag to reorder + primary + client/server compression) -->
            <CarPhotoUploader
                v-model="form.images"
                :car-title="form.title"
                @uploading-change="uploadingImages = $event"
            />

            <!-- Optional 3D Model (.glb) -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2">
                    <h2 class="font-display font-bold text-navy-900">3D Model (Optional)</h2>
                    <a
                        href="/storage/guides/klg-autos-3d-model-guide.pdf"
                        download="KLG-Autos-3D-Model-Guide.pdf"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-navy-200 bg-navy-50 hover:bg-navy-100 px-3 py-1.5 text-xs font-semibold text-navy-800 transition-colors"
                    >
                        <font-awesome-icon :icon="['fas', 'file-pdf']" class="text-red-600" />
                        <span>How to make .glb from photos (PDF)</span>
                    </a>
                </div>
                <p class="text-xs text-slate-500">Upload a compressed <code>.glb</code> file (max 10 MB) or enter a path such as <code>/models/sample-car.glb</code>. Leave blank to show the photo gallery only.</p>
                <div class="flex flex-col sm:flex-row gap-3">
                    <input v-model="form.model_3d_path" type="text" placeholder="/storage/models/...glb or /models/sample-car.glb" />
                    <label class="btn-secondary text-sm shrink-0 cursor-pointer">
                        <font-awesome-icon :icon="['fas', uploadingModel ? 'spinner' : 'cube']" :class="{ 'animate-spin': uploadingModel }" />
                        <span>{{ uploadingModel ? 'Uploading...' : 'Upload .glb' }}</span>
                        <input type="file" accept=".glb" class="hidden" @change="handleModelUpload" :disabled="uploadingModel" />
                    </label>
                </div>
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3">
                <Link href="/admin/cars" class="btn-secondary w-full sm:w-auto">Cancel</Link>
                <button type="submit" :disabled="form.processing || uploadingImages || uploadingModel" class="btn-gold px-8 w-full sm:w-auto">
                    <font-awesome-icon v-if="form.processing || uploadingImages || uploadingModel" :icon="['fas', 'spinner']" class="animate-spin" />
                    <span>{{ uploadingImages ? 'Waiting for photos…' : uploadingModel ? 'Uploading 3D model…' : (isEdit ? 'Save Changes' : 'Create Vehicle') }}</span>
                </button>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
