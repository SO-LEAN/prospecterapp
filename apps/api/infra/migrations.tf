# The data migrations (ADR 0063, amended): a function of the package of the api on the console runtime of Bref, whose
# handler is bin/console. Each apply of the api invokes it with app:migrations:run (the apply workflows), and only
# that apply does: it has no schedule. The console runtime fails the invocation when the command fails, so a failing
# migration fails the deployment, which stands for its alarm. Its commits publish what follows through their outbox,
# like those of the api. It stops after 15 minutes, the longest a function runs: a migration carries on where it
# stopped at the next deployment.
locals {
  migrations = "${local.name}-migrations"
}

resource "aws_iam_role" "migrations" {
  name                 = "${local.migrations}-lambda"
  description          = "The function running the data migrations"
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

resource "aws_iam_role_policy" "migrations" {
  name = "run-the-data-migrations"
  role = aws_iam_role.migrations.id
  policy = jsonencode({
    Version = "2012-10-17"
    Statement = concat([{
      Sid      = "WriteItsLogs"
      Effect   = "Allow"
      Action   = ["logs:CreateLogStream", "logs:PutLogEvents"]
      Resource = "${aws_cloudwatch_log_group.migrations.arn}:*"
    }], local.data_statements)
  })
}

resource "aws_cloudwatch_log_group" "migrations" {
  name              = "/aws/lambda/${local.migrations}"
  retention_in_days = local.logs_retained
}

resource "aws_lambda_function" "migrations" {
  function_name    = local.migrations
  role             = aws_iam_role.migrations.arn
  runtime          = "provided.al2023"
  handler          = "bin/console"
  layers           = [local.bref_php]
  memory_size      = 1024
  timeout          = 900
  filename         = local.package
  source_code_hash = base64sha256(var.code_version)

  environment {
    variables = merge(local.environment, {
      BREF_RUNTIME = "console"
    })
  }

  depends_on = [aws_cloudwatch_log_group.migrations, aws_iam_role_policy.migrations]
}
