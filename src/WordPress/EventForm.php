<?php

declare(strict_types=1);

namespace Cor\Mgmt\WordPress;

/** Accessible native form controls; legacy field metadata remains a compatibility input. */
final class EventForm
{
    private static function text(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }
    /** @param array<array<string,mixed>> $sections */
    public static function render(string $type, int $id, array $sections, string $title, string $revision, bool $confirm): void
    {
        $base = add_query_arg('page', 'h3-mgmt-' . $type . 's', admin_url('admin.php'));
        $editable = \H3_MGMT_Security::can_object($type . 's', 'edit', $id) && (!$id || !\H3_MGMT_Security::archived(\H3_MGMT_Security::object_race($type . 's', $id)));
        echo '<div class="wrap"><h1>' . esc_html(html_entity_decode(wp_strip_all_tags($title), ENT_QUOTES, 'UTF-8')) . '</h1><p><a href="' . esc_url($base) . '">' . esc_html__('Back to overview', 'h3-mgmt') . '</a></p>';
        echo '<p>' . esc_html__('Disabled fields are locked by the race phase or your permissions. Save a phase change separately before editing newly available settings.', 'h3-mgmt') . '</p>';
        echo '<form method="post" enctype="multipart/form-data" action="' . esc_url(add_query_arg(['todo' => 'save', 'id' => $id ?: ''], $base)) . '">';
        wp_nonce_field(\H3_MGMT_Security::admin_nonce($type . 's'), 'cor_mgmt_nonce', false);
        foreach (['submitted' => 'y', 'cor_event_revision' => $revision, 'cor_event_confirm' => $confirm ? '1' : '0'] as $key => $value) {
            echo '<input type="hidden" name="' . esc_attr($key) . '" value="' . esc_attr($value) . '">';
        }
        foreach ($sections as $section) {
            if (!is_array($section['fields'] ?? null)) {
                continue;
            }
            echo '<details' . ($type === 'race' && $id > 0 ? '' : ' open') . '><summary><strong>' . esc_html(self::text($section['title'] ?? '')) . '</strong></summary><table class="form-table"><tbody>';
            foreach ($section['fields'] as $field) {
                if (is_array($field)) {
                    self::field($type, $field, $editable, $id === 0);
                }
            }
            echo '</tbody></table></details>';
        }
        if ($editable) {
            echo '<p><button type="submit" class="button button-primary">' . esc_html($confirm ? __('Confirm and save despite warning', 'h3-mgmt') : __('Save changes', 'h3-mgmt')) . '</button></p>';
        }
        echo '</form>';
        if ($type === 'race') {
            if (current_user_can('manage_options')) {
                SitePages::render($id);
            }
            ResultBoundary::enableForm($id);
            EventArchive::render($id);
        }
        echo '</div>';
    }
    /** @param array<string|int,mixed> $field */
    private static function field(string $resource, array $field, bool $editable, bool $new): void
    {
        $key = self::text($field['id'] ?? '');
        if ($resource === 'race' && in_array($key, ['team_overview_link', 'donation_link_link'], true)) {
            return;
        }
        $label = self::text($field['label'] ?? '') ?: $key;
        $value = self::text($field['value'] ?? '');
        $type = self::text($field['type'] ?? 'text');
        $disabled = !empty($field['disabled']) || !$editable;
        if ($type === 'hidden') {
            echo '<input type="hidden" name="' . esc_attr($key) . '" value="' . esc_attr($value) . '">';
            return;
        }
        $description = html_entity_decode(wp_strip_all_tags(self::text($field['desc'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $control = 'cor-event-' . $key;
        echo '<tr><th scope="row"><label for="' . esc_attr($control) . '">' . esc_html(wp_strip_all_tags($label)) . '</label></th><td>';
        if (in_array($key, ['logo_url', 'team_picture_url'], true)) {
            echo '<div data-cor-media><input class="regular-text" type="text"';
            self::attributes($control, $key, $disabled);
            echo ' value="' . esc_attr($value) . '"><img' . ($value === '' ? ' hidden' : ' src="' . esc_url(\Cor\Mgmt\Infrastructure\WordPress\ImageReference::url($value)) . '"') . ' alt="' . esc_attr__('Selected image', 'h3-mgmt') . '">';
            if (!$disabled) {
                echo '<button type="button" class="button" hidden data-cor-media-choose>' . esc_html__('Choose image from Media Library', 'h3-mgmt') . '</button><button type="button" class="button" data-cor-media-remove>' . esc_html__('Remove image', 'h3-mgmt') . '</button>';
            }
            echo '</div>';
        } elseif ($key === 'color_code') {
            echo '<input class="regular-text" type="text" maxlength="6" pattern="[0-9a-fA-F]{6}" data-cor-color="' . esc_attr__('Choose route color', 'h3-mgmt') . '"';
            self::attributes($control, $key, $disabled);
            echo ' value="' . esc_attr($value) . '">';
        } elseif ($key === 'country_3166_alpha_2') {
            $codes = explode(' ', 'AD AE AF AG AI AL AM AO AQ AR AS AT AU AW AX AZ BA BB BD BE BF BG BH BI BJ BL BM BN BO BQ BR BS BT BV BW BY BZ CA CC CD CF CG CH CI CK CL CM CN CO CR CU CV CW CX CY CZ DE DJ DK DM DO DZ EC EE EG EH ER ES ET FI FJ FK FM FO FR GA GB GD GE GF GG GH GI GL GM GN GP GQ GR GS GT GU GW GY HK HM HN HR HT HU ID IE IL IM IN IO IQ IR IS IT JE JM JO JP KE KG KH KI KM KN KP KR KW KY KZ LA LB LC LI LK LR LS LT LU LV LY MA MC MD ME MF MG MH MK ML MM MN MO MP MQ MR MS MT MU MV MW MX MY MZ NA NC NE NF NG NI NL NO NP NR NU NZ OM PA PE PF PG PH PK PL PM PN PR PS PT PW PY QA RE RO RS RU RW SA SB SC SD SE SG SH SI SJ SK SL SM SN SO SR SS ST SV SX SY SZ TC TD TF TG TH TJ TK TL TM TN TO TR TT TV TW TZ UA UG UM US UY UZ VA VC VE VG VI VN VU WF WS YE YT ZA ZM ZW');
            if ($value !== '' && !in_array($value, $codes, true)) {
                $codes[] = $value;
            }
            $value = $value !== '' ? $value : ($new ? 'DE' : '');
            echo '<select data-cor-countries data-cor-search="' . esc_attr__('Search country or code', 'h3-mgmt') . '"';
            self::attributes($control, $key, $disabled);
            echo '>';
            if ($value === '') {
                echo '<option value="" selected>—</option>';
            }
            foreach ($codes as $code) {
                echo '<option value="' . esc_attr($code) . '"' . selected($value, $code, false) . '>' . esc_html($code === 'DE' ? __('Germany (DE)', 'h3-mgmt') : $code) . '</option>';
            }
            echo '</select>';
        } elseif ($resource === 'race' && $key === 'status') {
            echo '<select';
            self::attributes($control, $key, $disabled);
            echo '>';
            foreach (range(0, 4) as $phase) {
                echo '<option value="' . esc_attr((string) $phase) . '"' . selected($value, (string) $phase, false) . ($phase === 4 && $value !== '4' ? ' disabled' : '') . '>' . esc_html(EventList::phaseLabel($phase)) . '</option>';
            }
            echo '</select>';
        } elseif (in_array($type, ['select', 'radio'], true)) {
            echo '<select';
            self::attributes($control, $key, $disabled);
            echo '>';
            foreach (is_array($field['options'] ?? null) ? $field['options'] : [] as $option) {
                if (is_array($option)) {
                    $choice = self::text($option['value'] ?? '');
                    echo '<option value="' . esc_attr($choice) . '"' . selected($value, $choice, false) . '>' . esc_html(wp_strip_all_tags(self::text($option['label'] ?? ''))) . '</option>';
                }
            }
            echo '</select>';
        } elseif (str_starts_with($type, 'textarea')) {
            echo '<textarea class="large-text" rows="5"';
            self::attributes($control, $key, $disabled);
            echo '>' . esc_textarea($value) . '</textarea>';
        } else {
            $inputType = match ($type) {
                'date' => 'date', 'password' => 'password', 'file' => 'file', default => 'text'
            };
            if (in_array($inputType, ['password', 'file'], true)) {
                $value = '';
            }
            echo '<input class="regular-text" type="' . esc_attr($inputType) . '"';
            self::attributes($control, $key, $disabled);
            echo ' value="' . esc_attr($value) . '"' . ($inputType === 'password' ? ' autocomplete="new-password"' : '') . '>';
        }
        echo '<p class="description" id="' . esc_attr($control . '-help') . '">' . esc_html($description) . '</p></td></tr>';
    }
    private static function attributes(string $control, string $key, bool $disabled): void
    {
        echo ' id="' . esc_attr($control) . '" name="' . esc_attr($key) . '" aria-describedby="' . esc_attr($control . '-help') . '"' . ($disabled ? ' disabled' : '');
    }
}
