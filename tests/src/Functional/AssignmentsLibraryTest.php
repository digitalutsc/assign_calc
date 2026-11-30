<?php

namespace Drupal\Tests\assign_calc\Functional;

use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the assignments library view and the planner feedback form.
 *
 * @group assign_calc
 */
#[RunTestsInSeparateProcesses]
class AssignmentsLibraryTest extends AssignCalcTestBase {

  /**
   * Tests that the library lists published assignments only, by title.
   */
  public function testLibraryListsPublishedAssignments() {
    $this->revokeAnonymous(['access content']);
    $this->drupalGet('assignments-library');
    $this->assertSession()->statusCodeEquals(403);

    $this->grantAnonymous(['access content']);
    $this->createAssignment('Lab report', ['Experiment']);
    $this->createAssignment('Essay', ['Write']);
    $this->createAssignment('Unpublished draft', ['Write'], FALSE);
    NodeType::create(['type' => 'page', 'name' => 'Basic page'])->save();
    Node::create(['type' => 'page', 'title' => 'Not an assignment'])->save();

    $this->drupalGet('assignments-library');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->linkExists('Essay');
    $this->assertSession()->linkExists('Lab report');
    $this->assertSession()->pageTextNotContains('Unpublished draft');
    $this->assertSession()->pageTextNotContains('Not an assignment');
    // Sorted by title.
    $text = $this->getSession()->getPage()->getText();
    $this->assertLessThan(strpos($text, 'Lab report'), strpos($text, 'Essay'));
  }

  /**
   * Tests that the planner feedback form's subject is filled in.
   */
  public function testFeedbackFormSubject() {
    $this->grantAnonymous(['access site-wide contact form']);

    $this->drupalGet('contact/assignment_planner_feedback');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->fieldValueEquals('subject[0][value]', 'Assignment Planner Feedback');
  }

}
