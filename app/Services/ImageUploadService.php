<?php

namespace App\Services;

use App\Models\Image;
use App\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ImageUploadService
{
    /**
     * Upload a single image and create image record
     */
    public function uploadSingleImage(UploadedFile $file, Model $model, string $type = 'default', string $disk = 'public'): Image
    {
        $path = $this->storeFile($file, $type, $disk);

        try {
            return $this->createRecord($path, $model, $type);
        } catch (Throwable $exception) {
            Storage::disk($disk)->delete($path);
            throw $exception;
        }
    }

    /**
     * Upload multiple images and create image records
     */
    public function uploadMultipleImages(array $files, Model $model, string $type = 'default', string $disk = 'public'): array
    {
        $images = [];

        foreach ($files as $file) {
            $images[] = $this->uploadSingleImage($file, $model, $type, $disk);
        }

        return $images;
    }

    /**
     * Update existing image or create new one
     */
    public function updateOrCreateImage(UploadedFile $file, Model $model, string $type = 'default', string $disk = 'public'): Image
    {
        // Store the new file first. A failed upload leaves the current image intact.
        $path = $this->storeFile($file, $type, $disk);

        try {
            $image = DB::transaction(function () use ($model, $type, $disk, $path) {
                // Serialize replacements for the same owner, including when no image exists yet.
                $model->newQuery()->whereKey($model->getKey())->lockForUpdate()->firstOrFail();
                $existing = Image::query()
                    ->where('imageable_type', $model->getMorphClass())
                    ->where('imageable_id', $model->getKey())
                    ->where('type', $type)
                    ->lockForUpdate()
                    ->get();
                $replacement = $this->createRecord($path, $model, $type);
                $oldPaths = $existing->pluck('url')->unique()->all();
                foreach ($existing as $oldImage) {
                    $oldImage->delete();
                }

                DB::afterCommit(function () use ($oldPaths, $disk) {
                    foreach ($oldPaths as $oldPath) {
                        $this->deleteUnreferencedFile($oldPath, $disk);
                    }
                });

                return $replacement;
            });
        } catch (Throwable $exception) {
            $this->deleteUnreferencedFile($path, $disk);
            throw $exception;
        }

        $model->unsetRelation('image');
        $model->unsetRelation('images');
        if ($model instanceof Product) {
            DB::afterCommit(static fn () => DashboardService::clearCache());
        }

        return $image;
    }

    private function storeFile(UploadedFile $file, string $type, string $disk): string
    {
        $path = $file->store($this->getStoragePath($type), $disk);
        if ($path === false) {
            throw new RuntimeException('Unable to store image.');
        }

        return $path;
    }

    private function createRecord(string $path, Model $model, string $type): Image
    {
        return Image::query()->create([
            'url' => $path,
            'type' => $type,
            'imageable_type' => $model->getMorphClass(),
            'imageable_id' => $model->getKey(),
        ]);
    }

    private function deleteUnreferencedFile(string $path, string $disk): void
    {
        // Legacy records may share a file with a gallery or another model.
        // Keep the file if any image record still references it.
        try {
            if ($path !== '' && ! str_contains($path, '..') && ! str_starts_with($path, '/')
                && ! Image::query()->where('url', $path)->exists()) {
                Storage::disk($disk)->delete($path);
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * Delete image file and record
     */
    public function deleteImage(Image $image, string $disk = 'public'): bool
    {
        // Delete file from storage
        if (Storage::disk($disk)->exists($image->url)) {
            Storage::disk($disk)->delete($image->url);
        }

        // Delete image record
        return $image->delete();
    }

    /**
     * Delete all images for a model
     */
    public function deleteAllImages(Model $model, string $disk = 'public'): bool
    {
        $images = $model->images;
        $deleted = true;

        foreach ($images as $image) {
            $deleted = $deleted && $this->deleteImage($image, $disk);
        }

        return $deleted;
    }

    /**
     * Get storage path based on image type
     */
    private function getStoragePath(string $type): string
    {
        return match ($type) {
            'avatar' => 'avatars',
            'card' => 'products',
            'detail' => 'product',
            'cover' => 'blog-covers',
            'product' => 'product-images',
            default => 'uploads'
        };
    }

    /**
     * Validate image file
     */
    public function validateImage(UploadedFile $file): bool
    {
        $allowedMimes = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif'];
        $maxSize = 2048; // 2MB in KB

        return in_array($file->getMimeType(), $allowedMimes) &&
               $file->getSize() <= ($maxSize * 1024);
    }

    /**
     * Get image URL for display
     */
    public function getImageUrl(string $path, string $disk = 'public'): string
    {
        if ($disk === 'public') {
            return asset('storage/'.$path);
        }

        // For other disks, return the path as is
        return $path;
    }
}
