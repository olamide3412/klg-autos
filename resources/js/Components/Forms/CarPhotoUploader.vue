<script setup>
import { ref, computed, watch, onUnmounted } from 'vue';
import axios from 'axios';
import { useToast } from 'vue-toastification';
import { compressImageFile, formatFileSize } from '@/Utils/imageCompressor';

const toast = useToast();

const props = defineProps({
    modelValue: { type: Array, default: () => [] },
    carTitle: { type: String, default: '' },
    maxConcurrency: { type: Number, default: 3 },
    maxRawSizeMb: { type: Number, default: 50 },
});

const emit = defineEmits(['update:modelValue', 'uploading-change']);

const fileInputRef = ref(null);
const isFileDragging = ref(false);
const dragIndex = ref(null);
const localImages = ref([...(props.modelValue || [])]);
const queue = ref([]);
const activeCount = ref(0);
const completedInBatch = ref(0);
const totalInBatch = ref(0);

watch(() => props.modelValue, (val) => {
    if (val && Array.isArray(val)) {
        localImages.value = [...val];
    }
});

let nextId = 1;
let isUnmounted = false;

const isUploading = computed(() =>
    queue.value.some((item) => ['queued', 'compressing', 'uploading'].includes(item.status))
);

watch(isUploading, (val) => {
    emit('uploading-change', val);
}, { immediate: true });

const errorCount = computed(() => queue.value.filter((item) => item.status === 'error').length);

const revokeUrl = (url) => {
    if (url) {
        try {
            URL.revokeObjectURL(url);
        } catch (_) {}
    }
};

const isValidImage = (file) => {
    if (file.type && file.type.startsWith('image/')) return true;
    const ext = file.name?.split('.').pop()?.toLowerCase() || '';
    return ['png', 'jpg', 'jpeg', 'webp', 'gif', 'heic', 'heif'].includes(ext);
};

const canRetry = (item) =>
    Boolean(item?.file) && isValidImage(item.file) && item.file.size <= props.maxRawSizeMb * 1024 * 1024;

const openPicker = () => {
    fileInputRef.value?.click();
};

const enqueueFiles = (fileList) => {
    const files = Array.from(fileList || []);
    if (!files.length) return;

    const maxBytes = props.maxRawSizeMb * 1024 * 1024;
    let addedValid = 0;

    for (const file of files) {
        const id = nextId++;

        if (!isValidImage(file)) {
            queue.value.push({
                id,
                file,
                name: file.name,
                sizeLabel: formatFileSize(file.size),
                savedLabel: '',
                localPreviewUrl: '',
                status: 'error',
                progress: 0,
                error: 'Unsupported file type. Please choose an image.',
            });
            continue;
        }

        if (file.size > maxBytes) {
            queue.value.push({
                id,
                file,
                name: file.name,
                sizeLabel: formatFileSize(file.size),
                savedLabel: '',
                localPreviewUrl: '',
                status: 'error',
                progress: 0,
                error: `Exceeds ${props.maxRawSizeMb} MB limit (${formatFileSize(file.size)}).`,
            });
            continue;
        }

        queue.value.push({
            id,
            file,
            name: file.name,
            sizeLabel: formatFileSize(file.size),
            savedLabel: '',
            localPreviewUrl: URL.createObjectURL(file),
            status: 'queued',
            progress: 0,
            error: '',
        });
        addedValid++;
    }

    if (addedValid > 0) {
        totalInBatch.value += addedValid;
        drainQueue();
    }
};

const processItem = async (item) => {
    activeCount.value++;

    try {
        // Step 1: Client-side pre-compression & resizing
        item.status = 'compressing';
        item.progress = 10;
        item.error = '';

        const result = await compressImageFile(item.file);
        if (isUnmounted) {
            revokeUrl(item.localPreviewUrl);
            return;
        }
        if (result.wasCompressed && result.compressedSize < result.originalSize) {
            item.savedLabel = `${formatFileSize(result.originalSize)} → ${formatFileSize(result.compressedSize)}`;
        } else {
            item.savedLabel = formatFileSize(result.compressedSize);
        }

        // Step 2: Upload to server (also auto-optimizes to WebP on server)
        item.status = 'uploading';
        item.progress = 15;

        const fd = new FormData();
        fd.append('image', result.file);
        fd.append('folder', 'cars');

        const { data } = await axios.post('/admin/upload-image', fd, {
            headers: { 'Content-Type': 'multipart/form-data' },
            onUploadProgress: (evt) => {
                if (evt.total && !isUnmounted) {
                    item.progress = Math.min(98, Math.max(15, Math.round((evt.loaded * 100) / evt.total)));
                }
            },
        });

        if (isUnmounted) {
            revokeUrl(item.localPreviewUrl);
            return;
        }

        item.progress = 100;

        localImages.value = [
            ...localImages.value,
            {
                path: data.url,
                alt: props.carTitle || '',
                is_primary: localImages.value.length === 0,
            },
        ];
        emit('update:modelValue', [...localImages.value]);

        revokeUrl(item.localPreviewUrl);
        queue.value = queue.value.filter((q) => q.id !== item.id);
        completedInBatch.value++;
    } catch (e) {
        item.status = 'error';
        item.progress = 0;
        item.error = e.response?.data?.errors?.image?.[0]
            || e.response?.data?.message
            || 'Upload failed. Please try again.';
    } finally {
        activeCount.value--;
        drainQueue();
    }
};

