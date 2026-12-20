<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

defineProps({
    faqs: { type: Array, default: () => [] },
});

const isModalOpen = ref(false);
const editingId = ref(null);

const form = useForm({
    category: 'Buying Process',
    question: '',
    answer: '',
    sort_order: 0,
    is_published: true,
});

const openCreate = () => {
    editingId.value = null;
    form.reset();
    form.clearErrors();
    form.category = 'Buying Process';
    form.sort_order = 0;
    form.is_published = true;
    isModalOpen.value = true;
};

const openEdit = (faq) => {
    editingId.value = faq.id;
    form.clearErrors();
    form.category = faq.category || 'General';
    form.question = faq.question || '';
    form.answer = faq.answer || '';
    form.sort_order = faq.sort_order ?? 0;
    form.is_published = Boolean(faq.is_published);
    isModalOpen.value = true;
};

const closeModal = () => {
    if (form.processing) return;
    isModalOpen.value = false;
    editingId.value = null;
};

const submit = () => {
    if (editingId.value) {
        form.put(`/admin/faqs/${editingId.value}`, {
            preserveScroll: true,
            onSuccess: () => {
                isModalOpen.value = false;
                editingId.value = null;
            },
        });
    } else {
        form.post('/admin/faqs', {
            preserveScroll: true,
            onSuccess: () => {
                form.reset('question', 'answer');
                isModalOpen.value = false;
            },
        });
    }
};

const destroy = (faq) => {
    if (!confirm('Delete this FAQ?')) return;
    router.delete(`/admin/faqs/${faq.id}`, { preserveScroll: true });
};

const onKeydown = (e) => {
    if (e.key === 'Escape' && isModalOpen.value) {
        closeModal();
    }
};

onMounted(() => window.addEventListener('keydown', onKeydown));
onUnmounted(() => window.removeEventListener('keydown', onKeydown));
</script>

