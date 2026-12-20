<script setup>
import { ref } from 'vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    testimonials: Object,
    filters: Object,
    counts: Object,
});

const statusFilter = ref(props.filters?.status || '');

const doFilter = () => {
    router.get(route('admin.testimonials.index'), {
        status: statusFilter.value || undefined,
    }, { preserveState: true, replace: true });
};

const approveForm = useForm({});
const rejectForm = useForm({});
const deleteForm = useForm({});

const approve = (id) => approveForm.patch(route('admin.testimonials.approve', id), { preserveScroll: true });
const reject = (id) => rejectForm.patch(route('admin.testimonials.reject', id), { preserveScroll: true });
const destroy = (id) => {
    if (!confirm('Delete this review? This cannot be undone.')) return;
    deleteForm.delete(route('admin.testimonials.destroy', id), { preserveScroll: true });
};

const formatDate = (d) => d ? new Date(d).toLocaleDateString('en-NG', { day: 'numeric', month: 'short', year: 'numeric' }) : '—';

const statusBadge = {
    pending: 'bg-gold-100 text-gold-800',
    approved: 'bg-emerald-100 text-emerald-800',
    rejected: 'bg-red-100 text-red-700',
};
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Testimonials Management" />
        <template #header>
            <h1 class="font-display text-lg font-bold text-navy-900 truncate">Client Reviews</h1>
        </template>

        <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="font-display text-3xl font-semibold text-navy-800">Client Reviews</h1>
                <p class="text-sm text-navy-950/70 mt-0.5">Approve, reject, or delete submitted client reviews before they appear publicly.</p>
            </div>
            <Link href="/testimonials" class="btn-secondary text-xs py-2 px-4 self-start sm:self-auto">
                View Public Reviews Page →
            </Link>
        </div>

        <!-- Stats Row -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4 mb-6">
            <div class="bg-white rounded-2xl p-4 shadow-2xs border border-gold-200/80 border-l-4 border-l-gold-500">
                <p class="text-xs font-medium text-navy-950/60 uppercase tracking-wider">Pending</p>
                <p class="font-display text-3xl font-semibold text-navy-900 mt-1">{{ counts?.pending || 0 }}</p>
            </div>
            <div class="bg-white rounded-2xl p-4 shadow-2xs border border-gold-200/80 border-l-4 border-l-emerald-600">
                <p class="text-xs font-medium text-navy-950/60 uppercase tracking-wider">Approved</p>
                <p class="font-display text-3xl font-semibold text-navy-900 mt-1">{{ counts?.approved || 0 }}</p>
            </div>
            <div class="bg-white rounded-2xl p-4 shadow-2xs border border-gold-200/80 border-l-4 border-l-red-500">
                <p class="text-xs font-medium text-navy-950/60 uppercase tracking-wider">Rejected</p>
                <p class="font-display text-3xl font-semibold text-navy-900 mt-1">{{ counts?.rejected || 0 }}</p>
            </div>
            <div class="bg-white rounded-2xl p-4 shadow-2xs border border-gold-200/80 border-l-4 border-l-navy-700">
                <p class="text-xs font-medium text-navy-950/60 uppercase tracking-wider">Total</p>
                <p class="font-display text-3xl font-semibold text-navy-900 mt-1">{{ counts?.all || 0 }}</p>
            </div>
        </div>

        <!-- Filter Tabs -->
        <div class="flex gap-2 mb-5 overflow-x-auto whitespace-nowrap pb-1">
            <button
                v-for="f in [{ val: '', label: 'All' }, { val: 'pending', label: 'Pending' }, { val: 'approved', label: 'Approved' }, { val: 'rejected', label: 'Rejected' }]"
                :key="f.val"
                type="button"
                @click="statusFilter = f.val; doFilter()"
                :class="['px-4 py-2 rounded-full text-xs sm:text-sm font-medium transition-colors border', statusFilter === f.val ? 'bg-navy-700 text-white border-navy-700 shadow-xs' : 'bg-white text-navy-800 border-gold-200 hover:bg-navy-50']"
            >
                {{ f.label }}
            </button>
        </div>

        <!-- Cards Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            <div v-if="!testimonials?.data?.length" class="col-span-full text-center py-20 text-navy-950/50 bg-white rounded-2xl border border-gold-200/70">
                <font-awesome-icon :icon="['fas', 'star']" class="text-3xl text-gold-300 mb-3" />
                <p class="text-sm">No reviews found for this filter.</p>
            </div>

            <div
                v-for="t in testimonials?.data"
                :key="t.id"
                class="bg-white rounded-2xl p-5 shadow-2xs border border-gold-200/80 flex flex-col"
            >
                <div class="flex items-start justify-between gap-2 mb-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-full bg-navy-700 text-gold-100 flex items-center justify-center font-semibold text-sm shrink-0">
                            {{ (t.name?.[0] || 'C').toUpperCase() }}
                        </div>
                        <div class="min-w-0">
                            <p class="font-semibold text-navy-950 text-sm truncate">{{ t.name }}</p>
                            <p v-if="t.occupation" class="text-xs text-navy-950/55 truncate">{{ t.occupation }}</p>
                        </div>
                    </div>
                    <span :class="['px-2.5 py-1 rounded-full text-xs font-semibold capitalize shrink-0', statusBadge[t.status]]">{{ t.status }}</span>
                </div>

                <div class="flex gap-0.5 mb-3 text-xs">
                    <font-awesome-icon
                        v-for="n in 5"
                        :key="n"
                        :icon="['fas', 'star']"
                        :class="n <= t.rating ? 'text-gold-500' : 'text-stone-200'"
                    />
                </div>

                <p class="text-sm text-navy-950/80 italic flex-1 mb-4 leading-relaxed whitespace-pre-line">"{{ t.message }}"</p>

                <p class="text-xs text-navy-950/50 mb-4">Submitted {{ formatDate(t.created_at) }}</p>

                <div class="flex gap-2 pt-3 border-t border-gold-200/60">
                    <button
                        v-if="t.status !== 'approved'"
                        type="button"
                        @click="approve(t.id)"
                        :disabled="approveForm.processing"
                        class="flex-1 flex items-center justify-center gap-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-medium text-xs px-3 py-2 rounded-lg transition-colors disabled:opacity-60"
                    >
                        <font-awesome-icon :icon="['fas', 'check']" />
                        <span>Approve</span>
                    </button>
                    <button
                        v-if="t.status !== 'rejected'"
                        type="button"
                        @click="reject(t.id)"
                        :disabled="rejectForm.processing"
                        class="flex-1 flex items-center justify-center gap-1.5 bg-gold-100 hover:bg-gold-200 text-gold-900 font-medium text-xs px-3 py-2 rounded-lg transition-colors disabled:opacity-60"
                    >
                        <font-awesome-icon :icon="['fas', 'xmark']" />
                        <span>Reject</span>
                    </button>
                    <button
                        type="button"
                        @click="destroy(t.id)"
                        :disabled="deleteForm.processing"
                        class="px-3 py-2 bg-red-50 hover:bg-red-100 text-red-600 rounded-lg transition-colors disabled:opacity-60"
                        aria-label="Delete review"
                    >
                        <font-awesome-icon :icon="['fas', 'trash']" />
                    </button>
                </div>
            </div>
        </div>

        <!-- Pagination -->
        <div v-if="testimonials?.links?.length > 3" class="flex justify-end mt-6 gap-2 flex-wrap">
            <template v-for="link in testimonials.links" :key="link.label">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    :class="['px-3.5 py-1.5 rounded-full text-xs font-medium border transition-colors', link.active ? 'bg-navy-700 text-white border-navy-700' : 'bg-white text-navy-800 border-gold-200 hover:bg-navy-50']"
                    v-html="link.label"
                />
            </template>
        </div>
    </AuthenticatedLayout>
</template>
