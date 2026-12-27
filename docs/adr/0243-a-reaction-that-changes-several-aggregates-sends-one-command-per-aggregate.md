# 0243. A reaction that changes several aggregates sends one command per aggregate

- Date: 2026-11-30
- Type: architecture
- Status: Accepted
- Supersedes: for a use case of a reaction that saves several aggregates in its unit, [0023](0023-tactical-ddd-in-the-core.md); for a policy that depends on nothing and returns a list of commands, [0203](0203-a-reaction-is-a-policy-that-turns-an-event-into-a-command-and-a-use-case-does-the-work.md); for the inbox item keyed by the event only, and `AlreadyApplied` that ends the invocation, [0102](0102-a-transactional-inbox-per-subscription.md); for the worker that applies an event in one unit and sorts one failure, [0101](0101-the-reactions-run-after-the-command-in-a-worker.md)
- Implemented by: `packages/core/src/SharedKernel/Application/Handler/Policy.php`, `packages/core/src/Prospecting/Application/Policy/DetachForgottenContactPolicy.php`, `packages/core/src/Prospecting/Application/Contact/DetachForgottenContact`, `packages/core/tests/Double/SynchronousEvents.php`, `packages/core/tests/Architecture/{PoliciesOnlyReadTest,CommandHandlersChangeOneAggregateTest,HandlerCode}.php`, `packages/phpstan-rules/EventStorming/ClassFactsCollector.php`, `apps/api/src/Shared/Messaging/{Reaction,PolicyReaction,CommandToSend,ReactionsFailed,IntegrationEventConsumer,Inbox,SynchronousDelivery,ConflictRetries}.php`, `apps/api/src/Shared/Persistence/DynamoUnitOfWork.php`, `apps/api/src/Shared/DependencyInjection/SubscriptionsPass.php`

## Context

ADR 0023 and ADR 0042 say that a use case changes one aggregate. The core named one exception, `PlanBookedAppointment` (ADR 0164). Yet 16 command handlers saved or removed inside a loop. Thirteen of them changed several aggregates: most were reactions that applied one fact to every aggregate it concerned (a forgotten contact leaves each organization that names it). Each aggregate was saved with its own events, but all in the reaction's one transaction. One aggregate's conflict or refusal undid the others, and the transaction's 100 writes bounded how many aggregates a fact could reach.

ADR 0203 made a policy a class without dependencies that turns an event into its command. Such a policy cannot know which aggregates an event concerns when the event does not name them.

## Decision

The maintainer chose to split these handlers, with no exception for a fact applied to several aggregates, and set the mechanism:

- **A use case changes one aggregate.** `PlanBookedAppointment` stays the exception of ADR 0164.
- **A policy may read.** Its constructor takes read model ports of its own context, the `…Retriever` interfaces of `Application/Port`, and nothing else. It reads the aggregates an event concerns and returns one command per aggregate, keyed by the aggregate's identity (`array<string, Command>`). A policy that returns one command is unchanged. `PoliciesOnlyReadTest` keeps the rule. A policy is tested alone, with its port's in-memory double.
- **The worker runs each command in its own unit.** It first asks the policy for its commands, outside any unit: a read that fails writes nothing and is thrown, so that Lambda retries the whole event. Then each command runs in its own transaction, with its own inbox item.
- **The inbox key holds the event and the aggregate.** A command per aggregate keeps `INBOX#<subscription>` / `<eventId>#<aggregateId>`. A policy's single command keeps `<eventId>`, so that the items written before stay valid. `AlreadyApplied` now skips one command, and the worker goes on with the next.
- **Failures.**
  - A conflict on one aggregate (`ConditionFailed`, `TransactionConflict`) applies that command again from its reads, three times, as before.
  - A failing command does not stop the others. The worker runs every command, then fails with what failed: one failure as it was thrown, several together as `ReactionsFailed`.
  - A deterministic failure (a refusal, an unreadable event) goes to `integration-failures`, and so do several failures when each one is deterministic. Any other failure is thrown: Lambda retries the event, and the inbox skips the commands already applied, so only the failed ones run again. `app:integration:redrive` does the same after a fix.
