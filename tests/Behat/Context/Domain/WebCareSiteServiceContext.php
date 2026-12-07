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
use Behat\Gherkin\Node\TableNode;
use Behat\Hook\AfterScenario;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use CORS\Bundle\WebCareBundle\Behat\Context\WebCareSiteTrait;
use CORS\Bundle\WebCareBundle\Entity\WebCareSite as WebCareSiteEntity;
use CORS\Bundle\WebCareBundle\Event\Studio\PreResponse\WebCareSiteEvent;
use CORS\Bundle\WebCareBundle\MappedParameter\CreateWebCareSiteParameters;
use CORS\Bundle\WebCareBundle\MappedParameter\UpdateWebCareSiteParameters;
use CORS\Bundle\WebCareBundle\Repository\WebCareSiteRepository;
use CORS\Bundle\WebCareBundle\Schema\WebCareSite;
use CORS\Bundle\WebCareBundle\Service\Studio\WebCareSiteServiceInterface;
use Doctrine\ORM\EntityManagerInterface;
use Pimcore\Bundle\StudioBackendBundle\Exception\Api\AbstractApiException;
use Pimcore\Model\Site;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Webmozart\Assert\Assert;

/**
 * The service behind the Studio API of the bundle: the listing of every site with its configuration, creating,
 * changing and deleting configurations. Vertical tables (`| field | value |`) name the fields as the listing does:
 * site, configured, active, client id, organization id, website id.
 */
final class WebCareSiteServiceContext implements Context
{
    use WebCareSiteTrait;

    /**
     * @var list<WebCareSite>
     */
    private array $listing = [];

    private ?WebCareSite $answer = null;

    private ?\Throwable $failure = null;

    /**
     * @var list<array{string, callable}>
     */
    private array $listeners = [];

    public function __construct(
        private WebCareSiteServiceInterface $service,
        private WebCareSiteRepository $repository,
        private EntityManagerInterface $entityManager,
        private EventDispatcherInterface $eventDispatcher,
    ) {
    }

    #[AfterScenario]
    public function removeTheListeners(): void
    {
        foreach ($this->listeners as [$eventName, $listener]) {
            $this->eventDispatcher->removeListener($eventName, $listener);
        }

        $this->listeners = [];
    }

    #[Given('/^a listener of the pre-response event adds the attribute "([^"]+)" with the value "([^"]*)" to every WebCare configuration$/')]
    public function aListenerAddsTheAttribute(string $key, string $value): void
    {
        $listener = static function (WebCareSiteEvent $event) use ($key, $value): void {
            $event->addAdditionalAttribute($key, $value);
        };

        $this->eventDispatcher->addListener(WebCareSiteEvent::EVENT_NAME, $listener);
        $this->listeners[] = [WebCareSiteEvent::EVENT_NAME, $listener];
    }

    #[When('/^I list the WebCare configurations$/')]
    public function iListTheConfigurations(): void
    {
        $this->listing = array_values($this->service->listWebCareSites());
    }

    /**
     * Rows in the order of the listing. Column `site` is the domain the listing shows ("Home" for the main site); the
     * site id of each row has to belong to that domain (0 for "Home").
     */
    #[Then('/^the WebCare configurations should be listed as:$/')]
    public function theConfigurationsShouldBeListedAs(TableNode $table): void
    {
        $columns = $table->getRow(0);
        $actual = [];

        foreach ($this->listing as $row) {
            $this->assertSiteIdMatchesDomain($row);
            $actual[] = array_map(fn (string $column): string => $this->field($row, $column), $columns);
        }

        $this->assertRows($table->getRows(), array_merge([$columns], $actual), 'listing');
    }

    #[Then('/^every listed WebCare configuration should carry the attribute "([^"]+)" with the value "([^"]*)"$/')]
    public function everyListedConfigurationShouldCarry(string $key, string $value): void
    {
        Assert::notEmpty($this->listing, 'Nothing has been listed.');

        foreach ($this->listing as $row) {
            Assert::same($row->getAdditionalAttribute($key), $value, sprintf('The row of "%s" carries %s.', $row->getSiteDomain(), json_encode($row->getAdditionalAttributes())));
        }
    }

