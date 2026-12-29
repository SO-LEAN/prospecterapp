# The bounded contexts' tables (ADR 0038, 0048). apps/api/config/tables.json declares their shape, and
# apps/api/src/Shared/Persistence/Tables.php reads the same file in MiniStack. Each table has PK/SK, is billed by
# request and forgets an item past its expiresAt. It carries only the indexes its context uses: GSI1, GSI2 and GSI3
# project everything, NAME, EMAIL (ADR 0071) and PHONE (ADR 0072) find an aggregate and keep only the keys. A table whose
# context publishes gives its new items to a stream, which the outbox relay reads (messaging.tf, ADR 0098). The tables
# are named prospecter-<instance>-api-<context>: the API finds them with DYNAMODB_TABLE_PREFIX=prospecter-<instance>-api.
locals {
  table_declaration = jsondecode(file("${path.module}/../config/tables.json"))
  tables = {
    for context, table in local.table_declaration.tables : context => {
      indexes   = { for index in table.indexes : index => local.table_declaration.indexes[index] }
      publishes = table.publishes
    }
  }
}

resource "aws_dynamodb_table" "context" {
  for_each = local.tables

  name         = "prospecter-${var.instance}-api-${each.key}"
  billing_mode = "PAY_PER_REQUEST"
  hash_key     = "PK"
  range_key    = "SK"

  # The data of the members: never deleted by a plan, recoverable to the second over the last 35 days
  deletion_protection_enabled = true

  point_in_time_recovery {
    enabled = true
  }

  stream_enabled   = each.value.publishes
  stream_view_type = each.value.publishes ? "NEW_IMAGE" : null

  ttl {
    attribute_name = "expiresAt"
    enabled        = true
  }

  dynamic "attribute" {
    for_each = toset(concat(["PK", "SK"], flatten([for index in values(each.value.indexes) : [index.partition, index.sort]])))

    content {
      name = attribute.value
      type = "S"
    }
  }

  dynamic "global_secondary_index" {
    for_each = each.value.indexes

    content {
      name            = global_secondary_index.key
      projection_type = global_secondary_index.value.projection

      key_schema {
        attribute_name = global_secondary_index.value.partition
        key_type       = "HASH"
      }

      key_schema {
        attribute_name = global_secondary_index.value.sort
        key_type       = "RANGE"
      }
    }
  }

  # Building a new index on a filled table can take longer than the provider's default hour. The apply job allows 120
  # minutes (docs/architecture/infra.md).
  timeouts {
    update = "90m"
  }
}
