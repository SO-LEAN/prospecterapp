include ../../make/common.mk ../../make/aws.mk ../../make/mutation.mk

.PHONY: install test mutation mutation-spa mutation-event-storming mutation-spa-shards mutation-event-storming-shards lint lint-event-storming fix build api-types event-storming-page e2e shell package release release-documents

##@ Front
install: ## Install the pnpm dependencies of the front
	@echo "Front/Installing pnpm dependencies..."
	@$(NODE) pnpm install

# a targeted run transforms every module it loads again instead of reading Vitest's module cache
# (node_modules/.vitest-cache): a stale entry once kept a broken component green. A full run keeps the cache
WITHOUT_THE_MODULE_CACHE = --fsModuleCache=false

test: ## Run the tests of the front (Vitest); FILTER= a test file by its path or a part of it, read without Vitest's module cache; PROJECTS= only these Vitest projects (spa, tools, event-storming); FAIL_FAST=1 stops at the first failure; TEST_WORKERS= the workers (a number or a share of the processors; by default, one processor fewer than the container has)
	@$(NODE) pnpm test --reporter=dot --silent=passed-only $(foreach project,$(PROJECTS),--project $(project)) $(if $(FAIL_FAST),--bail=1) $(if $(TEST_WORKERS),--maxWorkers=$(TEST_WORKERS)) $(if $(FILTER),$(WITHOUT_THE_MODULE_CACHE) '$(FILTER)')

# the files a generator wrote and nobody changed since (mutation/generated-files): the router's tree, and the shadcn
# components still as shadcn wrote them, whose class names no test reads
GENERATED_FILES = $(shell grep -v -e '^#' -e '^$$' mutation/generated-files)
# the code of the front a branch may change and a test may protect: neither the tests nor the generated files
MUTATED_CODE = 'src/*.ts' 'src/*.tsx' ':!*.test.ts' ':!*.test.tsx' ':!*.d.ts' ':!src/test/*' $(foreach file,$(GENERATED_FILES),':!$(file)')
# the event storming's generator, mutated apart, its tests in a Stryker of their own (stryker.event-storming.json): they
# never share a VM worker with the SPA's (ADR 0210). It leaves out generate.ts, which only reads and writes the files
# that check-event-storming checks, and the walls built before the tests of the page's script (docs/architecture/tests.md)
MUTATED_GENERATOR = 'event-storming/*.ts' ':!*.test.ts' ':!event-storming/generate.ts' ':!event-storming/test/*'
# Stryker reads no git diff: the hunks of the added lines become its ranges, <file>:<first>-<last>, comma separated
ADDED_LINE_RANGES = $(call ADDED_LINES,$(1)) | awk '/^\+\+\+ b\// { file = substr($$0, 7) } \
	/^@@/ { split(substr($$3, 2), new, ","); count = new[2] == "" ? 1 : new[2]; \
	if (count > 0) { printf "%s%s:%d-%d", separator, file, new[1], new[1] + count - 1; separator = "," } }'
# the ranges of the files a shard mutates (SHARD=<i>/<n>, make/mutation.mk), none when it has no file
SHARD_RANGES = files=$$($(call FILES_OF_SHARD,$(call ADDED_LINES,$(1)))); test -z "$$files" || $(call ADDED_LINE_RANGES,$$files)

# Stryker runs one test runner per processor of the container, one fewer beyond four: 2 in a worktree, whose node
# container has 2 processors and 2 GB (docker-compose.agents.yml). MUTATION_WORKERS=<n> runs n runners, and gives the
# container n processors and n + 1 GB: 4 runners within 2 GB were killed in their first run
STRYKER = $(if $(MUTATION_WORKERS),NODE_CPUS=$(MUTATION_WORKERS) NODE_MEMORY=$$(($(MUTATION_WORKERS) + 1))g) $(NODE) pnpm exec stryker run $(if $(MUTATION_WORKERS),--concurrency $(MUTATION_WORKERS))