    #[Then('/^the answer should carry the attribute "([^"]+)" with the value "([^"]*)"$/')]
    public function theAnswerShouldCarry(string $key, string $value): void
    {
        Assert::notNull($this->answer, 'There is no answer.');
        Assert::same($this->answer->getAdditionalAttribute($key), $value);
    }

    #[When('/^I (try to )?create a WebCare configuration for the (main site|site "[^"]+") with:$/')]
    public function iCreateAConfiguration(string $try, Site|string $site, TableNode $table): void
    {
        $fields = $table->getRowsHash();

        $this->attempt('' !== $try, fn (): WebCareSite => $this->service->createWebCareSite(new CreateWebCareSiteParameters(
            $this->siteId($site),
            $this->flag($fields['active'] ?? 'no'),
            $this->optional($fields['client id'] ?? null),
            $this->optional($fields['organization id'] ?? null),
            $this->optional($fields['website id'] ?? null),
        )));
    }

    #[When('/^I (try to )?create a WebCare configuration for the site id (-?\d+) with:$/')]
    public function iCreateAConfigurationForTheSiteId(string $try, int $siteId, TableNode $table): void
    {
        $fields = $table->getRowsHash();

        $this->attempt('' !== $try, fn (): WebCareSite => $this->service->createWebCareSite(new CreateWebCareSiteParameters(
            $siteId,
            $this->flag($fields['active'] ?? 'no'),
            $this->optional($fields['client id'] ?? null),
            $this->optional($fields['organization id'] ?? null),
            $this->optional($fields['website id'] ?? null),
        )));
    }

    #[When('/^I change the WebCare configuration of the (main site|site "[^"]+") to:$/')]
    public function iChangeTheConfiguration(Site|string $site, TableNode $table): void
    {
        $id = $this->storedConfiguration($site)->getId();

        $this->update(false, $id, $table);
    }

    #[When('/^I try to change the WebCare configuration with the id (\d+) to:$/')]
    public function iTryToChangeTheConfigurationWithTheId(int $id, TableNode $table): void
    {
        $this->update(true, $id, $table);
    }

    #[When('/^I delete the WebCare configuration of the (main site|site "[^"]+")$/')]
    public function iDeleteTheConfiguration(Site|string $site): void
    {
        $id = $this->storedConfiguration($site)->getId();
        $this->entityManager->clear();

        $this->attempt(false, function () use ($id): null {
            $this->service->deleteWebCareSite($id);

            return null;
        });
    }

    #[When('/^I try to delete the WebCare configuration with the id (\d+)$/')]
    public function iTryToDeleteTheConfigurationWithTheId(int $id): void
    {
        $this->attempt(true, function () use ($id): null {
            $this->service->deleteWebCareSite($id);

            return null;
        });
    }

    #[Then('/^it should have been refused with (\d{3}) and the message "([^"]+)"$/')]
    public function itShouldHaveBeenRefusedWith(int $status, string $message): void
    {
        Assert::isInstanceOf($this->failure, AbstractApiException::class, 'Nothing has been refused.');
        /** @var AbstractApiException $failure */
        $failure = $this->failure;
        Assert::same($failure->getStatusCode(), $status, sprintf('Refused with %d: %s', $failure->getStatusCode(), $failure->getMessage()));
        Assert::contains($failure->getMessage(), $message);
    }

    #[Then('/^it should have been (?:accepted|carried out)$/')]
    public function itShouldHaveBeenAccepted(): void
    {
        Assert::null($this->failure, sprintf('Refused: %s', $this->failure?->getMessage()));
    }

    /**
     * Vertical table of the configuration the service answered with (create, change).
     */
    #[Then('/^the answer should be the WebCare configuration:$/')]
    public function theAnswerShouldBe(TableNode $table): void
    {
        Assert::null($this->failure, sprintf('Refused: %s', $this->failure?->getMessage()));
        Assert::notNull($this->answer, 'There is no answer.');
        $this->assertSiteIdMatchesDomain($this->answer);

        $expected = $table->getRowsHash();
        $actual = [];

        foreach (array_keys($expected) as $field) {
            $actual[$field] = $this->field($this->answer, (string) $field);
        }

        Assert::same($actual, $expected);
    }

