# Benchmarking Decimal

Install the development dependencies and run the suite from the repository root.

```bash
composer install
composer benchmark
```

Construction benchmarks measure parsing and normalization. Division-only
benchmarks use preconstructed Decimal operands. End-to-end benchmarks measure
construction and division together for equivalent fixed-point and scientific
literals. Scientific notation still expands into fixed point before arithmetic.

```bash
composer benchmark -- benchmarks/ConstructionBenchmark.php
composer benchmark -- --filter=benchRepresentativeAutomatic
composer benchmark -- --filter='benchExtreme(Automatic|Explicit)' --variant='power of five 1800'
```

Save a baseline before changing the implementation, then rerun the same cases.

```bash
composer benchmark -- --tag=baseline
composer benchmark -- --ref=baseline --tag=candidate
vendor/bin/phpbench report --ref=baseline --ref=candidate --report=benchmark_compare
vendor/bin/phpbench report --ref=baseline --report=aggregate --output=json > .phpbench/baseline.json
```

Tagged runs are stored as XML under `.phpbench/storage/`. For a local
configuration, copy `phpbench.json` to `phpbench.local.json` and pass
`--config=phpbench.local.json` after the Composer argument separator.

The aggregate report's `mode` estimates the most typical wall-clock time per
revolution from seven timed iterations, each preceded by a warm-up. It differs
from an arithmetic mean or median. The suite uses fewer revolutions for
expensive adversarial cases. `rstdev` measures dispersion within a run. Judge
changes against a baseline and repeat noisy cases under comparable load. Use
the same PHP, BCMath, and PHPBench versions, machine, configuration, and filters,
including any `--revs` override.

`mem_peak` is the mean of the PHP-tracked peaks reported by
`memory_get_peak_usage()` in the iteration workers. These peaks include
bootstrap, fixture setup, warm-up, and the timed batch. Process RSS and the
incremental allocation of one Decimal call require separate measurements.
Division fixtures use the requested calculation scale for explicit comparisons.
A result's normalized scale can be smaller if trailing fractional zeros are removed.
