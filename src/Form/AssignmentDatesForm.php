<?php

namespace Drupal\assign_calc\Form;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\node\NodeInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Implements an assignment form.
 */
class AssignmentDatesForm extends FormBase {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Constructs an assignment form object.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager) {
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('entity_type.manager')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'assignment_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    date_default_timezone_set('America/Los_Angeles');
    $date = date('Y-m-d');
    $form['date_start'] = [
      '#type' => 'date',
      '#default_value' => $date,
      '#title' => $this->t('Date you will begin the assignment:'),
    ];
    $form['date_due'] = [
      '#type' => 'date',
      '#title' => $this->t('Date the assignment is due:'),
    ];

    // Published assignments the user can view, by title. An entity query
    // works on every database and table prefix, and leaves out unpublished
    // drafts (the assignments library view lists published ones only, too).
    $storage = $this->entityTypeManager->getStorage('node');
    $nids = $storage->getQuery()
      ->accessCheck(TRUE)
      ->condition('type', 'assignment')
      ->condition('status', NodeInterface::PUBLISHED)
      ->sort('title')
      ->sort('nid')
      ->execute();
    $list = [];
    foreach ($storage->loadMultiple($nids) as $nid => $node) {
      $list[$nid] = $node->label();
    }
    $form['type_options'] = [
      '#type' => 'value',
      '#value' => $list,
    ];
    $form['assignment_list'] = [
      '#type' => 'select',
      '#title' => $this
        ->t('Type of assignment:'),
      '#options' => $form['type_options']['#value'],
      '#attributes' => ['class' => ['form-control select-assignment-list']],
    ];
    $form['actions']['#type'] = 'actions';
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Calculate Schedule'),
      '#button_type' => 'primary',
      '#attributes' => ['class' => ['utsc-btn']],
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    if ($form_state->getValue('date_due') <= $form_state->getValue('date_start')) {
      $form_state->setErrorByName('date_due', $this->t('The Due date must be more than Start date.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // phpcs:ignore -- Line exceeds 80 characters; contains 195 characters
    // $this->messenger()->addStatus($this->t('Your schedule is from @number1 to @number2', ['@number1' => $form_state->getValue('date_start'), '@number2' => $form_state->getValue('date_due')]));
    $params['query'] = [
      'start_date' => $form_state->getValue('date_start'),
      'due_date' => $form_state->getValue('date_due'),
      'process' => 'planning',
    ];
    $assign = $form_state->getValue('assignment_list');
    // Echo ("Asd");.
    $form_state->setRedirectUrl(Url::fromUri("internal:/node/$assign", $params));
  }

}