    /**
     * Vertical table of the configuration stored for the site (read from the database again).
     */
    #[Then('/^the (main site|site "[^"]+") should have the WebCare configuration:$/')]
    public function theSiteShouldHaveTheConfiguration(Site|string $site, TableNode $table): void
    {
        $configuration = $this->storedConfiguration($site);
        $expected = $table->getRowsHash();
        $all = [
            'active' => $this->show($configuration->isActive()),
            'client id' => (string) $configuration->getClientId(),
            'organization id' => (string) $configuration->getOrganizationId(),
            'website id' => (string) $configuration->getWebsiteId(),
        ];

        Assert::same(array_intersect_key($all, $expected), $expected);
    }

    #[Then('/^the (main site|site "[^"]+") should have no WebCare configuration$/')]
    public function theSiteShouldHaveNoConfiguration(Site|string $site): void
    {
        $this->entityManager->clear();

        Assert::count($this->repository->findBy(['siteId' => $this->siteId($site)]), 0);
    }

    #[Then('/^there should be (\d+) stored WebCare configurations?$/')]
    public function thereShouldBeStoredConfigurations(int $count): void
    {
        $this->entityManager->clear();

        Assert::count($this->repository->findAll(), $count);
    }

    private function update(bool $try, int $id, TableNode $table): void
    {
        $fields = $table->getRowsHash();
        $this->entityManager->clear();

        $this->attempt($try, fn (): WebCareSite => $this->service->updateWebCareSite($id, new UpdateWebCareSiteParameters(
            $this->flag($fields['active'] ?? 'no'),
            $this->optional($fields['client id'] ?? null),
            $this->optional($fields['organization id'] ?? null),
            $this->optional($fields['website id'] ?? null),
        )));
    }

    /**
     * @param callable(): ?WebCareSite $action
     */
    private function attempt(bool $mayFail, callable $action): void
    {
        $this->answer = null;
        $this->failure = null;

        try {
            $this->answer = $action();
        } catch (\Throwable $throwable) {
            if (!$mayFail) {
                throw $throwable;
            }

            $this->failure = $throwable;
        }
    }

    private function storedConfiguration(Site|string $site): WebCareSiteEntity
    {
        $this->entityManager->clear();
        $siteId = $this->siteId($site);
        $configurations = $this->repository->findBy(['siteId' => $siteId]);
        Assert::count($configurations, 1, sprintf('The site %d should have exactly one WebCare configuration, it has %d.', $siteId, count($configurations)));

        return $configurations[0];
    }

    private function field(WebCareSite $row, string $column): string
    {
        return match ($column) {
            'site' => $row->getSiteDomain(),
            'configured' => $this->show(null !== $row->getId()),
            'active' => $this->show($row->isActive()),
            'client id' => (string) $row->getClientId(),
            'organization id' => (string) $row->getOrganizationId(),
            'website id' => (string) $row->getWebsiteId(),
            default => throw new \InvalidArgumentException(sprintf('Unknown column "%s".', $column)),
        };
    }

    private function assertSiteIdMatchesDomain(WebCareSite $row): void
    {
        if ('Home' === $row->getSiteDomain()) {
            Assert::same($row->getSiteId(), 0, 'The row "Home" belongs to another site than the main site.');

            return;
        }

        $site = Site::getById($row->getSiteId());
        Assert::same($site?->getMainDomain(), $row->getSiteDomain(), sprintf('The row "%s" has the site id %d.', $row->getSiteDomain(), $row->getSiteId()));
    }

    /**
     * @param list<list<string>> $expected
     * @param list<list<string>> $actual
     */
    private function assertRows(array $expected, array $actual, string $what): void
    {
        if ($expected === $actual) {
            return;
        }

        $format = static fn (array $rows): string => implode("\n", array_map(static fn (array $row): string => '  | ' . implode(' | ', $row) . ' |', $rows));

        throw new \RuntimeException(sprintf("The %s differs.\nExpected:\n%s\nActual:\n%s", $what, $format($expected), $format($actual)));
    }
}
