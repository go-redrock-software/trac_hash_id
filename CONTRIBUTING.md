# Contributing

Contributions are welcome! Here's how you can help.

## Reporting Bugs

Open an issue with:
- PHP version and OS
- Minimal code to reproduce the problem
- Expected vs actual behavior

## Pull Requests

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/my-change`)
3. Make your changes
4. Run the tests: `composer install && vendor/bin/phpunit`
5. Ensure all tests pass (including compatibility tests against `hashids/hashids`)
6. Commit and push your branch
7. Open a pull request

## Development Setup

```bash
git clone https://github.com/trac/hash-id.git
cd hash-id
composer install
vendor/bin/phpunit
```

## Guidelines

- Maintain 100% backward compatibility with the Hashids algorithm
- All changes must pass the existing test suite
- Add tests for new functionality
- Keep performance in mind — run `php benchmark.php` before and after changes
- Follow PSR-12 coding style

## Running Benchmarks

```bash
php benchmark.php
```

## License

By contributing, you agree that your contributions will be licensed under the MIT License.
