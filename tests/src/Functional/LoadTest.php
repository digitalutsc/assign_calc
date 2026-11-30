<?php

namespace Drupal\Tests\assign_calc\Functional;

use Drupal\Core\Entity\Entity\EntityFormDisplay;
use Drupal\Core\Entity\Entity\EntityViewDisplay;
use Drupal\Core\Url;
use Drupal\contact\Entity\ContactForm;
use Drupal\field\Entity\FieldConfig;
use Drupal\node\Entity\NodeType;
use Drupal\paragraphs\Entity\ParagraphsType;
use Drupal\views\Entity\View;
use Drupal\Tests\BrowserTestBase;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Simple test to ensure that main page loads with module enabled.
 *
 * @group assign_calc
 */
#[RunTestsInSeparateProcesses]
class LoadTest extends BrowserTestBase {

  /**
   * Modules to enable.
   *
   * @var array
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
   * The theme to install as the default for testing.
   *
   * Defaults to the install profile's default theme, if it specifies any.
   *
   * @var string
   */
  protected $defaultTheme = 'stark';

  /**
   * A user with permission to administer site configuration.
   *
   * @var \Drupal\user\UserInterface
   */
  protected $user;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->user = $this->drupalCreateUser(['administer site configuration']);
    $this->drupalLogin($this->user);
  }

  /**
   * Tests that the home page loads with a 200 response.
   */
  public function testLoad() {
    $this->drupalGet(Url::fromRoute('<front>'));
    $this->assertSession()->statusCodeEquals(200);
  }

  /**
   * Tests that the optional body field and the displays using it install.
   *
   * Drupal 11 core no longer ships the node body field storage, so the module
   * provides it as optional config together with everything that needs it.
   */
  public function testBodyFieldInstalled() {
    $this->assertNotNull(FieldConfig::loadByName('node', 'assignment', 'body'));
    $this->assertNotNull(EntityFormDisplay::load('node.assignment.default'));
    $this->assertNotNull(EntityViewDisplay::load('node.assignment.default'));
    $this->assertNotNull(EntityViewDisplay::load('node.assignment.teaser'));
  }

  /**
   * Tests the configuration the module installs.
   */
  public function testConfigInstalled() {
    $this->assertNotNull(NodeType::load('assignment'));
    $this->assertNotNull(ParagraphsType::load('step'));
    $steps = FieldConfig::loadByName('node', 'assignment', 'field_steps');
    $this->assertNotNull($steps);
    $this->assertSame('entity_reference_revisions', $steps->getType());
    foreach (['field_step_name', 'field_percent_time_for_step', 'field_resources'] as $field_name) {
      $this->assertNotNull(FieldConfig::loadByName('paragraph', 'step', $field_name), $field_name);
    }
    $this->assertTrue(FieldConfig::loadByName('paragraph', 'step', 'field_step_name')->isRequired());
    $this->assertNotNull(View::load('assignments_library'));
    $this->assertNotNull(ContactForm::load('assignment_planner_feedback'));
  }

  /**
   * Tests that the module uninstalls and takes its own config with it.
   */
  public function testUninstall() {
    $this->container->get('module_installer')->uninstall(['assign_calc']);
    $this->rebuildContainer();

    $this->assertNull(NodeType::load('assignment'));
    $this->assertNull(ParagraphsType::load('step'));
    $this->drupalGet('assignment-planner');
    $this->assertSession()->statusCodeEquals(404);
  }

}
