<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

defineProps({
    makes: { type: Array, default: () => [] },
});

const makeForm = useForm({ name: '' });
const newModels = ref({});

const addMake = () => {
    makeForm.post('/admin/makes', {
        preserveScroll: true,
        onSuccess: () => makeForm.reset(),
    });
};

const deleteMake = (make) => {
    if (!confirm(`Delete make "${make.name}" and its models?`)) return;
    router.delete(`/admin/makes/${make.id}`, { preserveScroll: true });
};

const addModel = (make) => {
    const name = (newModels.value[make.id] || '').trim();
    if (!name) return;
    router.post(`/admin/makes/${make.id}/models`, { name }, {
        preserveScroll: true,
        onSuccess: () => { newModels.value[make.id] = ''; },
    });
};

const deleteModel = (model) => {
    if (!confirm(`Delete model "${model.name}"?`)) return;
    router.delete(`/admin/models/${model.id}`, { preserveScroll: true });
};
</script>

<template>
    <Head title="Makes & Models" />
    <AuthenticatedLayout>
        <template #header>
            <h1 class="font-display text-lg font-bold text-navy-900">Makes &amp; Models</h1>
        </template>

        <div class="max-w-5xl space-y-6">
            <form @submit.prevent="addMake" class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-wrap gap-3 items-end">
                <div class="flex-1 min-w-[220px]">
                    <label class="mb-1">Add New Make</label>
                    <input v-model="makeForm.name" type="text" required placeholder="e.g. Porsche, Mazda" />
                    <p v-if="makeForm.errors.name" class="error">{{ makeForm.errors.name }}</p>
                </div>
                <button type="submit" :disabled="makeForm.processing" class="btn-gold">Add Make</button>
            </form>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div v-for="make in makes" :key="make.id" class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                        <div>
                            <h2 class="font-display font-bold text-navy-900">{{ make.name }}</h2>
                            <p class="text-xs text-slate-500">{{ make.car_models?.length || 0 }} models &bull; {{ make.cars_count || 0 }} cars</p>
                        </div>
                        <button type="button" @click="deleteMake(make)" class="text-xs font-semibold text-red-600 hover:underline">Delete</button>
                    </div>

                    <div class="flex flex-wrap gap-1.5">
                        <span
                            v-for="m in make.car_models"
                            :key="m.id"
                            class="inline-flex items-center gap-1.5 rounded-full bg-surface border border-slate-200 px-2.5 py-0.5 text-xs font-medium text-navy-900"
                        >
                            <span>{{ m.name }}</span>
                            <button type="button" @click="deleteModel(m)" class="text-slate-400 hover:text-red-600">&times;</button>
                        </span>
                    </div>

                    <form @submit.prevent="addModel(make)" class="flex gap-2 pt-1">
                        <input v-model="newModels[make.id]" type="text" placeholder="Add model..." class="!py-1.5 text-xs" />
                        <button type="submit" class="btn-secondary text-xs py-1.5 px-3">Add</button>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
