<script setup>
import { useForm, Head, Link } from '@inertiajs/vue3';
import BrandLogo from '@/Components/BrandLogo.vue';

defineOptions({ layout: null });

const form = useForm({
    login: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head title="Staff Sign In" />
    <div class="min-h-screen flex flex-col justify-center bg-gradient-to-br from-navy-950 via-navy-900 to-navy-800 px-4 py-12">
        <div class="sm:mx-auto sm:w-full sm:max-w-md text-center mb-8">
            <Link href="/" class="inline-block">
                <BrandLogo variant="light" size="lg" />
            </Link>
            <h1 class="mt-4 font-display text-2xl font-extrabold text-white">Staff Sign In</h1>
            <p class="mt-1 text-sm text-slate-300">Manage inventory, car requests, and showroom settings.</p>
        </div>

        <div class="sm:mx-auto sm:w-full sm:max-w-md bg-white text-charcoal rounded-2xl shadow-2xl border border-gold-500/20 p-7 sm:p-8">
            <form @submit.prevent="submit" class="space-y-5">
                <div>
                    <label for="login" class="mb-1">Email or Username</label>
                    <input id="login" v-model="form.login" type="text" required autofocus placeholder="admin@klgautos.com" />
                    <p v-if="form.errors.login" class="error">{{ form.errors.login }}</p>
                </div>

                <div>
                    <label for="password" class="mb-1">Password</label>
                    <input id="password" v-model="form.password" type="password" required placeholder="••••••••" />
                    <p v-if="form.errors.password" class="error">{{ form.errors.password }}</p>
                </div>

                <label class="flex items-center gap-2 cursor-pointer">
                    <input v-model="form.remember" type="checkbox" class="rounded border-slate-300 text-navy-500 focus:ring-navy-500" />
                    <span class="text-sm text-slate-600">Remember me</span>
                </label>

                <button type="submit" :disabled="form.processing" class="btn-gold w-full py-3">
                    <font-awesome-icon v-if="form.processing" :icon="['fas', 'spinner']" class="animate-spin" />
                    <span>{{ form.processing ? 'Signing in...' : 'Sign In' }}</span>
                </button>
            </form>

            <div class="mt-6 text-center">
                <Link href="/" class="text-xs font-semibold text-navy-500 hover:underline">&larr; Back to KLG Autos website</Link>
            </div>
        </div>
    </div>
</template>
