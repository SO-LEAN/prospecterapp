#!/bin/sh
# Prints true when one of the changed files, read on stdin one per line, matches one of the shell patterns given as
# arguments: what the documents generated from the code read, which the Makefile lists (DOCUMENTS_SOURCES). The dev
# apply then writes and puts them again (ADR 0238). Prints false otherwise
# Usage: git diff --name-only <range> | make/changed-documents.sh <pattern>...
while read -r file; do
    for source in "$@"; do
        # shellcheck disable=SC2254 # the source is a pattern
        case $file in
            $source)
                echo true
                exit 0 ;;
        esac
    done
done
echo false
