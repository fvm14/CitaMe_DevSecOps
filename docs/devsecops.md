# Prácticas DevSecOps

La propuesta original cubre la operación (SecOps). Para que haya concordancia con el ciclo de desarrollo, los mismos controles se aplican antes de que el código llegue al servidor: lo que Wazuh vigila en producción, el pipeline lo previene en cada cambio.

```
 commit ──► pre-commit ──► push / PR ──► pipeline ──────────────────────────► deploy.sh ──► producción ──► Wazuh
            (.env, php -l,              secretos → SCA → pruebas → SAST → DAST    (3 puertas)              (detección
             gitleaks)                  gitleaks   composer   PHPUnit  Sonar  ZAP                            y respuesta)
                                                   audit,Trivy
```

| Práctica | Herramienta | Momento | Bloquea |
|---|---|---|---|
| Secretos fuera del repositorio | gitleaks (`.gitleaks.toml`) | pre-commit y pipeline | Sí |
| Análisis de dependencias (SCA) | composer audit, Trivy, Dependabot | pipeline, semanal y en el despliegue | Sí (HIGH/CRITICAL) |
| Inventario de software (SBOM) | Trivy CycloneDX | pipeline | No, se guarda como evidencia |
| Pruebas de seguridad como regresión | PHPUnit (`tests/Feature/Security`) | pipeline y despliegue | Sí |
| Análisis estático (SAST) | SonarQube (Quality Gate) | pipeline | Sí, si el Quality Gate falla |
| Análisis dinámico (DAST) | OWASP ZAP baseline | pipeline | No, reporte para revisión |
| Configuración segura | `security:check-config` | despliegue | Sí |
| Infraestructura como código | Vagrantfile y scripts de `infra/` versionados | siempre | Revisión en PR |
| Detección como código | `citame_rules.xml` + `tests/run-logtest.sh` | cada cambio de reglas | Sí, si falla una prueba |

## Activarlo en GitHub

1. Sube el repositorio a GitHub (puede ser privado).
2. En **Settings > Branches**, protege `main`: exigir PR y marcar como obligatorios los checks `Secretos (gitleaks)`, `Dependencias (composer audit + Trivy)` y `Pruebas de seguridad (PHPUnit)`.
3. Para SonarQube: crea el proyecto `citame-secops` en SonarCloud (gratis para repositorios públicos) o en tu SonarQube, agrega los secretos `SONAR_TOKEN` y `SONAR_HOST_URL`, y la variable `SONAR_ENABLED=true`.
4. Activa **Dependabot alerts** y **Code scanning** en Settings > Security.

## Sin GitHub, en la laptop

```bash
composer run hooks:install          # activa el pre-commit
bash scripts/devsecops/scan-local.sh            # gitleaks, composer audit, Trivy, pruebas
docker run -d --name sonarqube -p 9000:9000 sonarqube:community   # opcional, ~2 GB de RAM
SONAR_TOKEN=... bash scripts/devsecops/scan-local.sh sonar
```
