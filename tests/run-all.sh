#!/usr/bin/env bash
# Runs every offline test of the compliance system and the template suites.
# PHP defaults to Local by Flywheel's binary; override with PHP=/path/to/php.
set -u
cd "$(dirname "$0")/.."
PHP="${PHP:-$HOME/Library/Application Support/Local/lightning-services/php-8.1.29+0/bin/darwin-arm64/bin/php}"
status=0
run() {
    printf '%-34s ' "$1"
    out=$("${@:2}" 2>&1); code=$?
    echo "$out" | tail -1
    [ $code -eq 0 ] || { status=1; echo "$out" | grep -E "FAIL|Fatal|Error" | head -20; }
}
run "compliance-deterministic" "$PHP" tests/compliance-deterministic.php
run "compliance-ai"            "$PHP" tests/compliance-ai.php
run "compliance-score"         "$PHP" tests/compliance-score.php
run "compliance-generate"      "$PHP" tests/compliance-generate.php
run "consistency (selftest)"   "$PHP" tests/consistency.php --selftest
run "render-templates"         "$PHP" docs/tests/render-templates.php
run "svg-upload"               "$PHP" docs/tests/svg-upload.php
run "audit-populate"           node docs/tests/audit-populate.js
exit $status
