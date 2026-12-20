<script setup>
import { ref, computed, watch, onUnmounted } from 'vue';
import axios from 'axios';

const props = defineProps({
    modelValue: { type: String, default: '' },
    label: { type: String, required: true },
    description: { type: String, default: '' },
    folder: { type: String, default: 'branding' },
    accept: { type: String, default: 'image/png,image/jpeg,image/webp,image/svg+xml,image/gif' },
    hint: { type: String, default: 'PNG, WebP, SVG or JPG · Max 10 MB' },
    surface: { type: String, default: 'light' }, // 'light' | 'dark'
    variant: { type: String, default: 'logo' }, // 'logo' | 'favicon' | 'avatar' | 'wide'
    fallbackUrl: { type: String, default: '' },
    emptyLabel: { type: String, default: 'Using default KLG AUTOS wordmark' },
    siteName: { type: String, default: 'KLG Autos' },
    maxSizeMb: { type: Number, default: 10 },
    autoSave: { type: Boolean, default: true },
});

const emit = defineEmits(['update:modelValue', 'persist']);

const fileInputRef = ref(null);
const isDragging = ref(false);
const status = ref('idle'); // 'idle' | 'uploading' | 'saving' | 'saved' | 'error'
const uploadProgress = ref(0);
const selectedFileMeta = ref(null);
const localPreviewUrl = ref('');
const errorMessage = ref('');
const imgFailed = ref(false);
const showUrlInput = ref(false);
const manualUrl = ref('');
let savedTimer = null;

const isBusy = computed(() => status.value === 'uploading' || status.value === 'saving');

const displayUrl = computed(() => localPreviewUrl.value || props.modelValue || props.fallbackUrl || '');

const isInheritingFallback = computed(() => !localPreviewUrl.value && !props.modelValue && Boolean(props.fallbackUrl));

watch(() => props.modelValue, () => {
    imgFailed.value = false;
});

watch(() => props.fallbackUrl, () => {
    imgFailed.value = false;
});

const revokeLocalPreview = () => {
    if (localPreviewUrl.value) {
        URL.revokeObjectURL(localPreviewUrl.value);
        localPreviewUrl.value = '';
    }
};

const clearSavedTimer = () => {
    if (savedTimer) {
        clearTimeout(savedTimer);
        savedTimer = null;
    }
};

const markSaved = () => {
    revokeLocalPreview();
    status.value = 'saved';
    uploadProgress.value = 100;
    clearSavedTimer();
    savedTimer = setTimeout(() => {
        if (status.value === 'saved') {
            status.value = 'idle';
            selectedFileMeta.value = null;
        }
    }, 3500);
};

const formatBytes = (bytes) => {
    if (!bytes && bytes !== 0) return '';
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
};

const triggerFilePicker = () => {
    if (isBusy.value) return;
    fileInputRef.value?.click();
};

const isValidImageFile = (file) => {
    if (file.type && file.type.startsWith('image/')) return true;
    const ext = file.name?.split('.').pop()?.toLowerCase() || '';
    return ['png', 'jpg', 'jpeg', 'webp', 'gif', 'svg', 'ico'].includes(ext);
};

const handleFile = async (file) => {
    if (!file) return;

    clearSavedTimer();
    errorMessage.value = '';

    if (!isValidImageFile(file)) {
        status.value = 'error';
        errorMessage.value = 'Please choose a valid image file (PNG, JPG, WebP, SVG, GIF, or ICO).';
        return;
    }

    if (file.size > props.maxSizeMb * 1024 * 1024) {
        status.value = 'error';
        errorMessage.value = `File is too large (${formatBytes(file.size)}). Maximum allowed size is ${props.maxSizeMb} MB.`;
        return;
    }

    revokeLocalPreview();
    localPreviewUrl.value = URL.createObjectURL(file);
    imgFailed.value = false;
    selectedFileMeta.value = {
        name: file.name,
        sizeLabel: formatBytes(file.size),
    };
    status.value = 'uploading';
    uploadProgress.value = 5;

    try {
        const fd = new FormData();
        fd.append('image', file);
        fd.append('folder', props.folder);

        const { data } = await axios.post('/admin/upload-image', fd, {
            headers: { 'Content-Type': 'multipart/form-data' },
            onUploadProgress: (evt) => {
                if (evt.total) {
                    uploadProgress.value = Math.min(95, Math.max(10, Math.round((evt.loaded * 100) / evt.total)));
                }
            },
        });

        uploadProgress.value = 100;
        emit('update:modelValue', data.url);

        if (props.autoSave) {
            status.value = 'saving';
            emit('persist', {
                onSuccess: () => markSaved(),
                onError: (msg) => {
                    revokeLocalPreview();
                    status.value = 'error';
                    errorMessage.value = msg || 'Uploaded, but failed to save settings.';
                },
            });
        } else {
            markSaved();
        }
    } catch (e) {
        revokeLocalPreview();
        status.value = 'error';
        errorMessage.value = e.response?.data?.errors?.image?.[0]
            || e.response?.data?.message
            || 'Upload failed. Please try again.';
    }
};

