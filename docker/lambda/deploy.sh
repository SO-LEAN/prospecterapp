#!/bin/sh
# Deploys the API and the storage to MiniStack (ADR 0053, 0054): the layers of Bref, a function per app running the
# mounted repository in the dev environment, and an HTTP API in front of each, whose id is fixed so that nginx
# knows where to send the hosts. Run again any time: the functions are recreated, the rest kept.
# deploy geocoder <url> [functions]: only the geocoder the API asks, its double while the journeys run (make e2e), the
# service of the IGN of apps/api/.env with no url; then as many functions of the API warmed as asked.
# deploy relay: only the bus, the relay of the outbox and the mappings of the streams of the tables, which make db
# recreates, and the worker with the rules of the subscriptions.
# deploy rule <subscription> <invocations queue arn>: only one subscription's rule, which deploy relay runs for
# several at once.
# deploy apps: deploys only the API's and the storage's functions, and keeps and recycles the relay and the worker.
# make check-e2e runs it before a branch's journeys on a running stack.
# deploy warm: only a first call to the relay and to the worker, before the journeys.
# deploy purge: only the messages of the queues of the failures emptied, which make db does before recreating the
# tables their messages are about.
set -eu

aws() { command aws --endpoint-url "$AWS_ENDPOINT_URL" --output text "$@"; }

# MiniStack may have just been started or recreated (make start)
for second in $(seq 1 30); do
    curl -sf -o /dev/null "$AWS_ENDPOINT_URL/_ministack/health" && break
    sleep 1
done

# the ARN of the functions' role, created once
lambda_role() {
    aws iam get-role --role-name prospecter-dev-lambda --query Role.Arn 2>/dev/null || aws iam create-role --role-name prospecter-dev-lambda \
        --assume-role-policy-document '{"Version":"2012-10-17","Statement":[{"Effect":"Allow","Principal":{"Service":"lambda.amazonaws.com"},"Action":"sts:AssumeRole"}]}' \
        --query Role.Arn
}

# the ARN of a layer, published once per version
layer() {
    arn=$(aws lambda list-layer-versions --layer-name "$1" --query 'LayerVersions[0].LayerVersionArn')
    if [ "$arn" = None ] || [ -z "$arn" ]; then
        arn=$(aws lambda publish-layer-version --layer-name "$1" --compatible-runtimes provided.al2023 \
            --zip-file "fileb://$2" --query LayerVersionArn)
    fi
    echo "$arn"
}

# environment <app> <variables>: the variables of the function of an app, those of Bref and its own
environment() {
    echo "Variables={BREF_RUNTIME=fpm,BREF_LOCAL_HANDLER=public/index.php,BREF_LOCAL_ROOT=/var/www/src/apps/$1$2}"
}

# the port of the host the stack is published on, in the addresses the browser is given (ADR 0116): none on 443, the
# stack of the main checkout, :<port> for that of a worktree, read by the .env of the apps
PUBLIC_PORT_SUFFIX=$([ "${PUBLIC_PORT:-443}" = 443 ] || echo ":$PUBLIC_PORT")
PUBLIC_VARIABLES=${PUBLIC_PORT_SUFFIX:+,PUBLIC_PORT_SUFFIX=$PUBLIC_PORT_SUFFIX}

# the API trusts the gateway in front of it; the geocoder of its .env unless one is given
API_VARIABLES=,TRUSTED_PROXIES=REMOTE_ADDR$PUBLIC_VARIABLES
api_variables() {
    echo "$API_VARIABLES${1:+,APP_GEOCODER_URL=$1}"
}

# lambda_function <app> <variables> <layers...>: the function of an app, its code the mounted apps/<app>
lambda_function() {
    app=$1 variables=$2
    shift 2
    aws lambda delete-function --function-name "prospecter-dev-$app" >/dev/null 2>&1 || true
    aws lambda create-function --function-name "prospecter-dev-$app" --runtime provided.al2023 --handler public/index.php \
        --role "$role" --zip-file fileb:///build/function.zip --layers "$@" --memory-size 1024 --timeout 28 \
        --environment "$(environment "$app" "$variables")" --query FunctionArn
}

