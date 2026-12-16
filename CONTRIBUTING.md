# Contributing

Thank you for considering a contribution to **Laravel API Response**. Bug reports, documentation fixes, translations and new features are all welcome.

## Before you start

- **Bugs:** search the [existing issues](https://github.com/renibabu3/laravel-api-response/issues) first, then open a bug report with a minimal way to reproduce the problem.
- **Features:** open a feature request before writing code, so we can agree on the approach. This keeps the package small and avoids wasted work.
- **Security issues:** do **not** open a public issue. Follow the [security policy](SECURITY.md).

## Good first contributions

- Translations of the default messages: add `lang/{locale}/messages.php` (copy `lang/en/messages.php`).
- Documentation improvements and extra examples.
- Tests for edge cases you have met in real applications.

## Development setup

Requirements: PHP 8.2+ and Composer 2.

```bash
git clone https://github.com/<your-username>/laravel-api-response.git
cd laravel-api-response
composer install
```

## Checks

Every pull request must pass the same checks as CI:

```bash
composer test      # PHPUnit test suite (Orchestra Testbench)
composer analyse   # PHPStan / Larastan at the maximum level
composer lint      # Laravel Pint (PSR-12 based) in check mode
composer format    # fix code style automatically
composer check     # lint + analyse + test
```

## Coding guidelines

- Follow PSR-4 and PSR-12; Pint enforces the style, so run `composer format` before committing.
- Every PHP file starts with `declare(strict_types=1);`.
- Add or update tests for every behaviour change. Bug fixes should come with a test that fails without the fix.
- Keep static analysis clean without `@phpstan-ignore` comments or baseline entries; fix the underlying type issue instead.
- Do not add runtime dependencies beyond `illuminate/*` components without discussing it first.
- Keep public APIs backward compatible within a major version (the package follows [Semantic Versioning](https://semver.org)).
- Never expose exception details, stack traces or other sensitive data outside the debug mode guarded by `ApiResponder::shouldExposeDebugInfo()`.

## Pull request process

1. Fork the repository and create a branch from `main` (e.g. `fix/cursor-pagination-links`).
2. Make your change with tests and documentation (README and `CHANGELOG.md` under *Unreleased*).
3. Run `composer check`.
4. Open a pull request and fill in the template. Describe *why* the change is needed.
5. A maintainer will review it. Please be patient: this is a volunteer-maintained project.

## Commit messages

Use short, imperative subject lines, for example `Add Spanish translations` or `Fix links for cursor paginators`.

## License

By contributing, you agree that your contributions are licensed under the [MIT License](LICENSE).
