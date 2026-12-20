# Commit messages

Follow Conventional Commits 1.0.0. The subject line MUST match:

```
<type>(<scope>): <description>
```

## Rules

- Types allowed: `feat`, `fix`, `docs`, `style`, `refactor`, `perf`, `test`, `build`, `ci`, `chore`, `revert`.
- `type` is lower-case. `scope` is optional, lower-case, and may contain letters, digits, `_`, `.`, `/`, `,`, `-`. Examples: `otp`, `auth`, `deps`, `ci`, `docs`.
- Description: imperative mood, English, no trailing period, at least 3 characters.
- Subject line max 72 characters. One logical change per commit.
- After a blank line, add a body with short `-` bullets listing the concrete changes when the diff touches more than one thing (e.g. dependency bumps).
- Never use messages like `Update dependencies`, `Fix bug`, `WIP`.

## Examples

```
feat(otp): add SMS channel and purpose validation
fix(auth): prevent expired token reuse
chore(deps): update composer.lock dependencies
ci: isolate PHPStan tmpDir per repository
```
