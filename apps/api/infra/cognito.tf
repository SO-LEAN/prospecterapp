# The user pool the members sign in with (ADR 0052), the configuration apps/api/src/SignIn/UserPool.php gives it in
# MiniStack: a member is a user named by its member id, signing in with the email of its alias. The api creates the
# members (without a message), and signs a person up under their sign-up's id. The code that Cognito emails verifies the
# person's email. Three clients: the SPA signing in by SRP, the AIs signing their member in on the sign-in page of the
# pool through the facade of the api (ADR 0157), and the api signing a person up. The api is given their ids. The
# tier Lite holds all of it (free up to 10 000 monthly users); the members are never deleted with it. A member who
# forgot their password gets a code at their login email, which the api verified when it wrote it. A member who
# changes their email verifies the new one with a code before signing in with it.
resource "aws_cognito_user_pool" "members" {
  name                = "${local.name}-members"
  alias_attributes    = ["email"]
  user_pool_tier      = "LITE"
  deletion_protection = "ACTIVE"

  # A member may add an authenticator app's code (TOTP) to their password. The Lite tier allows it at no extra cost
  mfa_configuration = "OPTIONAL"

  software_token_mfa_configuration {
    enabled = true
  }

  password_policy {
    minimum_length    = 8
    require_lowercase = false
    require_uppercase = false
    require_numbers   = false
    require_symbols   = false
  }

  admin_create_user_config {
    allow_admin_create_user_only = false
  }

  auto_verified_attributes = ["email"]

  # A member signs in with their current email until they verify the new one with the code emailed to it
  user_attribute_update_settings {
    attributes_require_verification_before_update = ["email"]
  }

  account_recovery_setting {
    recovery_mechanism {
      name     = "verified_email"
      priority = 1
    }
  }

  verification_message_template {
    default_email_option = "CONFIRM_WITH_CODE"
    email_subject        = "Votre code Prospecter / Your Prospecter code"
    email_message        = "Votre code Prospecter / Your Prospecter code: {####}"
  }

  # Cognito's own sender (a few tens of messages a day), unless the instance names an SES identity of its account:
  # a custom sender needs that identity
  email_configuration {
    email_sending_account = var.cognito_email_source_arn == "" ? "COGNITO_DEFAULT" : "DEVELOPER"
    source_arn            = var.cognito_email_source_arn == "" ? null : var.cognito_email_source_arn
    from_email_address    = var.cognito_email_source_arn == "" || var.cognito_email_from == "" ? null : var.cognito_email_from
  }
}

resource "aws_cognito_user_pool_client" "front" {
  name                          = "prospecter-front"
  user_pool_id                  = aws_cognito_user_pool.members.id
  explicit_auth_flows           = ["ALLOW_ADMIN_USER_PASSWORD_AUTH", "ALLOW_REFRESH_TOKEN_AUTH", "ALLOW_USER_SRP_AUTH"]
  prevent_user_existence_errors = "ENABLED"
}

# The AIs (ADR 0157): the code with PKCE on the sign-in page of the pool, Cognito sending the member back to the facade
# of the api, the only one knowing the secret (read by the api, never written anywhere)
resource "aws_cognito_user_pool_client" "mcp" {
  name                                 = "prospecter-mcp"
  user_pool_id                         = aws_cognito_user_pool.members.id
  generate_secret                      = true
  explicit_auth_flows                  = ["ALLOW_REFRESH_TOKEN_AUTH"]
  allowed_oauth_flows_user_pool_client = true
  allowed_oauth_flows                  = ["code"]
  allowed_oauth_scopes                 = ["openid"]
  callback_urls                        = ["https://${local.api_host}/oauth/callback"]
  supported_identity_providers         = ["COGNITO"]
  enable_token_revocation              = true
  prevent_user_existence_errors        = "ENABLED"
}

# The api alone signs a person up, with the secret only it reads. Nobody signs in through this client
resource "aws_cognito_user_pool_client" "sign_up" {
  name                          = "prospecter-sign-up"
  user_pool_id                  = aws_cognito_user_pool.members.id
  generate_secret               = true
  explicit_auth_flows           = []
  prevent_user_existence_errors = "ENABLED"
}

# The super administrators validate the sign-ups. Their access token names the group; app:super-administrator:appoint
# puts a member in it (ADR 0262)
resource "aws_cognito_user_group" "super_administrators" {
  name         = "super_administrators"
  user_pool_id = aws_cognito_user_pool.members.id
  description  = "The members who validate the sign-ups"
}

# The domain of the sign-in page, a prefix of Cognito: the classic hosted UI, the tier Lite having no editor of the
# managed login
resource "aws_cognito_user_pool_domain" "sign_in" {
  domain                = var.cognito_domain_prefix != "" ? var.cognito_domain_prefix : local.name
  user_pool_id          = aws_cognito_user_pool.members.id
  managed_login_version = 1
}

locals {
  cognito_domain_url = "https://${aws_cognito_user_pool_domain.sign_in.domain}.auth.${var.region}.amazoncognito.com"
  # the clients' ids by name: the api is given them with the pool's id, so that a new instance does not look for them
  cognito_client_ids = {
    for client in [aws_cognito_user_pool_client.front, aws_cognito_user_pool_client.mcp, aws_cognito_user_pool_client.sign_up] :
    client.name => client.id
  }
}
