<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class ImageUploadController extends Controller
{
    private ?ImageManager $imageManager = null;

    private function getImageManager(): ImageManager
    {
        if (! $this->imageManager) {
            $this->imageManager = new ImageManager(new Driver);
        }

        return $this->imageManager;
    }

    /**
     * Compress an image file: resize if overly large and encode as optimized WebP.
     */
    private function compressAndSaveImage($file, string $directory = 'uploads'): string
    {
        $extension = strtolower($file->getClientOriginalExtension());

        if (in_array($extension, ['gif', 'ico', 'svg'], true)) {
            return $file->store($directory, 'public');
        }

        try {
            $manager = $this->getImageManager();
            $image = $manager->read($file->getRealPath());

            if ($image->width() > 1920 || $image->height() > 1920) {
                $image->scaleDown(width: 1920, height: 1920);
            }

            $encoded = $image->toWebp(quality: $directory === 'branding' ? 92 : 80);
            $filename = Str::random(40) . '.webp';
            $path = $directory . '/' . $filename;

            Storage::disk('public')->put($path, (string) $encoded);

            return $path;
        } catch (\Throwable $e) {
            return $file->store($directory, 'public');
        }
    }

    /**
     * Upload a single image and return its public URL.
     */
    public function store(Request $request)
    {
        $request->validate([
            'image' => 'required|file|mimes:jpeg,png,jpg,gif,webp,ico,svg|max:10240',
            'folder' => 'nullable|string|in:uploads,cars,hero,branding,makes,avatars,blog',
        ]);

        $folder = $request->input('folder', 'uploads');
        $path = $this->compressAndSaveImage($request->file('image'), $folder);

        return response()->json(['url' => '/storage/' . $path]);
    }

    /**
     * Upload a photo or video and return its public URL & type.
     */
    public function uploadMedia(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:jpeg,png,jpg,gif,webp,mp4,mov,ogg,qt,webm,avi|max:51200',
        ]);

        $file = $request->file('file');
        $mime = (string) $file->getMimeType();
        $type = str_contains($mime, 'video') ? 'video' : 'image';

        $path = $type === 'image'
            ? $this->compressAndSaveImage($file, 'uploads')
            : $file->store('uploads', 'public');

        return response()->json([
            'url' => '/storage/' . $path,
            'type' => $type,
        ]);
    }

    /**
     * Upload a .glb 3D model file (max 10 MB).
     * Validates both extension and glTF binary magic header (reliable on shared hosting).
     */
    public function uploadModel(Request $request)
    {
        $request->validate([
            'model' => 'required|file|max:10240', // 10 MB
        ]);

        $file = $request->file('model');
        $ext = strtolower($file->getClientOriginalExtension());

        if ($ext !== 'glb') {
            return response()->json([
                'message' => 'Only .glb 3D model files are supported.',
                'errors' => ['model' => ['Only .glb 3D model files are supported.']],
            ], 422);
        }

        // Verify glTF binary magic header ("glTF" = 0x67 0x6C 0x54 0x46)
        $handle = fopen($file->getRealPath(), 'rb');
        $magic = $handle ? fread($handle, 4) : '';
        if ($handle) {
            fclose($handle);
        }

        if ($magic !== 'glTF') {
            return response()->json([
                'message' => 'The uploaded file is not a valid binary glTF (.glb) model.',
                'errors' => ['model' => ['The uploaded file is not a valid binary glTF (.glb) model.']],
            ], 422);
        }

        $filename = Str::random(32) . '.glb';
        $path = $file->storeAs('models', $filename, 'public');

        return response()->json(['url' => '/storage/' . $path]);
    }
}
