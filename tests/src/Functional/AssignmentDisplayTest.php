<?php

namespace Drupal\Tests\assign_calc\Functional;

use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests how assignment nodes are rendered.
 *
 * The node and field preprocess hooks add the attributes the planner's
 * JavaScript reads, and the page attachments hook adds the planner library.
 * PHP warnings raised while the site renders a page fail browser tests, so
 * these tests also cover "Undefined array key" warnings in those hooks.
 *
 * @group assign_calc
 */
#[RunTestsInSeparateProcesses]
class AssignmentDisplayTest extends AssignCalcTestBase {

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->grantAnonymous(['access content']);
  }

  /**
   * Tests an assignment with steps: every step gets its attributes.
   */
  public function testAssignmentWithSteps() {
    $node = $this->createAssignment('Essay', [
      'Choose a topic' => 20,
      'Research' => 30,
      'Write' => 50,
    ], TRUE, 'Plan your essay.');

    $this->drupalGet($node->toUrl());
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('Plan your essay.');
    $this->assertSession()->responseContains('assign_calc="body"');
    $this->assertSession()->responseContains('assign_calc="steps"');
    $this->assertSession()->elementsCount('css', '[assign_calc="step"]', 3);
    foreach ([0, 1, 2] as $delta) {
      $this->assertSession()->elementExists('css', '[assign_calc="step"][assign_calc_step="' . $delta . '"]');
    }
    $this->assertSession()->elementNotExists('css', '[assign_calc_step="3"]');
    // Steps are rendered in order.
    $this->assertSession()->elementTextContains('css', '[assign_calc_step="0"]', 'Choose a topic');
    $this->assertSession()->elementTextContains('css', '[assign_calc_step="2"]', 'Write');
  }

  /**
   * Tests the field preprocess hook: step fields are marked by field name.
   */
  public function testStepFieldsHaveAttributes() {
    $node = $this->createAssignment('Lab report', ['Experiment' => 40]);

    $this->drupalGet($node->toUrl());
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->elementExists('css', '[assign_calc="field_step_name"]');
    $this->assertSession()->elementTextContains('css', '[assign_calc="field_step_name"]', 'Experiment');
    $this->assertSession()->elementExists('css', '[assign_calc="field_percent_time_for_step"]');
    $this->assertSession()->elementTextContains('css', '[assign_calc="field_percent_time_for_step"]', '40');
  }

  /**
   * Tests an assignment with no steps and no body.
   */
  public function testAssignmentWithoutSteps() {
    $node = $this->createAssignment('Empty assignment');

    $this->drupalGet($node->toUrl());
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('Empty assignment');
    $this->assertSession()->elementNotExists('css', '[assign_calc="step"]');
    $this->assertSession()->responseNotContains('assign_calc_step=');
  }

  /**
   * Tests that the planner library is attached to assignment pages.
   */
  public function testLibraryAttachedToAssignment() {
    $node = $this->createAssignment('Essay', ['Write']);

    $this->drupalGet($node->toUrl());
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->responseContains('assign_calc/css/basic.css');
    $this->assertSession()->responseContains('assign_calc/js/script.js');
    $this->assertSession()->responseContains('assign_calc/js/atc.min.js');
  }

  /**
   * Tests that other content gets neither the library nor the attributes.
   */
  public function testOtherContentUnaffected() {
    NodeType::create(['type' => 'page', 'name' => 'Basic page'])->save();
    $page = Node::create(['type' => 'page', 'title' => 'About']);
    $page->save();

    $this->drupalGet($page->toUrl());
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('About');
    $this->assertSession()->responseNotContains('assign_calc/js/script.js');
    $this->assertSession()->responseNotContains('assign_calc=');
  }

}
