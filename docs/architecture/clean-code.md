# Clean code guide

The rules this project's code follows, from Robert C. Martin (*Clean Code*, *Clean Architecture*, the Clean Coders videos), applied to PHP 8.5 and TypeScript. Decision: [ADR 0022](../adr/0022-clean-code-conventions.md).

This guide is alive: rules get added and sharpened as the code is improved, iteration by iteration. Where the code does not follow a rule yet, the rule names it under **Known debt**. That list is the backlog of the next iterations.

## 1. Names

- **Reveal the intention.** A name says why it exists and how it is used. If it needs a comment, it is the wrong name. `OrganizationPossibilities::given()`, `makeRoomForThePopupAbove()`.
- **Make meaningful distinctions.** No number series (`$organization2`), no noise words (`Data`, `Info`, `Manager`, `Object`). The type does not belong in the name: `$customers`, not `$customerList`.
- **Pronounceable and searchable.** No abbreviations (`$org`, `$req`), no single letters except tiny loop counters and closure parameters read on the same line.
- **No encodings.** No Hungarian notation, no `m_` or `$str` prefixes, no `I` prefix nor `Interface` suffix on interfaces, no `Impl` on classes. The interface says the role (`OrganizationRepository`), and an implementation says its technology (`DynamoOrganizationRepository`, `InMemoryOrganizationRepository`). PHP types carry the type.
- **Named constants instead of magic values.** `MIN_SCORE = 0.5`, `MARKER_HEIGHT = 48`, `WHOLE_FRANCE`. A closed set of values is an `enum`, not strings or integers.
- **Classes are nouns, methods are verbs** (`FileStore::store()`); boolean methods read as questions (`isEmpty()`, `hasCorporateName()`).
- **One word per concept.** We say `find` for "may return nothing" and `get` for "throws when missing"; we do not mix `fetch`, `retrieve` and `get`.
- **Length follows scope.** The wider the scope, the longer and more precise the name; private helpers can be shorter than public API.
- **Use the business's words** (prospect, holding, owner), the solution's words (presenter, gateway, adapter) for technical code.
- **A delivery class carries its role** (ADR 0087): `StartProspectingController`, `OrganizationPagePresenter`, `OrganizationReader`, `ImageResourceFactory`. The command it dispatches keeps the intent's name and is never imported under an alias.
- **A property is named after its type** (`ImageResourceFactory $imageResourceFactory`, `CommandBus $commandBus`), **a repository after its collection** (`OrganizationRepository $organizations`: `$this->organizations->get($id)`, Evans), a query handler after its intent (`QueryHandler $viewOrganization`). A variable of several elements is in the plural. It is named after what the elements are here, not after the repository they come from: `$callingOrganizations = $this->organizations->withPhoneNumber(...)`.

## 2. Functions

- **Small**, then smaller. A function rarely needs more than a few lines; blocks inside `if`, `else`, `while`, `try` are one line, a call to a well-named function.
- **Do one thing**: if a part can be extracted with a name that is not a restatement, the function did more than one thing. *Extract till you drop.*
- **One level of abstraction per function**, and read top-down: each function is followed by those it calls (*stepdown rule*). `StartProspectingHandler::__invoke()` reads as a list of steps.
- **Few arguments**: zero, one, two. Three is suspicious. More needs an *argument object*. PHP named arguments make long lists readable at the call site, but they do not make them acceptable. A public method of the domain takes four parameters at most, constructors exempt (ADR 0191). `make lint` refuses a method of `*/Domain/Model` that takes more (`packages/phpstan-rules/DomainMethodsTakeFourParametersAtMostRule`, `prospecter.parameters`). An argument object groups values that go together, and its name uses the domain's words: `Gesture` (who acts, in which account, when, by hand or through an AI), `Correspondent`, `Noting`, `Task`, `CampaignBrief`, `ContactCard`. The factories of every aggregate take a `Gesture`. The exception is an actor who carries a right that its aggregate checks, and who stands for the `Gesture`: PersonalData's `Reader`, the administrator registering a member (ADR 0193).
- **A command or a query of more than three arguments is built by name.** A command or a query is itself an argument object (a readonly DTO), so its size is not the issue. The issue is position: two arguments of the same type (an email and a phone number, both `?string`) can be swapped without an error. Every argument is named once there are more than three (`new ChangeContactDetails(prospectorId: …, id: …, email: …)`). `make lint` fails otherwise (`packages/phpstan-rules/CommandsAndQueriesAreBuiltByNameRule`). For the rule, a command or a query is the class that its `<Class>Handler` handles. The tests are spared.
- **No flag arguments**: a `bool` parameter means the function does two things; write two functions, or pass an `enum` when it is a real variant.
- **No output arguments**: return a value, never modify a parameter to give a result back. A query's output port is the exception: the use case presents its answer to it, as Robert C. Martin's use cases do (ADR 0085).
- **No hidden side effects**: a function does what its name says, nothing else.
- **Command-query separation**: a method either changes state (command, returns `void`) or answers a question (query, no change), never both. A presenter receives an answer (`present()`, `void`) and is read apart.
- **Prefer exceptions to error codes.** Extract the `try/catch` body into its own function. A function that handles an error does nothing else.
- **`switch`/`match` on a type only once**, at a boundary or in a factory; elsewhere, polymorphism.