# api_geocoder [url]: the geocoder the API asks, a double that must answer first; MiniStack recycles the containers
# of a function whose environment changes, the next request starting a new one
api_geocoder() {
    if [ -n "${1:-}" ] && ! curl -sf -o /dev/null "$1"; then
        echo "No geocoder answers at $1: make start builds nginx with its double" >&2
        exit 1
    fi
    aws lambda update-function-configuration --function-name prospecter-dev-api \
        --environment "$(environment api "$(api_variables "${1:-}")")" >/dev/null
    aws lambda wait function-updated --function-name prospecter-dev-api
    echo "The API asks the geocoder ${1:-of apps/api/.env}"
}

# warm_api <functions>: as many containers of the API started as requests sent at once: the SPA asks several
# resources at once, each in a function
warm_api() {
    for warm in $(seq 1 "$1"); do
        curl -s -o /dev/null -H "Host: $API_HOST" "$AWS_ENDPOINT_URL/_aws/execute-api/prospecter-dev-api/local/api/user-pool" &
    done
    wait
}

# http_api <app> <function arn> [cors]: the HTTP API of an app, stage local
http_api() {
    name=prospecter-dev-$1
    if ! aws apigatewayv2 get-api --api-id "$name" >/dev/null 2>&1; then
        aws apigatewayv2 create-api --name "$name" --protocol-type HTTP --tags ms-custom-id="$name" >/dev/null
    fi
    if [ -n "${3:-}" ]; then
        aws apigatewayv2 update-api --api-id "$name" --cors-configuration "$3" >/dev/null
    fi
    for integration in $(aws apigatewayv2 get-integrations --api-id "$name" --query 'Items[].IntegrationId'); do
        aws apigatewayv2 delete-integration --api-id "$name" --integration-id "$integration"
    done
    for route in $(aws apigatewayv2 get-routes --api-id "$name" --query 'Items[].RouteId'); do
        aws apigatewayv2 delete-route --api-id "$name" --route-id "$route"
    done
    integration=$(aws apigatewayv2 create-integration --api-id "$name" --integration-type AWS_PROXY \
        --integration-uri "$2" --payload-format-version 2.0 --query IntegrationId)
    aws apigatewayv2 create-route --api-id "$name" --route-key '$default' --target "integrations/$integration" >/dev/null
    aws apigatewayv2 get-stage --api-id "$name" --stage-name local >/dev/null 2>&1 \
        || aws apigatewayv2 create-stage --api-id "$name" --stage-name local --auto-deploy >/dev/null
}

