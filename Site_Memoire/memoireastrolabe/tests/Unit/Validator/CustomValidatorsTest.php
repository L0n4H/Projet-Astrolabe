<?php

namespace App\Tests\Unit\Validator;

use App\Validator\ContainsLessThanString;
use App\Validator\ContainsLessThanStringValidator;
use App\Validator\Password;
use App\Validator\PasswordValidator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Violation\ConstraintViolationBuilderInterface;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

class CustomValidatorsTest extends TestCase
{
    public function testCustomConstraintsResolveTheirValidators(): void
    {
        self::assertSame(ContainsLessThanStringValidator::class, (new ContainsLessThanString())->validatedBy());
        self::assertSame(PasswordValidator::class, (new Password())->validatedBy());
    }

    public function testContainsLessThanStringAcceptsTwoCharactersAndIgnoresEmptyValues(): void
    {
        $context = $this->createMock(ExecutionContextInterface::class);
        $context->expects(self::never())->method('buildViolation');

        $validator = new ContainsLessThanStringValidator();
        $validator->initialize($context);
        $constraint = new ContainsLessThanString();

        $validator->validate('ab', $constraint);
        $validator->validate('', $constraint);
        $validator->validate(null, $constraint);
    }

    public function testContainsLessThanStringReportsTooShortValuesAndRejectsWrongConstraints(): void
    {
        $constraint = new ContainsLessThanString();
        $this->assertViolation(
            new ContainsLessThanStringValidator(),
            $constraint,
            'x'
        );

        $this->expectException(UnexpectedTypeException::class);
        (new ContainsLessThanStringValidator())->validate('ab', new Password());
    }

    public function testPasswordRequiresUppercaseDigitAndEightCharacters(): void
    {
        $constraint = new Password();
        $this->assertViolation(new PasswordValidator(), $constraint, 'short');

        $context = $this->createMock(ExecutionContextInterface::class);
        $context->expects(self::never())->method('buildViolation');
        $validator = new PasswordValidator();
        $validator->initialize($context);
        $validator->validate('Abcd1234', $constraint);
        $validator->validate('', $constraint);
        $validator->validate(null, $constraint);
    }

    public function testPasswordValidatorRejectsWrongConstraint(): void
    {
        $this->expectException(UnexpectedTypeException::class);
        (new PasswordValidator())->validate('Abcd1234', new ContainsLessThanString());
    }

    private function assertViolation(object $validator, Constraint $constraint, string $value): void
    {
        $builder = $this->createMock(ConstraintViolationBuilderInterface::class);
        $builder->expects(self::once())
            ->method('setParameter')
            ->with('{{ string }}', $value)
            ->willReturnSelf();
        $builder->expects(self::once())->method('addViolation');

        $context = $this->createMock(ExecutionContextInterface::class);
        $context->expects(self::once())
            ->method('buildViolation')
            ->with($constraint->message)
            ->willReturn($builder);

        $validator->initialize($context);
        $validator->validate($value, $constraint);
    }
}
