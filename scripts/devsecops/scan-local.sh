#!/usr/bin/env bash
# Ejecuta en tu laptop (con Docker) las mismas revisiones del pipeline.
# Uso: scripts/devsecops/scan-local.sh [sonar]
# Los reportes quedan en build/security/.
set -euo pipefail
cd "$(dirname "$0")/../.."
mkdir -p build/security

echo "== 1/4 gitleaks (secretos en todo el historial)"
docker run --rm -v "$PWD:/repo" -w /repo zricethezav/gitleaks:latest \
  detect --source /repo --config /repo/.gitleaks.toml --redact \
  --report-format json --report-path /repo/build/security/gitleaks.json

echo "== 2/4 composer audit (librerias PHP)"
composer audit --locked --no-dev | tee build/security/composer-audit.txt

echo "== 3/4 Trivy (vulnerabilidades, secretos, configuracion)"
docker run --rm -v "$PWD:/src" -w /src aquasec/trivy:latest fs --config trivy.yaml \
  --format table --output build/security/trivy.txt . || { cat build/security/trivy.txt; exit 1; }
docker run --rm -v "$PWD:/src" -w /src aquasec/trivy:latest fs --format cyclonedx \
  --output build/security/sbom.cdx.json --exit-code 0 .

echo "== 4/4 Pruebas de seguridad"
vendor/bin/phpunit

if [[ "${1:-}" == "sonar" ]]; then
  echo "== Extra: SonarQube (requiere SONAR_TOKEN y SonarQube en http://localhost:9000)"
  : "${SONAR_TOKEN:?Define SONAR_TOKEN}"
  mkdir -p build && vendor/bin/phpunit --coverage-clover build/coverage.xml --log-junit build/junit.xml || true
  docker run --rm --network host -e SONAR_HOST_URL=http://localhost:9000 -e SONAR_TOKEN \
    -v "$PWD:/usr/src" sonarsource/sonar-scanner-cli:latest
fi

echo "Listo. Reportes en build/security/"