mutation: ## Mutate the lines the branch adds in src and in the event storming's generator since BASE (origin/dev), killed by the tests of Vitest; list the survivors; MUTATION_WORKERS= the test runners (one per processor of the container by default)
	@$(MAKE) mutation-spa
	@$(MAKE) mutation-event-storming

# each report Stryker writes (stryker.config.json, stryker.event-storming.json), removed before its run: a run mutating
# nothing reads no former one
mutation-spa: ## Mutate the lines the branch adds in src since BASE (origin/dev), killed by the tests of Vitest; list the survivors; SHARD=<i>/<n> the i-th of n shares of the files
	@rm -f reports/mutation.json
	@ranges=$$($(call SHARD_RANGES,$(MUTATED_CODE))); \
	if [ -n "$$ranges" ]; then $(STRYKER) --mutate "$$ranges"; else $(call NO_ADDED_LINE,src); fi

mutation-event-storming: ## Mutate the lines the branch adds in the event storming's generator since BASE (origin/dev), killed by its tests; list the survivors; SHARD=<i>/<n> the i-th of n shares of the files
	@rm -f reports/mutation-event-storming.json
	@ranges=$$($(call SHARD_RANGES,$(MUTATED_GENERATOR))); \
	if [ -n "$$ranges" ]; then $(STRYKER) stryker.event-storming.json --mutate "$$ranges"; else $(call NO_ADDED_LINE,event-storming); fi

# a line of the SPA costs the mutation far more than a line of the core: its mutants run the tests that render the SPA,
# and every one of them crosses a line of its shell. The sidebar's 233 lines took 23 min in one job, 5 min 30 s of it
# for the tests' first run. So the SPA takes a shard per 50 added lines, at most 6
mutation-spa-shards: MUTATION_LINES_PER_SHARD = 50
mutation-spa-shards: MUTATION_MAX_SHARDS = 6
mutation-spa-shards: ## Print how many shards the CI mutates the SPA in, from the lines the branch adds since BASE (origin/dev): one per 50 lines, at most 6
	@$(call SHARDS_OF,$(call ADDED_LINES,$(MUTATED_CODE)))

mutation-event-storming-shards: ## Print how many shards the CI mutates the event storming's generator in, from the lines the branch adds since BASE (origin/dev)
	@$(call SHARDS_OF,$(call ADDED_LINES,$(MUTATED_GENERATOR)))

# TypeScript checks the whole project: the types of a file depend on the others
lint: ## Check the code of the front: Biome, TypeScript; FILTER= paths of the project, for Biome
	@$(NODE) sh -c 'pnpm exec biome check $(or $(FILTER),.) && pnpm typecheck'

# the generator's own TypeScript configuration (event-storming/tsconfig.json), which leaves the SPA out
lint-event-storming: ## Check the code of the event storming's generator: Biome, TypeScript
	@$(NODE) sh -c 'pnpm exec biome check event-storming && pnpm exec tsc --noEmit --project event-storming'

fix: ## Fix the style of the code of the front: Biome and its rules; FILTER= paths of the project
	@$(NODE) pnpm exec biome check --write $(or $(FILTER),.)

build: ## Build the front for production (TypeScript, Vite)
	@$(NODE) pnpm build

api-types: ## Generate the types of the API from its OpenAPI contract (src/shared/api/schema.d.ts)
	@$(NODE) pnpm api:types

event-storming-page: ## Write every context's wall from the document of the models: DOCUMENT=<file>, a path of the front; CONTEXT= one context only
	@test -n "$(DOCUMENT)" || { echo "make event-storming-page DOCUMENT=<file> [CONTEXT=<context>]"; exit 1; }
	@$(NODE) node event-storming/generate.ts $(DOCUMENT) public/docs/event-storming ../../docs/event-storming $(CONTEXT)

