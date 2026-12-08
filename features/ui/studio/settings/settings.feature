@ui_studio @webcare_settings
Feature: The WebCare settings in Pimcore Studio
  In order to configure WebCare without a console
  As an administrator
  I want Studio to lead me to the WebCare settings of every site, and only the users with the permission

  # The widget carries no test ids: the scenarios open it and read its text. What it sends is covered by the Studio API
  # feature (features/ui/studio/api/api.feature).

  Scenario: The main navigation leads to the WebCare settings
    Given I am logged in to Pimcore Studio as an administrator
    When I open the main navigation
    Then the "System" navigation entry should contain:
      | Webcare Settings |

  Scenario: Every panel of the bundle opens without errors
    Given I am logged in to Pimcore Studio as an administrator
    Then every registered panel of the group "webcare" should open without errors

  Scenario: The WebCare settings list every site with its configuration
    Given there is a document-page at path "/" with key "shop"
    And the document-page is a Site
    And the site has main-domain "shop.example.org"
    And there is a document-page at path "/" with key "blog"
    And the document-page is a Site
    And the site has main-domain "blog.example.org"
    And there are the WebCare configurations:
      | site             | active | client id | organization id | website id |
      | shop.example.org | yes    | client-2  | org-2           | web-2      |
    And I am logged in to Pimcore Studio as an administrator
    When I open the CoreShop webcare settings panel
    Then the CoreShop webcare settings panel should be open
    And the CoreShop webcare settings panel should load without errors
    And the CoreShop webcare settings panel should show "shop.example.org"
    And the CoreShop webcare settings panel should show "client-2"
    And the CoreShop webcare settings panel should show "blog.example.org"
    And the CoreShop webcare settings panel should show "Home"
    And the CoreShop webcare settings panel should show "Not configured"

  Scenario: A user with the permission opens the WebCare settings
    Given there is a Pimcore Studio user "editor" with the permission "web_care_settings"
    And I am logged in to Pimcore Studio as "editor"
    When I open the CoreShop webcare settings panel
    Then the CoreShop webcare settings panel should load without errors
    And the CoreShop webcare settings panel should show "Home"

  Scenario: A user without the permission does not find the WebCare settings
    Given there is a Pimcore Studio user "editor" with the permissions "objects,documents,sites"
    And I am logged in to Pimcore Studio as "editor"
    When I open the main navigation
    Then the main navigation should be open
    And the "System" navigation entry should not contain "Webcare Settings"
