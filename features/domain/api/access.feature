@domain @webcare_api
Feature: The Studio API of the WebCare settings without a login
  In order to keep the WebCare integration of the websites safe
  As an administrator
  I want the Studio API of the bundle to answer nobody who is not logged in to Studio

  # The requests run through the kernel of the Behat process, without a session (the kit's BackendAccessContext).
  # The users who are logged in are covered by features/ui/studio/api/api.feature.

  Scenario: Every endpoint of the bundle needs a login
    Given there are the WebCare configurations:
      | site      | active | client id | organization id | website id |
      | main site | yes    | client-1  | org-1           | web-1      |
    Then the backend should answer these requests without login with 401:
      | method | path                                        |
      | GET    | /pimcore-studio/api/bundle/web-care/sites   |
      | POST   | /pimcore-studio/api/bundle/web-care/sites   |
      | PUT    | /pimcore-studio/api/bundle/web-care/sites/1 |
      | DELETE | /pimcore-studio/api/bundle/web-care/sites/1 |
    And there should be 1 stored WebCare configuration
    And the main site should have the WebCare configuration:
      | client id | client-1 |
