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

namespace CORS\Bundle\WebCareBundle\Behat\Service;

use Pimcore\Model\DataObject;
use Pimcore\Model\Document;
use Pimcore\Model\Site;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\HttpKernel\TerminableInterface;

/**
 * A frontend page of the test app, requested through the kernel of the Behat process (no web server, no browser).
 *
 * The page renders the Twig template a scenario gives it ({@see \CORS\Bundle\WebCareBundle\Behat\Controller\FrontendPageController}).
 * The request runs through Pimcore's frontend listeners like every page of a website: Pimcore resolves the site from
 * the host of the request, which is what the Twig functions of the bundle read.
 */
final class FrontendPage
{
    public const string PATH = '/webcare-behat/page';

    private ?string $template = null;

    public function __construct(
        private readonly KernelInterface $kernel,
    ) {
    }

    public function getTemplate(): string
    {
        return $this->template ?? '';
    }

    public function render(string $host, string $template): Response
    {
        $this->template = $template;

        $request = Request::create(sprintf('http://%s%s', $host, self::PATH), server: ['REMOTE_ADDR' => '192.0.2.1']);

        // Pimcore's context listener switches global flags of the models for a frontend request; the following steps
        // need the old ones.
        $hideUnpublishedDocuments = Document::doHideUnpublished();
        $hideUnpublishedObjects = DataObject::getHideUnpublished();
        $inheritedValues = DataObject::getGetInheritedValues();
        $fallbackValues = DataObject\Localizedfield::getGetFallbackValues();

        try {
            $response = $this->kernel->handle($request, HttpKernelInterface::MAIN_REQUEST, false);

            if ($this->kernel instanceof TerminableInterface) {
                $this->kernel->terminate($request, $response);
            }

            return $response;
        } finally {
            $this->template = null;
            self::forgetCurrentSite();
            Document::setHideUnpublished($hideUnpublishedDocuments);
            DataObject::setHideUnpublished($hideUnpublishedObjects);
            DataObject::setGetInheritedValues($inheritedValues);
            DataObject\Localizedfield::setGetFallbackValues($fallbackValues);
        }
    }

    /**
     * Pimcore keeps the site of a request in a static property that nothing resets (a PHP-FPM process serves one
     * request); the Behat process serves many, and a request on a host without a site must not see the site of the
     * request before.
     */
    public static function forgetCurrentSite(): void
    {
        (static function (): void {
            /** @psalm-suppress InaccessibleProperty */
            Site::$currentSite = null;
        })->bindTo(null, Site::class)();
    }
}
