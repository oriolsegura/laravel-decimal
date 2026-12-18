# Eloquent database integration

The database workflow runs the same Eloquent suite against SQLite, MySQL 8.4,
MariaDB 11.4, and PostgreSQL 17 on PHP 8.2 / Laravel 11 and PHP 8.6 / Laravel 13.
After the workflow first reports on GitHub, add `Database Integration passed`
to the required status checks in the `dev` and `master` rulesets.

## Storage recommendations

- **Portable exact round trips.** Use a text column large enough for the
  expanded fixed-point value. Eloquent stores Decimal's canonical string and
  hydrates it without floating-point conversion. Choose native exact numeric
  columns when you need database-side numeric sorting, comparisons, or arithmetic.
- **MySQL, MariaDB, and PostgreSQL.** Use `DECIMAL(p,s)` or `NUMERIC(p,s)` with
  room for the largest integer part and the greatest fractional scale your
  application needs. The tested PDO configurations return strings, including
  any fractional padding. The Decimal caster removes padding during hydration.
  The database can round extra fractional digits at write time. MySQL and
  MariaDB in strict mode, and PostgreSQL, reject integer overflow for the
  tested column. [MySQL rounding](https://dev.mysql.com/doc/refman/8.4/en/precision-math-rounding.html) · [MariaDB DECIMAL](https://mariadb.com/docs/server/reference/data-types/numeric-data-types/decimal) · [PostgreSQL numeric types](https://www.postgresql.org/docs/17/datatype-numeric.html)
- **SQLite.** A declared `DECIMAL` column has NUMERIC affinity. SQLite may
  store a whole number as an integer and a fraction as an approximate REAL.
  With native PDO fetch types, the caster accepts the integer and rejects the
  PHP float. Converting that float to a string cannot recover precision already
  lost during storage. Use TEXT affinity for exact fractional persistence.
  [SQLite type affinity](https://www.sqlite.org/datatype3.html)

## Run locally

```bash
vendor/bin/phpunit tests/Integration/Eloquent
```

SQLite in memory is the default when `DECIMAL_TEST_DB_DRIVER` is unset.
For another engine, provision a dedicated, disposable database reserved for
this test suite. The suite creates and drops its fixture table. Enable
`pdo_mysql` or `pdo_pgsql` for the PHP CLI.

```bash
DECIMAL_TEST_DB_DRIVER=pgsql \
DECIMAL_TEST_DB_DATABASE=decimal \
DECIMAL_TEST_DB_USERNAME=decimal \
DECIMAL_TEST_DB_PASSWORD=decimal \
vendor/bin/phpunit tests/Integration/Eloquent
```

Server driver names are `mysql`, `mariadb`, and `pgsql`. The host defaults to
`127.0.0.1` and can be set with `DECIMAL_TEST_DB_HOST`. The port defaults to
`3306` for MySQL and MariaDB or `5432` for PostgreSQL and can be set with
`DECIMAL_TEST_DB_PORT`. The username defaults to `decimal`. The test account
must be able to create and drop the `decimal_test_products` fixture table.
Connection errors fail the run for the selected driver. Engine-specific cases
are skipped only when they target a different engine.
