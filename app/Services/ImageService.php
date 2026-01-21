<?php

namespace App\Services;

use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\GdDriver;
use Intervention\Image\Encoders\PngEncoder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use App\Models\AdminImageSetting;
use App\Models\VendorNotification;

class ImageService
{
    protected ImageManager $imageManager;
    protected string $disk = 'public';
    protected string $path = 'vendor/products';
    protected array $allowedFormats = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    protected array $resizeSizes = [
        'thumbnail' => ['width' => 300, 'height' => 300],
        'medium' => ['width' => 600, 'height' => 600],
        'large' => ['width' => 1200, 'height' => 1200],
    ];
    protected AdminImageSetting $settings;

   public function __construct()
    {
         $this->imageManager = ImageManager::gd();
         $this->settings = AdminImageSetting::getSettings();
    }

    /**
     * Upload and process an image with compression and validation
     */
    public function upload(UploadedFile $file, ?int $vendorId = null, ?int $productId = null): array
    {
        $validationResult = $this->validate($file, $vendorId, $productId);
        
        if (!$validationResult['valid']) {
            throw new \Exception($validationResult['message']);
        }

        $image = $this->imageManager->read($file);

        // Auto-rotate if necessary
        $image = $image->orient();

        // Get current dimensions
        $width = $image->width();
        $height = $image->height();
        $originalWidth = $width;
        $originalHeight = $height;
        
        // Auto-resize to meet dimension requirements
        // Step 1: Resize if exceeds max dimensions (scale down)
        if ($width > $this->settings->max_width || $height > $this->settings->max_height) {
            $image = $image->scaleDown(
                width: $this->settings->max_width,
                height: $this->settings->max_height
            );
            $width = $image->width();
            $height = $image->height();
        }
        
        // Step 2: Resize if smaller than min dimensions (scale up)
        if ($width < $this->settings->min_width || $height < $this->settings->min_height) {
            // Calculate scaling factor to meet minimum dimensions while maintaining aspect ratio
            $widthRatio = $this->settings->min_width / $width;
            $heightRatio = $this->settings->min_height / $height;
            $scaleFactor = max($widthRatio, $heightRatio);
            
            $newWidth = (int) ($width * $scaleFactor);
            $newHeight = (int) ($height * $scaleFactor);
            
            // Ensure we don't exceed max dimensions after scaling up
            if ($newWidth > $this->settings->max_width || $newHeight > $this->settings->max_height) {
                // Scale down to fit within max dimensions
                $image = $image->scaleDown(
                    width: $this->settings->max_width,
                    height: $this->settings->max_height
                );
            } else {
                // Scale up to meet min dimensions
                $image = $image->scale(
                    width: $newWidth,
                    height: $newHeight
                );
            }
            $width = $image->width();
            $height = $image->height();
        }

        // Generate file name
        $fileName = Str::uuid() . '.' . $file->getClientOriginalExtension();

        // Create storage path
        $year = now()->year;
        $month = now()->format('m');
        $storagePath = "{$this->path}/{$year}/{$month}";

        // Store original with compression if enabled
        $originalPath = $storagePath . '/original/' . $fileName;
        if ($this->settings->enable_compression) {
            $compressed = $this->compressImage($image, $file->getClientOriginalExtension());
            Storage::disk($this->disk)->put($originalPath, $compressed);
        } else {
            $originalData = $this->getImageData($image, $file->getClientOriginalExtension());
            Storage::disk($this->disk)->put($originalPath, $originalData);
        }

        $paths = ['original' => $originalPath];
        $finalWidth = $image->width();
        $finalHeight = $image->height();

        // Create resized versions with compression
        foreach ($this->resizeSizes as $size => $dimensions) {
            $resized = $image->scale(
                width: $dimensions['width'],
                height: $dimensions['height']
            );

            $resizedPath = $storagePath . '/' . $size . '/' . $fileName;
            
            // Apply compression to resized versions if enabled
            if ($this->settings->enable_compression) {
                $compressedResized = $this->compressImage($resized, $file->getClientOriginalExtension());
                Storage::disk($this->disk)->put($resizedPath, $compressedResized);
            } else {
                $resizedData = $this->getImageData($resized, $file->getClientOriginalExtension());
                Storage::disk($this->disk)->put($resizedPath, $resizedData);
            }
            
            $paths[$size] = $resizedPath;
        }

        return [
            'paths' => $paths,
            'file_name' => $fileName,
            'original_name' => $file->getClientOriginalName(),
            'size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
            'compressed' => $this->settings->enable_compression,
            'original_dimensions' => ['width' => $originalWidth, 'height' => $originalHeight],
            'final_dimensions' => ['width' => $finalWidth, 'height' => $finalHeight],
            'resized' => ($originalWidth !== $finalWidth || $originalHeight !== $finalHeight),
        ];
    }

    /**
     * Compress image based on quality settings
     */
    protected function compressImage($image, string $extension): string
    {
        $quality = (int) $this->settings->compression_quality;
        
        if (in_array(strtolower($extension), ['jpg', 'jpeg'])) {
            return $image->toJpeg($quality);
        } elseif (strtolower($extension) === 'png') {
            // PNG encoding - compression is handled automatically by GD
            // PngEncoder only accepts interlaced parameter
            return $image->encode(new PngEncoder(interlaced: false));
        } elseif (strtolower($extension) === 'webp') {
            return $image->toWebp($quality);
        }
        
        return $image->encode(new PngEncoder(interlaced: false));
    }

    /**
     * Get image data in appropriate format
     */
    protected function getImageData($image, string $extension): string
    {
        if (in_array(strtolower($extension), ['jpg', 'jpeg'])) {
            return $image->toJpeg();
        } elseif (strtolower($extension) === 'png') {
            return $image->encode(new PngEncoder(interlaced: false));
        } elseif (strtolower($extension) === 'webp') {
            return $image->toWebp();
        }
        
        return $image->encode(new PngEncoder(interlaced: false));
    }