const onFileChange = (event) => {
    const file = event.target.files?.[0];
    event.target.value = '';
    handleFile(file);
};

const onDrop = (event) => {
    isDragging.value = false;
    if (isBusy.value) return;
    const file = event.dataTransfer?.files?.[0];
    handleFile(file);
};

const onDragOver = () => {
    if (!isBusy.value) isDragging.value = true;
};

const onDragLeave = (event) => {
    if (!event.currentTarget.contains(event.relatedTarget)) {
        isDragging.value = false;
    }
};

const handleRemove = () => {
    if (isBusy.value) return;
    const previousUrl = props.modelValue;
    clearSavedTimer();
    revokeLocalPreview();
    errorMessage.value = '';
    imgFailed.value = false;
    selectedFileMeta.value = null;
    emit('update:modelValue', '');

    if (props.autoSave) {
        status.value = 'saving';
        emit('persist', {
            onSuccess: () => {
                status.value = 'idle';
            },
            onError: (msg) => {
                emit('update:modelValue', previousUrl);
                status.value = 'error';
                errorMessage.value = msg || 'Could not remove image.';
            },
        });
    } else {
        status.value = 'idle';
    }
};

const toggleUrlInput = () => {
    showUrlInput.value = !showUrlInput.value;
    if (showUrlInput.value) {
        manualUrl.value = props.modelValue || '';
    }
};

const applyManualUrl = () => {
    if (isBusy.value) return;
    clearSavedTimer();
    revokeLocalPreview();
    errorMessage.value = '';
    imgFailed.value = false;
    const cleaned = manualUrl.value.trim();
    emit('update:modelValue', cleaned);
    showUrlInput.value = false;

    if (props.autoSave) {
        status.value = 'saving';
        emit('persist', {
            onSuccess: () => markSaved(),
            onError: (msg) => {
                status.value = 'error';
                errorMessage.value = msg || 'Could not save URL.';
            },
        });
    } else if (cleaned) {
        markSaved();
    } else {
        status.value = 'idle';
    }
};

onUnmounted(() => {
    revokeLocalPreview();
    clearSavedTimer();
});
</script>

