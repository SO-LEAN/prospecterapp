# The api in a Lambda with the PHP layer of Bref behind an HTTP API (ADR 0053, 0055, 0063): build/api.zip, packaged
# by make package-api, redeployed when the version of its code changes. The runtime of the layer is the one of
# docker/php and docker/lambda (bref/php-85:3.0.10 = layer php-85:21): a new version of Bref changes the three.
locals {
  name          = "prospecter-${var.instance}-api"
  bref_php      = "arn:aws:lambda:${var.region}:873528684822:layer:php-85:21"
  package       = "${path.module}/../../../build/api.zip"
  ssm_path      = "/prospecter/${var.instance}/api"
  ssm_arn       = "arn:aws:ssm:${var.region}:${var.aws_account_id}:parameter${local.ssm_path}"
  api_host      = local.edge_domains.api != "" ? local.edge_domains.api : trimprefix(aws_apigatewayv2_api.api.api_endpoint, "https://")
  table_arns    = [for table in aws_dynamodb_table.context : table.arn]
  logs_retained = 30
}

# the secrets the accounts give the api, which it puts, reads and deletes itself (ADR 0125)
locals {
  account_secrets_path = "${local.ssm_path}/accounts"
}

resource "aws_iam_role" "lambda" {
  name                 = "${local.name}-lambda"
  description          = "The function of the api"
  permissions_boundary = var.permissions_boundary
  assume_role_policy = jsonencode({
    Version = "2012-10-17"
    Statement = [{
      Effect    = "Allow"
      Principal = { Service = "lambda.amazonaws.com" }
      Action    = "sts:AssumeRole"
    }]
  })
}

# what the api may do with its data, the worker too (messaging.tf)
locals {
  data_statements = [
    {
      Sid    = "UseItsTables"
      Effect = "Allow"
      Action = [
        "dynamodb:BatchGetItem", "dynamodb:BatchWriteItem", "dynamodb:ConditionCheckItem", "dynamodb:DeleteItem",
        "dynamodb:DescribeTable", "dynamodb:GetItem", "dynamodb:PutItem", "dynamodb:Query", "dynamodb:Scan",
        "dynamodb:UpdateItem",
      ]
      Resource = concat(local.table_arns, [for arn in local.table_arns : "${arn}/index/*"])
    },
    {
      Sid    = "AdministerItsMembers"
      Effect = "Allow"
      Action = [
        "cognito-idp:AdminCreateUser", "cognito-idp:AdminGetUser", "cognito-idp:AdminSetUserPassword",
        "cognito-idp:AdminUpdateUserAttributes", "cognito-idp:ListUserPoolClients", "cognito-idp:ListUsers",
        # the secret of the client of the AIs, for the facade signing them in (ADR 0157), and of the sign-up client
        "cognito-idp:DescribeUserPoolClient",
        # a person's user stays disabled while their sign-up awaits its validation, and signs in once it is accepted
        # or refused; a person refused signs up again under a new user of the same name (ADR 0262)
        "cognito-idp:AdminDisableUser", "cognito-idp:AdminEnableUser", "cognito-idp:AdminDeleteUser",
        # app:super-administrator:appoint puts a member in the group super_administrators (ADR 0262)
        "cognito-idp:AdminAddUserToGroup",
        # an invited member is emailed a recovery code, to choose their first password
        "cognito-idp:AdminResetUserPassword",
        # a super administrator, in a member's place, signs the member out everywhere
        "cognito-idp:AdminUserGlobalSignOut",
        # a super administrator, in a member's place, turns the member's authenticator app off
        "cognito-idp:AdminSetUserMFAPreference",
      ]
      Resource = aws_cognito_user_pool.members.arn
    },
    {
      Sid    = "ReadItsParameters"
      Effect = "Allow"
      Action = ["ssm:GetParameter", "ssm:GetParameters"]
      Resource = [
        "${local.ssm_arn}/*",
        "arn:aws:ssm:${var.region}:${var.aws_account_id}:parameter${local.storage_ssm_path}/token",
        "arn:aws:ssm:${var.region}:${var.aws_account_id}:parameter${local.origin_secret_parameter}",
      ]
    },
    {
      # the client of each account at Google, its secret put by its administrator (ADR 0125)
      Sid      = "KeepTheSecretsOfTheAccounts"
      Effect   = "Allow"
      Action   = ["ssm:PutParameter", "ssm:GetParameter", "ssm:DeleteParameter"]
      Resource = "arn:aws:ssm:${var.region}:${var.aws_account_id}:parameter${local.account_secrets_path}/*"
    },
    {
      # the internal entry of the storage, a function URL signed by this role (ADR 0068)
      Sid      = "CallTheStorage"
      Effect   = "Allow"
      Action   = ["lambda:InvokeFunctionUrl", "lambda:InvokeFunction"]
      Resource = "arn:aws:lambda:${var.region}:${var.aws_account_id}:function:prospecter-${var.instance}-storage"
    },
    {
      Sid       = "EncryptAndDecryptItsSecretParameters"
      Effect    = "Allow"
      Action    = ["kms:Decrypt", "kms:Encrypt", "kms:GenerateDataKey"]
      Resource  = "*"
      Condition = { StringEquals = { "kms:ViaService" = "ssm.${var.region}.amazonaws.com" } }
    },
  ]
}

