<?php

declare(strict_types=1);

namespace ReniBabu\ApiResponse\Tests\Feature;

use InvalidArgumentException;
use ReniBabu\ApiResponse\ApiResponder;
use ReniBabu\ApiResponse\Contracts\ResponseFormatter;
use ReniBabu\ApiResponse\Facades\ApiResponse;
use ReniBabu\ApiResponse\Tests\Fixtures\JSendFormatter;
use ReniBabu\ApiResponse\Tests\TestCase;
use stdClass;

final class ConfigurationTest extends TestCase
{
    public function test_response_keys_can_be_renamed(): void
    {
        config(['api-response.keys' => [
            'success' => 'ok',
            'message' => 'msg',
            'data' => 'result',
            'errors' => 'problems',
        ]]);

        $this->assertSame(
            ['ok' => true, 'msg' => 'Success', 'result' => ['id' => 1]],
            $this->body(ApiResponse::success(['id' => 1])),
        );
        $this->assertSame(
            ['ok' => false, 'msg' => 'Validation failed', 'problems' => ['name' => ['Required.']]],
            $this->body(ApiResponse::validationError(['name' => ['Required.']])),
        );
    }

    public function test_keys_set_to_null_are_omitted(): void
    {
        config(['api-response.keys.success' => null]);

        $this->assertSame(['message' => 'Success', 'data' => null], $this->body(ApiResponse::success()));
    }

    public function test_status_code_can_be_included_in_the_body(): void
    {
        config(['api-response.keys.status_code' => 'code']);

        $this->assertSame(
            ['success' => false, 'code' => 404, 'message' => 'Resource not found'],
            $this->body(ApiResponse::notFound()),
        );
    }

    public function test_missing_key_configuration_falls_back_to_defaults(): void
    {
        // e.g. an older published config file that only lists some keys.
        config(['api-response.keys' => ['data' => 'payload']]);

        $this->assertSame(
            ['success' => true, 'message' => 'Success', 'payload' => 1],
            $this->body(ApiResponse::success(1)),
        );
    }

    public function test_default_messages_can_be_configured_as_plain_strings(): void
    {
        config(['api-response.messages.created' => 'Record stored']);

        $this->assertSame('Record stored', $this->body(ApiResponse::created())['message']);
    }

    public function test_default_messages_are_translated(): void
    {
        $this->app['translator']->addLines(
            ['messages.success' => 'Operación exitosa', 'messages.not_found' => 'Recurso no encontrado'],
            'es',
            'api-response',
        );
        $this->app->setLocale('es');

        $this->assertSame('Operación exitosa', $this->body(ApiResponse::success())['message']);
        $this->assertSame('Recurso no encontrado', $this->body(ApiResponse::notFound())['message']);
        // Untranslated messages fall back to English.
        $this->assertSame('Conflict', $this->body(ApiResponse::conflict())['message']);
    }

    public function test_package_translations_are_loaded(): void
    {
        $this->assertSame('Resource not found', __('api-response::messages.not_found'));
    }

    public function test_json_encoding_options_are_configurable(): void
    {
        // By default (like Laravel) non-ASCII characters are escaped, e.g. as é.
        $escaped = substr((string) json_encode('Café'), 1, -1);
        $default = (string) ApiResponse::success('Café')->getContent();
        $this->assertStringContainsString($escaped, $default);
        $this->assertStringNotContainsString('Café', $default);

        config(['api-response.json_options' => JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES]);

        $content = (string) ApiResponse::success(['name' => 'Café', 'url' => 'https://example.com/a'])->getContent();
        $this->assertStringContainsString('Café', $content);
        $this->assertStringContainsString('https://example.com/a', $content);
    }

    public function test_a_custom_formatter_can_replace_the_envelope(): void
    {
        $responder = $this->freshResponderWithFormatter(JSendFormatter::class);

        $this->assertSame(['status' => 'success', 'data' => ['id' => 1]], $this->body($responder->success(['id' => 1])));
        $this->assertSame(
            ['status' => 'fail', 'data' => ['email' => ['Invalid.']]],
            $this->body($responder->validationError(['email' => ['Invalid.']])),
        );
        $this->assertSame(
            ['status' => 'error', 'message' => 'Internal server error'],
            $this->body($responder->serverError()),
        );
    }

    public function test_an_invalid_formatter_is_rejected_with_a_clear_message(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('must implement ['.ResponseFormatter::class.']');

        $this->freshResponderWithFormatter(stdClass::class);
    }

    private function freshResponderWithFormatter(string $class): ApiResponder
    {
        config(['api-response.formatter' => $class]);
        $this->app->forgetInstance(ResponseFormatter::class);
        $this->app->forgetInstance(ApiResponder::class);

        return $this->responder();
    }
}
