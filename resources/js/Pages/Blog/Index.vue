<script setup>
import { ref, computed } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import Layout from '@/Layouts/Layout.vue';
import SeoHead from '@/Components/SeoHead.vue';
import PageHeroBanner from '@/Components/Common/PageHeroBanner.vue';

defineOptions({ layout: Layout });

const props = defineProps({
    posts: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    seo: { type: Object, default: () => ({}) },
});

const search = ref(props.filters.search || '');
const category = ref(props.filters.category || '');
const categories = ['Buying Guides', 'Car Reviews', 'Maintenance Tips', 'Showroom News'];

const defaultBlogImage = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 800 450'%3E%3Crect width='800' height='450' fill='%23050a30'/%3E%3Ctext x='50%25' y='52%25' dominant-baseline='middle' text-anchor='middle' font-family='sans-serif' font-weight='800' font-size='44' fill='%23f6c71f'%3EKLG AUTOS%3C/text%3E%3C/svg%3E";

const applyFilters = () => {
    router.get('/blog', {
        search: search.value || undefined,
        category: category.value || undefined,
        view: 'list',
    }, { preserveState: true, preserveScroll: true });
};

const formatDate = (d) => d ? new Date(d).toLocaleDateString('en-NG', { day: 'numeric', month: 'short', year: 'numeric' }) : '';
const list = computed(() => props.posts?.data || []);
</script>

<template>
    <SeoHead :seo="seo" />

    <PageHeroBanner
        eyebrow="Journal"
        title="KLG Autos Blog"
        subtitle="Car buying guides, reviews, maintenance insights, and showroom news."
    />

    <section class="py-12 sm:py-16 bg-obsidian">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <!-- Filter bar -->
            <form @submit.prevent="applyFilters" class="card-dark p-4 flex flex-wrap items-center gap-3">
                <input v-model="search" type="search" placeholder="Search articles..." class="flex-1 min-w-[200px]" />
                <select v-model="category" @change="applyFilters" class="!w-auto">
                    <option value="">All Categories</option>
                    <option v-for="c in categories" :key="c" :value="c">{{ c }}</option>
                </select>
                <button type="submit" class="btn-gold text-sm py-2.5 px-5">Search</button>
            </form>

            <!-- Articles Grid -->
            <div v-if="list.length" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <Link
                    v-for="post in list"
                    :key="post.id"
                    :href="`/blog/${post.slug}`"
                    class="group card-dark overflow-hidden hover:border-gold-500/45 hover:-translate-y-1 transition-all flex flex-col"
                >
                    <div class="aspect-[16/10] bg-showroom overflow-hidden">
                        <img
                            :src="post.cover_image || defaultBlogImage"
                            :alt="post.title"
                            loading="lazy"
                            class="h-full w-full object-cover group-hover:scale-105 transition-transform duration-300"
                        />
                    </div>
                    <div class="p-5 flex flex-1 flex-col justify-between">
                        <div>
                            <div class="flex items-center gap-2 text-xs text-gold-400 font-semibold">
                                <span v-if="post.category">{{ post.category }}</span>
                                <span v-if="post.published_at" class="text-slate-400">&bull; {{ formatDate(post.published_at) }}</span>
                            </div>
                            <h2 class="mt-2 font-display text-lg font-bold text-white group-hover:text-gold-300 transition-colors line-clamp-2">
                                {{ post.title }}
                            </h2>
                            <p v-if="post.excerpt" class="mt-2 text-sm text-slate-300 line-clamp-3">
                                {{ post.excerpt }}
                            </p>
                        </div>
                        <span class="mt-4 inline-flex items-center gap-1.5 text-xs font-bold text-gold-400">
                            <span>Read article</span>
                            <font-awesome-icon :icon="['fas', 'arrow-right']" />
                        </span>
                    </div>
                </Link>
            </div>

            <div v-else class="card-dark p-12 text-center">
                <p class="font-display text-xl font-bold text-white">No Articles Published Yet</p>
                <p class="mt-2 text-sm text-slate-300">Check back soon for car guides and showroom updates.</p>
                <Link href="/cars" class="btn-gold text-sm mt-6">Browse Inventory</Link>
            </div>

            <!-- Pagination -->
            <nav v-if="posts.links?.length > 3" class="flex flex-wrap justify-center gap-1.5">
                <template v-for="(link, i) in posts.links" :key="i">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        preserve-scroll
                        v-html="link.label"
                        :class="['px-3.5 py-2 rounded-lg text-sm font-semibold border', link.active ? 'bg-gold-500 text-navy-950 border-gold-500' : 'bg-panel text-slate-200 border-white/15']"
                    />
                    <span v-else v-html="link.label" class="px-3.5 py-2 text-sm text-slate-500" />
                </template>
            </nav>
        </div>
    </section>
</template>
