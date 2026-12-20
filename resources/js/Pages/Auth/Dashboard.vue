<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { formatNGN, conditionLabel } from '@/Utils/formatCurrency';

defineProps({
    stats: { type: Object, required: true },
    recentRequests: { type: Array, default: () => [] },
    recentCars: { type: Array, default: () => [] },
});

const cards = (s) => [
    { label: 'Available Cars', value: s.available_cars, sub: `${s.total_cars} total`, icon: 'car', href: '/admin/cars', accent: 'bg-navy-900 text-gold-500' },
    { label: 'New Requests', value: s.new_requests, sub: `${s.total_requests} total`, icon: 'inbox', href: '/admin/requests?status=new', accent: 'bg-gold-500 text-navy-900' },
    { label: 'Unread Messages', value: s.unread_messages, sub: 'Contact inbox', icon: 'envelope', href: '/admin/messages?status=unread', accent: 'bg-navy-500 text-white' },
    { label: 'Page Views (7d)', value: (s.views_7d ?? 0).toLocaleString(), sub: 'Public showroom', icon: 'chart-column', href: '/admin/analytics', accent: 'bg-slate-800 text-gold-400' },
];
</script>

<template>
    <Head title="Dashboard" />
    <AuthenticatedLayout>
        <template #header>
            <h1 class="font-display text-lg font-bold text-navy-900">Dashboard</h1>
        </template>

        <div class="space-y-6">
            <!-- Quick Actions -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-slate-600">Overview of your showroom inventory and customer enquiries.</p>
                <div class="flex flex-wrap gap-2.5">
                    <Link href="/admin/cars/create" class="btn-gold text-sm py-2 px-4">
                        <font-awesome-icon :icon="['fas', 'plus']" class="text-xs" />
                        <span>Add Car</span>
                    </Link>
                    <Link href="/admin/cars/import" class="btn-secondary text-sm py-2 px-4">
                        <font-awesome-icon :icon="['fas', 'file-csv']" class="text-xs" />
                        <span>Import CSV</span>
                    </Link>
                </div>
            </div>

            <!-- Stats -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <Link
                    v-for="c in cards(stats)"
                    :key="c.label"
                    :href="c.href"
                    class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 flex items-start sm:items-center justify-between gap-2 hover:border-navy-400 hover:shadow-sm transition-all"
                >
                    <div class="min-w-0">
                        <p class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-slate-500 leading-tight">{{ c.label }}</p>
                        <p class="mt-1 font-display text-2xl sm:text-3xl font-black text-navy-900">{{ c.value }}</p>
                        <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5 truncate">{{ c.sub }}</p>
                    </div>
                    <span :class="['inline-flex h-9 w-9 sm:h-12 sm:w-12 items-center justify-center rounded-xl text-sm sm:text-lg shrink-0', c.accent]">
                        <font-awesome-icon :icon="['fas', c.icon]" />
                    </span>
                </Link>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Recent Requests -->
                <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                        <h2 class="font-display font-bold text-navy-900">Recent Car Requests</h2>
                        <Link href="/admin/requests" class="text-xs font-semibold text-navy-500 hover:underline">View all &rarr;</Link>
                    </div>
                    <div v-if="recentRequests.length" class="divide-y divide-slate-100">
                        <div v-for="req in recentRequests" :key="req.id" class="px-4 sm:px-5 py-3.5 flex flex-wrap sm:flex-nowrap items-center justify-between gap-2 sm:gap-4 text-sm">
                            <div class="min-w-0">
                                <p class="font-bold text-navy-900 truncate">{{ req.name }} &mdash; {{ req.make }} {{ req.model }}</p>
                                <p class="text-xs text-slate-500">{{ req.reference }} &bull; {{ req.phone }}</p>
                            </div>
                            <span class="shrink-0 rounded-full bg-navy-50 text-navy-700 px-2.5 py-0.5 text-xs font-bold capitalize">
                                {{ req.status.replace('_', ' ') }}
                            </span>
                        </div>
                    </div>
                    <p v-else class="p-8 text-center text-sm text-slate-500">No car requests yet.</p>
                </div>

                <!-- Recent Cars -->
                <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                        <h2 class="font-display font-bold text-navy-900">Recently Added Cars</h2>
                        <Link href="/admin/cars" class="text-xs font-semibold text-navy-500 hover:underline">View all &rarr;</Link>
                    </div>
                    <div v-if="recentCars.length" class="divide-y divide-slate-100">
                        <Link
                            v-for="car in recentCars"
                            :key="car.id"
                            :href="`/admin/cars/${car.id}/edit`"
                            class="px-4 sm:px-5 py-3 flex flex-wrap sm:flex-nowrap items-center justify-between gap-2.5 sm:gap-3 hover:bg-slate-50 transition-colors"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <img
                                    v-if="car.primary_image_url"
                                    :src="car.primary_image_url"
                                    :alt="car.title"
                                    class="h-11 w-16 rounded-lg object-cover shrink-0"
                                />
                                <div v-else class="h-11 w-16 rounded-lg bg-navy-50 flex items-center justify-center text-navy-300 shrink-0">
                                    <font-awesome-icon :icon="['fas', 'car']" />
                                </div>
                                <div class="min-w-0">
                                    <p class="font-bold text-sm text-navy-900 truncate">{{ car.title }}</p>
                                    <p class="text-xs text-slate-500">{{ conditionLabel(car.condition) }} &bull; {{ car.status }}</p>
                                </div>
                            </div>
                            <span class="shrink-0 font-display font-extrabold text-sm text-gold-700">{{ formatNGN(car.price) }}</span>
                        </Link>
                    </div>
                    <p v-else class="p-8 text-center text-sm text-slate-500">No cars added yet.</p>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
