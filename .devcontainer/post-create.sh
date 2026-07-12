#!/usr/bin/env bash

set -euo pipefail

composer install --no-interaction --prefer-dist
composer validate --strict

echo "Dev Container is ready. Run 'composer check' to execute the full quality suite."
