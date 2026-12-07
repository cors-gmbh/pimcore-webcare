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

namespace CORS\Bundle\WebCareBundle\Behat\Context\Hook;

use Behat\Behat\Context\Context;
use Behat\Hook\AfterScenario;
use Behat\Hook\BeforeScenario;
use CORS\Bundle\WebCareBundle\Behat\Service\FrontendPage;
use CORS\Bundle\WebCareBundle\CORSWebCareBundle;
use Pimcore\Cache;
use Pimcore\Extension\Bundle\PimcoreBundleManager;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * Every scenario starts with the bundle installed (the installer scenarios uninstall it), without a current site and
 * without cached sites of earlier scenarios. The configurations themselves are purged by the kit's DoctrineORMContext,
 * which has to come after this context in a suite (it needs the table), the sites by its PimcoreDaoContext.
 */
final class WebCareContext implements Context
{
    public function __construct(
        private KernelInterface $kernel,
        private PimcoreBundleManager $bundleManager,
    ) {
    }

    #[BeforeScenario]
    public function installTheBundle(): void
    {
        $bundle = $this->kernel->getBundle('CORSWebCareBundle');

        if ($bundle instanceof CORSWebCareBundle && !$this->bundleManager->isInstalled($bundle)) {
            $this->bundleManager->install($bundle);
        }
    }

    #[BeforeScenario]
    public function forgetTheSites(): void
    {
        FrontendPage::forgetCurrentSite();

        // Pimcore caches the site of a domain (also "no site"); the sites of earlier scenarios are gone, their domains
        // come back with other ids. The web server of the Studio suites shares the cache.
        Cache::clearTag('site');
        Cache\RuntimeCache::clear();
    }

    #[AfterScenario]
    public function reinstallTheBundle(): void
    {
        $this->installTheBundle();
    }
}
