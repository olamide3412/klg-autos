<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

defineProps({
    messages: { type: Object, required: true },
    filter: { type: String, default: '' },
    unreadCount: { type: Number, default: 0 },
});

const filterBy = (status) => {
    router.get('/admin/messages', { status: status || undefined }, { preserveState: true });
};

const setStatus = (msg, status) => {
    router.patch(`/admin/messages/${msg.id}`, { status }, { preserveScroll: true });
};

const destroy = (msg) => {
    if (!confirm('Delete this message?')) return;
    router.delete(`/admin/messages/${msg.id}`, { preserveScroll: true });
};
</script>

<template>
    <Head title="Contact Messages" />
    <AuthenticatedLayout>
        <template #header>
            <h1 class="font-display text-lg font-bold text-navy-900">Contact Messages ({{ unreadCount }} unread)</h1>
        </template>

        <div class="space-y-4">
            <div class="flex overflow-x-auto flex-nowrap sm:flex-wrap gap-1.5 scrollbar-hide pb-1">
                <button
                    v-for="tab in [{ k: '', l: 'All' }, { k: 'unread', l: 'Unread' }, { k: 'read', l: 'Read' }, { k: 'replied', l: 'Replied' }]"
                    :key="tab.k"
                    type="button"
                    @click="filterBy(tab.k)"
                    :class="['shrink-0 whitespace-nowrap rounded-lg px-3.5 py-1.5 text-xs font-bold border', filter === tab.k ? 'bg-navy-900 text-gold-400 border-navy-900' : 'bg-white text-navy-900 border-slate-200']"
                >
                    {{ tab.l }}
                </button>
            </div>

            <div class="space-y-3">
                <div
                    v-for="msg in messages.data"
                    :key="msg.id"
                    :class="['bg-white rounded-2xl border p-4 sm:p-5 space-y-2', !msg.is_read ? 'border-gold-500 ring-1 ring-gold-500/30' : 'border-slate-200']"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-display font-bold text-navy-900">
                                {{ msg.name }}
                                <span v-if="!msg.is_read" class="ml-2 rounded-full bg-gold-500 text-navy-900 px-2 py-0.5 text-[10px] font-extrabold uppercase">New</span>
                            </p>
                            <p class="text-xs text-slate-500 break-words mt-0.5">
                                <a v-if="msg.phone" :href="`tel:${msg.phone}`" class="font-semibold text-navy-600 hover:underline">{{ msg.phone }}</a>
                                <span v-if="msg.email"> &bull; {{ msg.email }}</span> &bull; {{ new Date(msg.created_at).toLocaleString() }}
                            </p>
                            <p v-if="msg.subject" class="text-sm font-semibold text-navy-700 mt-1">{{ msg.subject }}</p>
                        </div>
                        <div class="hidden sm:flex items-center gap-2 shrink-0">
                            <button v-if="msg.status === 'new'" type="button" @click="setStatus(msg, 'read')" class="text-xs font-semibold text-navy-600 hover:underline py-1">Mark Read</button>
                            <button v-if="msg.status !== 'replied'" type="button" @click="setStatus(msg, 'replied')" class="text-xs font-semibold text-emerald-600 hover:underline py-1">Mark Replied</button>
                            <button type="button" @click="destroy(msg)" class="text-xs font-semibold text-red-600 hover:underline py-1">Delete</button>
                        </div>
                    </div>
                    <p class="text-sm text-slate-700 whitespace-pre-line pt-1">{{ msg.message }}</p>
                    <div class="sm:hidden flex flex-wrap items-center gap-3 pt-3 mt-2 border-t border-slate-100">
                        <button v-if="msg.status === 'new'" type="button" @click="setStatus(msg, 'read')" class="text-xs font-semibold text-navy-600 hover:underline py-1">Mark Read</button>
                        <button v-if="msg.status !== 'replied'" type="button" @click="setStatus(msg, 'replied')" class="text-xs font-semibold text-emerald-600 hover:underline py-1">Mark Replied</button>
                        <button type="button" @click="destroy(msg)" class="text-xs font-semibold text-red-600 hover:underline py-1 ml-auto">Delete</button>
                    </div>
                </div>
                <p v-if="!messages.data?.length" class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-sm text-slate-500">
                    No messages found.
                </p>
            </div>
            <nav v-if="messages.links?.length > 3" class="flex flex-wrap gap-1.5 justify-center pt-2">
                <template v-for="(link, i) in messages.links" :key="i">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        preserve-scroll
                        v-html="link.label"
                        :class="['px-3 py-1.5 rounded-lg text-xs font-semibold border', link.active ? 'bg-navy-900 text-gold-400 border-navy-900' : 'bg-white text-navy-900 border-slate-200']"
                    />
                    <span v-else v-html="link.label" class="px-3 py-1.5 rounded-lg text-xs text-slate-400" />
                </template>
            </nav>
        </div>
    </AuthenticatedLayout>
</template>
