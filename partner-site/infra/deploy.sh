#!/usr/bin/env bash
set -euo pipefail
# One-command redeploy script for S3 + CloudFront (partner.kartiora.com)
BUCKET="${1:?Usage: ./deploy.sh <s3-bucket-name> <cloudfront-distribution-id>}"
DIST_ID="${2:?Usage: ./deploy.sh <s3-bucket-name> <cloudfront-distribution-id>}"

aws s3 sync ./partner-site/assets "s3://${BUCKET}/assets" --delete --cache-control "public, max-age=31536000, immutable"
aws s3 cp ./partner-site/styles.css "s3://${BUCKET}/styles.css" --cache-control "public, max-age=3600"
aws s3 cp ./partner-site/app.js "s3://${BUCKET}/app.js" --cache-control "public, max-age=3600"
aws s3 cp ./partner-site/index.html "s3://${BUCKET}/index.html" --cache-control "public, max-age=300"
aws s3 cp ./partner-site/404.html "s3://${BUCKET}/404.html" --cache-control "public, max-age=300"
aws s3 cp ./partner-site/robots.txt "s3://${BUCKET}/robots.txt" --cache-control "public, max-age=3600"
aws s3 cp ./partner-site/sitemap.xml "s3://${BUCKET}/sitemap.xml" --cache-control "public, max-age=3600"

aws cloudfront create-invalidation --distribution-id "${DIST_ID}" --paths "/index.html" "/" "/styles.css" "/app.js"
echo "Deployed partner-site to s3://${BUCKET} and invalidated CloudFront ${DIST_ID}."
