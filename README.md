# Authxolote - Authentication and Role Management System

Authxolote is a robust API built with Laravel 12 that provides an out-of-the-box authentication, role, and permission management system (RBAC). It uses Laravel Passport for OAuth2 token issuance and a dynamic system called "Flow" for resource management. It is API-only and does not serve a frontend.

## 🚀 Prerequisites

- PHP >= 8.4
- Composer
- MySQL / PostgreSQL / SQLite

## 🛠️ Installation and Configuration

Follow these steps to get the project up and running:

1. **Clone the repository:**
   ```bash
   git clone https://github.com/AxoloteSource/Authxolote
   cd Authxolote
   ```

2. **Install dependencies:**
   ```bash
   composer install
   ```

3. **Configure the environment:**
   Copy the example file and configure your database credentials and root user information.
   ```bash
   cp .env.example .env
   ```
   In your `.env` file, make sure to set the following variables for the initial seeder:
   - `ROOT_USER_NAME`: The name of the root user.
   - `ROOT_USER_EMAIL`: The email address of the root user.
   - `ROOT_USER_PASSWORD`: The password for the root user.

   **OTP delivery environment variables:**
   OTP codes are delivered asynchronously through the external Messages service using the `axolote-source/messages-sdk` package. Configure:
   - `OTP_DELIVERY_DRIVER`: Delivery driver. Use `messages` (default) to send through the Messages service, or `fake` to only record the sent codes (useful for local development and testing).
   - `AXMESSAGES_URL`: Base URL of the Messages service, without `/api/v1`. Required when using the `messages` driver.
   - `AXMESSAGES_TOKEN`: Bearer token used to authenticate against the Messages service.
   - `AXMESSAGES_DEBUG`: Enables SDK debug logging. Defaults to `false`.
   - `AXMESSAGES_DISABLED`: Never enable it in production; the SDK would fake successful deliveries. Defaults to `false`.
   - `OTP_EMAIL_TEMPLATE`: Email template used for every purpose except `password_reset`. Defaults to `verify_email`.
   - `OTP_EMAIL_TEMPLATE_PASSWORD_RESET`: Email template used for `password_reset`. Defaults to `forgot_password`.
   - `OTP_WHATSAPP_TEMPLATE`: WhatsApp template name. Defaults to `verify_email`; the template must exist in Messages before enabling the channel.
   - `OTP_SMS_MESSAGE`: Plain text SMS used for every purpose except `password_reset`. The `:code` placeholder is replaced with the generated code. Defaults to `Your verification code is :code`.
   - `OTP_SMS_MESSAGE_PASSWORD_RESET`: Plain text SMS used for `password_reset`. Defaults to `Your password reset code is :code`.

   `POST /api/v1/otp/challenges` accepts an optional `logo_url` that is forwarded to the email template. When omitted, the email is sent without a logo. The `channel` may be `email`, `whatsapp` or `sms`.

   If `AXMESSAGES_URL` or `AXMESSAGES_TOKEN` is empty, OTP delivery fails with the message `The messages service is not configured.`.

   Generate the application key:
   ```bash
   php artisan key:generate
   ```

4. **Migrations and Seeders:**
   Run migrations to create the necessary tables, including Passport tables.
   ```bash
   php artisan migrate --seed
   ```

5. **Install Laravel Passport:**
   Generate the encryption keys required for personal access and client tokens.
   ```bash
   php artisan passport:client --personal --name="Laravel Personal Access Client"
   ```

6. **Start the server:**
   ```bash
   php artisan serve
   ```

---

## 🏗️ Architecture and Models

### Main Models
- **User**: Represents system users. Each user is assigned a `role_id`.
- **Role**: Defines available roles (e.g., Root, Admin, User).
- **Action**: Represents a specific permission or action within the system (e.g., `auth.role.index`).
- **Setting**: Dynamic configuration system.
- **SettingValueType**: Defines value types for configurations.

### `IsAllow` Middleware
The system uses a custom middleware (`AxoloteSource\Logics\Middleware\IsAllow`) to verify if the authenticated user has the necessary permission (`Action`) to execute a specific route.

---

## 📡 API Documentation

All APIs are located under the `/api/v1` prefix.

### 🔐 Authentication (`routes/modules/auth.php`)

| Method | Endpoint | Description | Parameters | Response | Requires Auth |
|---|---|---|---|---|---------------|
| POST | `/login` | Logs in and returns a Passport token. | `email`, `password` | User data + `access_token` | No            |
| POST | `/validate-credentials` | Validates credentials without issuing a Passport token. Requires the `auth.validate-credentials` action. | `email`, `password` | `{"valid": bool}` | Yes           |
| POST | `/register` | Registers a new user. | `name`, `email`, `password`, `password_confirmation`, `role_key` | User data | No            |
| POST | `/logout` | Revokes the current access token. | None | `{"message": "Logged out"}` | Yes           |
| POST | `/me` | Gets the authenticated user's information. | None | User data + `role` | Yes           |
| POST | `/is-allowed` | Checks if the user has specific permissions. | `actions` (array) | `{"allowed": bool}` | Yes           |
| POST | `/recovery-password` | Initiates password recovery. | `email` | `token`, `expires_at`, `code_debug`* | No            |
| POST | `/change-password` | Initiates password change. | None | `token`, `expires_at`, `code_debug`* | Yes           |
| POST | `/reset-password` | Resets password using OTP. | `token`, `otp_code`, `password`, `password_confirmation` | Success message | No            |

