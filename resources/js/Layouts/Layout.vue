<script setup>
import { onMounted, onUnmounted, nextTick } from 'vue';
import { router } from '@inertiajs/vue3';
import AOS from 'aos';
import Navbar from '@/Components/Navigations/Navbar.vue';
import WhatsAppButton from '@/Components/WhatsAppButton.vue';
import Footer from '@/Components/Footer.vue';
import FlashMessages from '@/Components/FlashMessages.vue';
import RouteLoader from '@/Components/Common/RouteLoader.vue';
import MobileStickyBar from '@/Components/MobileStickyBar.vue';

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
    <div class="public-dark min-h-screen flex flex-col bg-obsidian font-sans text-slate-200 antialiased selection:bg-gold-500 selection:text-navy-950">
        <RouteLoader />
        <Navbar />

        <main class="flex-1 pt-[72px] sm:pt-[80px] pb-16 md:pb-0">
            <slot />
            <WhatsAppButton />
            <MobileStickyBar />
        </main>

        <Footer />
        <FlashMessages />
    </div>
</template>
