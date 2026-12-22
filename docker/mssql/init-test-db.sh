#!/usr/bin/env bash
# Creates the test database (and the `api` schema) on the local sqlserver-test container.
# Run via: make test-db
set -euo pipefail

: "${MSSQL_SA_PASSWORD:?MSSQL_SA_PASSWORD is not set}"
DB_NAME="${TEST_DB_DATABASE:-api_test}"

/opt/mssql-tools18/bin/sqlcmd -S localhost -U sa -P "$MSSQL_SA_PASSWORD" -C -b -Q "
IF DB_ID(N'${DB_NAME}') IS NULL CREATE DATABASE [${DB_NAME}];
"
echo "Database ${DB_NAME} is ready."
