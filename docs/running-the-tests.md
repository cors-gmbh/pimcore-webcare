# Running the Tests

The bundle is tested with Behat on top of CoreShop's testing kit (`coreshop/core-shop`'s TestBundle, see CoreShop's
"Testing Kit" docs). Two profiles exist:

| Profile     | Features             | Needs                              |
|-------------|----------------------|------------------------------------|
| `default`   | `features/domain`    | MySQL, OpenSearch                  |
| `ui_studio` | `features/ui/studio` | plus a web server and chromedriver |

The bundle renders no pages of its own, so there is no `ui` profile: the Twig functions it adds to the pages of a
website are tested in the domain profile (see below).

| Suite                          | Feature                                       | What it covers                                                                                                   |
|--------------------------------|-----------------------------------------------|------------------------------------------------------------------------------------------------------------------|
| `domain_webcare_installer`     | `features/domain/installer/installer.feature` | The installer: table (columns, Doctrine mapping), Studio permission, uninstall, reinstall, refused double runs    |
| `domain_webcare_configuration` | `features/domain/configuration/configuration.feature` | The Studio service: listing of every site with its configuration, create (one per site), change, delete, not found, pre-response event |
| `domain_webcare_frontend`      | `features/domain/frontend/frontend.feature`   | The Twig functions: which configuration a host gets (main site, site domains), disabled and missing configurations, the URLs and the markup of banner, privacy notice, imprint and web document |
| `domain_webcare_api`           | `features/domain/api/access.feature`          | The Studio API without a login                                                                                   |
| `ui_studio_webcare_settings`   | `features/ui/studio/settings/settings.feature` | The navigation entry and the widget, with and without the permission `web_care_settings`                        |
| `ui_studio_webcare_api`        | `features/ui/studio/api/api.feature`          | The Studio API for administrators, users with the permission (directly or through a role) and users without      |

The frontend scenarios request a page of the test app through the kernel of the Behat process, on the host the
scenario names (`tests/Behat/Service/FrontendPage.php`, the test-only route of `config/routes/test/webcare.yaml`). The
page renders the Twig template given in the scenario; Pimcore resolves the site from the host as it does for every page
of a website. No browser and no web server are involved, and nothing loads a script or a file of WebCare: the
scenarios compare the markup only.

The widget carries no test ids, so the Studio features open it, check that it loads without errors and read its text;
what it sends is covered through the Studio API. Every Studio permission of the category `WebCare` needs an example in
the API feature (`every Studio permission of the category "WebCare" should be covered by the examples of this feature`).

Bundle-specific steps live in `tests/Behat` (namespace `CORS\Bundle\WebCareBundle\Behat`), suites in
`tests/Behat/Resources/config/suites`. Everything else (contexts, profiles, lanes) comes from the kit. The test app
itself is configured in `config/packages/test/webcare.yaml` (`config/packages/test/config.yaml` is synced from the CORS
bundle template and stays as it is):

- The test app registers CoreShop's `CoreShopTestBundle` only, not CoreShop's core bundle: the bundle needs nothing of
  CoreShop but the kit. The Behat workflow of CI still calls `bin/console coreshop:install`, which the test environment
  answers with a placeholder command (`tests/Behat/Command/CoreShopInstallPlaceholderCommand.php`).
- The suites' hook (`tests/Behat/Context/Hook/WebCareContext.php`) reinstalls the bundle when a scenario uninstalled it
  and forgets the site of the previous request; the kit's hooks purge the configurations and the sites.

## Prerequisites

- `composer install` (pulls `coreshop/core-shop` in as a dev dependency, which ships the kit and its contexts; Behat
  itself comes with `coreshop/test-setup`).
- MySQL on `127.0.0.1:33306` (root/root) and OpenSearch on `http://127.0.0.1:19200`: the kit's defaults, the same
  servers CoreShop's own Behat setup uses. The bundle gets its own database `webcare_behat` and index prefix
  `webcare_behat_` (see `.testkit.env`), so it does not collide with CoreShop or other bundles on the same servers.
- The Pimcore license variables in `.env.local` (see the README).
- Chrome plus a matching chromedriver for the `ui_studio` profile: `vendor/bin/bdi detect drivers` downloads it to
  `./drivers`.

## Install

