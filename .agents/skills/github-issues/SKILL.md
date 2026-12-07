---
name: github-issues
description: Create local issue drafts and publish them to GitHub with the gh CLI using this repo's labels, Spanish templates, duplicate checks and a ~1000 LOC size limit. Use when asked to create issues, subir/crear issues en GitHub, convertir notas de harness/issues en issues, split large issues, or update an existing issue body.
globs: harness/issues/**/*.md, harness/planes/**/*.md, .github/**/*.md
---

# GitHub Issues

Flujo para escribir issues en borradores locales y, solo tras aprobación
explícita, publicarlos en GitHub.

## 1. Flujo obligatorio: local primero, GitHub después

**Regla principal:** un issue se escribe primero como archivo local en
`harness/issues/` y **no se publica en GitHub** hasta que el usuario lo revise y
lo autorice.

1. **Crear el borrador local** en `harness/issues/004-initial-database-schema.md`
    - El nombre sigue el formato `004-initial-database-schema`: número del issue
      con 3 dígitos, guion y el título en inglés kebab-case (mismo slug de la
      rama, sin prefijo `feat/`).
    - El número es el del issue (`004`, `010`), el mismo de la metadata.
    - **Asignar número:** tomar el siguiente número disponible de GitHub
      (`gh issue list --state all --json number --jq 'map(.number) | max'` + 1) y
      registrarlo como `**Número:** #12` en la metadata del borrador.
    - `harness/` está en `.gitignore`: nunca commitear estos archivos.
2. **Detenerse y reportar**: informar la ruta del archivo, el título propuesto y
   un resumen corto. **No ejecutar `gh issue create`.**
3. **Esperar la decisión del usuario.** Puede responder:
    - _Subir / publicar_ → ejecutar la sección 8 y reportar la URL.
    - _Modificar_ → editar el archivo local y volver al paso 2 (sin publicar).
    - _No hacer nada_ → dejar el archivo como está; no borrarlo salvo que lo pida.
4. Si la respuesta es ambigua ("ok", "se ve bien", "dale"), **preguntar** si debe
   publicarse antes de crear nada en GitHub.

Nunca publicar por iniciativa propia, ni "porque el issue ya estaba listo", ni
como parte de otra tarea.

## 2. Tamaño del issue: máximo ~1000 líneas de código

Cada issue debe poder resolverse con **un aproximado máximo de 1000 líneas de
código** (incluyendo migraciones, modelos, Data objects, Logics, controladores,
recursos, rutas, componentes, hooks, servicios, traducciones y pruebas).

Antes de dar un borrador por terminado:

1. **Estimar** las líneas que se crearán/modificarán al implementarlo.
2. **Registrar el estimado** en la metadata del issue:
   `**Tamaño estimado:** ~N líneas`.
3. **Si el estimado supera ~1000 líneas, dividir el issue** en issues más
   pequeños antes de publicarlo. No se publica un issue que exceda el límite.

Cómo dividir:

- Por capa: un issue de **API/backend** y otro de **backoffice/frontend**.
- Por entidad o submódulo: un issue por catálogo o por recurso, no "todos los
  catálogos" juntos.
- Por flujo: CRUD base en un issue y procesos especiales (importación, reportes,
  automatizaciones) en otro.
- Cada issue dividido debe ser **entregable por sí solo** (o declarar de qué
  issue depende) y repetir en su metadata el estimado y sus dependencias.

Ejemplo de estimación: CRUD backend (Data + Logic + Resource + controller +
ruta + permisos + tests) ≈ 400–700 líneas; una pantalla de listado + formulario

- servicio + interfaces + i18n ≈ 400–700 líneas. Un catálogo completo
  (backend + frontend + pruebas) normalmente rebasa 1000 y se divide en dos.

## 3. Preflight (solo al publicar)

Antes de tocar GitHub, confirmar repo y autenticación:

```bash
git remote -v                       # owner/repo de origin
gh --version
gh auth status                      # requiere scope 'repo'
gh label list --limit 100
```

- Si `gh auth status` falla, pedir al usuario que ejecute `gh auth login`
  (no pedir tokens en el chat ni hardcodearlos).
- Usar `--repo` solo cuando no se ejecute dentro del repositorio.

## 4. Anti-duplicados (solo al publicar)

Buscar por título antes de crear; el repo puede tener ya el issue:

```bash
gh issue list --state all --limit 100 \
  --search "membership plans in:title" \
  --json number,title,state,url
```

- Si existe uno equivalente: actualizar con `gh issue edit 12 --body-file ruta/al/cuerpo.md`
  y agregar labels con `gh issue edit 12 --add-label feat,frontend`, en lugar de
  crear otro.
- Si no existe, continuar.

## 5. Labels del repositorio

Solo usar labels existentes. **No crear labels nuevos sin aprobación explícita.**

Defaults: `bug`, `documentation`, `duplicate`, `enhancement`, `good first issue`,
`help wanted`, `invalid`, `question`, `wontfix`.

Labels propias del proyecto:

| Label      | Uso                       |
| ---------- | ------------------------- |
| `feat`     | Nueva funcionalidad       |
| `backend`  | Cambios en API/Laravel    |
| `frontend` | Cambios en React/SPA      |
| `audits`   | Auditorías y trazabilidad |

