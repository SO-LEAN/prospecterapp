#!/bin/sh
# Prints, one per line, each commit on the given deployed branch whose change the local code lacks (ADR 0107). It
# compares changes, not commits: the deployed branch receives the local one through merge commits, and its hotfixes
# come back to the local branch as cherry-picks. git log --cherry-pick only matches a hotfix with the commits made since
# the branches last parted, and a release can merge the hotfix's cherry-pick into the deployed branch before that. So
# the script matches each deployed commit by patch id against the local commits made since that commit's parent. It
# reads only the files that the deployed commit changes, with paths from the repository's root, so a long history takes
# a fraction of a second.
DEPLOYED=$1
cd "$(git rev-parse --show-toplevel)" || exit

# git log's patches, the same on every machine whatever its diff settings
PATCHES="git -c diff.noprefix=false -c diff.mnemonicPrefix=false log -p --no-merges --no-renames --no-ext-diff --no-color"

patch_ids() {
	git patch-id --stable | cut -d' ' -f1
}

local_changes_since() {
	git diff-tree --no-commit-id --name-only -r -z "$1" | xargs -0 $PATCHES HEAD --not "$1^@" --
}

is_cherry_picked() {
	local_changes_since "$1" | patch_ids | grep -qxF "$($PATCHES -1 "$1" | patch_ids)"
}

git rev-list --no-merges --right-only HEAD..."$DEPLOYED" | while read -r commit; do
	is_cherry_picked "$commit" || git log -1 --oneline "$commit"
done