**Known debt**
- Three named constructors of value objects list their fields from what a client or another context gives, as a constructor does. They name their exception to the rule (`@phpstan-ignore prospecter.parameters`): `ExchangeFact::withStatus()` (six), `ContactSupplement::given()` and `OrganizationSupplement::given()` (five). Making them constructors would move the translation of the status, or the parsing of each part, to their callers.

## 3. Comments

- **The code explains itself.** Before writing a comment, try a name: extract a function, a variable, a constant.
- **No redundant, misleading, journal or noise comments**; no docblock that repeats the signature; no commented-out code (Git keeps history).
- **What stays, and where** (ADR 0022, amended on 2026-12-21):
  - A member's comment (a method, a property, a constant, an enum case, a function, a parameter) holds annotations only: what PHP cannot express (generics `list<Organization>`, array shapes, `class-string<T>`, `@template`) and tool directives (`@phpstan-ignore … (why)`, `biome-ignore`). An annotation's text stays: the MCP SDK reads a `@param`'s text as a tool parameter's description.
  - A class's comment keeps three lines of prose at most, to say why: a constraint of the outside world, a business reason, a warning of consequences. It is the only comment that cites an ADR.
  - In a body, a why fits in one comment line, just above the line it explains.
  - In the front, a JSDoc block (on a function, a component, its props, a type, a constant) holds annotations only. A module's head keeps three lines of prose at most, and is the only comment that cites an ADR.
- **A machine checks it.** PHPStan refuses the PHP deviations (`packages/phpstan-rules/CommentsSayWhatCodeCannotRule`, identifiers `prospecter.comment.*`). A Vitest test refuses the front's (`apps/front/lint/comments.test.ts`), because Biome keeps no baseline. The deviations older than the rule are listed in baselines: each PHP project's `phpstan-baseline.neon` and the front's `lint/comments.baseline.json`. A new deviation fails, and so does a listed one that no longer occurs: run `make baseline` after removing one.
- A comment must be true: update or delete it with the code.

## 4. Formatting

- Automated: php-cs-fixer (`@Symfony`), Rector and Biome decide. Nobody formats by hand (`make fix`).
- **Vertical order**: related code close together, a caller above its callees, newspaper metaphor (the high level first, the details below).
- **Class layout**: constants, properties, constructor, public methods; each private helper right below the first method that uses it.
- Small files: one class per file, short enough to read without scrolling much.

## 5. Objects and data structures

- **Objects hide their data and expose behaviour; data structures expose data and have no behaviour.** Do not mix both halves in one class.
- **Tell, don't ask**: ask an object to do something rather than reading its state to decide for it (`$organization->removeLogo()` refuses when there is no logo).
- **Law of Demeter**: a method talks to its own fields, its parameters and the objects it creates, not to objects returned by them. No train wrecks: `$user->getOrganization()->getId()` became `$member->accountId()` (aggregates reference each other by identity, ADR 0023). An argument object is a parameter too: the aggregate reads its fields, never the fields of the objects it holds. It offers what the aggregate needs instead (`Candidate::name()` rather than `$candidate->addressee->name()`), or the aggregate hands the inner object to a method of its own (`Person` builds itself from the `ContactCard` of a `NewContact`).
- **Requests, responses and value objects are data structures**: `final readonly` with public properties, no behaviour except their invariants (`File` validates its URL). A query's read model is the one exception: its methods ask a rule of the domain what the reading offers, from its facts and, when the rule needs them, the time or the reader they receive (`isLateAt($at)`, `core.md`, ADR 0088). A response is built by a named constructor from what it answers (`FileResponse::orNone()`), an exception too (`UnknownOrganization::identifiedBy()`).
- **Prefer immutability**: `readonly` classes and properties; a change produces a new value object.

