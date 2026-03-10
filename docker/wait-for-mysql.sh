#!/bin/sh
# Aguarda o MySQL aceitar conexões (testa via PHP/PDO).
set -e
host="${DB_HOST:-mysql}"
port="${DB_PORT:-3306}"
db="${DB_DATABASE:-api_rest}"
user="${DB_USERNAME:-api_rest}"
pass="${DB_PASSWORD:-secret}"
max=30
i=0
while [ $i -lt $max ]; do
  if php -r '
    try {
      new PDO(
        "mysql:host='"$host"';port='"$port"';dbname='"$db"'",
        "'"$user"'",
        "'"$pass"'",
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
      );
      exit(0);
    } catch (Throwable $e) {
      exit(1);
    }
  ' 2>/dev/null; then
    echo "MySQL pronto."
    exit 0
  fi
  i=$((i + 1))
  echo "Aguardando MySQL... ($i/$max)"
  sleep 2
done
echo "Timeout aguardando MySQL."
exit 1
