<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { generateWhatappLink } from '@/Utils/whatsappLinkGen';

const page = usePage();
const whatsappHref = computed(() => {
    const phone = page.props.site?.whatsapp_digits || page.props.site?.whatsapp || '+2348000000000';
    return generateWhatappLink(phone, 'Hello KLG Autos, I would like to enquire about your available cars.');
});
</script>

<template>
    <a
        :href="whatsappHref"
        target="_blank"
        rel="noopener noreferrer"
        aria-label="Chat with KLG Autos on WhatsApp"
        class="hidden md:inline-flex fixed bottom-6 right-6 z-40 items-center gap-2 rounded-full bg-[#25D366] hover:bg-[#1ebe5d] text-white px-4 py-3 shadow-xl transition-transform hover:scale-105 focus:outline-none focus:ring-2 focus:ring-[#25D366] focus:ring-offset-2"
    >
        <font-awesome-icon :icon="['fab', 'whatsapp']" class="text-2xl" />
        <span class="text-sm font-bold pr-1">Chat with us</span>
    </a>
</template>
