# Historial de cambios como parches

Para conservar el historial de Git del repositorio original:

```bash
git clone https://github.com/StevenU21/CitaMe.git citame-secops
cd citame-secops
git checkout -b secops
git am ../citame-secops/patches/*.patch
```

Son 16 commits.
