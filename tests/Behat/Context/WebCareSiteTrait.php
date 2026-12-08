<?php

declare(strict_types=1);

/*
 * CORS GmbH
 *
 * This source file is available under the MIT license
 *
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 * @copyright  Copyright (c) CORS GmbH (https://www.cors.gmbh)
 * @license    https://opensource.org/license/mit MIT
 */

namespace CORS\Bundle\WebCareBundle\Behat\Context;

use Pimcore\Model\Site;

/**
 * How the features name a site: "main site" (the WebCare configuration with the site id 0, shown as "Home" in Studio)
 * or the main domain of a Pimcore site. Field values: "yes"/"no" for flags, an empty cell for null.
 */
trait WebCareSiteTrait
{
    public const string MAIN_SITE = 'main site';

    /**
     * The kit transforms `site "<domain>"` into the site.
     */
    private function siteId(Site|string $site): int
    {
        if ($site instanceof Site) {
            return (int) $site->getId();
        }

        $site = trim($site, ' "');

        if (in_array($site, [self::MAIN_SITE, 'the main site'], true)) {
            return 0;
        }

        $domain = (string) preg_replace('/^(?:the )?site /', '', $site);
        $domain = trim($domain, '"');

        $pimcoreSite = Site::getByDomain($domain) ?? throw new \RuntimeException(sprintf('There is no site "%s".', $domain));

        return (int) $pimcoreSite->getId();
    }

    private function flag(string $value): bool
    {
        return match (trim($value)) {
            'yes' => true,
            'no' => false,
            default => throw new \InvalidArgumentException(sprintf('"%s" is neither "yes" nor "no".', $value)),
        };
    }

    private function optional(?string $value): ?string
    {
        $value = trim((string) $value);

        return '' === $value ? null : $value;
    }

    private function show(bool|string|int|null $value): string
    {
        return match (true) {
            true === $value => 'yes',
            false === $value => 'no',
            default => (string) $value,
        };
    }
}
