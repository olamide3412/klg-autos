<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { useForm, usePage, Head, Link } from '@inertiajs/vue3';
import BrandLogo from '@/Components/BrandLogo.vue';
import TextInput from '@/Components/Forms/TextInput.vue';
import { useToast } from 'vue-toastification';

defineOptions({ layout: null });

const page = usePage();
const toast = useToast();

const site = computed(() => page.props.site || {});
const siteKey = computed(() => page.props.turnstileSiteKey || '');
const isTurnstileActive = computed(() => Boolean(siteKey.value));

const form = useForm({
    login: '',
    password: '',
    remember: false,
    cf_turnstile_response: '',
});

const turnstileWidgetId = ref(null);
const turnstileError = ref('');
let isUnmounted = false;

const renderTurnstile = () => {
    if (isUnmounted || !isTurnstileActive.value) return;
    const container = document.getElementById('cf-turnstile-widget');
    if (!window.turnstile || !container || turnstileWidgetId.value !== null) return;

    try {
        turnstileWidgetId.value = window.turnstile.render('#cf-turnstile-widget', {
            sitekey: siteKey.value,
            theme: 'light',
            callback: (token) => {
                form.cf_turnstile_response = token;
                turnstileError.value = '';
            },
            'expired-callback': () => {
                form.cf_turnstile_response = '';
                turnstileError.value = 'CAPTCHA expired. Please verify again.';
                resetTurnstile();
            },
            'error-callback': () => {
                form.cf_turnstile_response = '';
                turnstileError.value = 'CAPTCHA error. Please try again.';
                resetTurnstile();
            },
        });
    } catch (e) {
        turnstileError.value = 'Unable to initialize CAPTCHA. Please refresh the page.';
    }
};

const loadTurnstile = () => {
    if (!isTurnstileActive.value) return;
    if (window.turnstile) {
        renderTurnstile();
        return;
    }

    const existingScript = document.querySelector('script[src*="challenges.cloudflare.com/turnstile"]');
    if (existingScript) {
        existingScript.addEventListener('load', renderTurnstile, { once: true });
        return;
    }

    const script = document.createElement('script');
    script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
    script.async = true;
    script.defer = true;

    script.onload = () => {
        renderTurnstile();
    };

    script.onerror = () => {
        script.remove();
        turnstileError.value = 'Failed to load CAPTCHA. Please refresh the page.';
    };

    document.head.appendChild(script);
};

const resetTurnstile = () => {
    if (window.turnstile && turnstileWidgetId.value !== null) {
        try {
            window.turnstile.reset(turnstileWidgetId.value);
        } catch (_) {}
    }
};

onMounted(() => {
    if (isTurnstileActive.value) {
        loadTurnstile();
    }
});

onUnmounted(() => {
    isUnmounted = true;
    if (window.turnstile && turnstileWidgetId.value !== null) {
        try {
            window.turnstile.remove(turnstileWidgetId.value);
        } catch (_) {}
        turnstileWidgetId.value = null;
    }
});

const handleLogin = () => {
    if (isTurnstileActive.value && !form.cf_turnstile_response) {
        turnstileError.value = 'Please complete the CAPTCHA verification.';
        return;
    }

    form.post('/login', {
        onFinish: () => {
            form.reset('password');
        },
        onError: () => {
            form.reset('password');
            toast.error(form.errors.login || form.errors.cf_turnstile_response || 'Something went wrong, please try again.');
            if (isTurnstileActive.value) {
                resetTurnstile();
                form.cf_turnstile_response = '';
            }
        },
    });
};
</script>

<template>
    <Head>
        <title>Login - {{ site.name || 'KLG Autos' }}</title>
        <meta name="robots" content="noindex, nofollow" />
    </Head>

    <div class="min-h-dvh flex flex-col items-center justify-between p-4 sm:p-6 bg-slate-100 text-slate-900 font-sans">
        <div class="h-2 shrink-0" aria-hidden="true" />

        <!-- Login Card -->
        <div class="my-auto w-full max-w-md bg-white rounded-2xl shadow-xl border border-slate-200 p-6 sm:p-8 space-y-6">
            <!-- Branded Header -->
            <div class="text-center space-y-2">
                <div class="flex justify-center mb-3">
                    <BrandLogo variant="dark" size="lg" />
                </div>
                <h1 class="font-display text-2xl font-black text-navy-900 tracking-tight">
                    {{ site.name || 'KLG Autos' }}
                </h1>
                <p class="text-xs font-bold text-gold-700 uppercase tracking-widest">
                    Showroom Admin Portal
                </p>
                <p class="text-xs text-slate-500">
                    Welcome back! Please sign in with your account to continue.
                </p>
            </div>

            <!-- Form -->
            <form @submit.prevent="handleLogin" class="space-y-4">
                <TextInput
                    name="login"
                    label="Email or Username"
                    v-model="form.login"
                    type="text"
                    placeholder="e.g. admin or admin@klgautos.com"
                    :message="form.errors.login"
                    autofocus
                    autocomplete="username"
                    :required="true"
                />

                <TextInput
                    name="password"
                    label="Password"
                    type="password"
                    v-model="form.password"
                    placeholder="••••••••"
                    :message="form.errors.password"
                    autocomplete="current-password"
                    :required="true"
                />

                <!-- Cloudflare Turnstile Widget -->
                <div v-if="isTurnstileActive" class="flex flex-col items-center gap-1 pt-1">
                    <div class="w-full flex justify-center overflow-x-auto">
                        <div id="cf-turnstile-widget" class="cf-turnstile"></div>
                    </div>
                    <p v-if="turnstileError" class="text-red-600 text-xs text-center font-medium">
                        {{ turnstileError }}
                    </p>
                    <p v-if="form.errors.cf_turnstile_response" class="text-red-600 text-xs text-center font-medium">
                        {{ form.errors.cf_turnstile_response }}
                    </p>
                </div>

                <!-- Remember Me -->
                <div class="flex items-center justify-between pt-1">
                    <label class="flex items-center gap-2 cursor-pointer select-none">
                        <input
                            type="checkbox"
                            class="h-4 w-4 text-navy-600 focus:ring-navy-500 border-slate-300 rounded cursor-pointer"
                            v-model="form.remember"
                        />
                        <span class="text-xs text-slate-600 font-medium">Remember me</span>
                    </label>
                </div>

                <!-- Submit Button -->
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full py-3 bg-navy-900 hover:bg-navy-800 text-gold-400 font-bold text-sm rounded-xl shadow-lg shadow-navy-900/20 transition duration-200 transform hover:scale-[1.01] active:scale-[0.99] disabled:opacity-50 flex items-center justify-center gap-2 cursor-pointer"
                >
                    <font-awesome-icon v-if="form.processing" :icon="['fas', 'spinner']" class="animate-spin" />
                    <span>{{ form.processing ? 'Signing in…' : 'Sign In' }}</span>
                </button>

                <!-- Powered by Branding -->
                <p class="text-center text-[11px] text-slate-400 font-medium tracking-wide pt-1">
                    Powered by <span class="font-bold text-slate-600">{{ site.parent_brand || site.name || 'KLG Autos' }}</span>
                </p>
            </form>
        </div>

        <!-- Bottom Link -->
        <footer class="py-3 text-center text-xs text-slate-500">
            <Link href="/" class="hover:text-navy-700 font-semibold transition">
                &larr; Back to {{ site.name || 'KLG Autos' }} Website
            </Link>
        </footer>
    </div>
</template>
