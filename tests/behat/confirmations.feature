@mod @mod_sideline
Feature: Deleting and persona actions need a deliberate confirmation
  In order not to lose questions, rules or a persona's approval by an accidental click, an old link or a forged request
  As a teacher or an administrator
  I change something only by confirming it in a form of this site, for an object of this activity

  # Issue #36: a GET never changes anything or asks the AI; changes need a POST with a valid session key, the
  # capability and an object of the instance. Each request below is a real request to the page, with the browser's
  # session where it says "over HTTP".

  Background:
    Given the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Tea       | Cher     |
      | student1 | Stu       | Dent     |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
    And the following "activities" exist:
      | activity | name        | course | idnumber | dialogenabled |
      | sideline | Coach       | C1     | coach1   | 1             |
      | sideline | Other coach | C1     | coach2   | 1             |
    And the following "mod_sideline > questions" exist:
      | activity    | prompt           | options     |
      | Coach       | How is it going? | Fine;Not so |
      | Coach       | Second question  | Yes;No      |
      | Other coach | Foreign question | Yes;No      |
    And the following "mod_sideline > rules" exist:
      | activity    | key          | template              |
      | Coach       | custom_one   | Do not forget {label}. |
      | Other coach | custom_other | Keep going.           |

  Scenario: A question is deleted only after the confirmation, and cancelling keeps it
    When I am on the "Coach" "mod_sideline > Questions" page logged in as "teacher1"
    And I click on "Delete" "link" in the "How is it going?" "table_row"
    Then I should see "Delete the question \"How is it going?\"? Its answers are deleted with it"
    And "Coach" should have 2 Sideline questions
    And I press "Cancel"
    And I should see "How is it going?"
    And "Coach" should have 2 Sideline questions
    # The confirmed action as a GET, as an old link with a session key sends it: it only shows the confirmation.
    And I GET "questions.php" with "id=[cm:Coach]&action=dodelete&qid=[question:How is it going?]" and the session key over HTTP
    And the HTTP response should not be an error page
    And the HTTP response should contain "Delete the question \"How is it going?\"?"
    And "Coach" should have 2 Sideline questions
    And I click on "Delete" "link" in the "How is it going?" "table_row"
    And I press "Delete"
    And I should see "The question \"How is it going?\" was deleted."
    And I should not see "How is it going?" in the "generaltable" "table"
    And I should see "Second question"
    And "Coach" should have 1 Sideline question
    And "Other coach" should have 1 Sideline question

  Scenario: A question is never deleted without a session key, for another activity or without the capability
    Given I am on the "Coach" "mod_sideline > Questions" page logged in as "teacher1"
    When I POST "questions.php" with "id=[cm:Coach]&action=dodelete&qid=[question:How is it going?]" over HTTP
    Then the HTTP response should be an error page
    And "Coach" should have 2 Sideline questions
    # A question of another activity, sent to the page of this one.
    And I POST "questions.php" with "id=[cm:Coach]&action=dodelete&qid=[question:Foreign question]" and the session key over HTTP
    And the HTTP response should be an error page saying "Can't find data record in database"
    And "Other coach" should have 1 Sideline question
    And I GET "questions.php" with "id=[cm:Coach]&action=delete&qid=[question:Foreign question]" over HTTP
    And the HTTP response should be an error page saying "Can't find data record in database"
    And I log out
    And I am on the "Coach" "mod_sideline > View" page logged in as "student1"
    And I POST "questions.php" with "id=[cm:Coach]&action=dodelete&qid=[question:How is it going?]" and the session key over HTTP
    And the HTTP response should be an error page
    And the HTTP response should not contain "Delete the question"
    And "Coach" should have 2 Sideline questions

  Scenario: A rule is deleted only after the confirmation, only of this activity and only with a session key
    When I am on the "Coach" "mod_sideline > Rules" page logged in as "teacher1"
    And I click on "Delete" "link" in the "custom_one" "table_row"
    Then I should see "Delete the rule \"custom_one\"? This cannot be undone."
    And I press "Cancel"
    And "Coach" should have 1 Sideline rule
    And I GET "rules.php" with "id=[cm:Coach]&action=dodelete&ruleid=[rule:custom_one]" and the session key over HTTP
    And the HTTP response should not be an error page
    And "Coach" should have 1 Sideline rule
    And I POST "rules.php" with "id=[cm:Coach]&action=dodelete&ruleid=[rule:custom_one]" over HTTP
    And the HTTP response should be an error page
    And I POST "rules.php" with "id=[cm:Coach]&action=dodelete&ruleid=[rule:custom_other]" and the session key over HTTP
    And the HTTP response should be an error page saying "Can't find data record in database"
    And "Other coach" should have 1 Sideline rule
    And "Coach" should have 1 Sideline rule
    And I click on "Delete" "link" in the "custom_one" "table_row"
    And I press "Delete"
    And I should see "The rule \"custom_one\" was deleted."
    And "Coach" should have 0 Sideline rules
    And "Other coach" should have 1 Sideline rule

  Scenario: A persona is approved and revoked only by the button's POST, never by a link or a repeated request
    Given the following "mod_sideline > personas" exist:
      | shortname | name        | status |
      | chess     | Chess coach | draft  |
    When I log in as "admin"
    And I visit "/mod/sideline/personas.php"
    # An old approval link with a session key, as up to 0.4.6.
    And I GET "personas.php" with "action=approve&id=[persona:chess]" and the session key over HTTP
    Then the HTTP response should not be an error page
    And the Sideline persona "chess" should have the status "draft"
    And I POST "personas.php" with "action=approve&id=[persona:chess]" over HTTP
    And the HTTP response should be an error page
    And the Sideline persona "chess" should have the status "draft"
    And I POST "personas.php" with "action=approve&id=999999" and the session key over HTTP
    And the HTTP response should be an error page saying "Can't find data record in database"
    And I click on "Approve" "button" in the "Chess coach" "table_row"
    And I should see "The persona \"Chess coach\" is now: Approved."
    And the Sideline persona "chess" should have the status "approved"
    # Approving it again: the status does not match the action.
    And I POST "personas.php" with "action=approve&id=[persona:chess]" and the session key over HTTP
    And the HTTP response should be an error page
    And I click on "Revoke" "button" in the "Chess coach" "table_row"
    And I should see "The persona \"Chess coach\" is now: Revoked."
    And the Sideline persona "chess" should have the status "revoked"
    And I log out
    And I am on the "Coach" "mod_sideline > Questions" page logged in as "teacher1"
    And I POST "personas.php" with "action=approve&id=[persona:chess]" and the session key over HTTP
    And the HTTP response should be an error page
    And the Sideline persona "chess" should have the status "revoked"

  Scenario: The AI sample of a persona preview is generated only by the button's POST
    Given the following "mod_sideline > personas" exist:
      | shortname  | name              | status |
      | lighthouse | Lighthouse keeper | draft  |
    And the Sideline AI is simulated
    When I log in as "admin"
    And I visit "/mod/sideline/personas.php"
    And I click on "Preview" "link" in the "Lighthouse keeper" "table_row"
    Then I should see "Preview: Lighthouse keeper"
    And the simulated Sideline AI should have received 0 prompts
    # The generation as a GET, as up to 0.4.6 a link with a session key could trigger it.
    And I GET "personas.php" with "action=preview&id=[persona:lighthouse]&generate=1" and the session key over HTTP
    And the HTTP response should not be an error page
    And the simulated Sideline AI should have received 0 prompts
    And I POST "personas.php" with "action=preview&id=[persona:lighthouse]&generate=1" over HTTP
    And the HTTP response should be an error page
    And the simulated Sideline AI should have received 0 prompts
    And I GET "personas.php" with "action=preview&builtin=nosuchpersona" over HTTP
    And the HTTP response should be an error page saying "Can't find data record in database"
    And I press "Generate a sample with AI"
    And I should see "Simulated coach:"
    And the simulated Sideline AI should have received 1 prompt
    # Opening the preview again (a GET) asks the AI nothing.
    And I GET "personas.php" with "action=preview&id=[persona:lighthouse]" over HTTP
    And the HTTP response should not be an error page
    And the simulated Sideline AI should have received 1 prompt
