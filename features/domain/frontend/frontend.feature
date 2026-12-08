@domain @webcare_frontend
Feature: The WebCare integration in the pages of a website
  In order to show the cookie banner, the privacy notice and the imprint of WebCare on my website
  As a website owner
  I want the Twig functions of the bundle to point to the WebCare files of the configuration of the site a page belongs to

  # "a page on the host ... renders" requests a page of the test app on that host through the kernel of the Behat
  # process, and the page renders the given Twig template (tests/Behat/Service/FrontendPage.php). Pimcore resolves the
  # site from the host, as it does for every page of a website; a host that belongs to no site is the main site.
  # The scenarios compare the markup only: nothing loads a script or a file of WebCare.

  Background:
    Given there is a document-page at path "/" with key "shop"
    And the document-page is a Site
    And the site has main-domain "shop.example.org"
    And the site has additional-domains "www.shop.example.org"
    And there is a document-page at path "/" with key "blog"
    And the document-page is a Site
    And the site has main-domain "blog.example.org"

  Scenario: The configuration of the main site serves every host without a site of its own
    Given there are the WebCare configurations:
      | site      | active | client id | organization id | website id |
      | main site | yes    | client-1  | org-1           | web-1      |
    When a page on the host "www.example.org" renders:
      """
      {{ cors_webcare_cookie_banner_css() }}
      {{ cors_webcare_cookie_banner_js() }}
      """
    Then the page should read:
      """
      https://webcache-eu.datareporter.eu/c/client-1/org-1/web-1/banner.css
      https://webcache-eu.datareporter.eu/c/client-1/org-1/web-1/banner.js
      """

  Scenario Outline: A site is served its own configuration on each of its domains
    Given there are the WebCare configurations:
      | site             | active | client id | organization id | website id |
      | main site        | yes    | client-1  | org-1           | web-1      |
      | shop.example.org | yes    | client-2  | org-2           | web-2      |
    When a page on the host "<host>" renders:
      """
      {{ cors_webcare_cookie_banner_js() }}
      """
    Then the page should read:
      """
      https://webcache-eu.datareporter.eu/c/<client id>/<organization id>/<website id>/banner.js
      """

    Examples:
      | host                 | client id | organization id | website id |
      | shop.example.org     | client-2  | org-2           | web-2      |
      | www.shop.example.org | client-2  | org-2           | web-2      |
      | example.org          | client-1  | org-1           | web-1      |

  Scenario: A site without a configuration of its own gets no WebCare integration, not even the main site's
    Given there are the WebCare configurations:
      | site             | active | client id | organization id | website id |
      | main site        | yes    | client-1  | org-1           | web-1      |
      | shop.example.org | yes    | client-2  | org-2           | web-2      |
    When a page on the host "blog.example.org" renders:
      """
      {{ cors_webcare_cookie_banner() }}
      {{ cors_webcare_cookie_banner_js() }}
      {{ cors_webcare_config() is null ? 'no configuration' : 'configuration' }}
      """
    Then the page should read:
      """
      no configuration
      """

  Scenario: The configuration of a site does not serve the main site
    Given there are the WebCare configurations:
      | site             | active | client id | organization id | website id |
      | shop.example.org | yes    | client-2  | org-2           | web-2      |
    When a page on the host "example.org" renders:
      """
      {{ cors_webcare_cookie_banner() }}
      """
    Then the page should be empty

  Scenario: The configuration of the current site is available to the templates
    Given there are the WebCare configurations:
      | site             | active | client id | organization id | website id |
      | main site        | yes    | client-1  | org-1           | web-1      |
      | shop.example.org | yes    | client-2  | org-2           |            |
    When a page on the host "shop.example.org" renders:
      """
      {% set config = cors_webcare_config() %}
      {{ config.clientId }} / {{ config.organizationId }} / {{ config.websiteId ?? 'no website id' }} / {{ config.active ? 'active' : 'disabled' }}
      """
    Then the page should read:
      """
      client-2 / org-2 / no website id / active
      """

  Scenario: A disabled configuration integrates nothing
    Given there are the WebCare configurations:
      | site             | active | client id | organization id | website id |
      | main site        | yes    | client-1  | org-1           | web-1      |
      | shop.example.org | no     | client-2  | org-2           | web-2      |
    When a page on the host "shop.example.org" renders:
      """
      {{ cors_webcare_cookie_banner() }}
      {{ cors_webcare_cookie_banner_css() }}
      {{ cors_webcare_privacy() }}
      {{ cors_webcare_imprint() }}
      {{ cors_webcare_config() is null ? 'no configuration' : 'configuration' }}
      """
    Then the page should read:
      """
      no configuration
      """

  Scenario: The templates can ask for a disabled configuration explicitly
    Given there are the WebCare configurations:
      | site             | active | client id | organization id | website id |
      | shop.example.org | no     | client-2  | org-2           | web-2      |
    When a page on the host "shop.example.org" renders:
      """
      {{ cors_webcare_config(false).clientId }}
      {{ cors_webcare_cookie_banner_js(false) }}
      """
    Then the page should read:
      """
      client-2
      https://webcache-eu.datareporter.eu/c/client-2/org-2/web-2/banner.js
      """

  Scenario Outline: Without a configuration every Twig function of the bundle renders nothing
    When a page on the host "shop.example.org" renders:
      """
      {{ <function> }}
      """
    Then the page should be empty

    Examples:
      | function                                       |
      | cors_webcare_config() is null ? '' : 'config'  |
      | cors_webcare_cookie_banner_css()               |
      | cors_webcare_cookie_banner_js()                |
      | cors_webcare_cookie_banner()                   |
      | cors_webcare_privacy_js()                      |
      | cors_webcare_privacy()                         |
      | cors_webcare_privacy_v2_js()                   |
      | cors_webcare_privacy_v2()                      |
      | cors_webcare_imprint_js()                      |
      | cors_webcare_imprint()                         |
      | cors_webcare_imprint_v2_js()                   |
      | cors_webcare_imprint_v2()                      |
      | cors_webcare_webdoc_v2_js('client-9', 'org-9') |
      | cors_webcare_webdoc_v2('client-9', 'org-9')    |

  Scenario: The cookie banner loads the style sheet and the script of WebCare and starts the banner
    Given there are the WebCare configurations:
      | site             | active | client id | organization id | website id |
      | shop.example.org | yes    | client-2  | org-2           | web-2      |
    When a page on the host "shop.example.org" renders:
      """
      {{ cors_webcare_cookie_banner() }}
      """
    Then the page should read:
      """
      <link href="https://webcache-eu.datareporter.eu/c/client-2/org-2/web-2/banner.css" rel="stylesheet">
      <script src="https://webcache-eu.datareporter.eu/c/client-2/org-2/web-2/banner.js" charset="utf-8"></script>
      <script>
        window.cookieconsent.initialise(dr_cookiebanner_options);
      </script>
      """

  Scenario: Without a website id the files of the organization are used
    Given there are the WebCare configurations:
      | site             | active | client id | organization id | website id |
      | shop.example.org | yes    | client-2  | org-2           |            |
    When a page on the host "shop.example.org" renders:
      """
      {{ cors_webcare_cookie_banner_css() }}
      {{ cors_webcare_privacy_js() }}
      {{ cors_webcare_privacy_v2_js() }}
      """
    Then the page should read:
      """
      https://webcache-eu.datareporter.eu/c/client-2/org-2/banner.css
      https://webcache-eu.datareporter.eu/c/client-2/org-2/privacynotice.js
      https://webcache-eu.datareporter.eu/c/client-2/org-2/privacynotice_v2.js
      """

  Scenario: The privacy notice is loaded from the files of the website, the imprint from those of the organization
    Given there are the WebCare configurations:
      | site             | active | client id | organization id | website id |
      | shop.example.org | yes    | client-2  | org-2           | web-2      |
    When a page on the host "shop.example.org" renders:
      """
      {{ cors_webcare_privacy() }}
      {{ cors_webcare_imprint() }}
      """
    Then the page should read:
      """
      <script src="https://webcache-eu.datareporter.eu/c/client-2/org-2/web-2/privacynotice.js" charset="utf-8"></script>
      <noscript>
        <iframe width="100%" frameborder="0" style="min-height:400px;" src="https://webcache-eu.datareporter.eu/c/client-2/org-2/web-2/privacynotice_noscript.js"></iframe>
      </noscript>
      <script src="https://webcache-eu.datareporter.eu/c/client-2/org-2/imprint.js" charset="utf-8"></script>
      <noscript>
        <iframe width="100%" frameborder="0" style="min-height:400px;" src="https://webcache-eu.datareporter.eu/c/client-2/org-2/imprint_noscript.js"></iframe>
      </noscript>
      """

  Scenario: The second version of the privacy notice and the imprint render into a container of their own
    Given there are the WebCare configurations:
      | site             | active | client id | organization id | website id |
      | shop.example.org | yes    | client-2  | org-2           | web-2      |
    When a page on the host "shop.example.org" renders:
      """
      {{ cors_webcare_privacy_v2() }}
      {{ cors_webcare_imprint_v2() }}
      """
    Then the page should read:
      """
      <script src="https://webcache-eu.datareporter.eu/c/client-2/org-2/web-2/privacynotice_v2.js" charset="utf-8"></script>
      <div id="dr-privacynotice-div"></div>
      <noscript>
        <iframe width="100%" frameborder="0" style="min-height:400px;" src="https://webcache-eu.datareporter.eu/c/client-2/org-2/web-2/privacynotice_noscript.js"></iframe>
      </noscript>
      <script src="https://webcache-eu.datareporter.eu/c/client-2/org-2/imprint_v2.js" charset="utf-8"></script>
      <div id="dr-imprint-div"></div>
      <noscript>
        <iframe width="100%" frameborder="0" style="min-height:400px;" src="https://webcache-eu.datareporter.eu/c/client-2/org-2/imprint_noscript.js"></iframe>
      </noscript>
      """

  Scenario: The web document is loaded for the client and organization the template names, on a site with a configuration
    Given there are the WebCare configurations:
      | site             | active | client id | organization id | website id |
      | shop.example.org | yes    | client-2  | org-2           | web-2      |
    When a page on the host "shop.example.org" renders:
      """
      {{ cors_webcare_webdoc_v2_js('client-9', 'org-9') }}
      {{ cors_webcare_webdoc_v2('client-9', 'org-9') }}
      """
    Then the page should read:
      """
      https://webcache-eu.datareporter.eu/c/client-9/org-9/webdoc_v2.js
      <script src="https://webcache-eu.datareporter.eu/c/client-9/org-9/webdoc_v2.js" charset="utf-8"></script>
      <div id="dr-webdoc_webdoc-div"></div>
      <noscript>
          <iframe width="100%" frameborder="0" style="min-height:400px;" src="https://webcache-eu.datareporter.eu/c/client-9/org-9/webdoc_noscript.js"></iframe>
      </noscript>
      """

  # Suspected bug: cors_webcare_imprint_js() and cors_webcare_imprint_v2_js() build their URL like the banner's, with the
  # website id (WebCareExtension::webCareIntegration()), while cors_webcare_imprint() and cors_webcare_imprint_v2() load
  # the imprint of the organization, without it (createImprintUrl()). The README describes both as the same file.
  @wip
  Scenario: The URL of the imprint is the file the rendered imprint loads
    Given there are the WebCare configurations:
      | site             | active | client id | organization id | website id |
      | shop.example.org | yes    | client-2  | org-2           | web-2      |
    When a page on the host "shop.example.org" renders:
      """
      {{ cors_webcare_imprint_js() }}
      {{ cors_webcare_imprint_v2_js() }}
      """
    Then the page should read:
      """
      https://webcache-eu.datareporter.eu/c/client-2/org-2/imprint.js
      https://webcache-eu.datareporter.eu/c/client-2/org-2/imprint_v2.js
      """

  # Suspected bug: neither the Studio API nor the Twig extension requires a client id and an organization id of an
  # active configuration, so such a configuration renders URLs without them
  # (https://webcache-eu.datareporter.eu/c///banner.js), which load nothing.
  @wip
  Scenario: An active configuration without client id and organization id integrates nothing
    Given there are the WebCare configurations:
      | site             | active | client id | organization id | website id |
      | shop.example.org | yes    |           |                 |            |
    When a page on the host "shop.example.org" renders:
      """
      {{ cors_webcare_cookie_banner() }}
      {{ cors_webcare_cookie_banner_js() }}
      """
    Then the page should be empty

  # Suspected bug: the Studio listing shows a configuration without a site id as the one of the main site ("Home",
  # WebCareSiteService::listWebCareSites() reads a missing site id as 0), but the pages of the main site only look for
  # the site id 0 (WebCareSiteRepository::findDefault()), so the configuration an editor sees for "Home" is never used.
  # Such rows come from data stored outside the Studio API (the column allows null).
  @wip
  Scenario: A configuration without a site id serves the main site, as the Studio listing shows it
    Given there are the WebCare configurations:
      | site         | active | client id | organization id | website id |
      | (no site id) | yes    | client-1  | org-1           | web-1      |
    When a page on the host "example.org" renders:
      """
      {{ cors_webcare_cookie_banner_js() }}
      """
    Then the page should read:
      """
      https://webcache-eu.datareporter.eu/c/client-1/org-1/web-1/banner.js
      """
