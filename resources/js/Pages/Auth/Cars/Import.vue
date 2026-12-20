<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

defineProps({
    columns: { type: Array, default: () => [] },
    report: { type: Object, default: null },
});

const form = useForm({
    file: null,
});

const submit = () => {
    form.post('/admin/cars/import', {
        forceFormData: true,
    });
};
</script>

<template>
    <Head title="Bulk CSV Import" />
    <AuthenticatedLayout>
        <template #header>
            <h1 class="font-display text-lg font-bold text-navy-900">Bulk CSV Inventory Import</h1>
        </template>

        <div class="max-w-4xl space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-display font-bold text-navy-900">Upload Inventory CSV</h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Required columns: <strong>make, model, year, price, condition</strong>.
                            Separate multiple features or <code>image_urls</code> with <code>|</code>.
                        </p>
                    </div>
                    <a href="/admin/cars/import/template" class="btn-secondary text-sm py-2 px-4">
                        <font-awesome-icon :icon="['fas', 'download']" />
                        <span>Download Template</span>
                    </a>
                </div>

                <form @submit.prevent="submit" class="space-y-4 pt-2">
                    <input
                        type="file"
                        accept=".csv,text/csv"
                        required
                        @change="form.file = $event.target.files?.[0] || null"
                        class="block w-full text-sm text-slate-700 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-navy-50 file:text-navy-700 hover:file:bg-navy-100"
                    />
                    <p v-if="form.errors.file" class="error">{{ form.errors.file }}</p>

                    <div class="flex items-center gap-3">
                        <button type="submit" :disabled="form.processing || !form.file" class="btn-gold">
                            <font-awesome-icon :icon="['fas', form.processing ? 'spinner' : 'upload']" :class="{ 'animate-spin': form.processing }" />
                            <span>{{ form.processing ? 'Importing...' : 'Run Import' }}</span>
                        </button>
                        <Link href="/admin/cars" class="btn-secondary text-sm">Back to Cars</Link>
                    </div>
                </form>
            </div>

            <!-- Validation Report -->
            <div v-if="report" class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
                <h2 class="font-display font-bold text-navy-900">Import Report</h2>
                <div class="flex gap-4 text-sm">
                    <span class="rounded-lg bg-emerald-100 text-emerald-800 px-3 py-1.5 font-bold">Imported: {{ report.imported }}</span>
                    <span class="rounded-lg bg-red-100 text-red-800 px-3 py-1.5 font-bold">Failed: {{ report.failed }}</span>
                </div>
                <div v-if="report.errors?.length" class="border border-red-200 rounded-xl overflow-hidden">
                    <table class="min-w-full text-xs divide-y divide-red-100">
                        <thead class="bg-red-50 text-red-800 font-bold text-left">
                            <tr>
                                <th class="px-3 py-2 w-20">Row</th>
                                <th class="px-3 py-2">Validation Errors</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-red-100">
                            <tr v-for="(err, idx) in report.errors" :key="idx">
                                <td class="px-3 py-2 font-bold text-red-900">#{{ err.row }}</td>
                                <td class="px-3 py-2 text-red-700">{{ err.messages.join(' ') }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-6">
                <h3 class="font-display font-bold text-sm text-navy-900 mb-2">Supported Columns</h3>
                <div class="flex flex-wrap gap-1.5">
                    <code v-for="col in columns" :key="col" class="rounded bg-slate-100 px-2 py-0.5 text-xs text-navy-900">{{ col }}</code>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
