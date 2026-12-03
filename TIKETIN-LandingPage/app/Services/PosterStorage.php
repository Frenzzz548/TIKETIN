<?php

namespace App\Services;

final class PosterStorage
{
    public static function presentation(array $event, bool $thumbnail = false): array
    {
        $theme = $event['category_slug'] ?? '';
        $theme = in_array($theme, ['seminar-workshop', 'konser-pertunjukan', 'pendidikan', 'festival-pameran', 'komunitas'], true) ? $theme : 'all';
        $fallback = base_url('assets/images/placeholders/' . $theme . '.svg');
        $path = $event['poster'] ?? '';
        if (preg_match('~\Aassets/images/events/[a-z0-9_-]+\.(?:webp|png|jpe?g|avif)\z~iD', $path) === 1 && is_file(FCPATH . $path)) {
            $small = str_starts_with($path, 'assets/images/events/') && str_ends_with($path, '.webp')
                ? substr($path, 0, -5) . '-384.webp' : null;

            return [base_url($path), $small && is_file(FCPATH . $small) ? base_url($small) : null, $fallback, $event['poster_alt'] ?: 'Poster ' . $event['event_name']];
        }

        return [$fallback, null, $fallback, ''];
    }
}
