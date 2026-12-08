#!/bin/sh
set -eu
umask 077

mode=${1:?Expected web or teacher-admin}
shift
case "$mode" in
    web|teacher-admin) ;;
    *) exit 64 ;;
esac

export LARAVEL_STORAGE_PATH="/tmp/exam-omr-$mode"
mkdir -p "$LARAVEL_STORAGE_PATH/app/private" "$LARAVEL_STORAGE_PATH/app/public" \
    "$LARAVEL_STORAGE_PATH/framework/views" "$LARAVEL_STORAGE_PATH/framework/sessions" \
    "$LARAVEL_STORAGE_PATH/framework/cache/data" "$LARAVEL_STORAGE_PATH/logs"

case "$mode" in
    web)
        unset OMR_TEACHER_ADMIN_PASSWORD OMR_TEACHER_ADMIN_PASSWORD_FILE DB_MIGRATION_PASSWORD
        if [ -e /run/secrets/teacher_admin_password ]; then
            echo 'Administrative secret must not be mounted in web.' >&2
            exit 78
        fi
        APP_KEY=$(tr -d '\r' < /run/secrets/laravel_app_key)
        DB_PASSWORD=$(tr -d '\r' < /run/secrets/pgsql_runtime_password)
        CUADERNO_OMR_TOKEN=$(tr -d '\r' < /run/secrets/cuaderno_omr_token)
        : "${APP_KEY:?Missing Laravel key}" "${DB_PASSWORD:?Missing runtime credential}" "${CUADERNO_OMR_TOKEN:?Missing CuadernoNota token}"
        export APP_KEY DB_PASSWORD CUADERNO_OMR_TOKEN
        exec php artisan serve --host=0.0.0.0 --port=8000 --tries=1 --no-reload
        ;;
    teacher-admin)
        unset OMR_TEACHER_ADMIN_PASSWORD DB_PASSWORD DB_MIGRATION_PASSWORD APP_KEY CUADERNO_OMR_TOKEN
        exec php artisan cuaderno:link-teacher "$@"
        ;;
esac
