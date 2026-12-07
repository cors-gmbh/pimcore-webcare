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

namespace CORS\Bundle\WebCareBundle\Behat\Context\Setup;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use CORS\Bundle\WebCareBundle\Behat\Context\WebCareSiteTrait;
use CORS\Bundle\WebCareBundle\Entity\WebCareSite;
use Doctrine\ORM\EntityManagerInterface;
use Pimcore\Model\Site;

/**
 * WebCare configurations stored as they are, without the Studio service (which refuses a second configuration of a
 * site): column `site` names the site ("main site", a main domain, or "(no site id)" for a row without one, as rows of
 * older versions may have), the other columns the fields.
 */
final class WebCareSiteContext implements Context
{
    use WebCareSiteTrait;

    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[Given('/^there (?:are|is) the WebCare configurations?:$/')]
    public function thereAreTheConfigurations(TableNode $table): void
    {
        foreach ($table->getColumnsHash() as $row) {
            $configuration = new WebCareSite();
            $configuration->setSiteId('(no site id)' === trim($row['site']) ? null : $this->siteId($row['site']));
            $configuration->setActive($this->flag($row['active']));
            $configuration->setClientId($this->optional($row['client id'] ?? null));
            $configuration->setOrganizationId($this->optional($row['organization id'] ?? null));
            $configuration->setWebsiteId($this->optional($row['website id'] ?? null));

            $this->entityManager->persist($configuration);
        }

        $this->entityManager->flush();
        $this->entityManager->clear();
    }

    /**
     * The site is deleted the way Studio deletes it; its WebCare configuration is left to the bundle.
     */
    #[Given('/^the site "([^"]+)" has been deleted$/')]
    public function theSiteHasBeenDeleted(string $domain): void
    {
        $site = Site::getByDomain($domain) ?? throw new \RuntimeException(sprintf('There is no site "%s".', $domain));
        $site->delete();
    }
}