# deploy_relay: the bus, its rules and the worker, and the relay of the outbox (ADR 0098), a function of the API
# reading the stream of each table whose context publishes; MiniStack neither splits a failing batch nor stops retrying it (spike of MiniStack 1.5.27): the age of a
# record is limited to a minute, after which the batch goes to the queue of the failures, or it would block the table
deploy_relay() {
    php=$(layer "$PHP_LAYER" /build/php.zip)
    aws events describe-event-bus --name prospecter-dev-integration >/dev/null 2>&1 \
        || aws events create-event-bus --name prospecter-dev-integration >/dev/null
    # the rules of the bus before the relay publishes on it, the data of the demonstration first
    deploy_worker "$php"
    failures=$(aws sqs create-queue --queue-name prospecter-dev-relay-failures --attributes MessageRetentionPeriod=1209600 --query QueueUrl)
    failures=$(aws sqs get-queue-attributes --queue-url "$failures" --attribute-names QueueArn --query Attributes.QueueArn)

    aws lambda delete-function --function-name prospecter-dev-relay >/dev/null 2>&1 || true
    relay=$(aws lambda create-function --function-name prospecter-dev-relay --runtime provided.al2023 --handler bootstrap \
        --role "$role" --zip-file fileb:///build/function.zip --layers "$php" --memory-size 512 --timeout 28 \
        --environment 'Variables={BREF_RUNTIME=function,BREF_LOCAL_HANDLER=App\Shared\Messaging\OutboxRelay,BREF_LOCAL_ROOT=/var/www/src/apps/api}' \
        --query FunctionArn)

    for mapping in $(aws lambda list-event-source-mappings --function-name prospecter-dev-relay --query 'EventSourceMappings[].UUID'); do
        aws lambda delete-event-source-mapping --uuid "$mapping" >/dev/null
    done
    # the tables whose context publishes, as apps/api/config/tables.json declares them: only they have a stream
    for context in $(jq -r '.tables | to_entries[] | select(.value.publishes) | .key' /build/tables.json); do
        stream=$(aws dynamodb describe-table --table-name "prospecter-dev-$context" --query Table.LatestStreamArn 2>/dev/null) || stream=None
        if [ "$stream" = None ]; then
            echo "No stream of the table prospecter-dev-$context: make db creates the tables, then relays them" >&2
            continue
        fi
        aws lambda create-event-source-mapping --function-name "$relay" --event-source-arn "$stream" \
            --starting-position TRIM_HORIZON --batch-size 10 --bisect-batch-on-function-error --maximum-retry-attempts 5 \
            --maximum-record-age-in-seconds 60 --destination-config "OnFailure={Destination=$failures}" \
            --filter-criteria '{"Filters":[{"Pattern":"{\"eventName\":[\"INSERT\"],\"dynamodb\":{\"Keys\":{\"PK\":{\"S\":[{\"prefix\":\"OUTBOX#\"}]}}}}"}]}' >/dev/null
    done

    echo "Lambda prospecter-dev-relay relaying the outbox of the tables to the bus prospecter-dev-integration"
}

# deploy_worker <php layer>: the worker running the reactions (ADR 0101), WORKER_CONCURRENCY at once (ADR 0131), given
# by a rule of the bus per subscription of apps/api/config/subscriptions.json the name of the subscription and the
# event; what it refuses, and what Lambda gives up after its 2 retries, in the queue of the failures. MiniStack refuses
# an invocation beyond the reserved concurrency without waiting, and invokes the target of a rule without the retries
# of Lambda nor its destination (spike of MiniStack 1.5.27), where AWS keeps it until the worker has room: the rules
# put the invocations in a queue instead, whose mapping gives them to the worker as many at once as its concurrency,
# again until their third receive when it fails, then into the failures (QueuedIntegrationEventConsumer); invoked
# asynchronously directly (app:integration:redrive), the worker gets the retries and the destination of Lambda.
WORKER_CONCURRENCY=10
# the rules deployed at once: each AWS CLI call spends most of its second starting the CLI
RULES_AT_ONCE=8
deploy_worker() {
    failures=$(aws sqs create-queue --queue-name prospecter-dev-integration-failures --attributes MessageRetentionPeriod=1209600 --query QueueUrl)
    failures=$(aws sqs get-queue-attributes --queue-url "$failures" --attribute-names QueueArn --query Attributes.QueueArn)

    invocations=$(aws sqs create-queue --queue-name prospecter-dev-worker-invocations --query QueueUrl)
    aws sqs set-queue-attributes --queue-url "$invocations" --attributes VisibilityTimeout=130
    invocations=$(aws sqs get-queue-attributes --queue-url "$invocations" --attribute-names QueueArn --query Attributes.QueueArn)

    aws lambda delete-function --function-name prospecter-dev-worker >/dev/null 2>&1 || true
    worker=$(aws lambda create-function --function-name prospecter-dev-worker --runtime provided.al2023 --handler bootstrap \
        --role "$role" --zip-file fileb:///build/function.zip --layers "$1" --memory-size 1024 --timeout 120 \
        --environment 'Variables={BREF_RUNTIME=function,BREF_LOCAL_HANDLER=App\Shared\Messaging\QueuedIntegrationEventConsumer,BREF_LOCAL_ROOT=/var/www/src/apps/api}' \
        --query FunctionArn)
    aws lambda put-function-concurrency --function-name prospecter-dev-worker \
        --reserved-concurrent-executions "$WORKER_CONCURRENCY" >/dev/null
    aws lambda put-function-event-invoke-config --function-name prospecter-dev-worker --maximum-retry-attempts 2 \
        --maximum-event-age-in-seconds 21600 --destination-config "OnFailure={Destination=$failures}" >/dev/null
    # the invocations of the rules waiting in their queue for the worker to have room, one at a time
    for mapping in $(aws lambda list-event-source-mappings --function-name prospecter-dev-worker --query 'EventSourceMappings[].UUID'); do
        aws lambda delete-event-source-mapping --uuid "$mapping" >/dev/null
    done
    aws lambda create-event-source-mapping --function-name "$worker" --event-source-arn "$invocations" --batch-size 1 \
        --scaling-config "MaximumConcurrency=$WORKER_CONCURRENCY" >/dev/null

    subscriptions=$(jq -r 'keys[]' /build/subscriptions.json)
    for rule in $(aws events list-rules --event-bus-name prospecter-dev-integration --query 'Rules[].Name'); do
        echo "$subscriptions" | grep -qxF "$rule" && continue
        aws events remove-targets --rule "$rule" --event-bus-name prospecter-dev-integration --ids worker >/dev/null 2>&1 || true
        aws events delete-rule --name "$rule" --event-bus-name prospecter-dev-integration
    done
    echo "$subscriptions" | xargs -P "$RULES_AT_ONCE" -I {} "$0" rule {} "$invocations"

    echo "Lambda prospecter-dev-worker reacting to the subscriptions of the bus prospecter-dev-integration"
}