# Playwright runs in its official image, in the network of the stack, the local hosts resolved to its nginx (by its
# /etc/hosts for Node, by STACK_ADDRESS for Chromium, playwright.config.ts): on the network of the host, its Chromium
# would drop its requests each time a function starts its container there (net::ERR_NETWORK_CHANGED). The nginx of the stack of this checkout (ADR 0116): its network and its address
NGINX = $(shell $(DC) ps -q nginx 2>/dev/null)
E2E_NETWORK = $(if $(NGINX),$(shell docker inspect -f '{{range $$name, $$network := .NetworkSettings.Networks}}{{$$name}}{{end}}' $(NGINX)))
NGINX_IP = $(if $(NGINX),$(shell docker inspect -f '{{range .NetworkSettings.Networks}}{{.IPAddress}}{{end}}' $(NGINX)))
# in a worktree, bounded as the containers of its stack: two Chromium took 1.7 GB and five processors
E2E_BOUNDS = $(if $(IN_WORKTREE),--cpus=4 --memory=3g)

e2e: ## Run the Playwright journeys against the running stack; E2E_WORKERS= the journeys at once (2), E2E_ARGS= of Playwright, E2E_RESULTS= the folder of its report; FAILED=1 those that failed last (in that folder), FAIL_FAST=1 stops at the first failure
	@ip=$(NGINX_IP); test -n "$$ip" || { echo "No nginx in the stack of this checkout: is it running (make start)?"; exit 1; }; \
	docker run --rm --init --ipc=host $(STACK_CGROUP) $(E2E_BOUNDS) --network $(E2E_NETWORK) $(foreach host,prospecter api.prospecter static.prospecter,--add-host $(host).localhost:$$ip) -e STACK_ADDRESS=$$ip \
		-u $(UID):$(GID) -e HOME=/tmp -e npm_config_update_notifier=false -e PUBLIC_PORT -e E2E_WORKERS -e E2E_RESULTS -e CI $(if $(E2E_RUN),-e E2E_RUN=$(E2E_RUN)) -v $(CURDIR):/work -w /work mcr.microsoft.com/playwright:v1.66.1-noble npx playwright test $(if $(FAILED),--last-failed) $(if $(FAIL_FAST),--max-failures=1) $(E2E_ARGS)

shell: ## Open a shell in the Node container
	@$(NODE) sh

package: ## Package the front in build/front at the root (ADR 0066)
	@$(NODE) sh -c 'pnpm install --frozen-lockfile --silent && pnpm build --outDir ../../build/front --emptyOutDir'

release: ## Put the front's build at the root of an instance's bucket, which serves it at once, and tag the files the new build does not use, which the bucket removes 30 days later (ADR 0066)
	@test "$(origin INSTANCE)" = "command line" -a -f $(INFRA_INSTANCE).env || { echo "Usage: make release INSTANCE=<dev|prod|...> (make release-front at the root), on the command line"; exit 1; }
	@test -f $(ROOT)/build/front/index.html || { echo "No build to put: make package (make package-front at the root) first"; exit 1; }
	@$(AWS_CLI_RUN) -v $(ROOT):/src -w /src --entrypoint sh $(AWS_CLI_IMAGE) apps/front/script/release $(INSTANCE)

release-documents: ## Put the documents generated from the code (make event-storming at the root) under the docs/ folder of an instance's bucket (ADR 0238)
	@test "$(origin INSTANCE)" = "command line" -a -f $(INFRA_INSTANCE).env || { echo "Usage: make release-documents INSTANCE=<dev|prod|...>, on the command line"; exit 1; }
	@test -f public/docs/event-storming/index.html || { echo "No documents to put: make event-storming at the root first"; exit 1; }
	@$(AWS_CLI_RUN) -v $(ROOT):/src -w /src --entrypoint sh $(AWS_CLI_IMAGE) apps/front/script/documents $(INSTANCE)

include ../../make/infra.mk
