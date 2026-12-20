/**
 * Client-side image pre-compression & resizing for faster mobile/desktop uploads.
 * Resizes oversized photos to fit within `maxDimension` and encodes as WebP (or JPEG fallback).
 */

export function formatFileSize(bytes) {
    if (!bytes && bytes !== 0) return '';
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(0)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
}

function shouldSkipCompression(file) {
    const type = (file.type || '').toLowerCase();
    const ext = file.name?.split('.').pop()?.toLowerCase() || '';
    return (
        ['image/gif', 'image/svg+xml', 'image/x-icon', 'image/vnd.microsoft.icon'].includes(type) ||
        ['gif', 'svg', 'ico'].includes(ext)
    );
}

function decodeImage(file) {
    if (typeof createImageBitmap === 'function') {
        return createImageBitmap(file).then((bitmap) => ({
            source: bitmap,
            width: bitmap.width,
            height: bitmap.height,
            cleanup: () => bitmap.close?.(),
        }));
    }

    return new Promise((resolve, reject) => {
        const objectUrl = URL.createObjectURL(file);
        const img = new Image();
        img.onload = () => {
            resolve({
                source: img,
                width: img.naturalWidth,
                height: img.naturalHeight,
                cleanup: () => URL.revokeObjectURL(objectUrl),
            });
        };
        img.onerror = () => {
            URL.revokeObjectURL(objectUrl);
            reject(new Error('Could not decode image'));
        };
        img.src = objectUrl;
    });
}

function canvasToBlob(canvas, mimeType, quality) {
    return new Promise((resolve) => {
        canvas.toBlob((blob) => resolve(blob), mimeType, quality);
    });
}

function replaceExtension(filename, newExt) {
    const base = (filename || 'photo').replace(/\.[^/.]+$/, '');
    return `${base}.${newExt}`;
}

export async function compressImageFile(file, options = {}) {
    const {
        maxDimension = 1920,
        quality = 0.85,
        maxDirectBytes = 350 * 1024,
    } = options;

    if (!file || shouldSkipCompression(file)) {
        return {
            file,
            originalSize: file?.size || 0,
            compressedSize: file?.size || 0,
            wasCompressed: false,
        };
    }

    let decoded = null;
    try {
        decoded = await decodeImage(file);
        const { source, width, height } = decoded;

        if (!width || !height) {
            return { file, originalSize: file.size, compressedSize: file.size, wasCompressed: false };
        }

        const needsResize = width > maxDimension || height > maxDimension;

        if (!needsResize && file.size <= maxDirectBytes) {
            return { file, originalSize: file.size, compressedSize: file.size, wasCompressed: false };
        }

        let targetWidth = width;
        let targetHeight = height;

        if (needsResize) {
            const ratio = Math.min(maxDimension / width, maxDimension / height);
            targetWidth = Math.max(1, Math.round(width * ratio));
            targetHeight = Math.max(1, Math.round(height * ratio));
        }

        const canvas = document.createElement('canvas');
        canvas.width = targetWidth;
        canvas.height = targetHeight;

        const ctx = canvas.getContext('2d');
        if (!ctx) {
            return { file, originalSize: file.size, compressedSize: file.size, wasCompressed: false };
        }

        ctx.drawImage(source, 0, 0, targetWidth, targetHeight);

        let blob = await canvasToBlob(canvas, 'image/webp', quality);
        let outMime = 'image/webp';
        let outExt = 'webp';

        if (!blob || blob.type !== 'image/webp') {
            ctx.save();
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, targetWidth, targetHeight);
            ctx.drawImage(source, 0, 0, targetWidth, targetHeight);
            ctx.restore();
            blob = await canvasToBlob(canvas, 'image/jpeg', quality);
            outMime = 'image/jpeg';
            outExt = 'jpg';
        }

        if (!blob) {
            return { file, originalSize: file.size, compressedSize: file.size, wasCompressed: false };
        }

        const shouldUseCompressed = blob.size < file.size || needsResize || file.size > 9 * 1024 * 1024;
        if (!shouldUseCompressed) {
            return { file, originalSize: file.size, compressedSize: file.size, wasCompressed: false };
        }

        const outFile = new File([blob], replaceExtension(file.name, outExt), {
            type: outMime,
            lastModified: Date.now(),
        });

        return {
            file: outFile,
            originalSize: file.size,
            compressedSize: outFile.size,
            wasCompressed: true,
        };
    } catch (_) {
        return {
            file,
            originalSize: file.size,
            compressedSize: file.size,
            wasCompressed: false,
        };
    } finally {
        decoded?.cleanup?.();
    }
}
