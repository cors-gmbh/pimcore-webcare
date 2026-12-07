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

namespace CORS\Bundle\WebCareBundle\Behat\Context\Domain;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\PyStringNode;
use Behat\Step\Then;
use Behat\Step\When;
use CORS\Bundle\WebCareBundle\Behat\Service\FrontendPage;
use Webmozart\Assert\Assert;

/**
 * A page of a website that uses the Twig functions of the bundle, requested on a host ({@see FrontendPage}). Only the
 * markup is compared: no scenario loads the scripts of WebCare it points to.
 */
final class FrontendContext implements Context
{
    private ?string $page = null;

    public function __construct(
        private FrontendPage $frontendPage,
    ) {
    }

    #[When('/^a page on the host "([^"]+)" renders:$/')]
    public function aPageOnTheHostRenders(string $host, PyStringNode $template): void
    {
        $response = $this->frontendPage->render($host, $template->getRaw());

        Assert::same($response->getStatusCode(), 200, sprintf('The page answered %d: %s', $response->getStatusCode(), mb_substr((string) $response->getContent(), 0, 500)));
        $this->page = (string) $response->getContent();
    }

    /**
     * The page as it was rendered, compared without trailing spaces and without empty lines (the templates of the
     * bundle end with a line break, so where one template follows another depends on the page around it).
     */
    #[Then('/^the page should read:$/')]
    public function thePageShouldRead(PyStringNode $expected): void
    {
        Assert::same($this->normalize($this->rendered()), $this->normalize($expected->getRaw()));
    }

    #[Then('/^the page should be empty$/')]
    public function thePageShouldBeEmpty(): void
    {
        Assert::same($this->normalize($this->rendered()), '', 'The page should be empty, it reads: %s');
    }

    private function rendered(): string
    {
        Assert::notNull($this->page, 'No page has been rendered.');

        return $this->page;
    }

    private function normalize(string $text): string
    {
        $lines = array_map('rtrim', preg_split('/\R/', $text) ?: []);

        return implode("\n", array_filter($lines, static fn (string $line): bool => '' !== $line));
    }
}
