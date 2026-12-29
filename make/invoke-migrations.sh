#!/bin/sh
# Has an instance's migrations function run app:migrations:run, as each apply of the api does (make migrate, ADR 0063,
# amended): it waits for the update of the function's code that the apply just made, invokes it, and prints its
# answer, the command's output. Bref's console runtime fails the invocation when the command fails.
FUNCTION="prospecter-$1-api-migrations"
ANSWER=$(mktemp)

aws lambda wait function-updated-v2 --function-name "$FUNCTION" || exit
ERROR=$(aws lambda invoke --function-name "$FUNCTION" --cli-binary-format raw-in-base64-out --cli-read-timeout 960 \
	--payload '"app:migrations:run"' --query FunctionError --output text "$ANSWER") || exit
cat "$ANSWER"
echo
test "$ERROR" = None