# subscription_rule <subscription> <invocations queue arn>: a subscription's rule, created or replaced, that puts the
# subscription's name and the event in the worker's queue. deploy_worker runs several at once (deploy rule)
subscription_rule() {
    aws events put-rule --name "$1" --event-bus-name prospecter-dev-integration \
        --event-pattern "$(jq -c --arg name "$1" '.[$name] | {source: .sources, "detail-type": .events} + (if .payload then {detail: {payload: .payload}} else {} end)' /build/subscriptions.json)" >/dev/null \
        && aws events put-targets --rule "$1" --event-bus-name prospecter-dev-integration \
            --targets "$(jq -c -n --arg name "$1" --arg invocations "$2" '[{Id: "worker", Arn: $invocations, InputTransformer: {
                InputPathsMap: {source: "$.source", detailType: "$.detail-type", detail: "$.detail"},
                InputTemplate: ("{\"subscription\": \"" + $name + "\", \"source\": <source>, \"detailType\": <detailType>, \"detail\": <detail>}")}}]')" >/dev/null \
        && return
    echo "Subscription $1's rule could not be deployed" >&2
    exit 1
}

# deploy_apps: the functions of the API and the storage behind their HTTP APIs, warmed
deploy_apps() {
    php=$(layer "$PHP_LAYER" /build/php.zip)
    imagick=$(layer "$IMAGICK_LAYER" /build/imagick.zip)
    gd=$(layer "$GD_LAYER" /build/gd.zip)

    # MiniStack answers every preflight from the CORS of the HTTP API, never passing it to the function as AWS does
    # without one: the API gets the same CORS as its nelmio_cors in dev
    http_api api "$(lambda_function api "$(api_variables)" "$php")" \
        "AllowOrigins=https://prospecter.localhost$PUBLIC_PORT_SUFFIX,AllowMethods=GET,OPTIONS,POST,PATCH,DELETE,AllowHeaders=content-type,authorization,ExposeHeaders=location,x-debug-token,x-debug-token-link,MaxAge=3600"
    # the storage answers images: Bref sends them base64-encoded only when asked
    http_api storage "$(lambda_function storage ",BREF_BINARY_RESPONSES=1$PUBLIC_VARIABLES" "$php" "$imagick" "$gd")"

    # warm a few functions and the caches of Symfony
    warm_api 3 &
    curl -s -o /dev/null "$AWS_ENDPOINT_URL/_aws/execute-api/prospecter-dev-storage/local/storage/small/none" &
    wait

    echo "Lambdas prospecter-dev-api and prospecter-dev-storage with $php, $imagick and $gd, behind their HTTP APIs (stage local)"
}

