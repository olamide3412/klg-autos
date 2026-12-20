<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import FlashMessages from '@/Components/FlashMessages.vue';
import BrandLogo from '@/Components/BrandLogo.vue';

const page = usePage();
const user = computed(() => page.props.auth?.user || null);
const isAdmin = computed(() => user.value?.is_admin ?? false);
const currentUrl = computed(() => page.url);

const isMobile = ref(typeof window !== 'undefined' ? window.innerWidth < 1024 : false);
const isSidebarOpen = ref(typeof window !== 'undefined' ? window.innerWidth >= 1024 : false);

const checkScreenSize = () => {
    if (typeof window !== 'undefined') {
        const mobile = window.innerWidth < 1024;
        if (mobile !== isMobile.value) {
            isMobile.value = mobile;
            isSidebarOpen.value = !mobile;
        }
    }
};

const handleKeydown = (e) => {
    if (e.key === 'Escape' && isMobile.value && isSidebarOpen.value) {
        isSidebarOpen.value = false;
    }
};

let offNavigate = null;

onMounted(() => {
    const mobile = window.innerWidth < 1024;
    isMobile.value = mobile;
    isSidebarOpen.value = !mobile;
    window.addEventListener('resize', checkScreenSize);
    window.addEventListener('keydown', handleKeydown);
    offNavigate = router.on('navigate', () => {
        if (isMobile.value) isSidebarOpen.value = false;
    });
});

onUnmounted(() => {
    window.removeEventListener('resize', checkScreenSize);
    window.removeEventListener('keydown', handleKeydown);
    if (offNavigate) offNavigate();
});

const navItems = computed(() => {
    const items = [
        { label: 'Dashboard', href: '/dashboard', icon: 'gauge-high' },
        { label: 'Analytics', href: '/admin/analytics', icon: 'chart-column' },
        { label: 'Cars', href: '/admin/cars', icon: 'car' },
        { label: 'CSV Import', href: '/admin/cars/import', icon: 'file-csv' },
        { label: 'Makes & Models', href: '/admin/makes', icon: 'tags' },
        { label: 'Car Requests', href: '/admin/requests', icon: 'inbox' },
        { label: 'Messages', href: '/admin/messages', icon: 'envelope' },
        { label: 'Testimonials', href: '/admin/testimonials', icon: 'comments' },
        { label: 'FAQs', href: '/admin/faqs', icon: 'circle-question' },
        { label: 'Blog', href: '/admin/blog', icon: 'book-open' },
    ];
    if (isAdmin.value) {
        items.push({ label: 'Settings', href: '/admin/settings', icon: 'gear' });
    }
    return items;
});

const isActive = (href) => {
    if (href === '/dashboard') return currentUrl.value === '/dashboard';
    if (href === '/admin/cars') return currentUrl.value === '/admin/cars' || (currentUrl.value.startsWith('/admin/cars/') && !currentUrl.value.startsWith('/admin/cars/import'));
    return currentUrl.value.startsWith(href);
};

const mobileBottomItems = [
    { label: 'Home', href: '/dashboard', icon: 'gauge-high' },
    { label: 'Cars', href: '/admin/cars', icon: 'car' },
    { label: 'Requests', href: '/admin/requests', icon: 'inbox' },
    { label: 'Analytics', href: '/admin/analytics', icon: 'chart-column' },
];
</script>