<template>
    <div
        :class="[
            'rounded-2xl border bg-white overflow-hidden transition-all',
            isDragging ? 'border-gold-500 ring-2 ring-gold-500/40' : status === 'error' ? 'border-red-300' : 'border-slate-200',
        ]"
    >
        <!-- Header -->
        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between gap-2">
            <div class="min-w-0 flex items-center gap-2 flex-wrap">
                <span class="text-sm font-bold text-navy-900 truncate">{{ label }}</span>

                <!-- Live Status Badge -->
                <span
                    v-if="status === 'uploading'"
                    class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800 px-2 py-0.5 text-[10px] font-bold"
                >
                    <font-awesome-icon :icon="['fas', 'spinner']" class="animate-spin text-[9px]" />
                    <span>Uploading {{ uploadProgress }}%</span>
                </span>
                <span
                    v-else-if="status === 'saving'"
                    class="inline-flex items-center gap-1.5 rounded-full bg-navy-50 border border-navy-200 text-navy-800 px-2 py-0.5 text-[10px] font-bold"
                >
                    <font-awesome-icon :icon="['fas', 'spinner']" class="animate-spin text-[9px]" />
                    <span>Saving&hellip;</span>
                </span>
                <span
                    v-else-if="status === 'saved'"
                    class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 px-2 py-0.5 text-[10px] font-bold"
                >
                    <font-awesome-icon :icon="['fas', 'circle-check']" class="text-[9px]" />
                    <span>Saved</span>
                </span>
                <span
                    v-else-if="status === 'error'"
                    class="inline-flex items-center gap-1 rounded-full bg-red-50 border border-red-200 text-red-700 px-2 py-0.5 text-[10px] font-bold"
                >
                    <font-awesome-icon :icon="['fas', 'circle-exclamation']" class="text-[9px]" />
                    <span>Error</span>
                </span>
            </div>

            <button
                type="button"
                @click="toggleUrlInput"
                class="shrink-0 text-[11px] font-semibold text-slate-500 hover:text-navy-900 transition-colors cursor-pointer"
            >
                {{ showUrlInput ? 'Close URL' : 'Paste URL' }}
            </button>
        </div>

        <!-- Optional Manual URL Drawer -->
        <transition
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="opacity-0 -translate-y-1"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition duration-100 ease-in"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 -translate-y-1"
        >
            <div v-if="showUrlInput" class="px-4 py-2.5 bg-slate-50 border-b border-slate-100 flex items-center gap-2">
                <input
                    v-model="manualUrl"
                    type="text"
                    placeholder="https://... or /storage/..."
                    @keydown.enter.prevent="applyManualUrl"
                    class="flex-1 text-xs py-1.5"
                />
                <button
                    type="button"
                    @click="applyManualUrl"
                    :disabled="isBusy"
                    class="btn-navy text-xs py-1.5 px-3 shrink-0"
                >
                    Apply
                </button>
                <button
                    type="button"
                    @click="showUrlInput = false"
                    class="p-1.5 text-slate-400 hover:text-slate-700 cursor-pointer shrink-0"
                    aria-label="Close URL input"
                >
                    <font-awesome-icon :icon="['fas', 'xmark']" class="text-xs" />
                </button>
            </div>
        </transition>

        <!-- Interactive Dropzone / Live Preview Stage -->
        <div
            @dragover.prevent="onDragOver"
            @dragleave.prevent="onDragLeave"
            @drop.prevent="onDrop"
            @click="triggerFilePicker"
            role="button"
            tabindex="0"
            @keydown.enter.prevent="triggerFilePicker"
            @keydown.space.prevent="triggerFilePicker"
            :class="[
                'relative group cursor-pointer select-none overflow-hidden transition-all focus:outline-none focus:ring-2 focus:ring-inset focus:ring-gold-500',
                variant === 'wide' ? 'p-3' : 'p-4',
                surface === 'dark'
                    ? 'bg-navy-950 bg-[radial-gradient(ellipse_at_top,rgba(246,199,31,0.10),transparent_65%)]'
                    : 'bg-white bg-[radial-gradient(#cbd5e1_1px,transparent_1px)] [background-size:14px_14px]',
            ]"
        >
            <!-- Surface Pill Badge -->
            <span
                v-if="variant !== 'wide' && variant !== 'avatar'"
                :class="[
                    'absolute top-2.5 left-2.5 z-10 rounded-full px-2 py-0.5 text-[10px] font-semibold tracking-wide pointer-events-none',
                    surface === 'dark'
                        ? 'bg-white/10 text-slate-200 border border-white/15'
                        : 'bg-white text-slate-500 border border-slate-200 shadow-2xs',
                ]"
            >
                {{ surface === 'dark' ? 'Dark surface' : 'Light surface' }}
            </span>

            <!-- Inheriting Fallback Badge -->
            <span
                v-if="isInheritingFallback && !imgFailed"
                class="absolute top-2.5 right-2.5 z-10 rounded-full bg-gold-500/20 border border-gold-500/40 text-gold-400 px-2 py-0.5 text-[10px] font-bold pointer-events-none"
            >
                Using light logo
            </span>

            <!-- Preview Content when Image Exists -->
            <div v-if="displayUrl && !imgFailed" :class="['flex items-center justify-center h-36', (variant === 'logo' || variant === 'favicon') ? 'pt-7 pb-1' : '']">
                <!-- Logo Preview -->
                <div
                    v-if="variant === 'logo'"
                    :class="[
                        'h-24 w-24 rounded-full bg-white p-2 flex items-center justify-center overflow-hidden transition-transform duration-200 group-hover:scale-[1.04]',
                        surface === 'dark'
                            ? 'ring-2 ring-gold-500/50 shadow-lg'
                            : 'ring-1 ring-slate-200 shadow-sm',
                    ]"
                >
                    <img
                        :src="displayUrl"
                        :alt="label"
                        @error="imgFailed = true"
                        class="h-full w-full object-contain rounded-full"
                    />
                </div>

                <!-- Favicon + Browser Tab Mockup -->
                <div v-else-if="variant === 'favicon'" class="flex flex-wrap items-center justify-center gap-4">
                    <div class="h-12 w-12 rounded-xl bg-white border border-slate-200 shadow-xs p-1.5 flex items-center justify-center">
                        <img
                            :src="displayUrl"
                            :alt="label"
                            @error="imgFailed = true"
                            class="h-full w-full object-contain"
                        />
                    </div>
                    <div class="flex flex-col">
                        <span class="text-[10px] font-medium text-slate-400 mb-1">Browser tab preview</span>
                        <div class="rounded-t-lg bg-white border border-slate-200 border-b-0 px-3 py-1.5 shadow-xs flex items-center gap-2 text-xs font-semibold text-navy-900 min-w-[150px] max-w-[220px]">
                            <img :src="displayUrl" alt="" class="h-4 w-4 object-contain shrink-0" />
                            <span class="truncate">{{ siteName }}</span>
                            <font-awesome-icon :icon="['fas', 'xmark']" class="ml-auto text-[10px] text-slate-400 shrink-0" />
                        </div>
                        <div class="h-1.5 bg-slate-200/80 rounded-b-xs" />
                    </div>
                </div>

                <!-- Avatar Preview -->
                <img
                    v-else-if="variant === 'avatar'"
                    :src="displayUrl"
                    :alt="label"
                    @error="imgFailed = true"
                    class="h-24 w-24 rounded-full object-cover ring-4 ring-white shadow-md transition-transform duration-200 group-hover:scale-[1.03]"
                />

                <!-- Wide Banner / OG Image Preview -->
                <img
                    v-else
                    :src="displayUrl"
                    :alt="label"
                    @error="imgFailed = true"
                    class="h-full w-full rounded-xl object-cover border border-white/15"
                />
            </div>

            <!-- Empty Dropzone -->
            <div
                v-else
                :class="[
                    'h-36 rounded-xl border-2 border-dashed flex flex-col items-center justify-center text-center px-4 gap-1.5 transition-colors',
                    isDragging
                        ? 'border-gold-500 bg-gold-500/10'
                        : surface === 'dark'
                            ? 'border-white/20 group-hover:border-gold-500/60 bg-white/[0.02]'
                            : 'border-slate-300 group-hover:border-navy-400 bg-white/70',
                ]"
            >
                <span
                    :class="[
                        'inline-flex h-10 w-10 items-center justify-center rounded-full mb-0.5 transition-transform group-hover:-translate-y-0.5',
                        surface === 'dark' ? 'bg-gold-500/15 text-gold-400' : 'bg-navy-50 text-navy-700',
                    ]"
                >
                    <font-awesome-icon :icon="['fas', imgFailed ? 'image' : 'cloud-arrow-up']" class="text-base" />
                </span>
                <p :class="['text-xs font-bold', surface === 'dark' ? 'text-white' : 'text-navy-900']">
                    Drop image here, or <span :class="surface === 'dark' ? 'text-gold-400 underline' : 'text-navy-600 underline'">browse</span>
                </p>
                <p :class="['text-[11px]', surface === 'dark' ? 'text-slate-300/80' : 'text-slate-500']">
                    {{ imgFailed ? 'Previous image could not load. Upload a new one.' : emptyLabel }}
                </p>
                <p :class="['text-[10px]', surface === 'dark' ? 'text-slate-400' : 'text-slate-400']">{{ hint }}</p>
            </div>

            <!-- Hover Replace Affordance (when idle with preview) -->
            <div
                v-if="displayUrl && !imgFailed && !isBusy && !isDragging"
                class="pointer-events-none absolute inset-0 bg-navy-950/0 group-hover:bg-navy-950/35 transition-colors flex items-center justify-center"
            >
                <span class="opacity-0 group-hover:opacity-100 transition-opacity inline-flex items-center gap-1.5 rounded-full bg-navy-950/85 text-white border border-white/20 px-3 py-1.5 text-[11px] font-semibold shadow-lg">
                    <font-awesome-icon :icon="['fas', 'upload']" class="text-[10px] text-gold-400" />
                    <span>Click or drop a new image to replace</span>
                </span>
            </div>

            <!-- Dragging Overlay -->
            <div
                v-if="isDragging"
                class="absolute inset-0 z-20 bg-navy-950/75 backdrop-blur-[2px] flex flex-col items-center justify-center gap-2 text-white border-2 border-dashed border-gold-400"
            >
                <font-awesome-icon :icon="['fas', 'cloud-arrow-up']" class="text-2xl text-gold-400" />
                <span class="text-sm font-bold">Drop to upload</span>
            </div>

            <!-- Live Uploading / Saving Overlay -->
            <div
                v-if="isBusy"
                class="absolute inset-0 z-30 bg-navy-950/75 backdrop-blur-[2px] flex flex-col items-center justify-center gap-2.5 px-4 text-center text-white"
                @click.stop
            >
                <div class="inline-flex items-center gap-2 text-sm font-bold">
                    <font-awesome-icon :icon="['fas', 'spinner']" class="animate-spin text-gold-400" />
                    <span>{{ status === 'uploading' ? `Uploading… ${uploadProgress}%` : 'Applying to site…' }}</span>
                </div>
                <div class="h-1.5 w-48 max-w-full rounded-full bg-white/20 overflow-hidden">
                    <div
                        class="h-full bg-gold-500 rounded-full transition-all duration-150 ease-out"
                        :style="{ width: `${status === 'saving' ? 100 : uploadProgress}%` }"
                    />
                </div>
                <p v-if="selectedFileMeta" class="text-[11px] text-slate-300 truncate max-w-[260px]">
                    {{ selectedFileMeta.name }} &middot; {{ selectedFileMeta.sizeLabel }}
                </p>
            </div>
        </div>

        <!-- Inline Error Bar -->
        <div
            v-if="status === 'error' && errorMessage"
            class="px-4 py-2.5 bg-red-50 border-t border-red-200 flex items-center justify-between gap-2 text-xs text-red-700"
            role="alert"
        >
            <div class="flex items-center gap-2 min-w-0">
                <font-awesome-icon :icon="['fas', 'circle-exclamation']" class="shrink-0" />
                <span class="truncate">{{ errorMessage }}</span>
            </div>
            <button
                type="button"
                @click="triggerFilePicker"
                class="inline-flex items-center gap-1 font-bold text-red-800 hover:underline shrink-0 cursor-pointer"
            >
                <font-awesome-icon :icon="['fas', 'rotate-left']" class="text-[10px]" />
                <span>Retry</span>
            </button>
        </div>

        <!-- Bottom Action Bar -->
        <div class="px-3.5 py-2.5 bg-slate-50/80 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
            <div class="min-w-0 flex-1">
                <p v-if="description" class="text-[11px] text-slate-500 leading-snug">{{ description }}</p>
                <div v-else class="flex items-center gap-1.5 text-[11px]">
                    <span :class="['h-1.5 w-1.5 rounded-full', modelValue ? 'bg-emerald-500' : 'bg-slate-300']" />
                    <span :class="modelValue ? 'text-slate-700 font-medium' : 'text-slate-400'">
                        {{ modelValue ? 'Custom image active' : 'Default wordmark' }}
                    </span>
                </div>
            </div>

            <div class="flex items-center gap-1.5 shrink-0">
                <button
                    type="button"
                    @click="triggerFilePicker"
                    :disabled="isBusy"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-navy-900/5 hover:bg-navy-900/10 border border-navy-900/10 text-navy-900 px-3 py-1.5 text-xs font-bold transition-colors disabled:opacity-50 cursor-pointer"
                >
                    <font-awesome-icon :icon="['fas', isBusy ? 'spinner' : 'upload']" :class="['text-[10px]', { 'animate-spin': isBusy }]" />
                    <span>{{ modelValue ? 'Replace' : 'Upload' }}</span>
                </button>
                <button
                    v-if="modelValue"
                    type="button"
                    @click="handleRemove"
                    :disabled="isBusy"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-red-50 hover:bg-red-100 border border-red-200 text-red-700 px-2.5 py-1.5 text-xs font-bold transition-colors disabled:opacity-50 cursor-pointer"
                >
                    <font-awesome-icon :icon="['fas', 'trash-can']" class="text-[10px]" />
                    <span>Remove</span>
                </button>
            </div>
        </div>

        <input
            ref="fileInputRef"
            type="file"
            :accept="accept"
            class="hidden"
            @change="onFileChange"
        />
    </div>
</template>
