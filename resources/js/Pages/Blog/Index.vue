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

    <section class="py-12 sm:py-16 pub-canvas">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <!-- Filter bar -->
            <form @submit.prevent="applyFilters" class="card-dark p-4 flex flex-wrap items-center gap-3">
                <input v-model="search" type="search" placeholder="Search articles..." class="flex-1 min-w-[200px]" />
                <select v-model="category" @change="applyFilters" class="w-full sm:!w-auto">
                    <option value="">All Categories</option>
                    <option v-for="c in categories" :key="c" :value="c">{{ c }}</option>
                </select>
                <button type="submit" class="btn-gold text-sm py-2.5 px-5 w-full sm:w-auto">Search</button>
            </form>

            <!-- Articles Grid -->
            <div v-if="list.length" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <Link
                    v-for="post in list"
                    :key="post.id"
                    :href="`/blog/${post.slug}`"
                    class="group card-dark overflow-hidden hover:border-gold-500/50 hover:-translate-y-1 transition-all flex flex-col"
                >
                    <div class="aspect-[16/10] pub-band overflow-hidden">
                        <img
                            :src="post.cover_image || defaultBlogImage"
                            :alt="post.title"
                            loading="lazy"
                            class="h-full w-full object-cover group-hover:scale-105 transition-transform duration-300"
                        />
                    </div>
                    <div class="p-5 flex flex-1 flex-col justify-between">
                        <div>
                            <div class="flex items-center gap-2 text-xs pub-accent font-semibold">
                                <span v-if="post.category">{{ post.category }}</span>
                                <span v-if="post.published_at" class="pub-muted">&bull; {{ formatDate(post.published_at) }}</span>
                            </div>
                            <h2 class="mt-2 font-display text-lg font-bold pub-heading group-hover:opacity-80 transition-opacity line-clamp-2">
                                {{ post.title }}
                            </h2>
                            <p v-if="post.excerpt" class="mt-2 text-sm pub-body line-clamp-3">
                                {{ post.excerpt }}
                            </p>
                        </div>
                        <span class="mt-4 inline-flex items-center gap-1.5 text-xs font-bold pub-accent">
                            <span>Read article</span>
                            <font-awesome-icon :icon="['fas', 'arrow-right']" />
                        </span>
                    </div>
                </Link>
            </div>

            <div v-else class="card-dark p-12 text-center">
                <p class="font-display text-xl font-bold pub-heading">No Articles Published Yet</p>
                <p class="mt-2 text-sm pub-body">Check back soon for car guides and showroom updates.</p>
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
                        :class="link.active ? 'pub-page-link-active' : 'pub-page-link'"
                    />
                    <span v-else v-html="link.label" class="pub-page-disabled" />
                </template>
            </nav>
        </div>
    </section>
</template>
