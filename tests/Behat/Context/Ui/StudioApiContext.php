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

namespace CORS\Bundle\WebCareBundle\Behat\Context\Ui;

use CoreShop\Bundle\TestBundle\Context\Ui\Studio\StudioApiContext as BaseStudioApiContext;
use CORS\Bundle\WebCareBundle\Behat\Context\WebCareSiteTrait;
use CORS\Bundle\WebCareBundle\Entity\WebCareSite;

/**
 * The kit's Studio API steps, with the ids this bundle's requests need: {id:site:shop.example.org} (a Pimcore site by
 * its main domain, 0 for "main site") and {id:webcare configuration:shop.example.org} (the WebCare configuration of
 * that site).
 */
final class StudioApiContext extends BaseStudioApiContext
{
    use WebCareSiteTrait;

    #[\Override]
    protected function findId(string $resource, string $name): int
    {
        if ('site' === $resource) {
            return $this->siteId($name);
        }

        if ('webcare configuration' === $resource) {
            $configuration = $this->repositories->get('webcare configuration')->findOneBy(['siteId' => $this->siteId($name)]);

            if (!$configuration instanceof WebCareSite) {
                throw new \RuntimeException(sprintf('There is no WebCare configuration of "%s".', $name));
            }

            return $configuration->getId();
        }

        return parent::findId($resource, $name);
    }
}
