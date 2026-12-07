@domain @webcare_configuration
Feature: Managing the WebCare configurations of the sites
  In order to give every site of my Pimcore instance its own WebCare integration
  As an administrator
  I want to see every site with its configuration and to create, change and delete one configuration per site

  # The service behind the Studio API of the bundle (WebCareSiteServiceInterface). The main site has the site id 0 and
  # is listed as "Home"; the other sites are listed by their main domain.

  Background:
    Given there is a document-page at path "/" with key "shop"
    And the document-page is a Site
    And the site has main-domain "shop.example.org"
    And there is a document-page at path "/" with key "blog"
    And the document-page is a Site
    And the site has main-domain "blog.example.org"

  Scenario: Without any configuration every site is listed as not configured, the main site last
    When I list the WebCare configurations
    Then the WebCare configurations should be listed as:
      | site             | configured | active | client id | organization id | website id |
      | shop.example.org | no         | no     |           |                 |            |
      | blog.example.org | no         | no     |           |                 |            |
      | Home             | no         | no     |           |                 |            |

  Scenario: The configured sites are listed first, in the order they were configured, then the others
    Given there are the WebCare configurations:
      | site             | active | client id | organization id | website id |
      | blog.example.org | no     | client-3  | org-3           |            |
      | main site        | yes    | client-1  | org-1           | web-1      |
    When I list the WebCare configurations
    Then the WebCare configurations should be listed as:
      | site             | configured | active | client id | organization id | website id |
      | blog.example.org | yes        | no     | client-3  | org-3           |            |
      | Home             | yes        | yes    | client-1  | org-1           | web-1      |
      | shop.example.org | no         | no     |           |                 |            |

  Scenario: The configuration of a deleted site is no longer listed
    Given there are the WebCare configurations:
      | site             | active | client id | organization id | website id |
      | shop.example.org | yes    | client-2  | org-2           | web-2      |
    And the site "shop.example.org" has been deleted
    When I list the WebCare configurations
    Then the WebCare configurations should be listed as:
      | site             | configured | active | client id | organization id | website id |
      | blog.example.org | no         | no     |           |                 |            |
      | Home             | no         | no     |           |                 |            |
    And there should be 1 stored WebCare configuration

  Scenario: A configuration without a site id is listed as the one of the main site
    Given there are the WebCare configurations:
      | site         | active | client id | organization id | website id |
      | (no site id) | yes    | client-1  | org-1           |            |
    When I list the WebCare configurations
    Then the WebCare configurations should be listed as:
      | site             | configured | active | client id | organization id | website id |
      | Home             | yes        | yes    | client-1  | org-1           |            |
      | shop.example.org | no         | no     |           |                 |            |
      | blog.example.org | no         | no     |           |                 |            |

  Scenario: Creating the configuration of a site
    When I create a WebCare configuration for the site "shop.example.org" with:
      | active          | yes      |
      | client id       | client-2 |
      | organization id | org-2    |
      | website id      | web-2    |
    Then the answer should be the WebCare configuration:
      | site            | shop.example.org |
      | configured      | yes              |
      | active          | yes              |
      | client id       | client-2         |
      | organization id | org-2            |
      | website id      | web-2            |
    And the site "shop.example.org" should have the WebCare configuration:
      | active          | yes      |
      | client id       | client-2 |
      | organization id | org-2    |
      | website id      | web-2    |
    And the main site should have no WebCare configuration

  Scenario: Creating the configuration of the main site, disabled and without ids
    When I create a WebCare configuration for the main site with:
      | active | no |
    Then the answer should be the WebCare configuration:
      | site            | Home |
      | configured      | yes  |
      | active          | no   |
      | client id       |      |
      | organization id |      |
      | website id      |      |
    When I list the WebCare configurations
    Then the WebCare configurations should be listed as:
      | site             | configured | active |
      | Home             | yes        | no     |
      | shop.example.org | no         | no     |
      | blog.example.org | no         | no     |

  Scenario: A site has one configuration only
    Given there are the WebCare configurations:
      | site             | active | client id | organization id | website id |
      | shop.example.org | no     | client-2  | org-2           |            |
    When I try to create a WebCare configuration for the site "shop.example.org" with:
      | active    | yes      |
      | client id | client-9 |
    Then it should have been refused with 409 and the message "A WebCare configuration for site"
    And the site "shop.example.org" should have the WebCare configuration:
      | active    | no       |
      | client id | client-2 |
    And there should be 1 stored WebCare configuration

  Scenario: The main site has one configuration only, the other sites keep theirs
    Given there are the WebCare configurations:
      | site      | active | client id | organization id | website id |
      | main site | yes    | client-1  | org-1           |            |
    When I try to create a WebCare configuration for the main site with:
      | active | yes |
    Then it should have been refused with 409 and the message "A WebCare configuration for site 0 already exists"
    When I create a WebCare configuration for the site "blog.example.org" with:
      | active    | yes      |
      | client id | client-3 |
    Then it should have been carried out
    And there should be 2 stored WebCare configurations

  Scenario: Changing a configuration replaces all of its fields, the site stays
    Given there are the WebCare configurations:
      | site             | active | client id | organization id | website id |
      | shop.example.org | yes    | client-2  | org-2           | web-2      |
    When I change the WebCare configuration of the site "shop.example.org" to:
      | active          | no       |
      | client id       | client-8 |
      | organization id | org-8    |
    Then the answer should be the WebCare configuration:
      | site            | shop.example.org |
      | active          | no               |
      | client id       | client-8         |
      | organization id | org-8            |
      | website id      |                  |
    And the site "shop.example.org" should have the WebCare configuration:
      | active          | no       |
      | client id       | client-8 |
      | organization id | org-8    |
      | website id      |          |
    And there should be 1 stored WebCare configuration

  Scenario: Deleting a configuration lists its site as not configured again
    Given there are the WebCare configurations:
      | site             | active | client id | organization id | website id |
      | shop.example.org | yes    | client-2  | org-2           | web-2      |
      | main site        | yes    | client-1  | org-1           | web-1      |
    When I delete the WebCare configuration of the site "shop.example.org"
    Then the site "shop.example.org" should have no WebCare configuration
    And the main site should have the WebCare configuration:
      | client id | client-1 |
    When I list the WebCare configurations
    Then the WebCare configurations should be listed as:
      | site             | configured | active | client id |
      | Home             | yes        | yes    | client-1  |
      | shop.example.org | no         | no     |           |
      | blog.example.org | no         | no     |           |

  Scenario: Changing or deleting a configuration that does not exist is answered as not found
    When I try to change the WebCare configuration with the id 999999 to:
      | active | yes |
    Then it should have been refused with 404 and the message "999999"
    When I try to delete the WebCare configuration with the id 999999
    Then it should have been refused with 404 and the message "999999"
    And there should be 0 stored WebCare configurations

  Scenario: Listeners of the pre-response event can add attributes to every configuration the service answers with
    Given there are the WebCare configurations:
      | site      | active | client id | organization id | website id |
      | main site | yes    | client-1  | org-1           |            |
    And a listener of the pre-response event adds the attribute "region" with the value "eu" to every WebCare configuration
    When I list the WebCare configurations
    Then every listed WebCare configuration should carry the attribute "region" with the value "eu"
    When I create a WebCare configuration for the site "shop.example.org" with:
      | active | no |
    Then the answer should carry the attribute "region" with the value "eu"
    When I change the WebCare configuration of the site "shop.example.org" to:
      | active | yes |
    Then the answer should carry the attribute "region" with the value "eu"

  # Suspected bug: WebCareSiteService::createWebCareSite() stores a configuration for any site id, also for one that
  # belongs to no Pimcore site. The listing never shows such a configuration (it skips unknown sites), so it can neither
  # be seen nor deleted in Studio.
  @wip
  Scenario: A configuration for a site that does not exist is refused
    When I try to create a WebCare configuration for the site id 4711 with:
      | active    | yes      |
      | client id | client-9 |
    Then it should have been refused with 404 and the message "4711"
    And there should be 0 stored WebCare configurations
