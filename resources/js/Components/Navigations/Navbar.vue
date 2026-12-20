<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import BrandLogo from '@/Components/BrandLogo.vue';

const page = usePage();
const isScrolled = ref(false);
const mobileOpen = ref(false);

const isLight = computed(() => page.props.site?.public_theme === 'light');
const hasBlog = computed(() => page.props.nav?.has_blog_posts ?? false);
const currentUrl = computed(() => page.url);

const navLinks = computed(() => {
    const links = [
        { label: 'Home', href: '/' },
        { label: 'Inventory', href: '/cars' },
        { label: 'Services', href: '/services' },
        { label: 'About', href: '/about' },
        { label: 'FAQ', href: '/faq' },
    ];
    if (hasBlog.value) {
        links.push({ label: 'Blog', href: '/blog' });
    }
    links.push({ label: 'Contact', href: '/contact' });
    return links;
});

const isActive = (href) => {
    if (href === '/') return currentUrl.value === '/';
    return currentUrl.value.startsWith(href);
};

const handleScroll = () => {
    isScrolled.value = window.scrollY > 12;
};

const handleKeydown = (e) => {
    if (e.key === 'Escape' && mobileOpen.value) {
        mobileOpen.value = false;
    }
};

let offNav = null;

onMounted(() => {
    window.addEventListener('scroll', handleScroll, { passive: true });
    window.addEventListener('keydown', handleKeydown);
    handleScroll();
    offNav = router.on('navigate', () => {
        mobileOpen.value = false;
    });
});

onUnmounted(() => {
    window.removeEventListener('scroll', handleScroll);
    window.removeEventListener('keydown', handleKeydown);
    if (offNav) offNav();
});
</script>

<template>
    <header
        :class="[
            'fixed top-0 inset-x-0 z-50 transition-all duration-300',
            isLight
                ? (isScrolled
                    ? 'bg-white/95 backdrop-blur-xl shadow-md border-b border-slate-200'
                    : 'bg-white/90 backdrop-blur-md border-b border-slate-200/80')
                : (isScrolled
                    ? 'bg-obsidian/90 backdrop-blur-xl shadow-[0_8px_32px_rgba(0,0,0,0.55)] border-b border-gold-500/20'
                    : 'bg-obsidian/70 backdrop-blur-md border-b border-white/10'),
        ]"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex h-[72px] sm:h-[80px] items-center justify-between gap-4">
                <Link href="/" class="shrink-0 focus:outline-none">
                    <BrandLogo :variant="isLight ? 'dark' : 'light'" size="md" />
                </Link>

                <!-- Desktop Navigation -->
                <nav class="hidden lg:flex items-center gap-1" aria-label="Primary navigation">
                    <Link
                        v-for="item in navLinks"
                        :key="item.href"
                        :href="item.href"
                        :class="[
                            'px-3.5 py-2 rounded-lg text-sm font-semibold transition-all',
                            isLight
                                ? (isActive(item.href)
                                    ? 'text-navy-900 bg-gold-100 ring-1 ring-gold-500/50'
                                    : 'text-slate-700 hover:text-navy-900 hover:bg-navy-50')
                                : (isActive(item.href)
                                    ? 'text-gold-400 bg-gold-500/10 ring-1 ring-gold-500/30'
                                    : 'text-slate-200/85 hover:text-white hover:bg-white/5'),
                        ]"
                    >
                        {{ item.label }}
                    </Link>
                </nav>

                <!-- Desktop CTAs -->
                <div class="hidden lg:flex items-center gap-3">
                    <Link href="/request-a-car" class="btn-gold text-sm py-2 px-4">
                        <font-awesome-icon :icon="['fas', 'car']" class="text-xs" />
                        <span>Request a Car</span>
                    </Link>
                </div>

                <!-- Mobile menu button -->
                <button
                    type="button"
                    @click="mobileOpen = !mobileOpen"
                    :class="[
                        'lg:hidden inline-flex items-center justify-center rounded-lg p-2.5 focus:outline-none focus:ring-2 focus:ring-gold-500',
                        isLight ? 'text-navy-900 hover:bg-slate-100' : 'text-white hover:bg-white/10',
                    ]"
                    :aria-expanded="mobileOpen"
                    aria-label="Toggle navigation menu"
                >
                    <font-awesome-icon :icon="['fas', mobileOpen ? 'xmark' : 'bars']" class="text-xl" />
                </button>
            </div>
        </div>

        <!-- Mobile Menu -->
        <transition
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="opacity-0 -translate-y-2"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition duration-100 ease-in"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 -translate-y-2"
        >
            <div
                v-if="mobileOpen"
                :class="[
                    'lg:hidden relative z-50 max-h-[calc(100dvh-72px)] overflow-y-auto backdrop-blur-xl border-b shadow-2xl',
                    isLight ? 'bg-white/98 border-slate-200' : 'bg-showroom/98 border-gold-500/20',
                ]"
            >
                <div class="px-4 pt-2 pb-5 space-y-1">
                    <Link
                        v-for="item in navLinks"
                        :key="item.href"
                        :href="item.href"
                        :class="[
                            'block px-4 py-2.5 rounded-lg text-base font-semibold transition-colors',
                            isLight
                                ? (isActive(item.href)
                                    ? 'bg-gold-100 text-navy-900 border border-gold-400/60'
                                    : 'text-slate-700 hover:bg-navy-50 hover:text-navy-900')
                                : (isActive(item.href)
                                    ? 'bg-gold-500/15 text-gold-400 border border-gold-500/30'
                                    : 'text-slate-200 hover:bg-white/5 hover:text-white'),
                        ]"
                    >
                        {{ item.label }}
                    </Link>
                    <div :class="['pt-3 border-t', isLight ? 'border-slate-200' : 'border-white/10']">
                        <Link href="/request-a-car" class="btn-gold w-full text-sm">
                            <font-awesome-icon :icon="['fas', 'car']" />
                            <span>Request a Car</span>
                        </Link>
                    </div>
                </div>
            </div>
        </transition>
    </header>

    <!-- Mobile Menu Backdrop (outside header so backdrop-blur doesn't clip fixed positioning) -->
    <transition
        enter-active-class="transition-opacity duration-150"
        enter-from-class="opacity-0"
        enter-to-class="opacity-100"
        leave-active-class="transition-opacity duration-100"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
    >
        <div
            v-if="mobileOpen"
            @click="mobileOpen = false"
            :class="[
                'fixed inset-0 top-[72px] sm:top-[80px] backdrop-blur-xs z-40 lg:hidden',
                isLight ? 'bg-navy-950/45' : 'bg-obsidian/60',
            ]"
            aria-hidden="true"
        />
    </transition>
</template>
