#!/bin/sh
# Removes the stacks of this repository's checkouts that no longer exist (ADR 0116). A worktree removed without
# `make down`, by a tool for instance, leaves its Compose project behind: its containers, its networks, its volumes,
# and the functions its MiniStack ran. Each leftover network keeps a subnet from Docker's address pools, and the
# journeys fail once the pools run out.
#
# A checkout is gone when `git worktree list` no longer lists it, or lists it but its directory no longer exists (a
# locked worktree never becomes prunable).
#
# Only a container tells which checkout a project comes from: its labels hold the checkout's directory (`working_dir`)
# and the Compose files it was started with (`config_files`). A project with containers is removed when:
#   - every container was started from this repository's files, in a directory that no longer exists and that git no
#     longer lists as a checkout: `<dir>/docker-compose.yml` with `<dir>/docker-compose.agents.yml` (a worktree) or
#     `<dir>/docker-compose.host.yml` (a main checkout). Another clone's directory still exists: its stack stays;
#   - and at least one container runs a service of the stack, or a `prospecter-*` image. So another repository's
#     deleted directory with Compose files of the same names never matches.
# The script then removes the functions of the project's MiniStack, its containers with their anonymous volumes, any
# container still attached to its networks, the networks and the volumes.
#
# A network or a volume holds only the project's name. A project with no container left (a network that a
# `docker compose run --rm` created, for instance) could belong to any repository on the machine:
#   - its networks are removed when no container is attached to them and the project is not a live checkout's.
#     They hold no data, and Compose creates them again when a project needs them. Docker refuses to remove a network
#     that a container joined meanwhile. A Compose project caught between creating its network and creating its
#     containers can still lose its network: running the command again recovers;
#   - its volumes stay, and the script names them so that they can be removed by hand.
# The caches that the checkouts share (the arguments) always stay.
#
# The script prints what it removed on stdout, and what it kept on stderr. DRY_RUN=1 lists what the script would
# remove and removes nothing.
set -eu
root=$1
shift
tab=$(printf '\t')
shared_caches=$(printf '%s\n' "$@")
stack_services='php node nginx ministack ministack-test lambda-deploy'

# the live checkouts: those that git lists and whose directory exists
listed=$(git -C "$root" worktree list --porcelain | sed -n 's/^worktree //p' | while read -r dir; do
	[ ! -e "$dir" ] || printf '%s\n' "$dir"
done)
# a live checkout's project name, as Compose derives it from the checkout's directory
listed_projects=$(printf '%s\n' "$listed" | while read -r dir; do
	basename "$dir" | tr '[:upper:]' '[:lower:]' | sed 's/[^a-z0-9_-]//g; s/^[_-]*//'
done)
containers=$(docker ps -a --filter label=com.docker.compose.project --format \
	'{{.Label "com.docker.compose.project"}}	{{.Label "com.docker.compose.project.working_dir"}}	{{.Label "com.docker.compose.project.config_files"}}	{{.Label "com.docker.compose.service"}}	{{.Image}}' \
	| sort -u)

is_listed_project() {
	printf '%s\n' "$listed_projects" | grep -qxF "$1"
}

comes_from_removed_checkout() {
	dir=$1
	files=$2
	case $files in
		"$dir/docker-compose.yml,$dir/docker-compose.agents.yml" | "$dir/docker-compose.yml,$dir/docker-compose.host.yml") ;;
		*) return 1 ;;
	esac
	! printf '%s\n' "$listed" | grep -qxF "$dir" && [ ! -e "$dir" ]
}

runs_the_stack() {
	case $2 in prospecter-*) return 0 ;; esac
	case " $stack_services " in *" $1 "*) return 0 ;; esac
	return 1
}

# prints "kept" when a container does not come from a removed checkout, "stack" when one runs the stack
judge_containers() {
	printf '%s\n' "$containers" | while IFS=$tab read -r project dir files service image; do
		[ "$project" = "$1" ] || continue
		comes_from_removed_checkout "$dir" "$files" || echo kept
		! runs_the_stack "$service" "$image" || echo stack
	done
}

is_removed_checkout_stack() {
	! is_listed_project "$1" || return 1
	verdicts=$(judge_containers "$1")
	! printf '%s\n' "$verdicts" | grep -qx kept && printf '%s\n' "$verdicts" | grep -qx stack
}

without_shared_caches() {
	grep -vxF -e "$shared_caches" || true
}

project_volumes() {
	docker volume ls -q --filter "label=com.docker.compose.project=$1" | without_shared_caches
}

project_networks() {
	docker network ls --filter "label=com.docker.compose.project=$1" --format '{{.Name}}'
}

