<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Attribute\HasNamedArguments;
use Symfony\Component\Validator\Constraints\Choice;
use Symfony\Component\Validator\Constraints\ChoiceValidator;

/**
 * Choice constraint.
 */
#[Constraint(
  id: 'Choice',
  label: new TranslatableMarkup('Choice', options: ['context' => 'Validation']),
)]
class ChoiceConstraint extends Choice {

  /**
   * Constructs a ChoiceConstraint.
   *
   * The messages are set before the parent constructor, which only replaces
   * them when the options have their own. They are not redeclared as
   * properties, because their type differs between the supported Symfony
   * versions.
   *
   * @param mixed ...$arguments
   *   The options as named arguments, or as an array, as passed by Drupal
   *   versions before 11.3.
   */
  #[HasNamedArguments]
  public function __construct(mixed ...$arguments) {
    $this->minMessage = 'You must select at least %limit choice.|You must select at least %limit choices.';
    $this->maxMessage = 'You must select at most %limit choice.|You must select at most %limit choices.';
    parent::__construct(...$arguments);
  }

  /**
   * {@inheritdoc}
   */
  public function validatedBy(): string {
    return ChoiceValidator::class;
  }

}
