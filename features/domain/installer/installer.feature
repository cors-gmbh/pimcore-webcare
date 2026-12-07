@domain @webcare_installer
Feature: Installing the WebCare bundle
  In order to use WebCare on a Pimcore instance
  As an administrator
  I want the installer of the bundle to create the table of the configurations and the Studio permission, and to remove both again

  # The installer runs through Pimcore's bundle manager, as "bin/console pimcore:bundle:install CORSWebCareBundle" and
  # Studio's bundle list run it. The test app is installed with the bundle (docs/running-the-tests.md); the scenarios
  # that uninstall it leave the reinstall to the suite's hook.

  Scenario: The installed bundle has its table and its Studio permission
    Then the WebCare bundle should be installed
    And the table of the WebCare configurations should have the columns:
      | column         | type    | nullable |
      | id             | integer | no       |
      | siteId         | integer | yes      |
      | active         | boolean | no       |
      | clientId       | string  | yes      |
      | organizationId | string  | yes      |
      | websiteId      | string  | yes      |
    And there should be the Studio permission "web_care_settings" in the category "WebCare"

  Scenario: The table the installer creates is the one the Doctrine mapping of the bundle describes
    Then the table of the WebCare configurations should match the Doctrine mapping of the bundle

  Scenario: An installed bundle cannot be installed a second time
    When I try to install the WebCare bundle
    Then Pimcore should have refused it with the message "Bundle CORSWebCareBundle can not be installed"
    And the WebCare bundle should be installed

  Scenario: Uninstalling removes the table with the configurations and the Studio permission
    Given there are the WebCare configurations:
      | site      | active | client id | organization id | website id |
      | main site | yes    | client-1  | org-1           | web-1      |
    When I uninstall the WebCare bundle
    Then the WebCare bundle should be uninstalled
    And there should be no table of the WebCare configurations
    And there should be no Studio permission "web_care_settings"

  Scenario: An uninstalled bundle cannot be uninstalled again
    Given I uninstall the WebCare bundle
    When I try to uninstall the WebCare bundle
    Then Pimcore should have refused it with the message "Bundle CORSWebCareBundle can not be uninstalled"
    And the WebCare bundle should be uninstalled

  Scenario: Installing again starts without configurations
    Given there are the WebCare configurations:
      | site      | active | client id | organization id | website id |
      | main site | yes    | client-1  | org-1           | web-1      |
    And I uninstall the WebCare bundle
    When I install the WebCare bundle
    Then the WebCare bundle should be installed
    And there should be 0 stored WebCare configurations
    And there should be the Studio permission "web_care_settings" in the category "WebCare"

  Scenario: Installing works when the Studio permission is left over from an earlier installation
    Given the table of the WebCare configurations has been dropped by hand
    Then the WebCare bundle should be uninstalled
    And there should be the Studio permission "web_care_settings" in the category "WebCare"
    When I install the WebCare bundle
    Then the WebCare bundle should be installed
    And the table of the WebCare configurations should match the Doctrine mapping of the bundle
    And there should be the Studio permission "web_care_settings" in the category "WebCare"
