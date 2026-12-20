<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import Layout from '@/Layouts/Layout.vue';
import SeoHead from '@/Components/SeoHead.vue';

defineOptions({ layout: Layout });

defineProps({
    post: { type: Object, required: true },
    related: { type: Array, default: () => [] },
    seo: { type: Object, default: () => ({}) },
});

const isLight = computed(() => usePage().props.site?.public_theme === 'light');
const formatDate = (d) => d ? new Date(d).toLocaleDateString('en-NG', { day: 'numeric', month: 'long', year: 'numeric' }) : '';

const handleImageError = (e) => {
    if (!e?.target || e.target.dataset.fallbackApplied === 'true') return;
    e.target.dataset.fallbackApplied = 'true';
    e.target.src = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 800 450'%3E%3Crect width='800' height='450' fill='%23050a30'/%3E%3Ctext x='50%25' y='52%25' dominant-baseline='middle' text-anchor='middle' font-family='sans-serif' font-weight='800' font-size='44' fill='%23f6c71f'%3EKLG AUTOS%3C/text%3E%3C/svg%3E";
};
</script>

<template>
    <SeoHead :seo="seo" />

    <article class="pub-canvas py-10 sm:py-16">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <nav class="flex items-center gap-2 text-xs pub-muted mb-6">
                <Link href="/" class="hover:text-gold-600">Home</Link>
                <span>/</span>
                <Link href="/blog" class="hover:text-gold-600">Blog</Link>
                <span>/</span>
                <span class="pub-heading truncate">{{ post.title }}</span>
            </nav>

            <div class="flex flex-wrap items-center gap-3 text-xs font-bold mb-3">
                <span v-if="post.category" class="rounded-full pub-icon-box px-3 py-1">{{ post.category }}</span>
                <span v-if="post.published_at" class="pub-muted">{{ formatDate(post.published_at) }}</span>
                <span v-if="post.read_time" class="pub-muted">&bull; {{ post.read_time }} min read</span>
            </div>

            <h1 class="font-display text-3xl sm:text-5xl font-black pub-heading leading-tight">
                {{ post.title }}
            </h1>

            <div v-if="post.cover_image" class="mt-8 rounded-2xl overflow-hidden border pub-border">
                <img :src="post.cover_image" :alt="post.title" class="w-full max-h-[460px] object-cover" @error="handleImageError" />
            </div>

            <div
                :class="[
                    'mt-8 card-dark p-6 sm:p-10 pub-body leading-relaxed space-y-4',
                    isLight ? 'prose-light' : 'prose-dark',
                ]"
                v-html="post.body"
            />

            <div class="mt-8">
                <Link href="/blog" class="text-link inline-flex items-center gap-2 text-sm">
                    <font-awesome-icon :icon="['fas', 'arrow-left']" />
                    <span>Back to Blog</span>
                </Link>
            </div>

            <div v-if="related.length" class="mt-14 pt-10 border-t pub-border">
                <h2 class="font-display text-2xl font-black pub-heading mb-6">Related Articles</h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                    <Link
                        v-for="r in related"
                        :key="r.id"
                        :href="`/blog/${r.slug}`"
                        class="card-dark p-4 hover:border-gold-500/50 transition-colors"
                    >
                        <p class="text-xs pub-accent font-semibold">{{ r.category || 'Article' }}</p>
                        <h3 class="mt-1 font-display font-bold pub-heading line-clamp-2">{{ r.title }}</h3>
                    </Link>
                </div>
            </div>
        </div>
    </article>
</template>

<style scoped>
.prose-dark :deep(h1),
.prose-dark :deep(h2),
.prose-dark :deep(h3) {
    color: #ffffff;
    font-weight: 800;
    margin-top: 1.5rem;
    margin-bottom: 0.75rem;
}
.prose-dark :deep(a) {
    color: #f8d247;
    text-decoration: underline;
}
.prose-dark :deep(blockquote) {
    border-left: 4px solid #f6c71f;
    padding-left: 1rem;
    color: #cbd5e1;
    font-style: italic;
}
.prose-light :deep(h1),
.prose-light :deep(h2),
.prose-light :deep(h3) {
    color: #050a30;
    font-weight: 800;
    margin-top: 1.5rem;
    margin-bottom: 0.75rem;
}
.prose-light :deep(a) {
    color: #0537a8;
    text-decoration: underline;
}
.prose-light :deep(blockquote) {
    border-left: 4px solid #d4a017;
    padding-left: 1rem;
    color: #475569;
    font-style: italic;
}
.prose-dark :deep(ul),
.prose-dark :deep(ol),
.prose-light :deep(ul),
.prose-light :deep(ol) {
    padding-left: 1.5rem;
    list-style: revert;
}
</style>
