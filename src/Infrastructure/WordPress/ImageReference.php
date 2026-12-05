<?php

declare(strict_types=1);

namespace Cor\Mgmt\Infrastructure\WordPress;

/** Preserve historical references; new selections must resolve to a registered local image. */
final class ImageReference
{
    public static function url(string $reference): string
    {
        if ($reference === '' || preg_match('~^(?:https?:)?//~i', $reference)) {
            return $reference;
        }
        $base = untrailingslashit(site_url());
        $path = (string) wp_parse_url($base, PHP_URL_PATH);
        $relative = '/' . ltrim($reference, '/');
        if ($path !== '' && str_starts_with($relative, $path . '/')) {
            return substr($base, 0, -strlen($path)) . $relative;
        }
        return $base . $relative;
    }

    public static function selection(string $reference, string $existing = ''): string
    {
        if ($reference === '' || $reference === $existing) {
            return $reference;
        }
        $id = attachment_url_to_postid($reference);
        if (!current_user_can('upload_files') || $id < 1 || !wp_attachment_is_image($id) || \H3_MGMT_Media::safe_image_path((string) get_attached_file($id)) === '') {
            throw new \RuntimeException('invalid_image_reference');
        }
        $canonical = wp_get_attachment_url($id);
        if (!is_string($canonical) || $canonical !== $reference) {
            throw new \RuntimeException('invalid_image_reference');
        }
        return $canonical;
    }
}
