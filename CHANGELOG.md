# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added
- Comprehensive test suite: 200 tests, 19,000+ assertions, 100% line coverage
- Fuzz testing with property-based randomized inputs (roundtrip, collision, alphabet containment)
- Mutation testing with Infection (93% MSI)
- GitLab CI pipeline with multi-PHP matrix (8.2-8.4), Cobertura coverage, and Qodana analysis
- Composer scripts: `test`, `test:coverage`, `test:mutate`

### Changed
- Minimum PHP version bumped from 8.0 to 8.2
- Updated GitHub Actions to test PHP 8.2-8.4 only
- Updated CONTRIBUTING.md with quality gate requirements

### Fixed
- Bounded shuffle cache to prevent memory growth in long-running processes
- Fixed `unhash` returning `0` instead of `null` for empty input
- Fixed silent integer overflow for numbers exceeding `PHP_INT_MAX`
- Fixed cache key collision when alphabet or salt contains spaces
- Removed non-standard `trim()` in `decode()` for strict Hashids compatibility

## [1.0.0] - 2025-10-28

### Added
- Initial release
- 100% compatible with Hashids algorithm
- Shuffle caching for performance
- Native integer fast path with BCMath fallback
- Hex encoding/decoding support
- 4.7x faster than Hashids, 3.9x faster than Sqids
