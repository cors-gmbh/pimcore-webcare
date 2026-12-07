# Twig functions

The bundle registers Twig functions that render the WebCare embeds or return their URLs for the current Pimcore site.

## How the configuration is chosen

Every function first looks up a configuration from **System → Webcare Settings**:

- In a site request, the configuration of the current Pimcore site.
- Otherwise, the configuration of the main site (**Home**).

All functions take an optional last argument `active` (default `true`): with `true` only an active configuration is
used, with `false` only an inactive one. If no matching configuration exists, the functions return `null` and render
nothing.

`cors_webcare_config()` returns that configuration as a `CORS\Bundle\WebCareBundle\Entity\WebCareSite` entity
(`getClientId()`, `getOrganizationId()`, `getWebsiteId()`, `getSiteId()`, `isActive()`), or `null`:

```twig
{% set webcare = cors_webcare_config() %}
{% if webcare %}
    {{ cors_webcare_cookie_banner() }}
{% endif %}
```

## Rendering functions

These output ready-made HTML (scripts, container `div` and a `<noscript>` iframe fallback).

| Function | Output |
| --- | --- |
| `cors_webcare_cookie_banner()` | `banner.css` stylesheet, `banner.js` script and the call `window.cookieconsent.initialise(dr_cookiebanner_options)` |
| `cors_webcare_privacy()` | `privacynotice.js` script with `<noscript>` fallback |
| `cors_webcare_privacy_v2()` | `privacynotice_v2.js` script, `<div id="dr-privacynotice-div">` and `<noscript>` fallback |
| `cors_webcare_imprint()` | `imprint.js` script with `<noscript>` fallback |
| `cors_webcare_imprint_v2()` | `imprint_v2.js` script, `<div id="dr-imprint-div">` and `<noscript>` fallback |
| `cors_webcare_webdoc_v2(clientId, organizationId)` | `webdoc_v2.js` script, `<div id="dr-webdoc_webdoc-div">` and `<noscript>` fallback |

## URL functions

These return only the URL, for your own markup.

| Function | Returns the URL of |
| --- | --- |
| `cors_webcare_cookie_banner_css()` | `banner.css` |
| `cors_webcare_cookie_banner_js()` | `banner.js` |
| `cors_webcare_privacy_js()` | `privacynotice.js` |
| `cors_webcare_privacy_v2_js()` | `privacynotice_v2.js` |
| `cors_webcare_imprint_js()` | `imprint.js` |
| `cors_webcare_imprint_v2_js()` | `imprint_v2.js` |
| `cors_webcare_webdoc_v2_js(clientId, organizationId)` | `webdoc_v2.js` |

```twig
<link rel="stylesheet" href="{{ cors_webcare_cookie_banner_css() }}">
<script src="{{ cors_webcare_cookie_banner_js() }}" defer></script>
```

## URLs

All files are loaded from DataReporter's `webcache-eu.datareporter.eu`:

| Case | URL |
| --- | --- |
| Website ID set | `https://webcache-eu.datareporter.eu/c/<clientId>/<organizationId>/<websiteId>/<file>` |
| No Website ID | `https://webcache-eu.datareporter.eu/c/<clientId>/<organizationId>/<file>` |

The `webdoc_v2` functions build the URL from the `clientId` and `organizationId` you pass as arguments.