# recycle_reactions: keeps the relay and the worker, their mappings and the bus rules. They load the checkout's code
# once per container. A changed environment makes MiniStack start their containers again on the next call
recycle_reactions() {
    for function in prospecter-dev-relay prospecter-dev-worker; do
        variables=$(aws lambda get-function-configuration --function-name "$function" --query Environment.Variables --output json)
        aws lambda update-function-configuration --function-name "$function" \
            --environment "$(echo "$variables" | jq -c --arg at "$(date +%s)" '{Variables: (. + {RECYCLED_AT: $at})}')" >/dev/null
        aws lambda wait function-updated --function-name "$function"
    done
    echo "Lambdas prospecter-dev-relay and prospecter-dev-worker recycled"
}

# warm_reactions: the relay and the worker started, their first call taking some 16 seconds, before the journeys
# count on a reaction within a second: the relay given an empty batch, the worker an exchange erased without a file,
# to which its subscription reacts by removing nothing, without an inbox, as many at once as its concurrency: a gesture
# has several reactions, those of its facts counted by Reporting among them, and a container of a function starting
# meanwhile may fail the requests of the journey in flight
warm_reactions() {
    erased='{"subscription": "prospecting-discard-attachments-of-erased-exchange", "source": "prospecter.prospecting.internal", "detailType": "ExchangeErased.v1", "detail": {"eventId": "01900000-0000-7000-8000-00000000f001", "occurredAt": "2026-10-15T09:00:00.000000Z", "correlationId": "01900000-0000-7000-8000-00000000f002", "causationId": null, "depth": 0, "payload": {"accountId": "01900000-0000-7000-8000-00000000f003", "by": "01900000-0000-7000-8000-00000000f004", "exchange": "01900000-0000-7000-8000-00000000f005", "files": [], "occurredAt": "2026-10-15T09:00:00.000000Z"}}}'
    aws lambda invoke --function-name prospecter-dev-relay --cli-binary-format raw-in-base64-out --cli-read-timeout 120 \
        --payload '{"Records": []}' /dev/null >/dev/null &
    for warm in $(seq 1 "$WORKER_CONCURRENCY"); do
        aws lambda invoke --function-name prospecter-dev-worker --cli-binary-format raw-in-base64-out --cli-read-timeout 120 \
            --payload "$erased" /dev/null >/dev/null &
    done
    wait
    echo "Lambdas prospecter-dev-relay and prospecter-dev-worker warm"
}

# purge_failures: the queues of the failures of the relay and the worker, and the invocations waiting for the worker,
# emptied, those not created yet skipped
purge_failures() {
    for queue in prospecter-dev-relay-failures prospecter-dev-integration-failures prospecter-dev-worker-invocations; do
        url=$(aws sqs get-queue-url --queue-name "$queue" --query QueueUrl 2>/dev/null) || continue
        aws sqs purge-queue --queue-url "$url"
        echo "Queue $queue emptied"
    done
}

if [ "${1:-}" = geocoder ]; then
    api_geocoder "${2:-}"
    warm_api "${3:-0}"
elif [ "${1:-}" = rule ]; then
    subscription_rule "$2" "$3"
elif [ "${1:-}" = relay ]; then
    role=$(lambda_role)
    deploy_relay
elif [ "${1:-}" = purge ]; then
    purge_failures
elif [ "${1:-}" = warm ]; then
    warm_reactions
elif [ "${1:-}" = apps ]; then
    role=$(lambda_role)
    deploy_apps
    recycle_reactions
else
    role=$(lambda_role)
    deploy_apps
    deploy_relay
fi
