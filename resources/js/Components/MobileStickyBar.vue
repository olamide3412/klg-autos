<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { generateWhatappLink } from '@/Utils/whatsappLinkGen';

const page = usePage();
const phoneHref = computed(() => `tel:${page.props.site?.phone_international || page.props.site?.phone || '+2348000000000'}`);
const whatsappHref = computed(() => {
    const phone = page.props.site?.whatsapp_digits || page.props.site?.whatsapp || '+2348000000000';
    return generateWhatappLink(phone, 'Hello KLG Autos, I am interested in buying a car.');
});
</script>

<template>
    <div class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-navy-900 border-t border-gold-500/30 shadow-2xl">
        <div class="grid grid-cols-3 divide-x divide-white/10 text-xs font-semibold">
            <a :href="phoneHref" class="flex items-center justify-center gap-1.5 py-3 text-white hover:bg-white/10">
                <font-awesome-icon :icon="['fas', 'phone']" class="text-gold-500" />
                <span>Call</span>
            </a>
            <a :href="whatsappHref" target="_blank" rel="noopener noreferrer" class="flex items-center justify-center gap-1.5 py-3 text-white hover:bg-white/10">
                <font-awesome-icon :icon="['fab', 'whatsapp']" class="text-[#25D366] text-base" />
                <span>WhatsApp</span>
            </a>
            <Link href="/request-a-car" class="flex items-center justify-center gap-1.5 py-3 bg-gold-500 text-navy-900 font-bold">
                <font-awesome-icon :icon="['fas', 'car']" />
                <span>Request</span>
            </Link>
        </div>
    </div>
</template>