From the bundle root (`K` is only a shorthand):

```bash
K=vendor/bin/coreshop-testkit
$K shell bin/console assets:install --symlink
rm -rf var/cache
cp .env.local var/.env.local.bak                  # pimcore-install appends to it, see below
$K shell vendor/bin/pimcore-install --no-interaction --skip-validation \
    --install-profile 'CoreShop\Bundle\TestBundle\InstallProfile\CoreShopTestInstallProfile'
cp var/.env.local.bak .env.local
git checkout config/bundles.php config/packages/doctrine_mapping_types.yaml   # see below
$K shell bin/console pimcore:deployment:classes-rebuild --force --create-classes
$K shell bin/console generic-data-index:update:index -r
$K shell bin/console pimcore:bundle:install CORSWebCareBundle
$K shell bin/console generic-data-index:update:index -r
vendor/bin/bdi detect drivers
```

`$K shell` runs a command with the kit's environment (`APP_ENV=test`, database DSN, index prefix, ...).
`pimcore-install` appends `DATABASE_URL` and friends of the test database to `.env.local`, which would point the dev
stack at it, hence the copy. It also rewrites `config/bundles.php` and `config/packages/doctrine_mapping_types.yaml`,
which the checkout restores. `pimcore:bundle:install CORSWebCareBundle` runs the bundle's installer (the table
`cors_webcare_site` and the Studio permission `web_care_settings`).

## Run

```bash
$K run features/domain               # domain profile, no web server needed
$K server start                      # web server for the Studio profile (lane 1: http://localhost:9080)
$K run features/ui/studio            # ui_studio profile
$K all 1 everything                  # every profile, one lane
$K server stop
```

The kit picks the profile from the path; do not pass `-p` to `run` (set `TESTKIT_PROFILE=<profile>` instead). Further
arguments go to Behat, e.g. `$K run features/domain/frontend --name="website id"`.

Scenarios tagged `@wip` describe what the bundle should do but currently does not (each has a comment starting with
"Suspected bug"); the profiles exclude them. Run them with

```bash
$K run --tags='@wip' features/domain
```

CI runs the plain Behat invocation, which works locally as well:

```bash
$K shell vendor/bin/behat --strict --no-interaction -vvv -f progress --config behat.yml.dist -p default
$K shell vendor/bin/behat --strict --no-interaction -vvv -f progress --config behat.yml.dist -p ui_studio
```

## Local overrides

The committed settings use the kit's default ports (web server 9080, chromedriver 9515). If they are taken on your
machine, keep the overrides in two git-ignored files instead of changing committed ones:

`.testkit.local.env`:

```bash
. "$TESTKIT_PROJECT_DIR/.testkit.env"
TESTKIT_HTTP_PORT_BASE=9489                 # lane 1 = :9490
TESTKIT_CHROMEDRIVER_PORT=9990
TESTKIT_CHROMEDRIVER_PORT_BASE=9990
TESTKIT_BEHAT_CONFIG_BASE=behat.local.yml
```

`behat.local.yml`:

```yaml
imports:
    - behat.yml.dist

ui_studio:
    extensions:
        Behat\MinkExtension:
            base_url: 'http://localhost:9490'
            sessions:
                panther:
                    panther:
                        manager_options:
                            port: 9990
```

Then select them with an absolute path before calling the kit: `export TESTKIT_CONFIG=$PWD/.testkit.local.env`.
For the plain Behat invocation, pass `--config behat.local.yml` instead of `--config behat.yml.dist`.

## CI

`.github/workflows/behat_domain.yml` and `.github/workflows/behat_ui_studio.yml` call `behat.yaml` of
`cors-gmbh/shared-workflows` with the `default` and the `ui_studio` profile and `run-bundle-installer:
CORSWebCareBundle`: a mirror of the Behat workflow of `coreshop/workflow-collection` that takes the Pimcore registration
(`PIMCORE_ENCRYPTION_SECRET`, `PIMCORE_INSTANCE_IDENTIFIER`, `PIMCORE_PRODUCT_KEY`) as the explicit secret `env_local`
and the composer credentials (`COMPOSER_AUTH`) as `composer_auth`, since `secrets: inherit` does not reach a workflow
of another organization. Every package of the test app (`coreshop/core-shop` included) comes from the public Packagist.
