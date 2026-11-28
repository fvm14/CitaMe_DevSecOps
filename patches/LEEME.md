# Historial de cambios como parches

Si quieres conservar el historial de Git del repositorio original y ver cada cambio como un commit:

```bash
git clone https://github.com/StevenU21/CitaMe.git citame-secops
cd citame-secops
git checkout -b secops
git am ../citame-secops/patches/*.patch
```

Son 5 commits: actualización a Laravel 12 (H4), correcciones de seguridad (H1, H2, H3, H5, H6 y 2FA), pipeline DevSecOps, infraestructura con Wazuh y documentación.
