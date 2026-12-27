# 0038. One database per bounded context

- Date: 2026-10-15
- Status: Accepted, the databases became tables by [0048](0048-dynamodb-one-table-per-context-on-ministack.md)
- Implemented by: `apps/api/config/packages/doctrine.yaml`, the Doctrine repositories of `apps/api/src/<Context>/Persistence`, `apps/api/tests/Architecture/DatabasePerContextTest.php`

## Context

The bounded contexts (0030, 0031) shared one SQLite database: nothing kept a query from joining the tables of two contexts. The user wanted a schema per context to segment the data. SQLite has no schemas (`ATTACH DATABASE` comes closest, and Doctrine DBAL 4 neither supports nor emulates schemas on SQLite). The user plans SQLite for local development and DynamoDB in production.

## Decision

- Each context of the API (Accounts, PersonalData, Prospecting) has its own database, with its own Doctrine connection and entity manager (`accounts`, `personal_data`, `prospecting`); locally a SQLite file each (`var/<context>_<env>.db`), configured by `<CONTEXT>_DATABASE_URL`.
- A repository receives the entity manager of its context by name (`$prospectingEntityManager`); nothing outside the persistence adapters reaches a database. `DatabasePerContextTest` guards both.
- The schema is still generated from the mapping (0016), per entity manager.

Amended on 2026-12-10: each context's store now has its own shape too. Since ADR 0048 a context's database is a table, and each table carries only the indexes its context uses, with a stream only when its context publishes (`apps/api/config/tables.json`, amendment of ADR 0048). This amendment is a deliberate exception to ADR 0090, which keeps the records immutable: it was chosen over a new record.

Amended on 2026-12-10: the code keeps two contexts' tables apart, not the store. Since ADR 0048 the databases are DynamoDB tables in one account and one region, and one `TransactWriteItems` can write to several of them. So the first consequence below no longer holds as written: nothing in DynamoDB stops a transaction across two contexts. Two checks keep the rule. `tests/Architecture/TablePerContextTest` (which replaced `DatabasePerContextTest`) fails when a context's persistence receives another context's `Table`. Before anything is sent, `CommitOutbox` refuses a commit that publishes events in two contexts (ADR 0098, 0100). Neither refuses a write to two tables that publishes nothing: that rests on the first check alone. The table per context was kept after two other splits were weighed on 2026-12-08:

- One table for the whole application, single-table design's default: a context's boundary would no longer show in what is injected, so no test could guard it, and a context moved to its own service would not take its table with it.
- One table per aggregate: defensible, as a read almost always targets one item type and a command changes one aggregate. It lost on operations: about 17 tables, streams and triggers instead of 7, and every index migration repeated on each of them. The unit that moves to its own service is the context, not the aggregate.

Cost does not decide between the options: the tables are billed per request, and no alarm is set per table. This amendment is a deliberate exception to ADR 0090, which keeps the records immutable: it was chosen over a new record.

## Consequences

- No join, foreign key or transaction across two contexts: the rule of 0030 (one aggregate per use case, contexts linked by identity) is now physical.
- Each context can move to another store on its own: a DynamoDB adapter per repository, behind the same ports of the core, without touching the other contexts.
- Three databases to create and reset (`make db`, `ApiTestCase`).
- The queries written for SQL (`pageProspectedBy`: a search on the corporate name or the email, newest first) will need another design on DynamoDB (keys and indexes chosen for these accesses).

## Alternatives considered

- A prefix of the table names per context in one database: a convention nothing enforces.
- PostgreSQL and its schemas: a database server to run, against 0016 and the DynamoDB target.
- `ATTACH DATABASE` of SQLite: not supported by Doctrine.

## Revisit when

- The first context moves to DynamoDB in production: its Doctrine repositories get a DynamoDB counterpart, and the local SQLite stays for development.
