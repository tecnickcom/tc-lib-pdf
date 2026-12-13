#!/usr/bin/env bash
#
# Prints the PHP command line options of a benchmark mode.
#
# Usage:
#   phpmode.sh MODE          options for MODE (off, opcache or jit); exit 1 when opcache is missing
#   phpmode.sh --list MODE   the modes selected by MODE (all = off opcache jit)
#
# The opcache modes disable opcache.file_update_protection so that files of a
# freshly created reference worktree are cached from the first run.

set -u

PHP_BIN=${PHP:-php}

if [ "${1:-}" = "--list" ]; then
	if [ "${2:-all}" = "all" ]; then
		echo "off opcache jit"
	else
		echo "${2}"
	fi
	exit 0
fi

has_opcache() {
	"$PHP_BIN" -d opcache.enable_cli=1 -r 'exit(function_exists("opcache_get_status") ? 0 : 1);' 2>/dev/null
}

case "${1:-off}" in
	off)
		echo "-d opcache.enable_cli=0"
		;;
	opcache)
		has_opcache || exit 1
		echo "-d opcache.enable_cli=1 -d opcache.file_update_protection=0 -d opcache.jit=disable"
		;;
	jit)
		has_opcache || exit 1
		echo "-d opcache.enable_cli=1 -d opcache.file_update_protection=0 -d opcache.jit=tracing -d opcache.jit_buffer_size=64M"
		;;
	*)
		echo "unknown mode: $1" >&2
		exit 2
		;;
esac
