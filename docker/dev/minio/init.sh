#!/bin/sh
set -eu

: "${MINIO_ROOT_USER:?MINIO_ROOT_USER is required}"
: "${MINIO_ROOT_PASSWORD:?MINIO_ROOT_PASSWORD is required}"
: "${S3_BUCKET:?S3_BUCKET is required}"
: "${S3_ACCESS_KEY:?S3_ACCESS_KEY is required}"
: "${S3_SECRET_KEY:?S3_SECRET_KEY is required}"

echo "[minio-init] waiting for MinIO..."
until mc alias set local http://minio:9000 "$MINIO_ROOT_USER" "$MINIO_ROOT_PASSWORD" >/dev/null 2>&1; do
    sleep 2
done

echo "[minio-init] ensuring bucket '$S3_BUCKET'"
mc mb --ignore-existing "local/$S3_BUCKET" >/dev/null

echo "[minio-init] ensuring application user '$S3_ACCESS_KEY'"
if ! mc admin user info local "$S3_ACCESS_KEY" >/dev/null 2>&1; then
    mc admin user add local "$S3_ACCESS_KEY" "$S3_SECRET_KEY" >/dev/null
fi

POLICY_NAME="lore-app"
cat > /tmp/lore-app-policy.json <<EOF
{
  "Version": "2012-10-17",
  "Statement": [
    {
      "Effect": "Allow",
      "Action": ["s3:ListBucket", "s3:GetBucketLocation"],
      "Resource": ["arn:aws:s3:::$S3_BUCKET"]
    },
    {
      "Effect": "Allow",
      "Action": ["s3:GetObject", "s3:PutObject", "s3:DeleteObject"],
      "Resource": ["arn:aws:s3:::$S3_BUCKET/*"]
    }
  ]
}
EOF

mc admin policy create local "$POLICY_NAME" /tmp/lore-app-policy.json >/dev/null 2>&1 || true
mc admin policy attach local "$POLICY_NAME" --user "$S3_ACCESS_KEY" >/dev/null 2>&1 || true

echo "[minio-init] done"
