<?php

declare(strict_types=1);

namespace Cor\Mgmt\WordPress;

final class MediaPicker
{
    public static function field(string $name, string $value, bool $disabled = false): void
    {
        echo '<div data-cor-media><input class="regular-text" type="text" id="' . esc_attr(sanitize_key($name)) . '" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '" aria-label="' . esc_attr__('Image reference', 'h3-mgmt') . '"' . disabled($disabled, true, false) . '><img' . ($value === '' ? ' hidden' : ' src="' . esc_url(\Cor\Mgmt\Infrastructure\WordPress\ImageReference::url($value)) . '"') . ' alt="' . esc_attr__('Selected image', 'h3-mgmt') . '">';
        if (!$disabled) {
            echo '<button type="button" class="button" hidden data-cor-media-choose>' . esc_html__('Choose image from Media Library', 'h3-mgmt') . '</button><button type="button" class="button" data-cor-media-remove>' . esc_html__('Remove image', 'h3-mgmt') . '</button>';
        }
        echo '</div>';
    }
}
