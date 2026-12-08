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

use Behat\Behat\Context\Context;
use Behat\Step\Then;
use CoreShop\Bundle\TestBundle\Element\Studio\MainNavigationElementInterface;
use CoreShop\Bundle\TestBundle\Element\Studio\PanelElementInterface;

/**
 * The navigation entry and the widget of the bundle. The widget carries no test ids, so the steps read its text.
 */
final class WebCareSettingsContext implements Context
{
    public function __construct(
        private PanelElementInterface $panel,
        private MainNavigationElementInterface $mainNavigation,
    ) {
    }

    /**
     * The kit only asserts the entries a navigation entry has; this asserts one it must not have, whatever else Pimcore
     * shows there for the user.
     */
    #[Then('/^the "([^"]+)" navigation entry should not contain "([^"]+)"$/')]
    public function theEntryShouldNotContain(string $path, string $label): void
    {
        $labels = $this->mainNavigation->getChildLabels(array_map('trim', explode('>', $path)));

        if (in_array($label, $labels, true)) {
            throw new \RuntimeException(sprintf('"%s" has the entries: %s.', $path, implode(', ', $labels)));
        }
    }

    /**
     * The text of the widget with its whitespace collapsed (the grid loads its data after it opened).
     */
    #[Then('/^the CoreShop ([a-z ]+) panel should show "(.+)"$/')]
    public function thePanelShouldShow(string $panel, string $text): void
    {
        $widget = $this->panel->getWidget($panel);
        $deadline = microtime(true) + 10;

        while (!str_contains($this->normalize($widget->getText()), $text)) {
            if (microtime(true) > $deadline) {
                throw new \RuntimeException(sprintf("The %s panel does not show \"%s\":\n%s", $panel, $text, $widget->getText()));
            }

            usleep(200_000);
        }
    }

    private function normalize(string $text): string
    {
        return (string) preg_replace('/\s+/', ' ', $text);
    }
}
