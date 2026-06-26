#!/usr/bin/env bash
set -e

export MINIO_ROOT_USER="${MINIO_ROOT_USER:-admin}"
export MINIO_ROOT_PASSWORD="${MINIO_ROOT_PASSWORD:-Pass@123}"

mkdir -p ./.local/minio-data

minio server "$(pwd)/.local/minio-data" \
  --address "127.0.0.1:9000" \
  --console-address "127.0.0.1:9001"
