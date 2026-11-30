<?php

namespace Drupal\Tests\assign_calc\Functional;

use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the assignment planner form at /assignment-planner.
 *
 * @group assign_calc
 */
#[RunTestsInSeparateProcesses]
class AssignmentPlannerFormTest extends AssignCalcTestBase {

  /**
   * Tests that the planner needs the "access content" permission.
   */
  public function testAccess() {
    $this->revokeAnonymous(['access content']);
    $this->drupalGet('assignment-planner');
    $this->assertSession()->statusCodeEquals(403);

    $this->grantAnonymous(['access content']);
    $this->drupalGet('assignment-planner');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('Assignment Planner');
  }

  /**
   * Tests the form's fields and that it attaches the planner library.
   */
  public function testFormElements() {
    $this->grantAnonymous(['access content']);
    $this->createAssignment('Essay', ['Write']);

    $this->drupalGet('assignment-planner');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->fieldExists('date_start');
    $this->assertSession()->fieldExists('date_due');
    $this->assertSession()->fieldExists('assignment_list');
    $this->assertSession()->buttonExists('Calculate Schedule');
    // The start date defaults to a date (today); the due date is empty.
    $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $this->assertSession()->fieldExists('date_start')->getValue());
    $this->assertSame('', $this->assertSession()->fieldExists('date_due')->getValue());
    $this->assertSession()->responseContains('assign_calc/js/script.js');
  }

  /**
   * Tests that only published assignments are offered, sorted by title.
   */
  public function testListsPublishedAssignmentsByTitle() {
    $this->grantAnonymous(['access content']);
    $lab = $this->createAssignment('Lab report', ['Experiment']);
    $essay = $this->createAssignment('Essay', ['Write']);
    $this->createAssignment('Unpublished draft', ['Write'], FALSE);
    NodeType::create(['type' => 'page', 'name' => 'Basic page'])->save();
    Node::create(['type' => 'page', 'title' => 'Not an assignment'])->save();

    $this->drupalGet('assignment-planner');
    $this->assertSession()->statusCodeEquals(200);
    $options = $this->getSession()->getPage()->findAll('css', 'select[name="assignment_list"] option');
    $list = [];
    foreach ($options as $option) {
      $list[$option->getValue()] = $option->getText();
    }
    $this->assertSame([
      $essay->id() => 'Essay',
      $lab->id() => 'Lab report',
    ], $list);
  }

  /**
   * Tests that the due date must be after the start date.
   */
  public function testDueDateMustBeAfterStartDate() {
    $this->grantAnonymous(['access content']);
    $essay = $this->createAssignment('Essay', ['Write']);

    foreach (['2026-03-01', '2026-02-01'] as $due) {
      $this->drupalGet('assignment-planner');
      $this->submitForm([
        'date_start' => '2026-03-01',
        'date_due' => $due,
        'assignment_list' => $essay->id(),
      ], 'Calculate Schedule');
      $this->assertSession()->pageTextContains('The Due date must be more than Start date.');
      $this->assertSession()->addressEquals('assignment-planner');
    }
  }

  /**
   * Tests that a valid submission opens the assignment with the dates.
   */
  public function testSubmitRedirectsToAssignment() {
    $this->grantAnonymous(['access content']);
    $essay = $this->createAssignment('Essay', ['Write']);

    $this->drupalGet('assignment-planner');
    $this->submitForm([
      'date_start' => '2026-03-01',
      'date_due' => '2026-03-29',
      'assignment_list' => $essay->id(),
    ], 'Calculate Schedule');

    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('Essay');
    $url = parse_url($this->getUrl());
    $this->assertStringEndsWith('/node/' . $essay->id(), $url['path']);
    parse_str($url['query'] ?? '', $query);
    $this->assertSame([
      'start_date' => '2026-03-01',
      'due_date' => '2026-03-29',
      'process' => 'planning',
    ], $query);
  }

}
