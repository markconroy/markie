<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints\Isin;
use Symfony\Component\Validator\Constraints\IsinValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Exception\UnexpectedValueException;

/**
 * Isin constraint.
 */
final class IsinConstraintValidator extends IsinValidator {

  /**
   * {@inheritdoc}
   */
  public function validate(mixed $value, Constraint $constraint): void {
    if (!$constraint instanceof Isin) {
      throw new UnexpectedTypeException($constraint, Isin::class);
    }

    if (NULL === $value || '' === $value) {
      return;
    }

    if (!\is_scalar($value) && !$value instanceof \Stringable) {
      throw new UnexpectedValueException($value, 'string');
    }

    $value = strtoupper($value);

    if (Isin::VALIDATION_LENGTH !== \strlen($value)) {
      $this->context->buildViolation($constraint->message)
        ->setParameter('{{ value }}', $this->formatValue($value))
        ->setCode(Isin::INVALID_LENGTH_ERROR)
        ->addViolation();

      return;
    }

    if (!preg_match(Isin::VALIDATION_PATTERN, $value)) {
      $this->context->buildViolation($constraint->message)
        ->setParameter('{{ value }}', $this->formatValue($value))
        ->setCode(Isin::INVALID_PATTERN_ERROR)
        ->addViolation();

      return;
    }

    if (!$this->isCorrectChecksum($value)) {
      $this->context->buildViolation($constraint->message)
        ->setParameter('{{ value }}', $this->formatValue($value))
        ->setCode(Isin::INVALID_CHECKSUM_ERROR)
        ->addViolation();
    }
  }

  /**
   * Validates the ISIN checksum using a Luhn-based algorithm.
   *
   * Adapted from https://github.com/djmarland/isin — Symfony's ISIN validator
   * uses typed data validation which causes a fatal error in Drupal.
   */
  private function isCorrectChecksum($input) {
    $characters = str_split($input);
    // Convert all characters to numbers (ints).
    foreach ($characters as $i => $char) {
      // Intval at base 36 also converts letters to numbers.
      $characters[$i] = intval($char, 36);
    }

    // Pull out the checkDigit.
    $checkDigit = array_pop($characters);

    // Put the string back together.
    $number = implode('', $characters);
    $expectedCheckDigit = $this->getCheckDigit($number);

    return ($checkDigit === $expectedCheckDigit);
  }

  /**
   * Calculates the Luhn check digit for an ISIN number.
   *
   * @param string $input
   *   The input number string.
   *
   * @return int
   *   The check digit.
   */
  private function getCheckDigit($input) {
    // This method performs the luhn algorithm
    // to obtain a check digit.
    $input = (string) $input;

    // First split up the string.
    $numbers = str_split($input);

    // Even digit count: second group is multiplied (p=0).
    // Odd digit count: first group is multiplied (p=1).
    $p = count($numbers) % 2;
    // Run through each number.
    foreach ($numbers as $i => $num) {
      $num = (int) $num;
      // Every positional number needs to be multiplied by 2.
      if ($p % 2) {
        $num = $num * 2;
        // If the result was more than 9
        // add the individual digits.
        $num = array_sum(str_split($num));
      }
      $numbers[$i] = $num;
      $p++;
    }

    // Get the total value of all the digits.
    $sum = array_sum($numbers);

    // Get the remainder when dividing by 10.
    $mod = $sum % 10;

    // Subtract from 10.
    $rem = 10 - $mod;

    // Mod from 10 to catch if the result was 0.
    $digit = $rem % 10;

    return $digit;
  }

}
