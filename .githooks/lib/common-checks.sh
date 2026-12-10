#!/usr/bin/env bash
# Validaciones compartidas del ecosistema Rewards (copiar tal cual en cada repo).
# Uso: .githooks/lib/common-checks.sh   (desde un hook pre-commit; revisa archivos staged)
#
# Bloquea:  archivos sensibles, secretos, marcadores de conflicto, archivos >1MB,
#           restos de debug (dd/dump/var_dump/ray/debugger), markdownlint (si esta instalado).
# Avisa:    console.log nuevos, README.md sin README.es.md (y viceversa).
# Extras opcionales si estan en PATH: gitleaks.
#
# Saltar una vez (no recomendado): git commit --no-verify

set -uo pipefail

ROOT="$(git rev-parse --show-toplevel)"
cd "$ROOT"

fail=0
err()  { echo "  ✗ $*" >&2; fail=1; }
warn() { echo "  ⚠ $*" >&2; }

STAGED=$(git diff --cached --name-only --diff-filter=ACMR || true)
[ -z "$STAGED" ] && exit 0

# --- 1. Archivos que nunca deben commitearse -------------------------------
while IFS= read -r f; do
  base="$(basename "$f")"
  case "$base" in
    .env|.env.*)
      case "$base" in
        .env.example|.env.testing.example|.env.*.example) ;;
        *) err "archivo de entorno staged: $f (usa .env.example)";;
      esac;;
    *.pem|*.key|id_rsa|id_ed25519|*.p12|*.pfx|oauth-private.key|oauth-public.key)
      err "llave/certificado staged: $f";;
  esac
done <<< "$STAGED"

# --- 2. Tamaño de archivos (>1MB) ------------------------------------------
while IFS= read -r f; do
  [ -f "$f" ] || continue
  size=$(wc -c < "$f")
  if [ "$size" -gt 1048576 ]; then
    err "archivo >1MB: $f ($((size / 1024)) KB)"
  fi
done <<< "$STAGED"

# --- 3. Lineas agregadas: secretos, conflictos, debug ----------------------
ADDED=$(git diff --cached -U0 --diff-filter=ACMR | grep -E '^\+[^+]|^\+$' || true)
ADDED_BY_FILE=$(git diff --cached -U0 --diff-filter=ACMR || true)

SECRET_RE='(ghp_[A-Za-z0-9]{36}|github_pat_[A-Za-z0-9_]{50,}|AKIA[0-9A-Z]{16}|xox[baprs]-[A-Za-z0-9-]{10,}|sk_live_[A-Za-z0-9]{20,}|-----BEGIN ([A-Z]+ )?PRIVATE KEY-----)'
if echo "$ADDED" | grep -Eq "$SECRET_RE"; then
  err "posible secreto en cambios staged (token/llave privada). Revisa con: git diff --cached"
fi

if command -v gitleaks >/dev/null 2>&1; then
  gitleaks protect --staged --no-banner --redact >/dev/null 2>&1 || err "gitleaks detecto secretos en staged"
fi

if echo "$ADDED" | grep -Eq '^\+(<<<<<<< |>>>>>>> )'; then
  err "marcadores de conflicto sin resolver (<<<<<<< / >>>>>>>)"
fi

# Restos de debug por tipo de archivo (solo lineas agregadas)
current=""
while IFS= read -r line; do
  case "$line" in
    '+++ b/'*) current="${line#+++ b/}"; continue;;
    '+++'*|'---'*|'@@'*|'diff '*|'index '*) continue;;
  esac
  case "$line" in
    +*) ;;
    *) continue;;
  esac
  content="${line#+}"
  case "$current" in
    tests/*|*Test.php|*.test.*|*.spec.*|e2e/*) continue;;
    *.php)
      echo "$content" | grep -Eq '(^|[^A-Za-z0-9_>:$])(dd|dump|var_dump|ray)\(' \
        && err "debug olvidado en $current: ${content# }" ;;
    *.js|*.jsx|*.ts|*.tsx|*.mjs)
      echo "$content" | grep -Eq '(^|[^A-Za-z0-9_.])debugger\b' \
        && err "debugger olvidado en $current"
      echo "$content" | grep -Eq 'console\.log\(' \
        && warn "console.log nuevo en $current" ;;
  esac
done <<< "$ADDED_BY_FILE"

# --- 4. Markdown ------------------------------------------------------------
STAGED_MD=$(echo "$STAGED" | grep -E '\.md$' || true)
if [ -n "$STAGED_MD" ]; then
  MDLINT=""
  if [ -x node_modules/.bin/markdownlint-cli2 ]; then MDLINT="node_modules/.bin/markdownlint-cli2"
  elif command -v markdownlint-cli2 >/dev/null 2>&1; then MDLINT="markdownlint-cli2"; fi
  if [ -n "$MDLINT" ]; then
    echo "pre-commit: markdownlint en MD staged..."
    # shellcheck disable=SC2086
    echo "$STAGED_MD" | tr '\n' '\0' | xargs -0 "$MDLINT" >/dev/null 2>&1 || err "markdownlint reporto problemas (corre: $MDLINT <archivo>)"
  fi

  # Paridad README.md <-> README.es.md
  if [ -f README.md ] && [ -f README.es.md ]; then
    en=$(echo "$STAGED_MD" | grep -cx 'README.md' || true)
    es=$(echo "$STAGED_MD" | grep -cx 'README.es.md' || true)
    [ "$en" != "$es" ] && warn "cambiaste solo uno de README.md / README.es.md; revisa que sigan alineados"
  fi
fi

if [ "$fail" -ne 0 ]; then
  echo "pre-commit: validaciones compartidas FALLARON." >&2
  exit 1
fi
exit 0
