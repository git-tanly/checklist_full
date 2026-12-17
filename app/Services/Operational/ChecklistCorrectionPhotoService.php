<?php

namespace App\Services\Operational;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ChecklistCorrectionPhotoService
{
    private const MAX_DIMENSION = 800;

    private const JPEG_QUALITY = 72;

    /**
     * Perkecil foto bukti lalu simpan ke disk local (private) pada folder
     * yang diberikan (default folder koreksi manager).
     * Hasil umumnya 60-150 KB; bila pemrosesan gambar gagal, file asli tetap disimpan.
     *
     * @return string path relatif terhadap disk local
     */
    public function store(UploadedFile $photo, int|string $submissionId, ?string $directory = null): string
    {
        $directory ??= 'checklist-corrections/'.$submissionId;
        $filename = Str::random(40).'.jpg';
        $path = $directory.'/'.$filename;

        $compressed = $this->compress($photo);

        if ($compressed !== null) {
            Storage::disk('local')->put($path, $compressed);
        } else {
            $photo->storeAs($directory, $filename, 'local');
        }

        return $path;
    }

    private function compress(UploadedFile $photo): ?string
    {
        if (extension_loaded('imagick')) {
            try {
                $imagick = new \Imagick($photo->getRealPath());
                $imagick->setImageFormat('jpeg');
                $imagick->setImageCompressionQuality(self::JPEG_QUALITY);
                $imagick->thumbnailImage(self::MAX_DIMENSION, self::MAX_DIMENSION, true);

                return $imagick->getImageBlob();
            } catch (\Throwable) {
                // Jatuh ke GD di bawah.
            }
        }

        if (extension_loaded('gd')) {
            try {
                $path = $photo->getRealPath();
                $info = @getimagesize($path);

                if ($info === false) {
                    return null;
                }

                $source = imagecreatefromstring((string) file_get_contents($path));

                if ($source === false) {
                    return null;
                }

                $width = imagesx($source);
                $height = imagesy($source);
                $scale = min(1, self::MAX_DIMENSION / max($width, $height));
                $newWidth = max(1, (int) round($width * $scale));
                $newHeight = max(1, (int) round($height * $scale));

                $resized = imagecreatetruecolor($newWidth, $newHeight);
                $white = imagecolorallocate($resized, 255, 255, 255);
                imagefill($resized, 0, 0, $white);
                imagecopyresampled($resized, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

                ob_start();
                imagejpeg($resized, null, self::JPEG_QUALITY);
                $blob = ob_get_clean();

                imagedestroy($source);
                imagedestroy($resized);

                return $blob === false ? null : $blob;
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }
}
