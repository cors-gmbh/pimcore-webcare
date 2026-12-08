[![CORS - One system. Down to the Core.](https://raw.githubusercontent.com/cors-gmbh/.github/refs/heads/main/cors-banner.jpg)](https://cors.gmbh)

# cors/web-care

Integrates the [DataReporter WebCare](https://www.cookiebanner.at/) cookie banner, privacy notice and imprint into
Pimcore. You store the WebCare IDs per Pimcore site in Pimcore Studio and render the scripts with Twig functions.

## Features

- One WebCare configuration per Pimcore site, plus one for the main site, managed in Pimcore Studio.
- Twig functions that render the cookie banner, privacy notice, imprint and web document embeds for the current site.
- Twig functions that return only the script/stylesheet URLs, for your own markup.
- Own user permission `web_care_settings` for the settings screen and its API.

## Requirements

| Package | Version |
| --- | --- |
| PHP | 8.4 or 8.5 |
| `pimcore/pimcore` | `^2026.2` |
| `pimcore/studio-backend-bundle` | `^2026.1` |
| `pimcore/studio-ui-bundle` | `^2026.2` |
| `doctrine/orm` | `^3.0` |

Pimcore Studio is a hard requirement; Pimcore 2026 has no classic admin UI, so the bundle ships a Studio UI only.

## Installation

1. Require the bundle:

   ```bash
   composer require cors/web-care
   ```

2. Register it in `config/bundles.php`:

   ```php
   return [
       // …
       CORS\Bundle\WebCareBundle\CORSWebCareBundle::class => ['all' => true],
   ];
   ```

3. Install it, then publish the Studio plugin:

   ```bash
   bin/console pimcore:bundle:install CORSWebCareBundle   # creates table cors_webcare_site and the permission
   bin/console cache:clear                                # unpacks the Studio build archive
   bin/console assets:install
   ```

4. Grant the `web_care_settings` permission (category *WebCare*) to the users or roles that maintain the
   configuration.

## Configuration

1. In Pimcore Studio, open **System → Webcare Settings**.
2. Every Pimcore site is listed, plus the main site as **Home**. Edit a row and enter the **Client ID**,
   **Organization ID** and, if DataReporter gave you one, the **Website ID** from your WebCare account.
3. Tick **Active** and save. By default the Twig functions use only active configurations.

Users without the `web_care_settings` permission neither see the menu entry nor may call the API behind it.

## Usage

Render the cookie banner in your layout, for example in `<head>`:

```twig
{{ cors_webcare_cookie_banner() }}
```

Render the privacy notice or imprint on the corresponding document:

```twig
{{ cors_webcare_privacy_v2() }}
{{ cors_webcare_imprint_v2() }}
```

Each function picks the active configuration of the current Pimcore site (or of the main site outside a site
request) and outputs nothing if there is none.

## Documentation

- [Twig functions](docs/01-twig-functions.md) – every function, its output and the DataReporter URLs it builds.

## Development

The repository doubles as a runnable Pimcore application on **Pimcore 2026 with Studio** (the
CORS bundle template: `Kernel.php`, `bin/console`, `config/`, `dev/`, `docker-compose.yaml`
including the shared `dev-compose` stack). The bundle itself is `src/`
(`CORSWebCareBundle::getPath()`, with `Resources/` inside); everything else at the repository
root only serves the dev harness, the Studio frontend build or the CI, and `.gitattributes` keeps
it out of the distributed composer package.

```bash
docker compose up -d
docker compose exec -T php composer install
docker compose exec -T php vendor/bin/pimcore-install \
    --install-profile='App\InstallProfile\StudioInstallProfile' \
    --admin-username=admin --admin-password=admin --no-interaction
docker compose exec -T php bin/console pimcore:bundle:install CORSWebCareBundle
docker compose exec -T php bin/console assets:install --symlink --relative public
```

Studio is then served at `https://cors-pimcore-webcare.dev.localhost/pimcore-studio/`.

The install profile (`dev/InstallProfile/StudioInstallProfile.php`) declares the bundles and
infrastructure the harness needs (Studio backend/UI, generic data index + OpenSearch, Mercure,
Doctrine messenger transport). Connection defaults point at the dev-compose services and live
in `.env`; the Pimcore bundles are registered in `config/bundles.php`, the bundle under
development in `Kernel.php`.

Pimcore 2026 refuses to boot without a registered instance: the instance identifier
(`cors-pimcore-webcare`) is committed in `.env`, and `PIMCORE_ENCRYPTION_SECRET` plus
`PIMCORE_PRODUCT_KEY` go into your uncommitted `.env.local`. Register the identifier at
[license.pimcore.com](https://license.pimcore.com) to obtain them; CI reads the same three
values from the repository secrets `PIMCORE_ENCRYPTION_SECRET`, `PIMCORE_INSTANCE_IDENTIFIER`
and `PIMCORE_PRODUCT_KEY` (`.github/workflows/static.yaml`, written to `.env.local` by the
shared `php-test` workflow before the kernel boots).

Static checks run the same way as in CI. This repository is public, so the shared rule set comes
from the public `coreshop/test-setup` package instead of the private `cors/dev`:

```bash
vendor/bin/ecs check src
vendor/bin/phpstan analyse
vendor/bin/psalm src
```

The bundle is tested with Behat on CoreShop's testing kit: domain features for the installer, the
configurations and the Twig functions, Studio features for the widget and the Studio API. How to install and run
them is described in [Running the Tests](docs/running-the-tests.md).

The Studio plugin is built with `npm run build` (see `package.json`); the build lands as an
archive in `src/Resources/build-dist/` and is committed by the `Studio Frontend Build` workflow.

## License

[MIT](https://opensource.org/license/mit), see [LICENSE.md](LICENSE.md).