const drainQueue = () => {
    if (isUnmounted) return;
    while (activeCount.value < props.maxConcurrency) {
        const nextItem = queue.value.find((q) => q.status === 'queued');
        if (!nextItem) break;
        processItem(nextItem);
    }

    if (activeCount.value === 0 && !queue.value.some((q) => q.status === 'queued')) {
        if (completedInBatch.value > 0) {
            toast.success(`${completedInBatch.value} photo(s) uploaded & optimized.`);
        }
        completedInBatch.value = 0;
        totalInBatch.value = 0;
    }
};

const retryItem = (item) => {
    if (!canRetry(item) || ['queued', 'compressing', 'uploading'].includes(item.status)) return;
    if (!item.localPreviewUrl) {
        item.localPreviewUrl = URL.createObjectURL(item.file);
    }
    item.status = 'queued';
    item.progress = 0;
    item.error = '';
    totalInBatch.value += 1;
    drainQueue();
};

const dismissItem = (id) => {
    const target = queue.value.find((q) => q.id === id);
    if (target) revokeUrl(target.localPreviewUrl);
    queue.value = queue.value.filter((q) => q.id !== id);
};

const onFileChange = (event) => {
    enqueueFiles(event.target.files);
    event.target.value = '';
};

const isExternalFileDrag = (event) => {
    const types = event.dataTransfer?.types;
    if (!types) return false;
    return Array.from(types).includes('Files');
};

const onZoneDragOver = (event) => {
    if (isExternalFileDrag(event)) {
        isFileDragging.value = true;
    }
};

const onZoneDragLeave = (event) => {
    if (!event.currentTarget.contains(event.relatedTarget)) {
        isFileDragging.value = false;
    }
};

const onZoneDrop = (event) => {
    isFileDragging.value = false;
    if (!isExternalFileDrag(event)) return;
    enqueueFiles(event.dataTransfer?.files);
};

// Reordering & Photo Management
const setPrimary = (idx) => {
    localImages.value = localImages.value.map((img, i) => ({
        ...img,
        is_primary: i === idx,
    }));
    emit('update:modelValue', [...localImages.value]);
};

const removeImage = (idx) => {
    const updated = localImages.value.slice();
    const [removed] = updated.splice(idx, 1);
    if (removed?.is_primary && updated.length > 0) {
        updated[0] = { ...updated[0], is_primary: true };
    }
    localImages.value = updated;
    emit('update:modelValue', [...localImages.value]);
};

const onTileDragStart = (idx, event) => {
    dragIndex.value = idx;
    if (event?.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', String(idx));
    }
};

const onTileDrop = (targetIdx, event) => {
    if (isExternalFileDrag(event)) {
        isFileDragging.value = false;
        enqueueFiles(event.dataTransfer?.files);
        return;
    }
    if (dragIndex.value === null || dragIndex.value === targetIdx) {
        dragIndex.value = null;
        return;
    }
    const updated = localImages.value.slice();
    const [moved] = updated.splice(dragIndex.value, 1);
    updated.splice(targetIdx, 0, moved);
    dragIndex.value = null;
    localImages.value = updated;
    emit('update:modelValue', [...localImages.value]);
};

const onTileDragEnd = () => {
    dragIndex.value = null;
};

const moveImage = (idx, direction) => {
    const target = idx + direction;
    if (target < 0 || target >= localImages.value.length) return;
    const updated = localImages.value.slice();
    const [moved] = updated.splice(idx, 1);
    updated.splice(target, 0, moved);
    localImages.value = updated;
    emit('update:modelValue', [...localImages.value]);
};

onUnmounted(() => {
    isUnmounted = true;
    queue.value.forEach((item) => revokeUrl(item.localPreviewUrl));
});
</script>

