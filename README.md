# CataFilm

Coursework №6 A server-based web application for keeping your own film buff’s diary (a simplified version of Letterboxd)

## Running the project

### Initial setup

Choose the setup commands for your platform and shell.

**[Windows only — PowerShell]**

```powershell
Copy-Item .env.example .env   # skip if .env already exists
```

**[Linux / macOS / Git Bash]**

```bash
cp .env.example .env   # skip if .env already exists
```

### Development

**[All platforms]**

```bash
docker compose -f compose.dev.yaml up --build -d postgres workspace
```

```bash
docker compose -f compose.dev.yaml exec postgres sh -c 'until pg_isready -U "$POSTGRES_USER" -d "$POSTGRES_DB"; do sleep 1; done'
```

```bash
docker compose -f compose.dev.yaml exec workspace composer install
```

```bash
docker compose -f compose.dev.yaml exec workspace php artisan key:generate   # skip if APP_KEY is already set in .env
```

```bash
docker compose -f compose.dev.yaml exec workspace php artisan migrate
```

```bash
docker compose -f compose.dev.yaml exec workspace php artisan db:seed
```

```bash
docker compose -f compose.dev.yaml up --build -d app nginx
```

## Bootstrap and Sass

Install dependencies for frontend with these commands:

```bash
npm install
```

```bash
npm run dev
```

The development applocation is accesible at **http://localhost:8000**.

For database administratration pgadmin runs at **http://localhost:5050** and it's default username and email can be edited in .env file.

```bash
docker compose -f compose.dev.yaml up -d pgadmin
```

### Production

**[All platforms]**

```bash
docker compose -f compose.prod.yaml up --build -d
```

```bash
docker compose -f compose.prod.yaml exec app php artisan migrate --force
```

The production applocation is accesible at **http://localhost:80**.

## API documentation (Swagger)

Once the app is running:

- Swagger UI: http://localhost:8000/api/documentation
- Raw OpenAPI JSON: http://localhost:8000/docs/api-docs.json

The docs are generated from `@OA\*` annotations in `app/Annotations/Api` and `app/Http/Controllers/Api`. In local development, `L5_SWAGGER_GENERATE_ALWAYS=true` (set in `.env`) makes them regenerate automatically on every request, so no manual step is needed after changing annotations. (rebuild the image as noted above).
