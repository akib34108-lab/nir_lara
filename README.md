# Nirmanic

Nirmanic is a Laravel 12 business-management application for construction projects, shareholder investments, human resources, materials, equipment, and system administration.

## Requirements

- PHP 8.2 or newer
- Composer
- A supported SQL database configured in `.env`
- Node.js and npm for compiling frontend assets

## Local setup

1. Install PHP dependencies:

   ```sh
   composer install
   ```

2. Create the local environment file and application key:

   ```sh
   cp .env.example .env
   php artisan key:generate
   ```

3. Configure the database connection in `.env`, then apply migrations and seed the role/permission catalog:

   ```sh
   php artisan migrate
   php artisan db:seed --class=RolePermissionSeeder
   ```

4. Install and compile frontend assets:

   ```sh
   npm install
   npm run build
   ```

5. Start the development server:

   ```sh
   php artisan serve
   ```

If the application serves uploaded files from Laravel's public disk, create the storage link with `php artisan storage:link`.

## Authorization and dashboards

Dashboard and module access is controlled by Spatie permissions. The seeded roles and permissions are defined in `database/seeders/RolePermissionSeeder.php`. Assign only the permissions required for each user's work.

The construction, shareholder, and system dashboards require `projects-list`, `sites-list`, and `users-list`, respectively. Permission-management routes require their matching `permissions-*` permission.

## API

API endpoints use Sanctum authentication and the relevant application permission:

- `GET /api/projects` requires `projects-list`.
- `GET /api/team-members` requires `users-list` and returns paginated results (25 per page).
- `GET /api/user` requires Sanctum authentication.
- `POST /api/chatbot/chat` requires Sanctum authentication and is rate limited. Chat context is held in the browser/server request only; it is not saved to the database. Nira can use allowlisted public project/site fields, but cannot access shareholder, employee, payroll, or payment records.

Provision API tokens through a trusted administrative or console workflow; there is no public token-creation endpoint. For example, an authorized operator can issue a token for a known user using `$user->createToken()` in Tinker. API permissions are still checked after token authentication.

### Nira AI setup

Nira uses the configured local Ollama model. Install and start Ollama, download the configured model (the default is `qwen2.5:1.5b`), and set `OLLAMA_BASE_URL`, `OLLAMA_MODEL`, and optionally `OLLAMA_TIMEOUT` in `.env`.

Web search is optional. Set `TAVILY_API_KEY` in `.env` to enable it; requests asking for web search return a configuration error when the key is missing rather than silently claiming to search. Run `php artisan config:clear` after changing service configuration.

Signed-in users can attach PDF, DOCX, or TXT files up to 10 MB. Text is extracted for that request only; legacy binary DOC files are not supported. No conversation or uploaded file content is stored by the application.

## Tests

Run the PHPUnit suite with:

```sh
php artisan test
```

Configure a dedicated testing database in `phpunit.xml` or the test environment; feature tests should not use production data.