- **The aggregates may change between two attempts.** On a retry, the policy reads the list again. An aggregate already handled either no longer matches, or its inbox skips it. An aggregate that has matched since the first attempt is handled too. This is wanted: the reaction applies the fact to the state as it is when it runs.
- **Many aggregates.** One invocation runs the commands one after the other, within the worker's timeout (120 seconds). Beyond it, Lambda's two retries go on where the inbox stopped, then the event waits in `integration-failures` for a redrive, which goes on again. No transaction holds more than one aggregate's writes.
- **The inbox still outlives the failure queue.** An inbox item is written at the earliest on the first attempt. It lives 15 days, and an event waits 6 hours in the worker and 14 days in the failure queue at most. The key changes, not the retention.
- **`app:consistency:check`** still finds what a reaction left undone: it compares the tables' state, whatever the commands were.
- **The scenarios** (`SynchronousEvents`) run each command of a policy in its own unit, as the worker does: a failing command keeps its failure, and the others still run.
- **An architecture test** (`CommandHandlersChangeOneAggregateTest`) fails when a command handler saves or removes through one of its repositories inside a loop, directly or through a method of its own. A stored file is not an aggregate. The test lists the handlers not split yet, and fails when one of them no longer breaks the rule.
- **The walls** draw the commands of a policy that returns one per aggregate, with an uncertain link, since no aggregate may be concerned. They do not show what a policy reads: their grammar links read models to queries only (`event-storming.md`).
- **The work goes in lots.** The first lot brings the mechanism and moves `DetachForgottenContact`. The next lots move the other reactions, then `StopProspecting` and `CheckMyConnections`, and empty the test's list.

Amended on 2026-12-10: the test first saw only the writes inside a loop, and listed the handlers not split yet. The lots emptied that list, but the test never saw `PlanBookedAppointment`, which saves two aggregates one after the other. The exception lived only in the records. The test now also finds a handler that saves or removes through two of its repositories, loop or not. Its list names the handlers that change several aggregates on purpose, each with its reason, and it fails when one of them no longer does. `PlanBookedAppointment` is the only one (ADR 0164). This amendment completes the test and leaves the decision unchanged. It is a deliberate exception to ADR 0090, which keeps the records immutable.

Amended on 2026-12-10, a second time: the API's `sync` delivery still ran a command's reactions within the command's unit of work. So the API's tests checked another transaction model than the worker's and the scenarios': a failing reaction undid the command, and the 100 writes bounded the command with all its reactions. No instance uses `sync`, and the maintainer kept it for the API's tests only. `SynchronousDelivery` now runs the reactions once the outermost unit is written (`DynamoUnitOfWork::afterTheCommit()`), each command in its own unit, applied again on a conflict (`ConflictRetries`, shared with the worker). A failure is logged with its event and its reason. It leaves the command written, and the policy's other commands still run. There is still no inbox: a reaction runs once. This amendment extends the decision to the tests' delivery and leaves it unchanged otherwise. It is a deliberate exception to ADR 0090, like the one above.

## Consequences

- One aggregate's conflict or refusal no longer undoes the others, and a fact reaches any number of aggregates.
- A reaction is no longer all or nothing. Between two attempts, some aggregates have the fact and others do not yet. `app:consistency:check` shows the gap while it lasts.
- An event applied before this change by a subscription that now sends one command per aggregate comes back with no item under its new key. Its commands find nothing left to do in the state they read.
- A policy that reads needs its port's double in its test, and the API wires it by autowiring.

## Alternatives considered

The maintainer weighed two options in the ticket: split the handlers, or document the reactions that apply a fact to several aggregates as an exception. He chose the split. The mechanism (a policy that reads, a command per aggregate, the inbox key) was his decision too, as were the failure and catch-up cases it had to answer.

## Revisit when

A reaction must change several aggregates together, all or nothing: a business transaction, which a saga would then carry.
