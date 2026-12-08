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

namespace CORS\Bundle\WebCareBundle\Behat\Controller;

use CORS\Bundle\WebCareBundle\Behat\Service\FrontendPage;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;

/**
 * Test environment only (config/routes/test/webcare.yaml): the page of {@see FrontendPage}, rendering the template of
 * the scenario that requests it. A template of a website would call the bundle's Twig functions the same way.
 * Answered as plain text, so that no listener of Pimcore adds anything to the markup the scenarios compare.
 */
final class FrontendPageController
{
    public function __construct(
        private readonly Environment $twig,
        private readonly FrontendPage $page,
    ) {
    }

    #[Route(path: FrontendPage::PATH, name: 'cors_webcare_behat_page', methods: ['GET'])]
    public function __invoke(): Response
    {
        $content = $this->twig->createTemplate($this->page->getTemplate())->render();

        return new Response($content, Response::HTTP_OK, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
