# Release Notes for Google OAuth

All notable changes to this project will be documented in this file.

## 2.1.0 - 2026.10.31
### Added
- Compatibility with PHP `^8.2 || ^8.3 || ^8.4 || ^8.5` and Craft CMS `^5.0.0`.
- PHPStan level 8 static analysis integration (`craftcms/phpstan`).
- Laravel Pint code styling and PSR-12 enforcement.
- Strict type declarations, parameter/return types, and model validation rules.
- Multi-version compatibility testing matrix (PHP 8.2, 8.3, 8.4, and 8.5).

### Changed
- Modernized Composer configuration with complete developer metadata and dev scripts.
- Migrated controller and service actions to return explicit `Response` types.
- Hardened OAuth parameter parsing, redirect URI handling, and null checks.

## 2.0.0 - 2026.05.13
### Initial release
- Craft 5 plugin initial release

## 1.0.0 - 2026.05.12
### Initial release
- Craft 4 plugin initial release
