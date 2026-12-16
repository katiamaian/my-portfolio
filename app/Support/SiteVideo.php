<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class SiteVideo
{
    /**
     * Resolve the active landing promo video configuration, if any.
     *
     * @return object{title: string, kind: 'file'|'embed', src: string, raw_url: string|null, video_path: string|null}|null
     */
    public static function current(): ?object
    {
        if (! Schema::hasTable('site_videos')) {
            return null;
        }

        $record = DB::table('site_videos')->orderByDesc('id')->first();
        if ($record === null) {
            return null;
        }

        $title = \is_string($record->title) && trim($record->title) !== ''
            ? trim($record->title)
            : "Mitchell's Park Video";

        if (\is_string($record->video_path) && $record->video_path !== '' && is_file(public_path($record->video_path))) {
            return (object) [
                'title' => $title,
                'kind' => 'file',
                'src' => asset($record->video_path),
                'raw_url' => $record->video_url,
                'video_path' => $record->video_path,
            ];
        }

        if (\is_string($record->video_url) && trim($record->video_url) !== '') {
            $url = trim($record->video_url);
            $embed = self::toEmbedUrl($url);

            return (object) [
                'title' => $title,
                'kind' => $embed !== null ? 'embed' : 'file',
                'src' => $embed ?? $url,
                'raw_url' => $url,
                'video_path' => null,
            ];
        }

        return null;
    }

    /**
     * Convert a standard YouTube or Vimeo watch URL to an embeddable player URL.
     */
    public static function toEmbedUrl(string $url): ?string
    {
        $parts = parse_url(trim($url));
        if (! \is_array($parts) || ! isset($parts['host'])) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (! \in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        $host = strtolower($parts['host']);
        $path = trim((string) ($parts['path'] ?? ''), '/');

        if ($host === 'youtu.be' && $path !== '') {
            $id = explode('/', $path)[0];
            return preg_match('/^[A-Za-z0-9_-]{6,20}$/', $id)
                ? 'https://www.youtube.com/embed/'.$id.'?autoplay=1&rel=0&playsinline=1'
                : null;
        }

        if ($host === 'youtube.com' || str_ends_with($host, '.youtube.com')) {
            if (str_starts_with($path, 'embed/')) {
                $id = explode('/', substr($path, 6))[0];
                return preg_match('/^[A-Za-z0-9_-]{6,20}$/', $id)
                    ? 'https://www.youtube.com/embed/'.$id.'?autoplay=1&rel=0&playsinline=1'
                    : null;
            }
            if (str_starts_with($path, 'shorts/')) {
                $id = explode('/', substr($path, 7))[0];
                return preg_match('/^[A-Za-z0-9_-]{6,20}$/', $id)
                    ? 'https://www.youtube.com/embed/'.$id.'?autoplay=1&rel=0&playsinline=1'
                    : null;
            }
            parse_str((string) ($parts['query'] ?? ''), $query);
            $id = $query['v'] ?? '';
            if (\is_string($id) && preg_match('/^[A-Za-z0-9_-]{6,20}$/', $id)) {
                return 'https://www.youtube.com/embed/'.$id.'?autoplay=1&rel=0&playsinline=1';
            }
        }

        if (($host === 'vimeo.com' || str_ends_with($host, '.vimeo.com')) && preg_match('/^(?:video\/)?(\d+)$/', $path, $matches)) {
            return 'https://player.vimeo.com/video/'.$matches[1].'?autoplay=1';
        }

        if (
            $host === 'fb.watch'
            || $host === 'facebook.com'
            || str_ends_with($host, '.facebook.com')
        ) {
            if (str_starts_with($path, 'plugins/video.php')) {
                return trim($url);
            }

            if (
                $host === 'fb.watch'
                || str_contains($path, 'videos/')
                || str_starts_with($path, 'watch')
                || str_starts_with($path, 'reel/')
                || str_starts_with($path, 'share/v/')
                || str_starts_with($path, 'share/r/')
            ) {
                return 'https://www.facebook.com/plugins/video.php?href='.rawurlencode(trim($url)).'&show_text=false&autoplay=true';
            }
        }

        return null;
    }
}
