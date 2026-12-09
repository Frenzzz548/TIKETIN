<?php

namespace App\Services;

use CodeIgniter\HTTP\Files\UploadedFile;
use DomainException;

final class PosterStorage
{
    private const DIRECTORY = WRITEPATH . 'uploads/posters/';
    private const PREFIX = 'uploads/posters/';

    public static function filename(?string $path): ?string
    {
        return preg_match('~\Auploads/posters/([a-f0-9]{32}\.webp)\z~D', $path ?? '', $matches) === 1 ? $matches[1] : null;
    }

    public static function disk(string $filename): string
    {
        return self::DIRECTORY . $filename;
    }

    public static function thumbnail(string $filename): string
    {
        return self::disk(substr($filename, 0, -5) . '-384.webp');
    }

    public function save(UploadedFile $file): string
    {
        $extensions = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        $expected = $extensions[strtolower($file->getClientExtension())] ?? null;
        if (! $file->isValid() || $expected === null || $file->getSize() > config('Tiketin')->posterMaxBytes
            || $file->getMimeType() !== $expected) {
            throw new DomainException('Unggah gambar JPEG, PNG, atau WebP sesuai batas ukuran.');
        }
        $temp = $file->getTempName();
        $info = @getimagesize($temp);
        if (! $info || $info['mime'] !== $expected || min($info[0], $info[1]) < 64
            || max($info[0], $info[1]) > 4096 || $info[0] * $info[1] > 12000000) {
            throw new DomainException('Dimensi poster harus 64–4096 piksel, dengan maksimum 12 megapiksel.');
        }
        $source = @imagecreatefromstring((string) file_get_contents($temp));
        if (! $source) {
            throw new DomainException('Isi gambar tidak dapat dibaca.');
        }
        if ($expected === 'image/jpeg' && function_exists('exif_read_data')) {
            $orientation = @exif_read_data($temp)['Orientation'] ?? 1;
            if (in_array($orientation, [2, 4, 5, 7], true)) {
                imageflip($source, in_array($orientation, [2, 5, 7], true) ? IMG_FLIP_HORIZONTAL : IMG_FLIP_VERTICAL);
            }
            $angle = match ($orientation) { 3 => 180, 5, 8 => 90, 6, 7 => -90, default => 0 };
            if ($angle !== 0) {
                $source = imagerotate($source, $angle, 0) ?: $source;
            }
        }
        $factor = min(1, 1440 / max(imagesx($source), imagesy($source)));
        $width = max(1, (int) round(imagesx($source) * $factor));
        $height = max(1, (int) round(imagesy($source) * $factor));
        $image = imagecreatetruecolor($width, $height);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagecopyresampled($image, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));
        if (! is_dir(self::DIRECTORY) && ! @mkdir(self::DIRECTORY, 0750, true) && ! is_dir(self::DIRECTORY)) {
            throw new DomainException('Penyimpanan poster tidak tersedia.');
        }
        $name = bin2hex(random_bytes(16)) . '.webp';
        $disk = self::disk($name);
        if (! @imagewebp($image, $disk, 84) || ! is_file($disk) || filesize($disk) === 0) {
            $this->remove(self::PREFIX . $name);
            throw new DomainException('Poster tidak dapat disimpan.');
        }
        if ($width > 384) {
            $smallHeight = max(1, (int) round($height * 384 / $width));
            $small = imagescale($image, 384, $smallHeight, IMG_BICUBIC_FIXED);
            $thumbnail = self::thumbnail($name);
            if (! $small || ! @imagewebp($small, $thumbnail, 81) || ! is_file($thumbnail) || filesize($thumbnail) === 0) {
                $this->remove(self::PREFIX . $name);
                throw new DomainException('Thumbnail poster tidak dapat disimpan.');
            }
        }

        return self::PREFIX . $name;
    }

    public function remove(?string $path): void
    {
        $name = self::filename($path);
        if ($name) {
            foreach ([self::disk($name), self::thumbnail($name)] as $file) {
                if (is_file($file) && ! @unlink($file)) {
                    log_message('warning', 'File poster TIKETIN tidak dapat dibersihkan.');
                }
            }
        }
    }

    public static function presentation(array $event, bool $thumbnail = false): array
    {
        $theme = $event['category_slug'] ?? '';
        $theme = in_array($theme, ['seminar-workshop', 'konser-pertunjukan', 'pendidikan', 'festival-pameran', 'komunitas'], true) ? $theme : 'all';
        $fallback = base_url('assets/images/placeholders/' . $theme . '.svg');
        $path = $event['poster'] ?? '';
        $filename = self::filename($path);
        if ($filename && is_file(self::disk($filename))) {
            $variant = $thumbnail && is_file(self::thumbnail($filename)) ? '/thumbnail' : '';

            return [site_url('event-posters/' . $filename . $variant), null, $fallback, $event['poster_alt'] ?: 'Poster ' . $event['event_name']];
        }
        if (preg_match('~\A(?:assets/images/events|uploads/posters)/[a-z0-9_-]+\.(?:webp|png|jpe?g|avif)\z~iD', $path) === 1 && is_file(FCPATH . $path)) {
            $small = str_starts_with($path, 'assets/images/events/') && str_ends_with($path, '.webp')
                ? substr($path, 0, -5) . '-384.webp' : null;

            return [base_url($path), $small && is_file(FCPATH . $small) ? base_url($small) : null, $fallback, $event['poster_alt'] ?: 'Poster ' . $event['event_name']];
        }

        return [$fallback, null, $fallback, ''];
    }
}