resource "aws_iam_role_policy" "lambda" {
  name = "the-data-of-the-api"
  role = aws_iam_role.lambda.id
  policy = jsonencode({
    Version = "2012-10-17"
    Statement = concat([{
      Sid      = "WriteItsLogs"
      Effect   = "Allow"
      Action   = ["logs:CreateLogStream", "logs:PutLogEvents"]
      Resource = "${aws_cloudwatch_log_group.lambda.arn}:*"
    }], local.data_statements)
  })
}

resource "aws_cloudwatch_log_group" "lambda" {
  name              = "/aws/lambda/${local.name}"
  retention_in_days = local.logs_retained
}

resource "aws_lambda_function" "api" {
  function_name    = local.name
  role             = aws_iam_role.lambda.arn
  runtime          = "provided.al2023"
  handler          = "public/index.php"
  layers           = [local.bref_php]
  memory_size      = 1024
  timeout          = 28
  filename         = local.package
  source_code_hash = base64sha256(var.code_version)

  environment {
    variables = merge(local.environment, { BREF_RUNTIME = "fpm" })
  }

  depends_on = [aws_cloudwatch_log_group.lambda, aws_iam_role_policy.lambda]
}

# the environment of the api, the worker's too (messaging.tf); the delivery that of the instance, sync until its
# reactions are put in service (the worker is deployed, the rules invoke it, nothing is published on the bus yet)
locals {
  environment = {
    APP_ENV                 = "prod"
    APP_SECRET              = "bref-ssm:${aws_ssm_parameter.app_secret.name}"
    APP_SHARE_DIR           = "/tmp/share"
    APP_API_HOST            = local.api_host
    DEFAULT_URI             = "https://${local.api_host}"
    TRUSTED_PROXIES         = "REMOTE_ADDR"
    ORIGIN_SECRET           = local.has_origin_secret ? "bref-ssm:${local.origin_secret_parameter}" : ""
    CORS_ALLOW_ORIGIN       = local.cors_allow_origin
    DYNAMODB_ENDPOINT       = ""
    DYNAMODB_TABLE_PREFIX   = local.name
    COGNITO_ENDPOINT        = ""
    COGNITO_USER_POOL_NAME  = aws_cognito_user_pool.members.name
    COGNITO_USER_POOL_ID    = aws_cognito_user_pool.members.id
    COGNITO_CLIENT_IDS      = jsonencode(local.cognito_client_ids)
    COGNITO_KEYS_URL        = "https://cognito-idp.${var.region}.amazonaws.com/%s/.well-known/jwks.json"
    COGNITO_PUBLIC_ENDPOINT = ""
    # the facade signing the AIs in (ADR 0157): the sign-in page and the token endpoint of the domain of the pool, and
    # the key of its seals
    COGNITO_SIGN_IN_URL  = local.cognito_domain_url
    COGNITO_OAUTH_URL    = local.cognito_domain_url
    OAUTH_SEAL_KEY       = "bref-ssm:${aws_ssm_parameter.oauth_seal_key.name}"
    STORAGE_PUBLIC_URL   = local.storage_public_url
    STORAGE_INTERNAL_URL = nonsensitive(lookup(local.storage_parameters, "internal-url", ""))
    STORAGE_TOKEN        = "bref-ssm:${local.storage_ssm_path}/token"
    # the files the AIs join sent to S3 at the address of their form (ADR 0172)
    PRIVATE_UPLOADS_ENDPOINT    = ""
    INTEGRATION_EVENTS_DELIVERY = var.integration_events_delivery
    SSM_ENDPOINT                = ""
    ACCOUNT_SECRETS_PATH        = local.account_secrets_path
    # Google bringing the member back to the page of the connectors of the SPA, the redirect URI the client of each
    # account declares (ADR 0125)
    GOOGLE_REDIRECT_URI      = "${local.front_url}/settings/connectors/google"
    GOOGLE_AUTHORIZATION_URL = "https://accounts.google.com/o/oauth2/v2/auth"
    GOOGLE_TOKEN_URL         = "https://oauth2.googleapis.com/token"
    GOOGLE_REVOKE_URL        = "https://oauth2.googleapis.com/revoke"
    GOOGLE_CALENDAR_URL      = "https://www.googleapis.com/calendar/v3"
    GOOGLE_GMAIL_URL         = "https://gmail.googleapis.com/gmail/v1"
    GOOGLE_CERTS_URL         = "https://www.googleapis.com/oauth2/v3/certs"
    # the SPA the events pushed into Google lead back to (ADR 0127)
    APP_SPA_URL = local.front_url
  }
}
