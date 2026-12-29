#!/bin/sh
# Prints, one per line, each commit on the given deployed branch whose change the local code lacks (ADR 0107). It
# compares changes, not commits: the deployed branch receives the local one through merge commits, and its hotfixes
# come back to the local branch as cherry-picks.
DEPLOYED=$1

git log --oneline --no-merges --cherry-pick --right-only HEAD..."$DEPLOYED"