<template>
    <Head title="Manage FAQs" />
    <AuthenticatedLayout>
        <template #header>
            <h1 class="font-display text-lg font-bold text-navy-900">Frequently Asked Questions</h1>
        </template>

        <div class="max-w-5xl space-y-5">
            <!-- Top bar -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-slate-600">
                    Manage the questions and answers shown on your public FAQ page ({{ faqs.length }} total).
                </p>
                <button type="button" @click="openCreate" class="btn-gold text-sm py-2 px-4">
                    <font-awesome-icon :icon="['fas', 'plus']" class="text-xs" />
                    <span>Add FAQ</span>
                </button>
            </div>

            <!-- FAQ List -->
            <div v-if="faqs.length" class="space-y-3">
                <div
                    v-for="faq in faqs"
                    :key="faq.id"
                    class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-start justify-between gap-3 sm:gap-4 shadow-2xs"
                >
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-bold uppercase tracking-wider text-gold-700">{{ faq.category }}</span>
                            <span
                                :class="[
                                    'rounded-full px-2 py-0.5 text-[10px] font-bold uppercase',
                                    faq.is_published ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600',
                                ]"
                            >
                                {{ faq.is_published ? 'Published' : 'Draft' }}
                            </span>
                            <span class="text-[11px] text-slate-400">Order: {{ faq.sort_order }}</span>
                        </div>
                        <h3 class="font-display font-bold text-navy-900 mt-1">{{ faq.question }}</h3>
                        <p class="text-sm text-slate-600 mt-1 whitespace-pre-line">{{ faq.answer }}</p>
                    </div>
                    <div class="flex items-center gap-4 pt-3 sm:pt-0 border-t sm:border-0 border-slate-100 shrink-0">
                        <button type="button" @click="openEdit(faq)" class="text-xs font-semibold text-navy-600 hover:underline py-1">
                            Edit
                        </button>
                        <button type="button" @click="destroy(faq)" class="text-xs font-semibold text-red-600 hover:underline py-1">
                            Delete
                        </button>
                    </div>
                </div>
            </div>

            <div v-else class="bg-white rounded-2xl border border-slate-200 p-12 text-center">
                <font-awesome-icon :icon="['fas', 'circle-question']" class="text-4xl text-navy-200 mb-3" />
                <p class="font-display font-bold text-navy-900">No FAQs yet</p>
                <p class="text-sm text-slate-500 mt-1">Click &ldquo;Add FAQ&rdquo; to publish your first question and answer.</p>
                <button type="button" @click="openCreate" class="btn-gold text-sm mt-5">
                    <font-awesome-icon :icon="['fas', 'plus']" class="text-xs" />
                    <span>Add FAQ</span>
                </button>
            </div>
        </div>

        <!-- Add / Edit FAQ Popup Dialog -->
        <transition
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-100 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="isModalOpen"
                class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-navy-950/60 backdrop-blur-xs p-0 sm:p-4"
                role="dialog"
                aria-modal="true"
                :aria-label="editingId ? 'Edit FAQ' : 'Add FAQ'"
                @click.self="closeModal"
            >
                <div class="bg-white rounded-t-2xl sm:rounded-2xl max-w-xl w-full max-h-[90dvh] overflow-y-auto p-5 sm:p-6 pb-[calc(1.25rem+env(safe-area-inset-bottom))] sm:pb-6 shadow-2xl border border-slate-200">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-5">
                        <h2 class="font-display text-lg font-extrabold text-navy-900">
                            {{ editingId ? 'Edit FAQ' : 'Add New FAQ' }}
                        </h2>
                        <button
                            type="button"
                            @click="closeModal"
                            class="p-1.5 rounded-lg text-slate-400 hover:text-navy-900 hover:bg-slate-100"
                            aria-label="Close dialog"
                        >
                            <font-awesome-icon :icon="['fas', 'xmark']" />
                        </button>
                    </div>

                    <form @submit.prevent="submit" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div class="sm:col-span-2">
                                <label class="mb-1">Category *</label>
                                <input
                                    v-model="form.category"
                                    type="text"
                                    list="faq-categories"
                                    required
                                    placeholder="e.g. Buying Process, Inspections"
                                />
                                <datalist id="faq-categories">
                                    <option value="Buying Process" />
                                    <option value="Inspections" />
                                    <option value="Payment Methods" />
                                    <option value="Documentation & Warranty" />
                                    <option value="General" />
                                </datalist>
                                <p v-if="form.errors.category" class="error">{{ form.errors.category }}</p>
                            </div>
                            <div>
                                <label class="mb-1">Sort Order</label>
                                <input v-model="form.sort_order" type="number" min="0" />
                            </div>
                        </div>

                        <div>
                            <label class="mb-1">Question *</label>
                            <input v-model="form.question" type="text" required placeholder="Enter the question..." />
                            <p v-if="form.errors.question" class="error">{{ form.errors.question }}</p>
                        </div>

                        <div>
                            <label class="mb-1">Answer *</label>
                            <textarea v-model="form.answer" rows="4" required placeholder="Enter the answer..." />
                            <p v-if="form.errors.answer" class="error">{{ form.errors.answer }}</p>
                        </div>

                        <label class="inline-flex items-center gap-2 cursor-pointer pt-1">
                            <input v-model="form.is_published" type="checkbox" class="rounded border-slate-300 text-navy-500 focus:ring-navy-500" />
                            <span class="text-sm font-medium text-navy-900">Published on public FAQ page</span>
                        </label>

                        <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-slate-100">
                            <button type="button" @click="closeModal" class="btn-secondary text-sm py-2 px-4">
                                Cancel
                            </button>
                            <button type="submit" :disabled="form.processing" class="btn-gold text-sm py-2 px-5">
                                <font-awesome-icon v-if="form.processing" :icon="['fas', 'spinner']" class="animate-spin" />
                                <span>{{ editingId ? 'Update FAQ' : 'Save FAQ' }}</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </transition>
    </AuthenticatedLayout>
</template>