# the functions a MiniStack runs carry its host name, not the project's (STACK_FUNCTIONS in the Makefile)
project_functions() {
	for container in $(docker ps -aq --filter "label=com.docker.compose.project=$1"); do
		docker ps -aq --filter "label=ministack.instance=$(docker inspect -f '{{.Config.Hostname}}' "$container"):4566"
	done
}

count() {
	printf '%s\n' "$1" | grep -c . || true
}

listing() {
	printf '%s\n' "$1" | sed '/^$/d' | paste -sd' ' -
}

# each removal prints what Docker removed, and says on stderr what it kept
remove_containers() {
	printf '%s\n' "$@" | xargs -r docker rm -f -v || true
}

remove_networks() {
	for network in $1; do
		remove_containers "$(docker ps -aq --filter "network=$network")" >/dev/null
		if docker network rm "$network" >/dev/null; then echo "$network"; else echo "Kept $network: still in use" >&2; fi
	done
}

remove_volumes() {
	for volume in $1; do
		if docker volume rm "$volume" >/dev/null; then echo "$volume"; else echo "Kept $volume: still in use" >&2; fi
	done
}

# prints what it removed, and fails when it removed nothing
remove_stack() {
	functions=$(project_functions "$1")
	stack_containers=$(docker ps -aq --filter "label=com.docker.compose.project=$1")
	networks=$(project_networks "$1")
	volumes=$(project_volumes "$1")
	if [ -z "${DRY_RUN:-}" ]; then
		functions=$(remove_containers "$functions")
		stack_containers=$(remove_containers "$stack_containers")
		networks=$(remove_networks "$networks")
		volumes=$(remove_volumes "$volumes")
	fi
	[ -n "$functions$stack_containers$networks$volumes" ] || return 1
	echo "$verb $1: containers: $(count "$stack_containers"), functions: $(count "$functions")," \
		"networks: $(listing "$networks"), volumes: $(listing "$volumes")"
}

# an empty network that no container of its project is left to explain
unused_networks() {
	for network in $(project_networks "$1"); do
		[ -n "$(docker ps -aq --filter "network=$network")" ] || echo "$network"
	done
}

# a network that a container joins meanwhile stays: Docker refuses to remove it
remove_empty_networks() {
	for network in $1; do
		if docker network rm "$network" >/dev/null; then echo "$network"; else echo "Kept $network: still in use" >&2; fi
	done
}

# sets lone_networks to the networks it removed
remove_lone_networks() {
	lone_networks=$(unused_networks "$1")
	[ -n "${DRY_RUN:-}" ] || [ -z "$lone_networks" ] || lone_networks=$(remove_empty_networks "$lone_networks")
	[ -z "$lone_networks" ] || echo "$verb $1's empty networks: $(listing "$lone_networks")"
}

verb=$([ -n "${DRY_RUN:-}" ] && echo "Would remove" || echo "Removed")
projects=$(printf '%s\n' "$containers" | cut -f1 | sort -u | sed '/^$/d')
removed=0
empty_networks=0
for project in $projects; do
	if is_removed_checkout_stack "$project" && remove_stack "$project"; then
		removed=$((removed + 1))
	fi
done

without_container=$({
	docker network ls --filter label=com.docker.compose.project --format '{{.Label "com.docker.compose.project"}}'
	docker volume ls -q --filter label=com.docker.compose.project | without_shared_caches \
		| xargs -r docker volume inspect -f '{{index .Labels "com.docker.compose.project"}}'
} | sort -u | grep -vxF -e "$projects" -e "$listed_projects" || true)
for project in $without_container; do
	remove_lone_networks "$project"
	empty_networks=$((empty_networks + $(count "$lone_networks")))
	volumes=$(project_volumes "$project")
	[ -z "$volumes" ] || echo "Kept $project: no container is left to show which checkout it came from." \
		"Remove it by hand: docker volume rm $(listing "$volumes")" >&2
done

stacks_phrase=$([ "$removed" -eq 1 ] && echo "1 stack left by a removed checkout" || echo "$removed stacks left by removed checkouts")
networks_phrase=$([ "$empty_networks" -eq 1 ] && echo "1 empty network" || echo "$empty_networks empty networks")
if [ "$removed" -eq 0 ] && [ "$empty_networks" -eq 0 ]; then
	echo "Nothing to remove: no stack belongs to a removed checkout, and no network is empty."
elif [ "$empty_networks" -eq 0 ]; then
	echo "$verb $stacks_phrase."
elif [ "$removed" -eq 0 ]; then
	echo "$verb $networks_phrase; no stack belongs to a removed checkout."
else
	echo "$verb $stacks_phrase and $networks_phrase."
fi
