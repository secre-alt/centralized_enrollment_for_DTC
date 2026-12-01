#!/bin/sh
set -eu

: "${APP_KEY:?Set APP_KEY outside the image; preserve the original key when moving existing data}"

exec "$@"
