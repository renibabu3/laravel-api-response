<?php

declare(strict_types=1);

namespace ReniBabu\ApiResponse\Tests\Feature;

use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;
use Illuminate\Validation\ValidationException;
use ReniBabu\ApiResponse\Facades\ApiResponse;
use ReniBabu\ApiResponse\Tests\TestCase;

final class ValidationErrorsTest extends TestCase
{
    public function test_validation_error_from_an_array(): void
    {
        $response = ApiResponse::validationError(['email' => ['The email field is required.']]);

        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame(
            [
                'success' => false,
                'message' => 'Validation failed',
                'errors' => ['email' => ['The email field is required.']],
            ],
            $this->body($response),
        );
    }

    public function test_validation_error_from_a_message_bag(): void
    {
        $bag = new MessageBag(['name' => ['The name field is required.']]);

        $this->assertSame(
            ['name' => ['The name field is required.']],
            $this->body(ApiResponse::validationError($bag))['errors'],
        );
    }

    public function test_validation_error_from_a_validator(): void
    {
        $validator = Validator::make(['email' => 'not-an-email'], ['email' => 'required|email']);
        $validator->fails();

        $this->assertSame(
            ['email' => ['The email field must be a valid email address.']],
            $this->body(ApiResponse::validationError($validator))['errors'],
        );
    }

    public function test_validation_error_from_a_validation_exception_keeps_its_status(): void
    {
        $exception = ValidationException::withMessages(['code' => ['Invalid code.']])->status(400);

        $response = ApiResponse::validationError($exception);

        $this->assertSame(400, $response->getStatusCode());
        $this->assertSame(['code' => ['Invalid code.']], $this->body($response)['errors']);
    }

    public function test_validation_error_with_a_custom_message(): void
    {
        $response = ApiResponse::validationError(['email' => ['Taken.']], 'Please fix the highlighted fields');

        $this->assertSame('Please fix the highlighted fields', $this->body($response)['message']);
    }
}
