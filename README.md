# CataFilm
Coursework №6  A server-based web application for keeping your own film buff’s diary (a simplified version of Letterboxd)

## Running the project

```bash
cp .env.example .env   # skip if .env already exists
touch database/database.sqlite   # skip if the file already exists
chmod 666 database/database.sqlite

docker compose up -d --build

docker compose exec app composer install --no-interaction --prefer-dist
docker compose exec app php artisan key:generate   # skip if APP_KEY is already set in .env
docker compose exec app php artisan migrate
docker compose exec app php artisan db:seed
```

The app is served on **http://localhost:8000**.

Notes:
- The project directory is bind-mounted into `app` and `nginx` at `/var/www/html`. PHP code changes are available immediately without rebuilding the image.
- Artisan and Composer commands run in `app` write directly to the project directory on your computer. Generated files appear in your IDE and survive container recreation.
- The container uses the local `vendor/` directory. Run `docker compose exec app composer install --no-interaction --prefer-dist` on a fresh checkout and after changing `composer.lock`.
- Rebuild the image after changing the Dockerfile or system dependencies. After changing Compose mounts, run `docker compose up -d --force-recreate app nginx`; restarting existing containers does not update their mounts.

For example, generate a request from the project directory:

```bash
docker compose exec app ./artisan make:request Api/ExampleRequest
```

The file is created at `app/Http/Requests/Api/ExampleRequest.php` on your computer. Use `make:request ExampleRequest` to create it directly in `app/Http/Requests`.

Keep `artisan` line endings set to LF, as required by `.gitattributes`, so that `./artisan` runs correctly in the Linux container.

## API documentation (Swagger)

Once the app is running:

- Swagger UI: http://localhost:8000/api/documentation
- Raw OpenAPI JSON: http://localhost:8000/docs/api-docs.json

The docs are generated from `@OA\*` annotations in `app/Annotations/Api` and `app/Http/Controllers/Api`. In local development, `L5_SWAGGER_GENERATE_ALWAYS=true` (set in `.env`) makes them regenerate automatically on every request, so no manual step or image rebuild is needed after changing annotations.