\* `code_debug` is only returned if `APP_ENV` is not `production`.

### 👥 Role Management (`routes/modules/roles.php`)

Requires authentication via Bearer Token.

| Method | Endpoint | Description | Parameters | Required Permission |
|---|---|---|---|---|
| GET | `/roles` | Lists all roles. | `page`, `limit`, `order`, `search`, `filters` | `auth.role.index` |
| POST | `/roles/attach/actions` | Assigns actions/permissions to roles. | `roles` (array of `{id: role_id, actions: [ids]}`) | `auth.role.attach.actions` |
| GET | `/roles/{id}/actions` | Lists actions associated with a role. | `id` (path), `page`, `limit`, `order`, `search` | `auth.role.actions.index` |
| PUT | `/roles/{id}/actions/{actionId}` | Updates a specific action for a role. | `id` (path), `actionId` (path), `active` (bool) | `auth.role.actions.update` |

### 🌊 Flow API (`routes/modules/flow.php`)

Flow is a dynamic system that allows performing CRUD operations on registered models in a generic way.

**Currently supported models:** `actions` (more can be added in `FlowIndexLogic.php`).

| Method | Endpoint | Description | Parameters | Required Permission |
|---|---|---|---|---|
| GET | `/{model}` | Lists model records with search and pagination support. | `page`, `limit`, `order`, `search`, `filters` | `auth.flow.index` |
| POST | `/{model}` | Creates a new record in the model. | Model-specific fields | `auth.flow.store` |
| GET | `/{model}/{id}` | Gets a specific record by ID. | `id` (path) | `auth.flow.show` |
| PUT | `/{model}/{id}` | Updates an existing record. | `id` (path) + Fields to update | `auth.flow.update` |
| DELETE | `/{model}/{id}` | Deletes a record (supports SoftDelete). | `id` (path) | `auth.flow.delete` |

---

## 🛠️ Technologies Used

- **Laravel 12**: Core framework.
- **Laravel Passport**: OAuth2 authentication.
- **Spatie Laravel Data**: For structured data transfer (DTOs).
- **Laravel Idea**: Support for IDE development.

## 📦 SDK
You can use the official SDK for faster integration: [Authxolote SDK](https://github.com/AxoloteSource/authxolote-sdk)

---

## 📄 License
This project is open-source software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Calidad de código, hooks pre-commit y CI

### Configurar hooks pre-commit (local)
1. Activa la carpeta de hooks del repositorio:
   ```bash
   git config core.hooksPath .githooks
   ```
2. Asegúrate de que el hook tenga permisos de ejecución (Linux/macOS/WSL):
   ```bash
   chmod +x .githooks/pre-commit
   ```
3. Verifica que quedó activo (debe imprimir `.githooks`):
   ```bash
   git config --get core.hooksPath
   ```

En cada `git commit`, el hook ejecutará **Laravel Pint** y **Larastan (PHPStan)** sobre los archivos `.php` en stage. *(En emergencias puedes omitirlo con `git commit --no-verify`.)*

### Comandos útiles locales
- Estilo (Pint): `vendor/bin/pint --test`
- Análisis estático (Larastan): `vendor/bin/phpstan analyse --memory-limit=1G`
- Pruebas: `php artisan test`
- Auditoría de dependencias: `composer audit`

### Workflows de GitHub Actions (sincronización manual)
Los workflows `reusable_backend_tests.yml`, `reusable_quality_checks.yml` y `reusable_security_checks.yml` en `.github/workflows/` son autocontenidos (sin dependencia de `axolotesource-ci`). Si modificas alguno de estos workflows aquí, recuerda **sincronizar manualmente** el cambio en los otros repositorios (`authxolote`, `messages` y `rewards-web`).

### Configuración de CI, Runner y Base de Datos QA
- **Runner por defecto:** `["self-hosted", "rewards"]`. Se puede cambiar sin editar código creando la variable de repositorio **`CI_RUNNER`** en *Settings → Secrets and variables → Actions → Variables* (ej. `["self-hosted", "rewards"]`).
- **Secret requerido:** **`TEST_DB_PASSWORD`** en *Settings → Secrets and variables → Actions → Secrets*.
- **Base de datos QA esperada en MySQL del runner:** `axauth_qa` y usuario `axauth_qa_user` (con la contraseña de `TEST_DB_PASSWORD`).
- **Checks de PR (`pr_checks.yml`):**
  - `Backend Tests`: `artisan test` con MySQL QA y generación de llaves Passport (`passport:keys`).
  - `Quality Checks`: Laravel Pint + Larastan (`phpstan.neon`, nivel 4 con `phpstan-baseline.neon`).
  - `Security Checks`: `composer audit --locked` y escaneo de secretos con `gitleaks`.
