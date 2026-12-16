# Changelog

All notable changes to `renibabu3/laravel-api-response` are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.0.0] - Unreleased

Initial release. Supports Laravel 12 and 13 on PHP 8.2 – 8.5 (Laravel 13 requires PHP 8.3+).

### Added

- `ApiResponder` service with `success`, `created`, `accepted`, `noContent`, `error`, `badRequest`, `unauthorized`, `forbidden`, `notFound`, `conflict`, `validationError`, `tooManyRequests`, `serverError` and a generic `respond` method for any 2xx, 4xx or 5xx status code.
- `ApiResponse` facade and auto-discovered service provider and alias.
- Validation error responses from arrays, `MessageBag`, `Validator` and `ValidationException` instances.
- Automatic pagination support for length-aware, simple and cursor paginators, with `meta` and `links`.
- Laravel API Resource support, including resource collections, `with()`, `additional()`, `withResponse()` and `preserveQuery()` / `withQuery()` on paginated collections.
- Configurable response keys (rename or omit any key, optional status code in the body).
- Configurable and translatable default messages.
- Pluggable response formatter (`ResponseFormatter` contract) for custom envelopes.
- Opt-in response macros with an optional prefix that never overwrite existing methods or macros.
- Opt-in exception rendering in the same format, with production-safe debug information.
- Macroable responder for application-specific helpers.

[Unreleased]: https://github.com/renibabu3/laravel-api-response/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/renibabu3/laravel-api-response/releases/tag/v1.0.0
