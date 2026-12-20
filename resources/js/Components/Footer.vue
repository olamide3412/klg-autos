<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import BrandLogo from '@/Components/BrandLogo.vue';

const page = usePage();
const site = computed(() => page.props.site || {});
const hasBlog = computed(() => page.props.nav?.has_blog_posts ?? false);
const currentYear = new Date().getFullYear();

const quickLinks = computed(() => {
    const items = [
        { label: 'Home', href: '/' },
        { label: 'Browse Inventory', href: '/cars' },
        { label: 'Request a Car', href: '/request-a-car' },
        { label: 'Services', href: '/services' },
        { label: 'About Us', href: '/about' },
        { label: 'FAQ', href: '/faq' },
    ];
    if (hasBlog.value) {
        items.push({ label: 'Blog & News', href: '/blog' });
    }
    items.push({ label: 'Contact Us', href: '/contact' });
    return items;
});
</script>

<template>
    <footer class="bg-navy-950 text-slate-300 border-t border-gold-500/20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-10">
                <!-- Brand -->
                <div class="lg:col-span-4 space-y-4">
                    <Link href="/" class="inline-block">
                        <BrandLogo variant="light" size="md" />
                    </Link>
                    <p class="text-sm text-slate-300/85 leading-relaxed max-w-sm">
                        {{ site.footer_text || 'Trusted destination for brand new, foreign used, and Nigerian used automobiles.' }}
                    </p>
                    <div v-if="site.socials?.length" class="flex flex-wrap items-center gap-2.5 pt-1">
                        <a
                            v-for="social in site.socials"
                            :key="social.key"
                            :href="social.url"
                            target="_blank"
                            rel="noopener noreferrer"
                            :aria-label="social.label"
                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-white/10 text-white hover:bg-gold-500 hover:text-navy-900 transition-colors"
                        >
                            <font-awesome-icon :icon="['fab', social.icon]" class="text-sm" />
                        </a>
                    </div>
                </div>

                <!-- Quick Links -->
                <div class="lg:col-span-3">
                    <h3 class="font-display text-sm font-bold uppercase tracking-wider text-gold-500 mb-4">
                        Quick Links
                    </h3>
                    <ul class="space-y-2.5 text-sm">
                        <li v-for="link in quickLinks" :key="link.href">
                            <Link :href="link.href" class="hover:text-gold-400 transition-colors">
                                {{ link.label }}
                            </Link>
                        </li>
                    </ul>
                </div>

                <!-- Inventory Conditions -->
                <div class="lg:col-span-2">
                    <h3 class="font-display text-sm font-bold uppercase tracking-wider text-gold-500 mb-4">
                        Inventory
                    </h3>
                    <ul class="space-y-2.5 text-sm">
                        <li>
                            <Link href="/cars?condition=new" class="hover:text-gold-400 transition-colors">
                                Brand New
                            </Link>
                        </li>
                        <li>
                            <Link href="/cars?condition=foreign_used" class="hover:text-gold-400 transition-colors">
                                Foreign Used
                            </Link>
                        </li>
                        <li>
                            <Link href="/cars?condition=nigerian_used" class="hover:text-gold-400 transition-colors">
                                Nigerian Used
                            </Link>
                        </li>
                        <li>
                            <Link href="/cars?featured=1" class="hover:text-gold-400 transition-colors">
                                Featured Cars
                            </Link>
                        </li>
                    </ul>
                </div>

                <!-- Contact Info -->
                <div class="lg:col-span-3">
                    <h3 class="font-display text-sm font-bold uppercase tracking-wider text-gold-500 mb-4">
                        Contact
                    </h3>
                    <ul class="space-y-3 text-sm">
                        <li v-if="site.phone" class="flex items-start gap-2.5">
                            <font-awesome-icon :icon="['fas', 'phone']" class="text-gold-500 mt-1 text-xs shrink-0" />
                            <div class="space-y-0.5">
                                <a :href="`tel:${site.phone_international || site.phone}`" class="block hover:text-white transition-colors">
                                    {{ site.phone }}
                                </a>
                                <a v-if="site.phone_secondary" :href="`tel:${site.phone_secondary}`" class="block hover:text-white transition-colors">
                                    {{ site.phone_secondary }}
                                </a>
                            </div>
                        </li>
                        <li v-if="site.email" class="flex items-start gap-2.5">
                            <font-awesome-icon :icon="['fas', 'envelope']" class="text-gold-500 mt-1 text-xs shrink-0" />
                            <a :href="`mailto:${site.email}`" class="hover:text-white transition-colors break-all">
                                {{ site.email }}
                            </a>
                        </li>
                        <li v-if="site.address" class="flex items-start gap-2.5">
                            <font-awesome-icon :icon="['fas', 'location-dot']" class="text-gold-500 mt-1 text-xs shrink-0" />
                            <span>{{ site.address }}</span>
                        </li>
                        <li v-if="site.hours" class="flex items-start gap-2.5">
                            <font-awesome-icon :icon="['fas', 'clock']" class="text-gold-500 mt-1 text-xs shrink-0" />
                            <span>{{ site.hours }}</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="border-t border-white/10 bg-navy-950/60">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-5 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-400">
                <p>&copy; {{ currentYear }} KLG AUTOS. All rights reserved.</p>
                <div class="flex flex-wrap items-center justify-center gap-4">
                    <Link href="/privacy-policy" class="hover:text-white transition-colors">Privacy Policy</Link>
                    <Link href="/terms" class="hover:text-white transition-colors">Terms of Use</Link>
                    <span v-if="site.developer_credit">
                        <a
                            v-if="site.developer_credit_url"
                            :href="site.developer_credit_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="hover:text-gold-400 transition-colors"
                        >
                            {{ site.developer_credit }}
                        </a>
                        <template v-else>{{ site.developer_credit }}</template>
                    </span>
                </div>
            </div>
        </div>
    </footer>
</template>
