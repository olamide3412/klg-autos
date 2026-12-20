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
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <form @submit.prevent="apply" class="grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-wrap items-center gap-2.5 w-full lg:w-auto">
                    <input v-model="form.search" type="search" placeholder="Search title, make, VIN..." class="w-full sm:col-span-2 lg:!w-56 text-sm" />
                    <select v-model="form.make" @change="apply" class="w-full lg:!w-auto text-sm">
                        <option value="">All Makes</option>
                        <option v-for="m in makes" :key="m.id" :value="m.id">{{ m.name }}</option>
                    </select>
                    <select v-model="form.condition" @change="apply" class="w-full lg:!w-auto text-sm">
                        <option value="">All Conditions</option>
                        <option value="new">Brand New</option>
                        <option value="foreign_used">Foreign Used</option>
                        <option value="nigerian_used">Nigerian Used</option>
                    </select>
                    <select v-model="form.status" @change="apply" class="w-full lg:!w-auto text-sm">
                        <option value="">All Statuses</option>
                        <option value="available">Available</option>
                        <option value="reserved">Reserved</option>
                        <option value="sold">Sold</option>
                    </select>
                    <button type="submit" class="btn-secondary text-sm py-2 px-3.5 w-full sm:col-span-2 lg:w-auto">Filter</button>
                </form>

                <div class="grid grid-cols-2 sm:flex items-center gap-2.5 w-full lg:w-auto">
                    <Link href="/admin/cars/import" class="btn-secondary text-sm py-2 px-3.5 justify-center">
                        <font-awesome-icon :icon="['fas', 'file-csv']" />
                        <span>Import CSV</span>
                    </Link>
                    <Link href="/admin/cars/create" class="btn-gold text-sm py-2 px-4 justify-center">
                        <font-awesome-icon :icon="['fas', 'plus']" />
                        <span>Add Car</span>
                    </Link>
                </div>
            </div>

            <!-- Custom Mobile Card View -->
            <div class="md:hidden space-y-3">
                <div
                    v-for="car in cars.data"
                    :key="`m-${car.id}`"
                    class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs"
                >
                    <div class="p-4 space-y-3">
                        <div class="flex items-start gap-3">
                            <img v-if="car.primary_image_url" :src="car.primary_image_url" :alt="car.title" class="h-16 w-24 rounded-xl object-cover shrink-0" />
                            <div v-else class="h-16 w-24 rounded-xl bg-navy-50 flex items-center justify-center text-navy-300 shrink-0">
                                <font-awesome-icon :icon="['fas', 'car']" class="text-xl" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-start justify-between gap-2">
                                    <p class="font-bold text-navy-900 text-sm leading-snug line-clamp-2">{{ car.title }}</p>
                                    <span :class="[
                                        'shrink-0 inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold capitalize',
                                        car.status === 'available' ? 'bg-emerald-100 text-emerald-800' :
                                        car.status === 'reserved' ? 'bg-amber-100 text-amber-800' : 'bg-red-100 text-red-800',
                                    ]">
                                        {{ statusLabel(car.status) }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 mt-0.5 truncate">{{ car.make?.name }} {{ car.car_model?.name }} &bull; {{ car.year }}</p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                            <p class="font-display font-black text-lg text-navy-900">{{ formatNGN(car.price) }}</p>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="rounded-full bg-slate-100 text-slate-700 px-2.5 py-0.5 text-[11px] font-semibold">{{ conditionLabel(car.condition) }}</span>
                                <span v-if="car.is_featured" class="rounded-full bg-gold-100 text-gold-800 px-2 py-0.5 text-[10px] font-bold">Featured</span>
                                <span v-if="car.model_3d_path" class="rounded-full bg-navy-100 text-navy-800 px-2 py-0.5 text-[10px] font-bold">3D</span>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 divide-x divide-slate-100 border-t border-slate-100 text-xs font-semibold">
                        <a :href="`/cars/${car.slug}`" target="_blank" class="flex items-center justify-center gap-1.5 py-2.5 text-slate-600 hover:bg-slate-50">
                            <font-awesome-icon :icon="['fas', 'eye']" class="text-[11px]" />
                            <span>View</span>
                        </a>
                        <Link :href="`/admin/cars/${car.id}/edit`" class="flex items-center justify-center gap-1.5 py-2.5 text-navy-600 hover:bg-navy-50">
                            <font-awesome-icon :icon="['fas', 'pen-to-square']" class="text-[11px]" />
                            <span>Edit</span>
                        </Link>
                        <button type="button" @click="destroy(car)" class="flex items-center justify-center gap-1.5 py-2.5 text-red-600 hover:bg-red-50">
                            <font-awesome-icon :icon="['fas', 'trash']" class="text-[11px]" />
                            <span>Delete</span>
                        </button>
                    </div>
                </div>
                <p v-if="!cars.data?.length" class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-sm text-slate-500">
                    No cars found.
                </p>
            </div>

            <!-- Desktop Table View -->
            <div class="hidden md:block bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs">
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
