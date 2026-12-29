#!/bin/sh
# A Dependabot pull request's title that breaks the commit subject rule (make/commit-subject.sh) becomes its commit's
# subject. Dependabot cannot shorten a title, but keeps its commit's subject short (docs/architecture/workflow.md).
# Prints the new title, or nothing when the title keeps the rule. The title check runs it (pull-request-title.yml).
#   make/dependabot-title.sh <repository> <pull request> <title>
# A renaming GitHub refuses fails the script, so the check never judges a title it did not set.
set -e
repository=$1
pull_request=$2
title=$3

"$(dirname "$0")/commit-subject.sh" --title "$title" > /dev/null && exit 0
subject=$(gh api "repos/$repository/pulls/$pull_request/commits" --jq '.[-1].commit.message' | head -n 1)
gh api --method PATCH "repos/$repository/pulls/$pull_request" -f title="$subject" > /dev/null
echo "$subject"
