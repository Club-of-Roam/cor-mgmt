<?php

declare(strict_types=1);

namespace Cor\Mgmt\WordPress;

use Cor\Mgmt\Application\Events\EventException;
use Cor\Mgmt\Domain\BetterplaceEvent;

/** Local prerequisites only; this does not assert provider availability or payment. */
final class DonationSetup
{
    /** @param array<string,string|null> $settings */
    public static function validate(int $race, array $settings): void
    {
        try {
            new BetterplaceEvent($settings['betterplace_redirect_link'] ?? '');
        } catch (\InvalidArgumentException) {
            throw new EventException('donation_provider_required');
        }
        $url = SitePages::url($race, 'donations');
        $id = $url !== '' ? url_to_postid($url) : 0;
        $page = $id ? get_post($id) : null;
        if (!$page instanceof \WP_Post || $page->post_type !== 'page' || $page->post_status !== 'publish' || $page->post_password !== '' || !str_contains($page->post_content, SitePages::content($race, 'donations'))) {
            throw new EventException('donation_page_required');
        }
    }
}
