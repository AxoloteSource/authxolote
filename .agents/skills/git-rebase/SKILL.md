---
name: git-rebase
description: Keep a feature branch up to date with main using git rebase, including conflict resolution, backups, verification and safe force pushes. Use when asked to rebase, actualizar la rama con main, resolver conflictos de rebase, or sync a PR branch with the latest main.
---

# Git Rebase: mantener la rama actualizada con main

Guía para reaplicar los commits de una rama de trabajo encima del `main` más
reciente, resolviendo conflictos sin perder cambios.

## 1. Cuándo usarlo

- Tu rama `feat/...` se creó desde `main` y alguien más ya hizo merge de otro PR
  en `main`.
- Quieres actualizar la rama **sin** crear un merge commit.
- Antes de abrir o actualizar un PR.

**No usar** en ramas compartidas por varias personas (el rebase reescribe
historia) ni sobre `main`.

## 2. Preflight

```bash
git status                      # debe estar limpio
git branch --show-current       # confirma que NO estás en main
git fetch origin --prune
git log --oneline origin/main..HEAD   # tus commits pendientes
git log --oneline -5 origin/main
```

- Si hay cambios sin commitear: `git stash push -m "wip antes de rebase"` o
  commitearlos antes de continuar.
- Mantener el `main` local solo como referencia; el rebase se hace contra
  `origin/main`.

## 3. Respaldo antes de tocar nada

```bash
git branch backup/$(git branch --show-current)-$(date +%Y%m%d-%H%M)
```

Anota también el SHA actual (`git rev-parse HEAD`). El respaldo se borra solo
cuando el rebase y el push ya están verificados:

```bash
git branch -D backup/<nombre>
```

## 4. Rebase

```bash
git rebase origin/main
```

- Si `main` local está desactualizado da igual: se usa `origin/main`.
- Rebase limpio → saltar a la sección 6.
- Conflictos → sección 5.

## 5. Resolver conflictos

```bash
git status                                   # "Unmerged paths"
git diff --name-only --diff-filter=U         # archivos en conflicto
```

Conceptos clave durante un rebase (son al revés que en un merge):

- `<<<<<<< HEAD` = el lado de **main** (la base nueva).
- `>>>>>>> <sha> ...` = tu commit que se está reaplicando.

Pasos:

1. Abrir cada archivo y quedarse con la intención de **ambos** lados, no solo
   con uno.
2. Borrar los marcadores `<<<<<<<`, `=======`, `>>>>>>>`.
3. Si el conflicto es en `pnpm-lock.yaml` o `composer.lock`, regenerarlo con
   `pnpm install` / `composer update --lock` en lugar de editar a mano.
4. Verificar el archivo antes de continuar (leerlo completo, no solo el fragmento).
5. Marcar resuelto y seguir:

```bash
git add <archivo>
git rebase --continue
```

- `git rebase --skip` solo si el commit quedó vacío o ya no aporta; explica por
  qué antes de usarlo.
- `git rebase --abort` devuelve todo al estado previo.
- **No** usar `git commit` durante un rebase salvo que git lo pida
  explícitamente.
- Si hay duda sobre un conflicto de negocio, preguntar antes de descartar código.

## 6. Verificación

```bash
git log --oneline --graph -10
git diff --stat origin/main...HEAD
```

- Confirmar que tus commits están encima de `origin/main` y que no se perdió
  ninguno (`origin/main..HEAD`).
- Ejecutar las verificaciones del proyecto afectadas por el cambio:

```bash
vendor/bin/pint --dirty --format agent
php artisan test --compact        # o el test más específico
pnpm types:check
pnpm build
```

- Si algo se rompió por el conflicto, corregirlo en un commit nuevo (o `amend`
  si aún no se ha publicado nada).

## 7. Push

- Rama ya publicada (PR abierto):

```bash
git push --force-with-lease origin <rama>
```

Nunca `git push --force` a secas. `--force-with-lease` falla si el remoto
cambió; en ese caso hacer `git fetch` y repetir el rebase.

- Rama nueva: `git push -u origin <rama>`.

- El PR se actualiza solo; no hay que cerrarlo ni abrirlo de nuevo.

## 8. Reglas

- Nunca rebasar `main` ni una rama que otros estén usando.
- Nunca `push --force` sin `--with-lease`.
- No borrar el backup hasta verificar el push.
- No resolver conflictos "aceptando todo" de un lado sin revisar.
- Si el rebase se vuelve inmanejable (muchos commits, conflictos repetidos),
  dividir el trabajo o preguntar antes de seguir.

## 9. Recuperación

```bash
git rebase --abort                 # durante el rebase
git reset --hard ORIG_HEAD         # justo después de un rebase malo
git reflog                         # historial de HEAD
git reset --hard <sha>             # volver a un estado anterior
```

## 10. Checklist final

- [ ] Árbol limpio antes de empezar y backup creado.
- [ ] `git rebase origin/main` terminado sin conflictos pendientes.
- [ ] `git status` sin archivos en conflicto.
- [ ] `git log` muestra tus commits encima de `origin/main`.
- [ ] Pint, pruebas y build pasan.
- [ ] Push con `--force-with-lease` (si la rama ya existía).
- [ ] Backup eliminado solo tras verificar.