<template>
    <div class="flex h-dvh bg-surface text-charcoal font-sans overflow-hidden">
        <FlashMessages />

        <!-- Mobile Backdrop -->
        <transition
            enter-active-class="transition-opacity duration-200"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity duration-150"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="isSidebarOpen && isMobile"
                @click="isSidebarOpen = false"
                class="fixed inset-0 bg-navy-950/60 backdrop-blur-xs z-40 lg:hidden"
                aria-hidden="true"
            />
        </transition>

        <!-- Sidebar -->
        <aside
            :class="[
                'bg-navy-900 text-slate-200 shadow-xl border-r border-white/10 transition-all duration-300 flex flex-col shrink-0',
                isMobile
                    ? ['fixed inset-y-0 left-0 w-64 z-50', isSidebarOpen ? 'translate-x-0' : '-translate-x-full']
                    : ['relative z-20', isSidebarOpen ? 'w-64' : 'w-20'],
            ]"
        >
            <div class="flex items-center justify-between h-16 border-b border-white/10 px-4">
                <Link href="/dashboard" class="flex items-center gap-2 overflow-hidden">
                    <BrandLogo variant="light" size="sm" :compact="!isSidebarOpen && !isMobile" />
                </Link>
                <button
                    v-if="!isMobile"
                    type="button"
                    @click="isSidebarOpen = !isSidebarOpen"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-white/10"
                    aria-label="Toggle sidebar"
                >
                    <font-awesome-icon :icon="['fas', isSidebarOpen ? 'chevron-left' : 'chevron-right']" class="text-xs" />
                </button>
                <button
                    v-else
                    type="button"
                    @click="isSidebarOpen = false"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-white"
                    aria-label="Close sidebar"
                >
                    <font-awesome-icon :icon="['fas', 'xmark']" />
                </button>
            </div>

            <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-1">
                <Link
                    v-for="item in navItems"
                    :key="item.href"
                    :href="item.href"
                    :title="!isSidebarOpen && !isMobile ? item.label : undefined"
                    :class="[
                        'flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors',
                        isActive(item.href)
                            ? 'bg-gold-500 text-navy-900 font-bold shadow-xs'
                            : 'text-slate-300 hover:bg-white/10 hover:text-white',
                    ]"
                >
                    <font-awesome-icon :icon="['fas', item.icon]" class="w-4 shrink-0 text-center" />
                    <span v-if="isSidebarOpen || isMobile" class="truncate">{{ item.label }}</span>
                </Link>
            </nav>

            <div class="border-t border-white/10 p-3 space-y-1">
                <a
                    href="/"
                    target="_blank"
                    class="flex items-center gap-3 rounded-lg px-3 py-2 text-xs font-medium text-slate-300 hover:bg-white/10 hover:text-white"
                >
                    <font-awesome-icon :icon="['fas', 'arrow-up-right-from-square']" class="w-4 text-center" />
                    <span v-if="isSidebarOpen || isMobile">View Live Site</span>
                </a>
                <Link
                    href="/admin/profile"
                    class="flex items-center gap-3 rounded-lg px-3 py-2 text-xs font-medium text-slate-300 hover:bg-white/10 hover:text-white"
                >
                    <font-awesome-icon :icon="['fas', 'user']" class="w-4 text-center" />
                    <span v-if="isSidebarOpen || isMobile" class="truncate">{{ user?.name || 'Profile' }}</span>
                </Link>
                <Link
                    href="/logout"
                    method="post"
                    as="button"
                    class="w-full flex items-center gap-3 rounded-lg px-3 py-2 text-xs font-medium text-red-300 hover:bg-red-500/20 hover:text-red-200 text-left"
                >
                    <font-awesome-icon :icon="['fas', 'right-from-bracket']" class="w-4 text-center" />
                    <span v-if="isSidebarOpen || isMobile">Sign Out</span>
                </Link>
            </div>
        </aside>

        <!-- Main content -->
        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
            <header class="h-16 bg-white border-b border-slate-200 flex items-center justify-between px-4 sm:px-6 shrink-0">
                <div class="flex items-center gap-3 min-w-0 flex-1">
                    <button
                        type="button"
                        @click="isSidebarOpen = !isSidebarOpen"
                        class="lg:hidden p-2 rounded-lg text-navy-900 hover:bg-slate-100 shrink-0"
                        aria-label="Open menu"
                    >
                        <font-awesome-icon :icon="['fas', 'bars']" />
                    </button>
                    <div class="min-w-0 truncate flex-1">
                        <slot name="header">
                            <h1 class="font-display text-lg font-bold text-navy-900 truncate">Admin Portal</h1>
                        </slot>
                    </div>
                </div>
                <div class="flex items-center gap-3 shrink-0">
                    <span class="hidden sm:inline-flex items-center rounded-full bg-navy-50 px-3 py-1 text-xs font-semibold text-navy-700 capitalize">
                        {{ user?.role || 'staff' }}
                    </span>
                </div>
            </header>

            <main class="flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8 pb-24 lg:pb-8">
                <slot />
            </main>
        </div>

        <!-- Mobile Bottom Navigation Bar -->
        <nav
            aria-label="Admin mobile navigation"
            class="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-navy-900 border-t border-white/10 pb-[env(safe-area-inset-bottom)] shadow-2xl"
        >
            <div class="grid grid-cols-5 h-16">
                <Link
                    v-for="item in mobileBottomItems"
                    :key="item.href"
                    :href="item.href"
                    :class="[
                        'flex flex-col items-center justify-center gap-1 text-[10px] font-semibold transition-colors',
                        isActive(item.href) ? 'text-gold-400' : 'text-slate-300 hover:text-white',
                    ]"
                >
                    <font-awesome-icon :icon="['fas', item.icon]" class="text-base" />
                    <span class="truncate">{{ item.label }}</span>
                </Link>
                <button
                    type="button"
                    @click="isSidebarOpen = !isSidebarOpen"
                    :class="[
                        'flex flex-col items-center justify-center gap-1 text-[10px] font-semibold transition-colors',
                        isSidebarOpen && isMobile ? 'text-gold-400' : 'text-slate-300 hover:text-white',
                    ]"
                    aria-label="Toggle navigation menu"
                >
                    <font-awesome-icon :icon="['fas', 'bars']" class="text-base" />
                    <span>Menu</span>
                </button>
            </div>
        </nav>
    </div>
</template>
