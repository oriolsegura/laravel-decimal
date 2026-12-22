#!/usr/bin/env bash

set -euo pipefail

cd "$(dirname "$0")/.."

PHP_VERSIONS=("8.2" "8.3" "8.4" "8.5" "8.6")
LARAVEL_VERSIONS=("11" "12" "13")

LOG_FILE="$PWD/test-matrix.log"

# Colors
RED='\033[0;31m'
GREEN='\033[0;32m'
CYAN='\033[0;36m'
GRAY='\033[0;90m'
BOLD='\033[1m'
RESET='\033[0m'

PASSED=0
FAILED=0
CURRENT=0
TOTAL=0
RESULTS=()

START_TIME=$SECONDS

# Reset log file
: > "$LOG_FILE"

# Determine whether a combination is supported
is_supported() {
    case "$1:$2" in
        8.2:13|8.5:11|8.6:11|8.6:12) return 1 ;;
        *) return 0 ;;
    esac
}

# Calculate total combinations
for PHP in "${PHP_VERSIONS[@]}"; do
    for LARAVEL in "${LARAVEL_VERSIONS[@]}"; do
        if is_supported "$PHP" "$LARAVEL"; then
            TOTAL=$((TOTAL + 1))
        fi
    done
done

printf "${BOLD}oriolsegura/laravel-decimal — Compatibility Matrix${RESET}\n"
printf "${GRAY}%s combinations to test${RESET}\n\n" "$TOTAL"

for PHP in "${PHP_VERSIONS[@]}"; do

    printf "${CYAN}BUILD${RESET} | PHP %s ... " "$PHP"

    {
        printf "\n========================================\n"
        printf "Building PHP %s image\n" "$PHP"
        printf "========================================\n"
    } >> "$LOG_FILE"

    BUILD_SUCCESS=true

    if docker build \
        --build-arg PHP_VERSION="$PHP" \
        -f docker/testing.Dockerfile \
        -t "laravel-decimal-test:$PHP" . \
        >> "$LOG_FILE" 2>&1
    then
        printf "${GREEN}OK${RESET}\n"
    else
        printf "${RED}FAILED${RESET}\n"
        BUILD_SUCCESS=false
    fi

    for LARAVEL in "${LARAVEL_VERSIONS[@]}"; do

        if ! is_supported "$PHP" "$LARAVEL"; then
            continue
        fi

        CURRENT=$((CURRENT + 1))
        TESTBENCH=$((LARAVEL - 2))
        LABEL="PHP $PHP / Laravel $LARAVEL"
        TEST_START=$SECONDS

        printf "${GRAY}[%02d/%02d]${RESET} %-25s ... " \
            "$CURRENT" "$TOTAL" "$LABEL"

        {
            printf "\n========================================\n"
            printf "%s\n" "$LABEL"
            printf "========================================\n"
        } >> "$LOG_FILE"

        if [[ "$BUILD_SUCCESS" == false ]]; then
            printf "${RED}BLOCKED${RESET} (build failed)\n"

            RESULTS+=("${RED}BLOCKED${RESET} | $LABEL (build failed)")
            FAILED=$((FAILED + 1))

            continue
        fi

        if docker run --rm \
            -v "$PWD:/source:ro" \
            -v laravel-decimal-composer-cache:/tmp/composer-cache \
            -e COMPOSER_CACHE_DIR=/tmp/composer-cache \
            -e COMPOSER_ROOT_VERSION=dev-main \
            -e LARAVEL_VERSION="$LARAVEL" \
            -e TESTBENCH_VERSION="$TESTBENCH" \
            "laravel-decimal-test:$PHP" \
            bash -euo pipefail -c '
                tar -C /source \
                    --exclude=./vendor \
                    --exclude=./.git \
                    --exclude=./composer.lock \
                    --exclude=./test-matrix.log \
                    --exclude=./coverage-report \
                    -cf - . | tar -xf - -C /app

                composer remove --dev \
                    laravel/pint \
                    infection/infection \
                    --no-update

                composer require --dev \
                    "laravel/framework:^${LARAVEL_VERSION}.0" \
                    "orchestra/testbench:^${TESTBENCH_VERSION}.0" \
                    --no-update

                # Allow legacy dependencies for Laravel 11.
                if [ "$LARAVEL_VERSION" = "11" ]; then
                    composer config policy.advisories.block false
                fi

                composer update \
                    --prefer-dist \
                    --prefer-stable \
                    --no-interaction

                vendor/bin/phpunit --no-coverage
            ' >> "$LOG_FILE" 2>&1
        then
            DURATION=$((SECONDS - TEST_START))

            printf "${GREEN}PASS${RESET} ${GRAY}(%ss)${RESET}\n" \
                "$DURATION"

            RESULTS+=("${GREEN}PASS${RESET} | $LABEL ${GRAY}(${DURATION}s)${RESET}")
            PASSED=$((PASSED + 1))
        else
            DURATION=$((SECONDS - TEST_START))

            printf "${RED}FAIL${RESET} ${GRAY}(%ss)${RESET}\n" \
                "$DURATION"

            RESULTS+=("${RED}FAIL${RESET} | $LABEL ${GRAY}(${DURATION}s)${RESET}")
            FAILED=$((FAILED + 1))
        fi

    done

    printf "\n"

done

TOTAL_DURATION=$((SECONDS - START_TIME))

printf "${BOLD}========== RESULTS ==========${RESET}\n\n"

printf '%b\n' "${RESULTS[@]}"

printf "\n"
printf "${GREEN}Passed:  %s${RESET}\n" "$PASSED"
printf "${RED}Failed:  %s${RESET}\n" "$FAILED"
printf "Total:   %s\n" "$TOTAL"
printf "Time:    %dm %02ds\n" \
    "$((TOTAL_DURATION / 60))" \
    "$((TOTAL_DURATION % 60))"

printf "${GRAY}Log:     %s${RESET}\n" "$LOG_FILE"

if (( FAILED > 0 )); then
    exit 1
fi

exit 0
