<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TransactionProof
{
    private const MAX_BYTES = 200 * 1024;

    public function store(UploadedFile $file): string
    {
        $path = 'transaction-proofs/'.Str::uuid();
        if ($file->getSize() <= self::MAX_BYTES) {
            $path .= '.'.$file->guessExtension();
            $saved = Storage::disk('local')->putFileAs(dirname($path), $file, basename($path));
        } else {
            $path .= '.jpg';
            $saved = Storage::disk('local')->put($path, $this->compress($file));
        }

        if (! $saved) {
            throw ValidationException::withMessages(['proof' => 'Bukti gagal disimpan. Silakan pilih kembali gambarnya.']);
        }

        return $path;
    }

    private function compress(UploadedFile $file): string
    {
        $source = function_exists('imagecreatefromstring') ? @imagecreatefromstring($file->get()) : false;
        if ($source === false) {
            throw ValidationException::withMessages(['proof' => 'Gambar tidak bisa dikompres. Coba unggah gambar lain.']);
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, 1800 / max($width, $height));

        while (max($width, $height) * $scale >= min(240, max($width, $height))) {
            $image = imagecreatetruecolor(max(1, (int) ($width * $scale)), max(1, (int) ($height * $scale)));
            imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
            imagecopyresampled($image, $source, 0, 0, 0, 0, imagesx($image), imagesy($image), $width, $height);

            foreach ([86, 72, 58, 44] as $quality) {
                $jpeg = $this->encode($image, $quality);
                if ($jpeg !== '' && strlen($jpeg) <= self::MAX_BYTES) {
                    return $jpeg;
                }
            }

            $scale *= .75;
        }

        throw ValidationException::withMessages(['proof' => 'Gambar tidak bisa diperkecil menjadi 200 KB. Coba unggah gambar lain.']);
    }

    private function encode(GdImage $image, int $quality): string
    {
        ob_start();
        try {
            imagejpeg($image, null, $quality);

            return (string) ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }
}
