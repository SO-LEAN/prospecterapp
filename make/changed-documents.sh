#!/bin/sh
# Prints true when one of the changed files, read on stdin one per line, is read by the documents generated from the
# code: the walls' sources, their generator, or a file every deployment reads (INFRA_SHARED in the Makefile). The dev
# apply then writes and puts them again (ADR 0238). Prints false otherwise
# Usage: git diff --name-only <range> | make/changed-documents.sh
while read -r file; do
    case $file in
        packages/core/* | apps/api/* | packages/phpstan-rules/EventStorming/* | \
        apps/front/event-storming/* | apps/front/package.json | apps/front/pnpm-lock.yaml | apps/front/Makefile | \
        .terraform-version | Makefile | make/* | .github/workflows/terraform-*.yml | .github/actions/infra-instance/*)
            echo true
            exit 0 ;;
    esac
done
echo false
