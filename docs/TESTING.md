# Testing Documentation for SIKADIS

## Overview

This document describes the testing strategy and implementation for SIKADIS (Sistem Informasi Kedisiplinan). All tests follow SPBE (Perpres 95/2018) compliance requirements.

## Table of Contents

1. [Test Structure](#test-structure)
2. [Running Tests](#running-tests)
3. [Test Coverage](#test-coverage)
4. [SPBE Compliance Tests](#spbe-compliance-tests)
5. [Test Data](#test-data)
6. [Best Practices](#best-practices)

## Test Structure

```
tests/
├── TestCase.php              # Base test class with helper methods
├── Unit/
│   └── Models/
│       ├── UserTest.php      # User model tests
│       ├── PegawaiTest.php   # Pegawai model tests
│       └── ...               # Other model tests
├── Feature/
│   ├── SpbeComplianceTest.php    # SPBE compliance tests
│   ├── Auth/
│   │   └── AuthenticationTest.php
│   └── ...
└── fixtures/                 # Test fixtures and sample data
```

## Running Tests

### Run All Tests

```bash
# Using Artisan
php artisan test

# Using PHPUnit directly
./vendor/bin/phpunit

# Using Pest (if installed)
./vendor/bin/pest
```

### Run Specific Test Suites

```bash
# Run only unit tests
php artisan test --testsuite=Unit

# Run only feature tests
php artisan test --testsuite=Feature

# Run specific test file
php artisan test tests/Unit/Models/UserTest.php

# Run specific test method
php artisan test --filter=it_can_create_a_user
```

### Run with Coverage

```bash
# Generate coverage report
./vendor/bin/phpunit --coverage-html coverage

# Run with coverage (requires Xdebug or PCOV)
php artisan test --coverage

# Minimum coverage threshold
php artisan test --coverage --min=70
```

## Test Coverage

### Required Coverage Areas

| Component | Minimum Coverage | Notes |
|-----------|-----------------|-------|
| Models | 90% | All relationships, scopes, accessors |
| Controllers | 80% | All endpoints tested |
| Middleware | 100% | All middleware paths |
| Services | 85% | Business logic tested |
| Validations | 100% | All rules tested |

### Current Coverage Status

Run the following to check current coverage:

```bash
php artisan test --coverage --coverage-text
```

## SPBE Compliance Tests

### Soft Delete Tests

- [x] All models with soft deletes can be soft deleted and restored
- [x] Deleted records remain in database with deleted_at timestamp
- [x] Soft deleted records do not appear in normal queries
- [x] Soft deleted records can be restored

**Test File:** `tests/Feature/SpbeComplianceTest.php`

### Audit Log Tests

- [x] All CRUD operations create audit log entries
- [x] Audit logs contain all required fields (user_id, ip, action, old_values, new_values)
- [x] Audit logs have data classification
- [x] Audit logs have retention period set

**Test File:** `tests/Feature/SpbeComplianceTest.php`

### Timezone Tests

- [x] Timestamps are in Asia/Jakarta timezone
- [x] All datetime operations use correct timezone

**Test File:** `tests/Feature/SpbeComplianceTest.php`

### Data Residency Tests

- [x] All data is stored in Indonesia
- [x] Database configuration verified for data residency

**Test File:** `tests/Feature/SpbeComplianceTest.php`

### API Response Tests

- [x] All API responses include X-Request-ID header
- [x] Response headers follow SPBE guidelines

**Test File:** `tests/Feature/SpbeComplianceTest.php`

## Test Data

### Factories

All models have corresponding factories:

- `UserFactory`
- `PegawaiFactory`
- `JabatanFactory`
- `UnitKerjaFactory`
- `PangkatGolonganFactory`
- `AttendanceFactory`
- `EventFactory`
- `EventAttendanceFactory`
- `AuditLogFactory`

### Seeders

Available seeders for test data:

```bash
# Run all seeders
php artisan db:seed

# Run specific seeders
php artisan db:seed --class=JabatanSeeder
php artisan db:seed --class=UnitKerjaSeeder
php artisan db:seed --class=PangkatGolonganSeeder
php artisan db:seed --class=UserSeeder
php artisan db:seed --class=PegawaiSeeder
```

## Best Practices

### Writing Tests

1. **Use descriptive test names**: Test names should clearly describe what is being tested.
   ```php
   /** @test */
   public function it_can_soft_delete_a_pegawai(): void
   ```

2. **Follow AAA pattern**: Arrange, Act, Assert
   ```php
   // Arrange
   $pegawai = Pegawai::factory()->create();

   // Act
   $pegawai->delete();

   // Assert
   $this->assertSoftDeleted($pegawai);
   ```

3. **Use RefreshDatabase trait**: Ensures clean state for each test
   ```php
   use RefreshDatabase;
   ```

4. **Use factories for test data**: Don't hardcode data
   ```php
   $user = User::factory()->create();
   ```

5. **Test both positive and negative cases**:
   ```php
   public function it_allows_access_with_valid_credentials() { ... }
   public function it_denies_access_with_invalid_credentials() { ... }
   ```

### SPBE Compliance Test Checklist

When adding new features, ensure these tests are added:

- [ ] Soft delete functionality tests
- [ ] Audit log creation tests for all CRUD operations
- [ ] PII encryption tests
- [ ] Timezone verification tests (Asia/Jakarta)
- [ ] Data residency verification
- [ ] X-Request-ID header verification

### Performance Testing

For performance-critical operations:

```php
/** @test */
public function it_loads_attendance_within_acceptable_time(): void
{
    $start = microtime(true);

    $attendance = Attendance::with('pegawai')->get();

    $duration = microtime(true) - $start;

    $this->assertLessThan(0.2, $duration, 'Query took too long');
}
```

## Continuous Integration

### GitHub Actions Example

```yaml
name: Tests

on: [push, pull_request]

jobs:
  test:
    runs-on: ubuntu-latest

    services:
      mysql:
        image: mysql:8.0
        env:
          MYSQL_ROOT_PASSWORD: root
          MYSQL_DATABASE: test
        ports:
          - 3306:3306

    steps:
    - uses: actions/checkout@v2

    - name: Setup PHP
      uses: shivammathur/setup-php@v2
      with:
        php-version: '8.3'

    - name: Install Dependencies
      run: composer install -q --no-ansi --no-interaction --no-scripts --no-progress --prefer-dist

    - name: Run Migrations
      run: php artisan migrate --force

    - name: Run Tests
      run: php artisan test --coverage --min=70

    - name: Check Code Style
      run: ./vendor/bin/pint --test
```

## Troubleshooting

### Common Issues

1. **Tests failing with "Database not found"**
   ```bash
   php artisan migrate --database=testing
   ```

2. **Tests failing with "Class not found"**
   ```bash
   composer dump-autoload
   ```

3. **Coverage not generating**
   - Ensure Xdebug or PCOV is installed
   ```bash
   pecl install pcov
   ```

4. **Memory issues with large datasets**
   ```php
   // In phpunit.xml or test file
   ini_set('memory_limit', '512M');
   ```

## Support

For questions or issues related to testing:

1. Check existing tests for examples
2. Review SPBE compliance requirements in `/research/spbe-compliance.md`
3. Consult the project specification in `/research/project-spec.md`

---

**Document Version:** 1.0
**Last Updated:** March 2026
**SPBE Compliance:** Perpres 95/2018
