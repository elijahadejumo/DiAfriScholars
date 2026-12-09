<?php

namespace Modules\Pipeline\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Uploaded profile photos.
 *
 * Every upload is decoded and re-encoded as a fresh WebP, at most 640px on
 * its longest side. Re-encoding drops all metadata (camera, GPS location)
 * and anything hidden in the file. Uploads stay on the PRIVATE disk until a
 * maintainer approves them, then move to the public disk.
 */
class PhotoUpload
{
    public const PENDING_DIR = 'photos-pending';

    public const PUBLIC_DIR = 'photos';

    private const MAX_SIDE = 640;

    /** Clean the upload and store it privately. Returns the private path. */
    public function storePending(UploadedFile $file): string
    {
        $path = self::PENDING_DIR.'/'.Str::uuid().'.webp';
        Storage::disk('local')->put($path, $this->clean($file->getRealPath()));

        return $path;
    }

    /** Clean an image fetched from elsewhere (its raw bytes) and store it privately. Returns the private path. */
    public function storePendingBytes(string $bytes): string
    {
        $tmp = (string) tempnam(sys_get_temp_dir(), 'photo');
        try {
            file_put_contents($tmp, $bytes);
            $path = self::PENDING_DIR.'/'.Str::uuid().'.webp';
            Storage::disk('local')->put($path, $this->clean($tmp));

            return $path;
        } finally {
            @unlink($tmp);
        }
    }

    /** Move an approved upload to public storage. Returns the public path. */
    public function publish(string $pendingPath): string
    {
        $public = self::PUBLIC_DIR.'/'.Str::uuid().'.webp';
        Storage::disk('public')->put($public, Storage::disk('local')->get($pendingPath));
        Storage::disk('local')->delete($pendingPath);

        return $public;
    }

    public function deletePending(?string $path): void
    {
        if ($path) {
            Storage::disk('local')->delete($path);
        }
    }

    public function deletePublic(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }

    /** Decode, downscale and re-encode as WebP. */
    public function clean(string $sourcePath): string
    {
        $info = @getimagesize($sourcePath);
        $image = match ($info[2] ?? null) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($sourcePath),
            IMAGETYPE_PNG => @imagecreatefrompng($sourcePath),
            IMAGETYPE_WEBP => @imagecreatefromwebp($sourcePath),
            default => false,
        };
        if (! $image) {
            throw new RuntimeException('Unsupported or damaged image.');
        }

        // Respect phone camera rotation before the EXIF data is discarded.
        if (($info[2] ?? null) === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $angle = match ((int) (@exif_read_data($sourcePath)['Orientation'] ?? 1)) {
                3 => 180, 6 => -90, 8 => 90, default => 0,
            };
            if ($angle) {
                $image = imagerotate($image, $angle, 0);
            }
        }

        $w = imagesx($image);
        $h = imagesy($image);
        $scale = min(1, self::MAX_SIDE / max($w, $h));
        if ($scale < 1) {
            $nw = max(1, (int) round($w * $scale));
            $nh = max(1, (int) round($h * $scale));
            $resized = imagecreatetruecolor($nw, $nh);
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            imagecopyresampled($resized, $image, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($image);
            $image = $resized;
        } elseif (! imageistruecolor($image)) {
            imagepalettetotruecolor($image); // WebP needs a true-colour image
        }

        ob_start();
        imagewebp($image, null, 82);
        imagedestroy($image);

        return (string) ob_get_clean();
    }
}
