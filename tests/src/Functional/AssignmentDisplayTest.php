<?php

namespace Drupal\Tests\assign_calc\Functional;

use Drupal\node\Entity\Node;
use Drupal\paragraphs\Entity\Paragraph;
use Drupal\Tests\BrowserTestBase;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that assignment nodes render without PHP warnings.
 *
 * The node preprocess hook adds the attributes the planner's JavaScript reads.
 * PHP warnings raised while the site renders a page fail browser tests, so
 * these tests also cover "Undefined array key" warnings in that hook.
 *
 * @group assign_calc
 */
#[RunTestsInSeparateProcesses]
class AssignmentDisplayTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'assign_calc',
    'paragraphs',
    'entity_reference_revisions',
    'node',
    'menu_ui',
    'views',
    'ds',
    'contact',
    'text',
    'datetime',
    'field',
    'path',
  ];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * The minimal profile, so the module's own body storage is used.
   *
   * Drupal 11's "testing" profile ships a text_long node.body storage, which
   * no real site has (node's body storage and the article recipe both create
   * text_with_summary). The module's text_with_summary body field doesn't fit
   * it, so saving an assignment there fails. The minimal profile has no body
   * storage, as on a site that installs this module.
   *
   * @var string
   */
  protected $profile = 'minimal';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->drupalLogin($this->drupalCreateUser(['access content']));
  }

  /**
   * Tests an assignment with steps: every step gets its attributes.
   */
  public function testAssignmentWithSteps() {
    $steps = [];
    foreach (['Choose a topic', 'Research', 'Write'] as $delta => $name) {
      $step = Paragraph::create([
        'type' => 'step',
        'field_step_name' => $name,
        'field_percent_time_for_step' => [20, 30, 50][$delta],
      ]);
      $step->save();
      $steps[] = $step;
    }
    $node = Node::create([
      'type' => 'assignment',
      'title' => 'Essay',
      'body' => 'Plan your essay.',
      'field_steps' => $steps,
    ]);
    $node->save();

    $this->drupalGet($node->toUrl());
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->responseContains('assign_calc="body"');
    $this->assertSession()->responseContains('assign_calc="steps"');
    foreach ([0, 1, 2] as $delta) {
      $this->assertSession()->responseContains('assign_calc_step="' . $delta . '"');
    }
    $this->assertSession()->responseNotContains('assign_calc_step="3"');
  }

  /**
   * Tests an assignment with no steps and no body.
   */
  public function testAssignmentWithoutSteps() {
    $node = Node::create([
      'type' => 'assignment',
      'title' => 'Empty assignment',
    ]);
    $node->save();

    $this->drupalGet($node->toUrl());
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('Empty assignment');
    $this->assertSession()->responseNotContains('assign_calc_step=');
  }

}