## 6. Error handling

- **Exceptions, not return codes**, with the context needed to understand them. Business refusals are domain exceptions (`Domain/Exception`: `NotFound`, `BusinessRuleViolation` naming its field, `NotPossibleInItsState`, `NotAllowed`, `EmailAlreadyUsed`, with named constructors). The decorators `RefusalTranslatingCommandHandler` and `RefusalTranslatingQueryHandler` wrap every command and query handler. A translator runs inside the decorators of the command that publishes. They translate these refusals into `UseCaseRefused` and its `ErrorType`, and keep the domain exception as the previous one (ADR 0035). Infrastructure failures go through untouched. Error handling is one thing: it lives in those decorators, never in the handlers.
- **Define exceptions by the caller's needs**: one type per way the caller reacts (not found, refused, conflict), not one per failure.
- **Do not return `null`, do not pass `null`** when it can be avoided: throw, return an empty collection, or a special case object. `?Type` only when absence is a real, expected answer.
- **Unchecked exceptions**: PHP has no checked exceptions; document `@throws` on ports, where implementers need it.

**Known debt**
- Aggregate accessors return `null` for absent value objects (`address()`, `logo()`): acceptable as optional data of a prospect.

## 7. Boundaries

- **Wrap third-party code** behind our own interfaces: the core sees ports (`GeoLocation`, `Storage`), never DynamoDB, Cognito, Symfony or HTTP clients.
- **The domain does not bend to a tool**: an aggregate keeps its value objects even when the ORM finds them awkward. The adapter adapts (the DynamoDB repositories' documents, restored without the constructor, ADR 0028, 0048). No comment, property or method of the core mentions persistence.
- **Learning tests** for a library we depend on in a way we are unsure of. The adapter tests play this role (`GeoplateformeGeoLocationTest`).
- **Code that does not exist yet**: define the interface we wish we had, and adapt to the real one later.

## 8. Tests

- **The three laws of TDD**: write no production code except to pass a failing test; write no more of a test than is enough to fail; write no more production code than is enough to pass.
- **Clean tests**: as readable as production code; the tests' domain-specific language is built on purpose (`Vocabulary`, `Expect`, the Gherkin steps).
- **One concept per test**; Arrange, Act, Assert (Given, When, Then).
- **F.I.R.S.T.**: fast, independent, repeatable, self-validating, timely (written before the code).
- **Test behaviour, never structure**: no getter and setter tests, no mocks verifying calls; only ports are doubled (ADR 0017, `docs/architecture/tests.md`).

## 9. Classes

- **Small**, measured in responsibilities, not lines. A class described with "and", "or", "but" has more than one.
- **Cohesive**: most methods use most fields. When a subset of fields serves a subset of methods, it is another class waiting to be extracted (`FileStore` and `GeoLocalizer` came out of the use cases).
- **Organized for change**: adding a feature adds a class rather than editing many.
- **Dependencies are injected, never built** (ADR 0044). A constructor only receives what the class needs, and builds nothing but the exception it throws. The container builds a service (in the core, the tests' composition root), never the code. `make lint` fails otherwise (`packages/phpstan-rules/DependenciesAreInjectedRule`). A test reads no real clock either (`TestsReadNoRealClockRule`, ADR 0150, `docs/architecture/tests.md`). A command or a query of more than three arguments is built by name (`CommandsAndQueriesAreBuiltByNameRule`, section 2).
- **A service is stateless**, apart from an in-memory cache. The unit of work, its commit's outbox and the events' causation keep a request's state, and they are emptied when the request ends (ADR 0095, 0097, 0098). **An object that keeps one call's state is not a service** (ADR 0085). It is built where it is used, and it may receive its builder's services. A presenter is such an object. It implements a query's output port and keeps its view model. Its client reads it once the query has answered (`$presenter->resource`). The rule allows building a class that implements `OutputPort`.

## 10. SOLID

- **Single responsibility**: a module has one reason to change, i.e. answers to one actor. Each use case serves one intent; presenters change with the API format, not with the rules.
- **Open/closed**: extend behaviour by adding code (a new adapter behind a port, a new use case), not by editing working code.
- **Liskov substitution**: an implementation honours its interface's contract, including its exceptions. The in-memory doubles behave like the DynamoDB adapters, or the scenarios lie.
- **Interface segregation**: clients depend only on what they use: a repository offers the queries its use cases need (`withSiret`, `withContacts`), no generic finder.
- **Dependency inversion**: high-level policy does not depend on details; both depend on abstractions owned by the policy (ports in the core, adapters in the API).

## 11. Architecture and components

- **The dependency rule**: source code dependencies point inwards, towards the business rules. The core knows nothing of the API, the API nothing of the front (ADR 0005).
- **Policy and details**: the database, the web, the frameworks are details. The business rules do not know them. Use cases are the application's policy, entities the enterprise's.
- **Boundaries cross with simple data**: requests and responses are plain data structures, never entities, value objects or framework objects. A query's read model also crosses with its methods that only read (section 5): they are pure, change no state, ask no port and never read the clock. An aggregate, or a method that changes state, never crosses (ADR 0035, 0088, guarded by `ApplicationBoundaryTest` in the core and `DomainBehindTheApplicationTest` in the API).
- **Component cohesion**: classes released together are reused together (REP), change together (CCP), and nobody depends on what they do not use (CRP).
- **Component coupling**:
  - No cycle between packages (ADP).
  - Depend in the direction of stability (SDP): the front and the API depend on the stable core.
  - The more stable a component, the more abstract it is (SAP): the core exposes ports.
- **Screaming architecture**: the folders say what the application does, not which framework it uses (`Prospecting/Application/Organization/StartProspecting`, `Accounts/Domain/Model/Account`, `features/organizations`). They are grouped by bounded context first, by layer inside (ADR 0030).
- **Keep options open**: decisions on frameworks, databases and delivery are deferred and isolated behind boundaries (ADR 0029, 0048, 0052).

**Known debt**
- Many queries do not build their answer as `core.md` says yet. Some handlers assemble several ports of their context, or sort, filter, slice or compute in the handler. Some retrievers ask a rule themselves (`DynamoOrganizationSheetRetriever` and its double ask `OrganizationPossibilities`). Some queries restore an aggregate outside the exceptions of ADR 0177 and 0186. They move to the rule one scope at a time.

## 12. Simplicity

- **Kent Beck's simple design**, in order: passes all the tests, reveals intention, no duplication, fewest elements.
- **DRY, with judgement**: remove real duplication of knowledge; leave accidental duplication alone (two codes that look alike but change for different reasons, such as `OrganizationSheet` and `FoundOrganization`, an organization for its page and for a list).
- **YAGNI**: no code for a need that does not exist yet. Dead code is deleted (the old `Customer`, `Call`, `Email` and `Event` entities were).
- **KISS**: the simplest design that passes the tests.

## 13. Discipline

- **The boy scout rule**: leave the code a little cleaner than you found it, in every change.
- **Refactor continuously, under tests**: small steps, the scenarios green after each.
- **No broken windows**: lint, analysis and tests pass before a commit (`make lint`, `make test`).

## 14. Writing style

The repository is public and written in English (ADR 0017). Agents write like what they read, so the text follows the same rule as the code (ADR 0188).

- **Plain English**: short sentences in subject-verb-object order. One idea per sentence. No ellipsis and no inversion: write the subject and the verb of each clause, in that order.

  Not this (a docblock of Booking):

  > Books a slot of the page a public link leads to, by anyone holding it, without signing in: who they are, how they meet the host, and what about. The client gives the identity of the appointment and the one the booker gets should nobody of the account be them.

  But this:

  > Books a slot on a booking page. Anyone with the page's public link can book without signing in. The booker gives their name and contact details, how they want to meet the host, and the subject. The client sends the appointment's id. It also sends the id the booker gets when nobody in the account matches them.
- **Prose** (docs, docblocks, new ADRs, MCP descriptions, messages): plain, idiomatic technical English in the active voice. Prefer possessives and compound nouns to chains of `of`: "each account's figures", not "the figures of each account".
- **Commits**: conventional format, an imperative subject (`add`, `fix`, `remove`) of 72 characters at most, the why in the body. `feat: flag exchanges logged by an AI`, not `feat: the exchange an AI notes keeps that an AI created it`.
- **Names in code**: the words an English-speaking developer would use, in English word order.
- **What stays in French**: the backlog's tickets, the Gherkin scenarios (`packages/core/features`) and the interface's labels (`apps/front/src/shared/i18n/fr.ts`).
- **Leave it cleaner**: the boy scout rule covers text too. A branch that touches a doc, a docblock or a name moves it to this style. Rename code only when a branch touches it, never in a global pass. The exception is `consult`, `civility`, `make conform` and `note` for an exchange: no name in the core, the API or the front holds them (ADR 0188).
- **False friends**: the list grows with the reviews. The `NoFalseFriendTest`s of the core and the API, and the front's `lint/no-false-friend.test.ts`, refuse a file, class, method, enum case or constant named with one of these four. A false friend added to the table that a name can hold gets its pattern in these three tests, and its names are renamed in the same change.

| Avoid | Write |
|---|---|
| `consult` | `view` (`View…` for a query; `List…` names stay) |
| `civility` | `title`, `salutation` |
| `make conform` | `comply`, `redact`, `erase`, by meaning (the exchanges of a forgotten contact are redacted, ADR 0079) |
| `actual`, `actually` meaning "current" | `current`, `currently` |
| `eventually` meaning "possibly" | `possibly`, `optionally` |
| `X of Y of Z` | `Z's Y X`, or a compound noun |
| `note` (an exchange) | `log` (`Log…`); a to-do keeps `Note…` |
| what is to process | what needs handling |
| take X's place (sign in as them) | act as X |
| `moment` for a date or a time | `date`, `time` |
| to attach (a contact without an organization) | to link to an organization |

## PHP and TypeScript specifics

- PHP: native types everywhere, `readonly` classes and promoted properties, `enum` for closed sets, `match` instead of `switch`, first-class callables (`$this->allowsInItsState(...)`, `Role::from(...)`), `never` and `throw` expressions.
  - Every PHP file declares `strict_types`, in the core and in the apps. php-cs-fixer refuses a file without it, `config/bundles.php` included (`make fix` puts the declaration back when Flex takes it out). Symfony writes `config/reference.php` and `config/schema.json` at each build of the debug container; neither is committed (ADR 0194).
  - PHPStan checks the core, the API and the storage at its highest level, `max`, with no `@phpstan-ignore`. The only ignored identifier is `missingType.iterableValue`. One exception to a `packages/phpstan-rules` rule is named where it is made: `App\Shared\Resource\ProblemContent` builds the schema it describes in its constructor (`@phpstan-ignore prospecter.dependencyBuiltInConstructor`). An attribute's arguments are values, not dependencies, and an attribute argument cannot call a factory. An array gets an iterable docblock only where its values are read, never just because the tool asks (ADR 0192, after ADR 0022). A value that a library gives untyped is checked where it is taken (`State` in the core's tests, `Typed` in the storage and in the API, `App\Shared\Typed`).
  - The only baseline holds the comments written before their rule (section 3): the core, the API and the storage pass `max` otherwise. The API's tests read a service of the test container through `ApiTestCase::service()`, typed by its class, a table through `tableOf()` and an item through `storedItem()`. They read an answer's fields through `ReadsResources` (`stringAt()`, `recordAt()`, `recordsAt()`), which fails the test at once on a field that is missing or of another type.
- PHP 8.4 and 8.5:
  - the pipe `|>` for a chain of one-argument steps (`SearchKey::of()`), not where every step needs a wrapping closure (`array_map`, `array_filter`: noise until partial application);
  - `array_find`, `array_any`, `array_all` instead of a loop searching an element;
  - `#[\NoDiscard]` on a function whose result must be read, rule functions first;
  - `clone($object, [...])` to derive a `readonly` object;
  - `public private(set)` for a property only its class writes (presenters that keep an answer).

  No property hook on a value object. PHP refuses a hook on a `readonly` property, and a `readonly` class makes all its properties `readonly`.
- TypeScript: strict mode, no `any`, named functions for intentions (`isClientError`, `nextSliceOf`), no manual memoization (the React Compiler does it), components small and composed.
