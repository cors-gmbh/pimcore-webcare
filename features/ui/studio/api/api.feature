@ui_studio @webcare_api
Feature: The Studio API of the WebCare settings
  In order to keep the WebCare integration of the websites in the hands of the people who may change it
  As an administrator
  I want the Studio API of the bundle to serve the users with the permission "web_care_settings" and to refuse everybody else

  # The paths are relative to /pimcore-studio/api/. {id:site:<domain>} is the id of a Pimcore site,
  # {id:webcare configuration:<domain>} the id of the WebCare configuration of that site (main site: "main site";
  # tests/Behat/Context/Ui/StudioApiContext.php).

  Background:
    Given there is a document-page at path "/" with key "shop"
    And the document-page is a Site
    And the site has main-domain "shop.example.org"
    And there is a document-page at path "/" with key "blog"
    And the document-page is a Site
    And the site has main-domain "blog.example.org"
    And there are the WebCare configurations:
      | site             | active | client id | organization id | website id |
      | shop.example.org | yes    | client-2  | org-2           | web-2      |

  Scenario: An administrator lists the sites with their configurations, configures one and removes another
    Given I am logged in to Pimcore Studio as an administrator
    Then the Studio API should answer these requests with "client-2":
      | method | path                   |
      | GET    | /bundle/web-care/sites |
    And the Studio API should answer these requests with "blog.example.org":
      | method | path                   |
      | GET    | /bundle/web-care/sites |
    And the Studio API should answer these requests with "Home":
      | method | path                   |
      | GET    | /bundle/web-care/sites |
    When I send these requests to the Studio API:
      | method | path                                                               | body                                                                                                      |
      | POST   | /bundle/web-care/sites                                             | {"siteId": {id:site:blog.example.org}, "active": true, "clientId": "client-3", "organizationId": "org-3"} |
      | PUT    | /bundle/web-care/sites/{id:webcare configuration:shop.example.org} | {"active": false, "clientId": "client-8", "organizationId": "org-8", "websiteId": null}                   |
    Then the Studio API should have accepted every request
    And the site "blog.example.org" should have the WebCare configuration:
      | active          | yes      |
      | client id       | client-3 |
      | organization id | org-3    |
      | website id      |          |
    And the site "shop.example.org" should have the WebCare configuration:
      | active          | no       |
      | client id       | client-8 |
      | organization id | org-8    |
      | website id      |          |
    When I send these requests to the Studio API:
      | method | path                                                               |
      | DELETE | /bundle/web-care/sites/{id:webcare configuration:shop.example.org} |
    Then the Studio API should have accepted every request
    And the site "shop.example.org" should have no WebCare configuration
    And there should be 1 stored WebCare configuration

  Scenario: A second configuration of a site is answered as a conflict
    Given I am logged in to Pimcore Studio as an administrator
    When I send these requests to the Studio API:
      | method | path                   | body                                                           |
      | POST   | /bundle/web-care/sites | {"siteId": {id:site:shop.example.org}, "clientId": "client-9"} |
    Then the Studio API should have answered every request with 409
    And the site "shop.example.org" should have the WebCare configuration:
      | client id | client-2 |

  Scenario: Configurations that do not exist are not found
    Given I am logged in to Pimcore Studio as an administrator
    When I send these requests to the Studio API:
      | method | path                          | body             |
      | PUT    | /bundle/web-care/sites/999999 | {"active": true} |
      | DELETE | /bundle/web-care/sites/999999 |                  |
    Then the Studio API should have answered every request with 404

  Scenario: Requests the API cannot read are refused before anything is stored
    Given I am logged in to Pimcore Studio as an administrator
    When I send these requests to the Studio API:
      | method | path                                                               | body                                                           |
      | POST   | /bundle/web-care/sites                                             | {"siteId": "the blog", "active": true}                         |
      | POST   | /bundle/web-care/sites                                             | {"siteId": {id:site:blog.example.org}, "active": "yes please"} |
      | PUT    | /bundle/web-care/sites/{id:webcare configuration:shop.example.org} | {"clientId": ["client-9"]}                                     |
    Then the Studio API should have answered every request with 422
    And there should be 1 stored WebCare configuration
    And the site "shop.example.org" should have the WebCare configuration:
      | client id | client-2 |

  Scenario Outline: A user with the permission "<permission>" may manage the WebCare configurations
    Given there is a Pimcore Studio user "editor" with the permission "<permission>"
    And I am logged in to Pimcore Studio as "editor"
    Then the Studio API should accept these requests:
      | method | path                                                               | body                                                    |
      | GET    | /bundle/web-care/sites                                             |                                                         |
      | POST   | /bundle/web-care/sites                                             | {"siteId": {id:site:blog.example.org}, "active": false} |
      | PUT    | /bundle/web-care/sites/{id:webcare configuration:shop.example.org} | {"active": true, "clientId": "client-7"}                |
      | DELETE | /bundle/web-care/sites/{id:webcare configuration:blog.example.org} |                                                         |
    And the site "shop.example.org" should have the WebCare configuration:
      | client id | client-7 |
    And the site "blog.example.org" should have no WebCare configuration

    Examples:
      | permission        |
      | web_care_settings |

  Scenario: Every Studio permission of the bundle has an example
    Then every Studio permission of the category "WebCare" should be covered by the examples of this feature

  Scenario: A user without the permission is refused and changes nothing
    Given there is a Pimcore Studio user "editor" with the permissions "objects,documents,sites"
    And I am logged in to Pimcore Studio as "editor"
    Then the Studio API should refuse these requests:
      | method | path                                                               | body                                                   |
      | GET    | /bundle/web-care/sites                                             |                                                        |
      | POST   | /bundle/web-care/sites                                             | {"siteId": {id:site:blog.example.org}, "active": true} |
      | PUT    | /bundle/web-care/sites/{id:webcare configuration:shop.example.org} | {"active": false}                                      |
      | DELETE | /bundle/web-care/sites/{id:webcare configuration:shop.example.org} |                                                        |
    And there should be 1 stored WebCare configuration
    And the site "shop.example.org" should have the WebCare configuration:
      | active    | yes      |
      | client id | client-2 |

  Scenario: A user loses access to the API with the permission
    Given there is a Pimcore Studio user "editor" with the permission "web_care_settings"
    And the Pimcore Studio user "editor" no longer has the permission "web_care_settings"
    And I am logged in to Pimcore Studio as "editor"
    Then the Studio API should refuse these requests:
      | method | path                   |
      | GET    | /bundle/web-care/sites |

  Scenario: A user gets access to the API through a role with the permission
    Given there is a Pimcore Studio role "webcare" with the permission "web_care_settings"
    And there is a Pimcore Studio user "editor" with the permission "objects"
    And the Pimcore Studio user "editor" has the role "webcare"
    And I am logged in to Pimcore Studio as "editor"
    Then the Studio API should answer these requests with "client-2":
      | method | path                   |
      | GET    | /bundle/web-care/sites |
