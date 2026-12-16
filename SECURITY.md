# Security Policy

## Supported versions

| Version | Supported          |
| ------- | ------------------ |
| 1.x     | :white_check_mark: |

## Reporting a vulnerability

Please **do not report security vulnerabilities through public GitHub issues, discussions or pull requests.**

Report them privately through GitHub's private vulnerability reporting:

**[Report a vulnerability](https://github.com/renibabu3/laravel-api-response/security/advisories/new)**

Please include:

- a description of the vulnerability and its impact;
- the package, PHP and Laravel versions affected;
- steps to reproduce, or a proof of concept;
- any suggested fix, if you have one.

The maintainer aims to acknowledge reports within 7 days and will keep you informed about the fix and the release. Once a fix is released, a GitHub security advisory will be published, crediting you unless you prefer to stay anonymous.

## Security design of this package

This package formats API responses, including error responses, so it is designed to avoid leaking information:

- Messages of unexpected exceptions are never sent to clients; a generic message is used instead.
- Exception details (class, message, file, line and trace) are only added under `debug` when debugging is enabled, and **never when the application environment is `production`**, even if `APP_DEBUG` is accidentally `true`.
- Stack trace arguments are always removed from debug output.
- Model class names from `ModelNotFoundException` are not exposed in 404 responses.

If you find a way around any of these protections, please report it as described above.
