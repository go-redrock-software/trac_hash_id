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
4. Run the full test suite and ensure everything passes:
   ```bash
   composer test
   composer test:coverage
   composer test:mutate
   ```
5. Ensure compatibility tests against `hashids/hashids` still pass
6. Commit and push your branch
7. Open a pull request

## Development Setup

```bash
git clone https://github.com/trac/hash-id.git
cd hash-id
composer install
```

## Quality Gates

All PRs must meet these thresholds:

- **Unit tests**: All passing (`composer test`)
- **Code coverage**: 100% line coverage (`composer test:coverage`)
- **Mutation score**: 93%+ MSI (`composer test:mutate`)

## Available Commands

| Command | Description |
|---|---|
| `composer test` | Run PHPUnit test suite |
| `composer test:coverage` | Run tests with coverage report |
| `composer test:mutate` | Run Infection mutation testing |
| `php benchmark.php` | Run performance benchmarks |

## Guidelines

- Maintain 100% backward compatibility with the Hashids algorithm
- All changes must pass the existing test suite
- Add tests for new functionality
- Keep performance in mind — run `php benchmark.php` before and after changes
- Follow PSR-12 coding style

## License

By contributing, you agree that your contributions will be licensed under the MIT License.
