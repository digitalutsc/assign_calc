<?php

namespace Drupal\Tests\assign_calc\Functional;

use Drupal\node\Entity\Node;
use Drupal\node\NodeInterface;
use Drupal\paragraphs\Entity\Paragraph;
use Drupal\Tests\BrowserTestBase;
use Drupal\user\Entity\Role;
use Drupal\user\RoleInterface;

/**
 * Base class for assign_calc browser tests.
 */
abstract class AssignCalcTestBase extends BrowserTestBase {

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
   * Revokes permissions from anonymous users.
   *
   * Installing the node module grants "access content" to anonymous and
   * authenticated users (node.install).
   *
   * @param string[] $permissions
   *   The permissions to revoke.
   */
  protected function revokeAnonymous(array $permissions): void {
    $role = Role::load(RoleInterface::ANONYMOUS_ID);
    foreach ($permissions as $permission) {
      $role->revokePermission($permission);
    }
    $role->save();
  }

  /**
   * Grants permissions to anonymous users.
   *
   * @param string[] $permissions
   *   The permissions to grant.
   */
  protected function grantAnonymous(array $permissions): void {
    $role = Role::load(RoleInterface::ANONYMOUS_ID);
    foreach ($permissions as $permission) {
      $role->grantPermission($permission);
    }
    $role->save();
  }

  /**
   * Creates an assignment node.
   *
   * @param string $title
   *   The title.
   * @param array $steps
   *   Step names keyed by nothing, or [name => percent] pairs.
   * @param bool $published
   *   Whether the node is published.
   * @param string|null $body
   *   The body text, or NULL for none.
   *
   * @return \Drupal\node\NodeInterface
   *   The saved node.
   */
  protected function createAssignment(string $title, array $steps = [], bool $published = TRUE, ?string $body = NULL): NodeInterface {
    $paragraphs = [];
    foreach ($steps as $key => $value) {
      [$name, $percent] = is_int($key) ? [$value, 10] : [$key, $value];
      $paragraph = Paragraph::create([
        'type' => 'step',
        'field_step_name' => $name,
        'field_percent_time_for_step' => $percent,
      ]);
      $paragraph->save();
      $paragraphs[] = $paragraph;
    }
    $values = [
      'type' => 'assignment',
      'title' => $title,
      'status' => $published ? NodeInterface::PUBLISHED : NodeInterface::NOT_PUBLISHED,
      'field_steps' => $paragraphs,
    ];
    if ($body !== NULL) {
      $values['body'] = $body;
    }
    $node = Node::create($values);
    $node->save();
    return $node;
  }

}
