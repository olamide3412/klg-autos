<script setup>
import { computed, watch, onMounted, onUnmounted, nextTick } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import AOS from 'aos';
import Navbar from '@/Components/Navigations/Navbar.vue';
import WhatsAppButton from '@/Components/WhatsAppButton.vue';
import Footer from '@/Components/Footer.vue';
import FlashMessages from '@/Components/FlashMessages.vue';
import RouteLoader from '@/Components/Common/RouteLoader.vue';
import MobileStickyBar from '@/Components/MobileStickyBar.vue';

const page = usePage();
const isLight = computed(() => page.props.site?.public_theme === 'light');

watch(isLight, (light) => {
    if (typeof document === 'undefined') return;
    document.body.dataset.publicTheme = light ? 'light' : 'dark';
    document.body.classList.toggle('bg-[#f6f8fc]', light);
    document.body.classList.toggle('text-slate-800', light);
    document.body.classList.toggle('bg-obsidian', !light);
    document.body.classList.toggle('text-slate-100', !light);
}, { immediate: true });

let offNavigate = null;

onMounted(() => {
    AOS.refresh();
    offNavigate = router.on('navigate', () => {
        nextTick(() => {
            setTimeout(() => {
                AOS.refreshHard();
            }, 50);
        });
    });
});

onUnmounted(() => {
    if (offNavigate) offNavigate();
});
</script>

<template>
    <div
        :class="[
            'min-h-screen flex flex-col font-sans antialiased selection:bg-gold-500 selection:text-navy-950 transition-colors duration-200',
            isLight ? 'public-light bg-[#f6f8fc] text-slate-700' : 'public-dark bg-obsidian text-slate-200',
        ]"
    >
        <RouteLoader />
        <Navbar />

        <main class="flex-1 pt-[72px] sm:pt-[80px] pb-20 md:pb-0">
            <slot />
            <WhatsAppButton />
            <MobileStickyBar />
        </main>

        <Footer />
        <FlashMessages />
    </div>
</template>
