<?php
namespace App\Service;

use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\SluggerInterface;

class ImageUploadService
{
    private string $uploadDir;
    private array $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    private array $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    private int $maxSizeBytes = 5 * 1024 * 1024; // 5 MB

    public function __construct(private SluggerInterface $slugger, string $projectDir)
    {
        $this->uploadDir = $projectDir . '/public/uploads/products';
    }

    /**
     * Validate and move an uploaded product image.
     * Returns the stored filename (not a full path).
     * Throws \RuntimeException on validation failure.
     */
    public function upload(UploadedFile $file): string
    {
        // Size check
        if ($file->getSize() > $this->maxSizeBytes) {
            throw new \RuntimeException('Image must be smaller than 5 MB.');
        }

        // Extension check
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, $this->allowedExts, true)) {
            throw new \RuntimeException('Only JPG, PNG, WebP and GIF images are allowed.');
        }

        // MIME check (server-side)
        $mime = $file->getMimeType();
        if (!in_array($mime, $this->allowedMimes, true)) {
            throw new \RuntimeException('Invalid image type detected.');
        }

        // Ensure upload directory exists
        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0755, true);
        }

        // Generate safe unique filename
        $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeBase     = $this->slugger->slug($originalName);
        $uniqueName   = $safeBase . '-' . uniqid() . '.' . $ext;

        $file->move($this->uploadDir, $uniqueName);

        return $uniqueName;
    }

    /** Delete a stored product image file (safe — won't throw if missing). */
    public function delete(string $filename): void
    {
        if ($filename === '' || str_starts_with($filename, 'http')) return;
        $path = $this->uploadDir . '/' . $filename;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
