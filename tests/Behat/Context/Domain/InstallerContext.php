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
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use CORS\Bundle\WebCareBundle\CORSWebCareBundle;
use CORS\Bundle\WebCareBundle\Entity\WebCareSite;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Types\Type;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Pimcore\Extension\Bundle\PimcoreBundleManager;
use Symfony\Component\HttpKernel\KernelInterface;
use Webmozart\Assert\Assert;

/**
 * The bundle's installer, run the way Pimcore runs it (its bundle manager, as `pimcore:bundle:install` and Studio do).
 * The suite's hook reinstalls the bundle after every scenario.
 */
final class InstallerContext implements Context
{
    private const string TABLE = 'cors_webcare_site';

    private ?\Throwable $failure = null;

    public function __construct(
        private KernelInterface $kernel,
        private PimcoreBundleManager $bundleManager,
        private Connection $connection,
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[When('/^I (try to )?(install|uninstall) the WebCare bundle$/')]
    public function iInstallTheBundle(string $try, string $action): void
    {
        $this->failure = null;
        $this->entityManager->clear();

        try {
            'install' === $action ? $this->bundleManager->install($this->bundle()) : $this->bundleManager->uninstall($this->bundle());
        } catch (\Throwable $throwable) {
            if ('' === $try) {
                throw $throwable;
            }

            $this->failure = $throwable;
        }
    }

    #[Given('/^the table of the WebCare configurations has been dropped by hand$/')]
    public function theTableHasBeenDroppedByHand(): void
    {
        $this->connection->createSchemaManager()->dropTable(self::TABLE);
    }

    #[Then('/^Pimcore should have refused it with the message "([^"]+)"$/')]
    public function pimcoreShouldHaveRefusedIt(string $message): void
    {
        Assert::notNull($this->failure, 'Pimcore did not refuse it.');
        Assert::same($this->failure->getMessage(), $message);
    }

    /**
     * What Pimcore's bundle manager (and with it Studio's list of bundles) reports about the bundle.
     */
    #[Then('/^the WebCare bundle should be (installed|uninstalled)$/')]
    public function theBundleShouldBe(string $state): void
    {
        $bundle = $this->bundle();
        $installed = 'installed' === $state;

        Assert::same($this->bundleManager->isInstalled($bundle), $installed, 'isInstalled');
        Assert::same($this->bundleManager->canBeInstalled($bundle), !$installed, 'canBeInstalled');
        Assert::same($this->bundleManager->canBeUninstalled($bundle), $installed, 'canBeUninstalled');
        Assert::false($bundle->getInstaller()?->canBeUpdated(), 'canBeUpdated');
    }

    /**
     * Columns `column`, `type` (Doctrine DBAL type) and `nullable`, in the order of the table.
     */
    #[Then('/^the table of the WebCare configurations should have the columns:$/')]
    public function theTableShouldHaveTheColumns(TableNode $table): void
    {
        $actual = [['column', 'type', 'nullable']];

        foreach ($this->connection->createSchemaManager()->introspectTableColumnsByUnquotedName(self::TABLE) as $column) {
            $actual[] = [$column->getName(), Type::lookupName($column->getType()), $column->getNotnull() ? 'no' : 'yes'];
        }

        Assert::same($actual, $table->getRows());
    }

    #[Then('/^the table of the WebCare configurations should match the Doctrine mapping of the bundle$/')]
    public function theTableShouldMatchTheMapping(): void
    {
        $schemaManager = $this->connection->createSchemaManager();
        $metadata = $this->entityManager->getClassMetadata(WebCareSite::class);
        $expected = (new SchemaTool($this->entityManager))->getSchemaFromMetadata([$metadata])->getTable(self::TABLE);
        $actual = $schemaManager->introspectTableByUnquotedName(self::TABLE);

        $diff = $schemaManager->createComparator()->compareTables($actual, $expected);

        if (!$diff->isEmpty()) {
            throw new \RuntimeException(sprintf(
                "The installed table differs from the mapping:\n%s",
                implode("\n", $this->connection->getDatabasePlatform()->getAlterTableSQL($diff)),
            ));
        }
    }

    #[Then('/^there should be no table of the WebCare configurations$/')]
    public function thereShouldBeNoTable(): void
    {
        Assert::false($this->connection->createSchemaManager()->tablesExist([self::TABLE]));
    }

    #[Then('/^there should be the Studio permission "([^"]+)" in the category "([^"]+)"$/')]
    public function thereShouldBeThePermission(string $permission, string $category): void
    {
        Assert::same(
            $this->connection->fetchAllAssociative('SELECT `key`, category FROM users_permission_definitions WHERE `key` = ?', [$permission]),
            [['key' => $permission, 'category' => $category]],
        );
    }

    #[Then('/^there should be no Studio permission "([^"]+)"$/')]
    public function thereShouldBeNoPermission(string $permission): void
    {
        Assert::same((int) $this->connection->fetchOne('SELECT COUNT(*) FROM users_permission_definitions WHERE `key` = ?', [$permission]), 0);
    }

    private function bundle(): CORSWebCareBundle
    {
        $bundle = $this->kernel->getBundle('CORSWebCareBundle');
        Assert::isInstanceOf($bundle, CORSWebCareBundle::class);

        return $bundle;
    }
}
