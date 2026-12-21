#!/bin/sh
# The rule of a commit's message (docs/architecture/workflow.md): a conventional type, then an imperative subject of 72
# characters at most, then a body that gives the why. The commit-msg hook checks the message being written, the CI the
# commits of a branch. The messages git writes itself need neither.
#   make/commit-subject.sh <message file>           the hook: the message git is about to commit
#   make/commit-subject.sh --commits <revisions>    the CI: each commit these revisions list (git log), merges aside
#   make/commit-subject.sh --title <title>          the CI: a pull request's title, as a commit's subject
TYPES="feat fix refactor chore docs test"
MAX_LENGTH=72
# the words a statement starts with, never an order: its determiners and its conjunctions
NOT_VERBS="the a an one each every no its their this that these those all some any my our your when if what how"
# the verbs that end like a conjugated form (-s, -ed, -ing), besides those in -ss (address, pass, process)
VERBS_LIKE_A_FORM="focus need embed proceed bring string"

# a commit that git rebase --autosquash folds into another
to_squash() {
	case $1 in
	"fixup! "* | "squash! "* | "amend! "*) return 0 ;;
	*) return 1 ;;
	esac
}

# the subjects git writes itself: a merge, a revert, the revert of a revert, a commit to squash
written_by_git() {
	case $1 in
	"Merge "* | "Revert \""* | "Reapply \""*) return 0 ;;
	*) to_squash "$1" ;;
	esac
}

has_a_type() {
	for type in $TYPES; do
		case $1 in
		"$type: "?*) return 0 ;;
		esac
	done
	return 1
}

first_word_of() {
	printf '%s' "${1#*: }" | cut -d ' ' -f 1
}

# whether the word $1 is one of the words of the list $2
is_one_of() {
	for listed in $2; do
		[ "$1" = "$listed" ] && return 0
	done
	return 1
}

is_in_the_imperative() {
	lowered=$(printf '%s' "$1" | tr '[:upper:]' '[:lower:]')
	is_one_of "$lowered" "$NOT_VERBS" && return 1
	is_one_of "$lowered" "$VERBS_LIKE_A_FORM" && return 0
	case $lowered in
	*ss) return 0 ;;
	*s | *ed | *ing) return 1 ;;
	esac
	return 0
}

length_of() {
	printf '%s' "$1" | LC_ALL=C.UTF-8 wc -m | tr -d ' '
}

# prints each rule the subject breaks, prefixed by $2
check_subject() {
	subject=$1
	prefix=$2
	written_by_git "$subject" && return 0
	breaks=0
	if ! has_a_type "$subject"; then
		echo "${prefix}the subject \"$subject\" has no conventional type: start it with one of $(echo "$TYPES" | sed 's/ /, /g'), then \": \"."
		breaks=1
	else
		word=$(first_word_of "$subject")
		if ! is_in_the_imperative "$word"; then
			echo "${prefix}the subject's first word, \"$word\", is not a verb in the imperative: write the subject as an order, as in \"fix: refuse an empty name\"."
			breaks=1
		fi
	fi
	length=$(length_of "$subject")
	if [ "$length" -gt "$MAX_LENGTH" ]; then
		echo "${prefix}the subject has $length characters, over the limit of $MAX_LENGTH."
		breaks=1
	fi
	return $breaks
}

# the message in the file $1, without the comments of git's template nor the diff that git commit --verbose shows
message_in() {
	sed '/^# -* >8 -*$/,$d' "$1" | grep -v '^#'
}

# the first line of the message $1 that is not empty
subject_of() {
	printf '%s\n' "$1" | grep -m 1 -v '^[[:space:]]*$'
}

# whether the message $1 has a line after its subject that is neither empty nor a trailer (Refs, Co-Authored-By...)
has_a_body() {
	printf '%s\n' "$1" | awk '
		/^([A-Za-z][A-Za-z0-9-]*: |Refs )/ && subject { next }
		NF && subject { found = 1 }
		NF { subject = 1 }
		END { exit !found }'
}

# prints each rule the message $1 breaks, prefixed by $2
check_commit_message() {
	subject=$(subject_of "$1")
	written_by_git "$subject" && return 0
	refused=0
	check_subject "$subject" "$2" || refused=1
	if ! has_a_body "$1"; then
		echo "${2}the message has no body: say in it why the commit is needed, after a blank line."
		refused=1
	fi
	return $refused
}

# an empty message is git's to refuse
check_message() {
	message=$(message_in "$1")
	[ -n "$(subject_of "$message")" ] || return 0
	check_commit_message "$message" "Commit refused: " && return 0
	echo "Your message is kept in $1."
	return 1
}

check_commits() {
	broken=0
	tab=$(printf '\t')
	commits=$(git log --no-merges --format="%h$tab%s" "$@") || return 1
	while IFS="$tab" read -r commit subject; do
		[ -n "$commit" ] || continue
		if to_squash "$subject"; then
			echo "Commit $commit: \"$subject\" is still to squash: git rebase --autosquash origin/dev."
			broken=1
		else
			check_commit_message "$(git log -1 --format=%B "$commit")" "Commit $commit: " || broken=1
		fi
	done <<EOF
$commits
EOF
	return $broken
}

case $1 in
--commits)
	shift
	check_commits "$@"
	;;
--title) check_subject "$2" "The pull request's title breaks the rule of a commit's subject: " ;;
*) check_message "$1" ;;
esac