Mapeo de notas antiguas: `feature` → `feat`; `api`, `users`, `roles`,
`permissions`, `ux`, `help`, `backoffice` no existen, traducir a `backend` o
`frontend` según el alcance. Si el archivo trae una línea `**Labels:**`,
aplicar los labels reales y eliminar esa línea del cuerpo.

## 6. Título

- **Siempre en inglés**, aunque el cuerpo del issue esté en español.
- **Incluir el número del issue al inicio, sin corchetes ni paréntesis:**
  `12 Membership plans API`. El número debe coincidir con `**Número:** #12` de
  la metadata y con el número real de GitHub tras publicar.
- Tomar el H1 del archivo y quitar el `#`; si el H1 está en español, traducirlo.
- Debe verse bien como **nombre de rama**: minúsculas, ASCII simple, sin emojis,
  acentos, signos (`?`, `:`, `(`), comillas ni barras; 3-8 palabras descriptivas.
- Sin prefijos tipo `[Feature]`, `[12]` o `feat:`; el número va solo y en texto
  plano (`12 ...`).
- Debe coincidir con el objetivo del cuerpo.

| Nota original (H1)                                   | Título del issue                            | Rama                                |
| ---------------------------------------------------- | ------------------------------------------- | ----------------------------------- |
| Listado de auditorías (Audits)                       | 1 Audit list and detail view                | `feat/1-audit-list-detail-view`     |
| Sistema de tutoriales interactivos y centro de ayuda | 2 Interactive product tours and help center | `feat/2-product-tours-help-center`  |
| Usuarios del sistema, roles y acciones               | 3 System users, roles and actions           | `feat/3-system-users-roles-actions` |
| Base de datos inicial                                | 4 Initial database schema                   | `feat/4-initial-database-schema`    |
| Catálogos de membresías (API)                        | 5 Membership plans API                      | `feat/5-membership-plans-api`       |

Si al publicar GitHub asigna un número distinto al preasignado (porque alguien
creó otro issue antes), corregir el título con
`gh issue edit 12 --title "12 Membership plans API"` y actualizar la metadata del
borrador local.

Para obtener el slug de rama a partir del título:

```bash
echo "Audit list and detail view" \
  | tr '[:upper:]' '[:lower:]' \
  | sed -E 's/[^a-z0-9]+/-/g; s/^-+|-+$//g'
```

## 7. Cuerpo del issue

- Eliminar el H1 (ya está en el título) y la línea `**Labels:**`.
- Conservar/agregar `**Tipo:**`, `**Prioridad sugerida:**`, `**Tamaño estimado:**`,
  `**Estatus:**` y `**Fecha:**`, sin borrar información del autor original.
- Mantener checkboxes de criterios de aceptación y tablas.
- No inventar código ni rutas que no existan o no estén en la nota original.
- Los Data objects (`IndexData`, `StoreData`, `UpdateData`, `DeleteData`) viven
  en `app/Data/<Dominio>/`, nunca en `app/Http/Requests/`; el controlador los
  inyecta directamente.
- Los permisos van en inglés con prefijo de producto `swimming.`:
  `swimming.users.index`, `swimming.membership-plans.store`,
  `swimming.swim-classes.update` (nunca `natacion.*`). Los permisos externos de
  Authxolote (`auth.role.*`) no se modifican.

Plantilla base:

```markdown
**Número:** #12
**Tipo:** Feature
**Prioridad sugerida:** Media
**Tamaño estimado:** ~N líneas
**Estatus:** Pendiente
**Fecha:** YYYY-MM-DD

---

## 🎯 Objetivo

Qué problema resuelve y para quién.

## 🔍 Contexto

Estado actual, referencias y por qué ahora.

## ✅ Alcance

Incluido:

- ...

Fuera de alcance:

- ...

## 🛠 Propuesta técnica

Archivos nuevos, archivos a modificar, dependencias.

## ✅ Criterios de aceptación

- [ ] ...

## 🧪 Pruebas

Casos de prueba y comandos (`php artisan test`, `pnpm build`, pint, etc.).

## ⚠️ Riesgos

...

## 📎 Referencias

...
```

## 8. Publicación (solo con aprobación)

Escribir el cuerpo en un archivo temporal **fuera del repo** y usar
`--body-file` (evita problemas de quoting y saltos de línea):

```bash
TMP=$(mktemp -d)
# El borrador local ya no tiene H1 ni "**Labels:**"
cp harness/issues/005-membership-plans-api.md "$TMP/issue.md"

gh issue create \
  --title "12 Membership plans API" \
  --body-file "$TMP/issue.md" \
  --label feat,frontend
```

- Un issue por archivo; no agrupar varios temas.
- Verificar que el número asignado por GitHub coincida con el preasignado; si no,
  renombrar con `gh issue edit 12 --title "12 Membership plans API"`.
- `gh` imprime la URL del issue creado: guardarla para el reporte final.
- Tras publicar, conservar el archivo local como referencia (no borrarlo sin
  permiso).

## 9. Verificación

```bash
gh issue list --limit 20 --json number,title,labels,url
gh issue view 12
git status --short
```

- Confirmar que cada issue tiene título con su número, labels y cuerpo correctos.
- Verificar que `12` del título, `**Número:** #12` y el número real de GitHub
  coincidan.
- Reportar al usuario las URLs creadas y cualquier label que no existiera.
- Borrar los temporales generados.