<template>
    <div
        @dragover.prevent="onZoneDragOver"
        @dragleave.prevent="onZoneDragLeave"
        @drop.prevent="onZoneDrop"
        :class="[
            'bg-white rounded-2xl border p-6 space-y-4 transition-all',
            isFileDragging ? 'border-gold-500 ring-2 ring-gold-500/40 bg-gold-50/20' : 'border-slate-200',
        ]"
    >
        <!-- Header -->
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="font-display font-bold text-navy-900">Photos</h2>
                    <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-bold text-slate-700">
                        <font-awesome-icon :icon="['fas', 'images']" class="text-[10px] text-navy-600" />
                        <span>{{ localImages.length }} {{ localImages.length === 1 ? 'photo' : 'photos' }}</span>
                    </span>
                    <span
                        v-if="isUploading"
                        class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800 px-2.5 py-0.5 text-[11px] font-bold"
                    >
                        <font-awesome-icon :icon="['fas', 'spinner']" class="animate-spin text-[10px]" />
                        <span>Optimizing &amp; uploading ({{ completedInBatch }}/{{ totalInBatch }})&hellip;</span>
                    </span>
                    <span
                        v-else-if="errorCount > 0"
                        class="inline-flex items-center gap-1 rounded-full bg-red-50 border border-red-200 text-red-700 px-2.5 py-0.5 text-[11px] font-bold"
                    >
                        <font-awesome-icon :icon="['fas', 'circle-exclamation']" class="text-[10px]" />
                        <span>{{ errorCount }} failed</span>
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">
                    Auto-resized (max 1920px) &amp; compressed to WebP on device + server. Drag or use arrows to reorder; star sets cover photo.
                </p>
            </div>

            <button
                type="button"
                @click="openPicker"
                class="btn-secondary text-xs py-2 px-3.5 shrink-0 cursor-pointer"
            >
                <font-awesome-icon :icon="['fas', 'cloud-arrow-up']" />
                <span>Add Photos</span>
            </button>
        </div>

        <!-- Drag & Drop Zone (tall when empty, compact bar when photos exist) -->
        <div
            @click="openPicker"
            role="button"
            tabindex="0"
            @keydown.enter.prevent="openPicker"
            @keydown.space.prevent="openPicker"
            :class="[
                'rounded-xl border-2 border-dashed flex items-center justify-center text-center cursor-pointer transition-colors focus:outline-none focus:ring-2 focus:ring-gold-500',
                isFileDragging
                    ? 'border-gold-500 bg-gold-500/10'
                    : 'border-slate-300 hover:border-navy-400 bg-slate-50/70 hover:bg-navy-50/30',
                localImages.length || queue.length ? 'py-3 px-4 gap-3 flex-row flex-wrap' : 'py-9 px-6 flex-col gap-1.5',
            ]"
        >
            <span class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-navy-50 text-navy-700 shrink-0">
                <font-awesome-icon :icon="['fas', 'cloud-arrow-up']" class="text-base" />
            </span>
            <div :class="localImages.length || queue.length ? 'text-left' : 'text-center'">
                <p class="text-xs sm:text-sm font-bold text-navy-900">
                    {{ isFileDragging ? 'Drop photos to start optimizing & uploading' : 'Drag & drop car photos here, or browse' }}
                </p>
                <p class="text-[11px] text-slate-500">
                    JPG, PNG, WebP or GIF &middot; Multi-select supported &middot; Up to {{ maxConcurrency }} uploaded in parallel
                </p>
            </div>
        </div>

        <!-- Photo & Upload Queue Grid -->
        <div v-if="localImages.length || queue.length" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
            <!-- Uploaded Photos -->
            <div
                v-for="(img, idx) in localImages"
                :key="img.path + '-' + idx"
                draggable="true"
                @dragstart="onTileDragStart(idx, $event)"
                @dragover.prevent
                @drop.stop="onTileDrop(idx, $event)"
                @dragend="onTileDragEnd"
                :class="[
                    'relative group rounded-xl overflow-hidden border-2 bg-slate-100 aspect-[4/3] cursor-move transition-all',
                    dragIndex === idx ? 'opacity-50 scale-[0.97]' : '',
                    img.is_primary ? 'border-gold-500 ring-2 ring-gold-500/30' : 'border-slate-200 hover:border-slate-300',
                ]"
            >
                <img :src="img.path" :alt="img.alt || carTitle || 'Car photo'" class="h-full w-full object-cover" loading="lazy" />

                <span v-if="img.is_primary" class="absolute top-1.5 left-1.5 rounded bg-gold-500 text-navy-900 px-1.5 py-0.5 text-[10px] font-bold shadow-xs">
                    PRIMARY
                </span>

                <div class="absolute top-1.5 right-1.5 flex gap-1">
                    <button
                        type="button"
                        @click.stop="setPrimary(idx)"
                        title="Set as primary"
                        aria-label="Set as primary photo"
                        class="h-7 w-7 rounded-lg bg-navy-900/80 text-gold-400 hover:bg-navy-900 text-[11px] flex items-center justify-center cursor-pointer"
                    >
                        <font-awesome-icon :icon="['fas', 'star']" />
                    </button>
                    <button
                        type="button"
                        @click.stop="removeImage(idx)"
                        title="Remove"
                        aria-label="Remove photo"
                        class="h-7 w-7 rounded-lg bg-red-600/90 text-white hover:bg-red-700 text-[11px] flex items-center justify-center cursor-pointer"
                    >
                        <font-awesome-icon :icon="['fas', 'trash']" />
                    </button>
                </div>

                <div v-if="localImages.length > 1" class="absolute bottom-1.5 left-1.5 flex gap-1">
                    <button
                        type="button"
                        :disabled="idx === 0"
                        @click.stop="moveImage(idx, -1)"
                        title="Move earlier"
                        aria-label="Move photo left"
                        class="h-6 w-6 rounded bg-navy-900/80 text-white hover:bg-navy-900 disabled:opacity-35 text-[10px] flex items-center justify-center cursor-pointer"
                    >
                        <font-awesome-icon :icon="['fas', 'chevron-left']" />
                    </button>
                    <button
                        type="button"
                        :disabled="idx === localImages.length - 1"
                        @click.stop="moveImage(idx, 1)"
                        title="Move later"
                        aria-label="Move photo right"
                        class="h-6 w-6 rounded bg-navy-900/80 text-white hover:bg-navy-900 disabled:opacity-35 text-[10px] flex items-center justify-center cursor-pointer"
                    >
                        <font-awesome-icon :icon="['fas', 'chevron-right']" />
                    </button>
                </div>

                <span class="absolute bottom-1.5 right-1.5 rounded bg-navy-900/75 text-white px-1.5 py-0.5 text-[10px] font-bold">
                    #{{ idx + 1 }}
                </span>
            </div>

            <!-- Live Upload / Error Queue Tiles -->
            <div
                v-for="item in queue"
                :key="item.id"
                :class="[
                    'relative rounded-xl overflow-hidden border-2 aspect-[4/3] bg-navy-950',
                    item.status === 'error' ? 'border-red-400' : 'border-gold-500/70',
                ]"
            >
                <img
                    v-if="item.localPreviewUrl"
                    :src="item.localPreviewUrl"
                    :alt="item.name"
                    class="h-full w-full object-cover opacity-60"
                />

                <!-- In-progress Overlay -->
                <div
                    v-if="item.status !== 'error'"
                    class="absolute inset-0 bg-navy-950/65 backdrop-blur-[1px] p-2.5 flex flex-col items-center justify-center text-center text-white gap-1.5"
                >
                    <font-awesome-icon :icon="['fas', 'spinner']" class="animate-spin text-gold-400 text-sm" />
                    <p class="text-[11px] font-bold leading-tight">
                        {{ item.status === 'queued' ? 'Queued…' : item.status === 'compressing' ? 'Optimizing…' : `Uploading ${item.progress}%` }}
                    </p>
                    <div class="h-1.5 w-full max-w-[110px] rounded-full bg-white/20 overflow-hidden">
                        <div
                            class="h-full bg-gold-500 rounded-full transition-all duration-150"
                            :style="{ width: `${item.progress}%` }"
                        />
                    </div>
                    <p class="text-[9px] text-slate-300 truncate max-w-full">
                        {{ item.savedLabel || item.sizeLabel }}
                    </p>
                </div>

                <!-- Error Overlay -->
                <div
                    v-else
                    class="absolute inset-0 bg-red-950/85 p-2.5 flex flex-col items-center justify-center text-center text-white gap-1.5"
                >
                    <font-awesome-icon :icon="['fas', 'circle-exclamation']" class="text-red-300 text-sm" />
                    <p class="text-[10px] font-bold truncate max-w-full">{{ item.name }}</p>
                    <p class="text-[10px] text-red-200 leading-tight line-clamp-2">{{ item.error }}</p>
                    <div class="flex items-center gap-1.5 pt-0.5">
                        <button
                            v-if="canRetry(item)"
                            type="button"
                            @click.stop="retryItem(item)"
                            class="inline-flex items-center gap-1 rounded bg-white text-navy-900 px-2 py-0.5 text-[10px] font-bold hover:bg-gold-100 cursor-pointer"
                        >
                            <font-awesome-icon :icon="['fas', 'rotate-left']" class="text-[9px]" />
                            <span>Retry</span>
                        </button>
                        <button
                            type="button"
                            @click.stop="dismissItem(item.id)"
                            class="inline-flex items-center gap-1 rounded bg-white/15 text-white px-2 py-0.5 text-[10px] font-bold hover:bg-white/25 cursor-pointer"
                        >
                            <font-awesome-icon :icon="['fas', 'xmark']" class="text-[9px]" />
                            <span>Dismiss</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <input
            ref="fileInputRef"
            type="file"
            multiple
            accept="image/*"
            class="hidden"
            @change="onFileChange"
        />
    </div>
</template>