    /**
     * Delete an image and its resized versions
     */
    public function delete(string $imagePath): bool
    {
        try {
            $directory = dirname($imagePath);
            Storage::disk($this->disk)->deleteDirectory($directory);
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Validate image file with admin settings
     */
    protected function validate(UploadedFile $file, ?int $vendorId = null, ?int $productId = null): array
    {
        $fileSize = $file->getSize();
        $maxSize = $this->settings->getMaxFileSizeInBytes();
        $rejectionThreshold = $this->settings->getRejectionThresholdInBytes();

        // Check file format
        $extension = strtolower($file->getClientOriginalExtension());
        if (!in_array($extension, $this->allowedFormats)) {
            return [
                'valid' => false,
                'message' => 'File format not allowed. Allowed formats: ' . implode(', ', $this->allowedFormats)
            ];
        }

        // Check dimensions - allow auto-resize for images within reasonable range
        try {
            $image = $this->imageManager->read($file);
            $width = $image->width();
            $height = $image->height();
            
            // Calculate rejection thresholds (images way too small or way too large)
            $minRejectionWidth = (int) ($this->settings->min_width * 0.5); // 50% of min
            $minRejectionHeight = (int) ($this->settings->min_height * 0.5); // 50% of min
            $maxRejectionWidth = (int) ($this->settings->max_width * $this->settings->rejection_threshold_multiplier);
            $maxRejectionHeight = (int) ($this->settings->max_height * $this->settings->rejection_threshold_multiplier);
            
            // Reject if way too small (less than 50% of minimum) - can't scale up effectively
            if ($width < $minRejectionWidth || $height < $minRejectionHeight) {
                return [
                    'valid' => false,
                    'message' => "Image dimensions ({$width}x{$height}px) are too small. Minimum required dimensions are {$this->settings->min_width}x{$this->settings->min_height}px. Images will be automatically resized if they meet at least 50% of the minimum requirements."
                ];
            }
            
            // Reject if way too large (exceeds rejection threshold) - can't scale down effectively
            if ($width > $maxRejectionWidth || $height > $maxRejectionHeight) {
                if ($vendorId) {
                    $this->notifyVendorImageRejected($vendorId, $productId, 'dimensions', $width, $height);
                }
                return [
                    'valid' => false,
                    'message' => "Image dimensions ({$width}x{$height}px) exceed the maximum allowed dimensions ({$this->settings->max_width}x{$this->settings->max_height}px) by too much. Please resize your image and try again."
                ];
            }
            
            // Images within acceptable range will be auto-resized and compressed
            // No need to reject - they'll be processed automatically
        } catch (\Exception $e) {
            return [
                'valid' => false,
                'message' => 'Invalid image file: ' . $e->getMessage()
            ];
        }

        // Check file size - reject if exceeds threshold
        if ($fileSize > $rejectionThreshold) {
            if ($vendorId) {
                $this->notifyVendorImageRejected($vendorId, $productId, 'size', $fileSize, $maxSize);
            }
            $maxSizeFormatted = $this->formatFileSize($maxSize);
            $fileSizeFormatted = $this->formatFileSize($fileSize);
            return [
                'valid' => false,
                'message' => "Image size ({$fileSizeFormatted}) exceeds the maximum allowed size ({$maxSizeFormatted}) by too much. Please compress your image and try again."
            ];
        }

        // Warn if slightly over but allow compression
        if ($fileSize > $maxSize) {
            return [
                'valid' => true,
                'message' => 'Image will be compressed to meet size requirements.',
                'needs_compression' => true
            ];
        }

        return ['valid' => true];
    }

    /**
     * Notify vendor when image is rejected
     */
    protected function notifyVendorImageRejected(?int $vendorId, ?int $productId, string $reason, $value1 = null, $value2 = null): void
    {
        if (!$vendorId) {
            return;
        }

        $message = "Your product image was rejected. ";
        if ($reason === 'size') {
            $message .= "File size ({$this->formatFileSize($value1)}) exceeds the maximum allowed size ({$this->formatFileSize($value2)}). ";
        } elseif ($reason === 'dimensions') {
            $message .= "Image dimensions ({$value1}x{$value2}px) exceed the maximum allowed dimensions. ";
        }
        $message .= "Please resize or compress your image according to the platform guidelines and try again.";

        VendorNotification::create([
            'vendor_id' => $vendorId,
            'type' => 'image_rejected',
            'title' => 'Product Image Rejected',
            'message' => $message,
            'action_url' => $productId ? "/vendor/products/{$productId}/edit" : '/vendor/products',
            'is_read' => false,
        ]);
    }

    /**
     * Format file size for display
     */
    protected function formatFileSize(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        }
        return $bytes . ' bytes';
    }

    /**
     * Get image URL
     */
    public function getUrl(string $imagePath, string $size = 'original'): string
    {
        if (!$imagePath) {
            return asset('images/placeholder.png');
        }

        $directory = dirname($imagePath);
        $fileName = basename($imagePath);

        $path = $directory . '/' . $size . '/' . $fileName;

        return Storage::disk($this->disk)->url($path);
    }

    /**
     * Bulk upload multiple images
     */
    public function bulkUpload(array $files, string $vendorId = null): array
    {
        $results = [];

        foreach ($files as $file) {
            try {
                $results[] = [
                    'success' => true,
                    'data' => $this->upload($file, $vendorId),
                ];
            } catch (\Exception $e) {
                $results[] = [
                    'success' => false,
                    'error' => $e->getMessage(),
                ];
            }
        }

        return $results;
    }
}
