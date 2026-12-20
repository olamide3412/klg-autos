<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { router } from '@inertiajs/vue3';

const loading = ref(false);
let startOff = null;
let finishOff = null;

onMounted(() => {
    startOff = router.on('start', () => { loading.value = true; });
    finishOff = router.on('finish', () => { loading.value = false; });
});

onUnmounted(() => {
    if (startOff) startOff();
    if (finishOff) finishOff();
});
</script>

<template>
    <div v-if="loading" class="fixed top-0 inset-x-0 z-[100] h-1 bg-navy-900/10 overflow-hidden">
        <div class="h-full w-1/3 bg-gold-500 animate-pulse rounded-r-full" />
    </div>
</template>
