<script setup>
import { reactive } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { formatNGN, conditionLabel, statusLabel } from '@/Utils/formatCurrency';

const props = defineProps({
    cars: { type: Object, required: true },
    makes: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const form = reactive({
    search: props.filters.search || '',
    make: props.filters.make || '',
    condition: props.filters.condition || '',
    status: props.filters.status || '',
});

const apply = () => {
    const params = {};
    Object.entries(form).forEach(([k, v]) => { if (v) params[k] = v; });
    router.get('/admin/cars', params, { preserveState: true });
};

const destroy = (car) => {
    if (!confirm(`Delete "${car.title}"? This cannot be undone.`)) return;
    router.delete(`/admin/cars/${car.id}`, { preserveScroll: true });
};
</script>

<template>
    <Head title="Manage Cars" />
    <AuthenticatedLayout>
        <template #header>
            <h1 class="font-display text-lg font-bold text-navy-900">Cars Inventory</h1>
        </template>

        <div class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <form @submit.prevent="apply" class="flex flex-wrap items-center gap-2.5">
                    <input v-model="form.search" type="search" placeholder="Search title, make, VIN..." class="!w-56 text-sm" />
                    <select v-model="form.make" @change="apply" class="!w-auto text-sm">
                        <option value="">All Makes</option>
                        <option v-for="m in makes" :key="m.id" :value="m.id">{{ m.name }}</option>
                    </select>
                    <select v-model="form.condition" @change="apply" class="!w-auto text-sm">
                        <option value="">All Conditions</option>
                        <option value="new">Brand New</option>
                        <option value="foreign_used">Foreign Used</option>
                        <option value="nigerian_used">Nigerian Used</option>
                    </select>
                    <select v-model="form.status" @change="apply" class="!w-auto text-sm">
                        <option value="">All Statuses</option>
                        <option value="available">Available</option>
                        <option value="reserved">Reserved</option>
                        <option value="sold">Sold</option>
                    </select>
                    <button type="submit" class="btn-secondary text-sm py-2 px-3.5">Filter</button>
                </form>

                <div class="flex items-center gap-2.5">
                    <Link href="/admin/cars/import" class="btn-secondary text-sm py-2 px-3.5">
                        <font-awesome-icon :icon="['fas', 'file-csv']" />
                        <span>Import CSV</span>
                    </Link>
                    <Link href="/admin/cars/create" class="btn-gold text-sm py-2 px-4">
                        <font-awesome-icon :icon="['fas', 'plus']" />
                        <span>Add Car</span>
                    </Link>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-bold uppercase tracking-wider text-slate-600">
                            <tr>
                                <th class="px-4 py-3">Vehicle</th>
                                <th class="px-4 py-3">Condition</th>
                                <th class="px-4 py-3">Price (NGN)</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Flags</th>
                                <th class="px-4 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="car in cars.data" :key="car.id" class="hover:bg-slate-50/70">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <img v-if="car.primary_image_url" :src="car.primary_image_url" :alt="car.title" class="h-12 w-18 rounded-lg object-cover shrink-0" />
                                        <div v-else class="h-12 w-18 rounded-lg bg-navy-50 flex items-center justify-center text-navy-300 shrink-0">
                                            <font-awesome-icon :icon="['fas', 'car']" />
                                        </div>
                                        <div>
                                            <p class="font-bold text-navy-900">{{ car.title }}</p>
                                            <p class="text-xs text-slate-500">{{ car.make?.name }} {{ car.car_model?.name }} &bull; {{ car.year }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-slate-700">{{ conditionLabel(car.condition) }}</td>
                                <td class="px-4 py-3 font-display font-bold text-navy-900">{{ formatNGN(car.price) }}</td>
                                <td class="px-4 py-3">
                                    <span :class="[
                                        'inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold capitalize',
                                        car.status === 'available' ? 'bg-emerald-100 text-emerald-800' :
                                        car.status === 'reserved' ? 'bg-amber-100 text-amber-800' : 'bg-red-100 text-red-800',
                                    ]">
                                        {{ statusLabel(car.status) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 space-x-1">
                                    <span v-if="car.is_featured" class="rounded bg-gold-100 text-gold-800 px-1.5 py-0.5 text-[11px] font-bold">Featured</span>
                                    <span v-if="car.model_3d_path" class="rounded bg-navy-100 text-navy-800 px-1.5 py-0.5 text-[11px] font-bold">3D</span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                    <a :href="`/cars/${car.slug}`" target="_blank" class="text-xs font-semibold text-slate-500 hover:text-navy-900">View</a>
                                    <Link :href="`/admin/cars/${car.id}/edit`" class="text-xs font-semibold text-navy-500 hover:underline">Edit</Link>
                                    <button type="button" @click="destroy(car)" class="text-xs font-semibold text-red-600 hover:underline">Delete</button>
                                </td>
                            </tr>
                            <tr v-if="!cars.data?.length">
                                <td colspan="6" class="px-4 py-10 text-center text-slate-500">No cars found.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <nav v-if="cars.links?.length > 3" class="flex flex-wrap gap-1.5 justify-center">
                <template v-for="(link, i) in cars.links" :key="i">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        v-html="link.label"
                        :class="['px-3 py-1.5 rounded-lg text-xs font-semibold border', link.active ? 'bg-navy-900 text-gold-400 border-navy-900' : 'bg-white text-navy-900 border-slate-200']"
                    />
                    <span v-else v-html="link.label" class="px-3 py-1.5 rounded-lg text-xs text-slate-400" />
                </template>
            </nav>
        </div>
    </AuthenticatedLayout>
</template>
