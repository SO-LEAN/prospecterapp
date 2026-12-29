# The bucket of the SPA (ADR 0066): private, read by CloudFront only (cloudfront.tf). The continuous deployment puts
# each build at its root (apps/front/script/release), and tags the files the previous build used and the new one does
# not: they stay 30 days after their replacement, so that a page opened on the previous build still finds them. Its name
# ends with the account, bucket names being shared by every AWS account.
locals {
  name   = "prospecter-${var.instance}-front"
  bucket = "${local.name}-site-${var.aws_account_id}"
}

resource "aws_s3_bucket" "site" {
  bucket = local.bucket
}

resource "aws_s3_bucket_public_access_block" "site" {
  bucket                  = aws_s3_bucket.site.id
  block_public_acls       = true
  block_public_policy     = true
  ignore_public_acls      = true
  restrict_public_buckets = true
}

resource "aws_s3_bucket_policy" "site" {
  bucket = aws_s3_bucket.site.id
  policy = jsonencode({
    Version = "2012-10-17"
    Statement = [
      {
        Sid       = "CloudFrontServesTheSite"
        Effect    = "Allow"
        Principal = { Service = "cloudfront.amazonaws.com" }
        Action    = "s3:GetObject"
        Resource  = "${aws_s3_bucket.site.arn}/*"
        Condition = { StringEquals = { "AWS:SourceArn" = aws_cloudfront_distribution.site.arn } }
      },
      {
        Sid       = "OnlyThroughTls"
        Effect    = "Deny"
        Principal = "*"
        Action    = "s3:*"
        Resource  = [aws_s3_bucket.site.arn, "${aws_s3_bucket.site.arn}/*"]
        Condition = { Bool = { "aws:SecureTransport" = "false" } }
      },
    ]
  })

  depends_on = [aws_s3_bucket_public_access_block.site]
}

resource "aws_s3_bucket_lifecycle_configuration" "site" {
  bucket = aws_s3_bucket.site.id

  rule {
    id     = "superseded-files"
    status = "Enabled"
    filter {
      tag {
        key   = "superseded"
        value = "true"
      }
    }
    # counted from the copy that tagged the file, which restarts its age
    expiration {
      days = 30
    }
  }
}
