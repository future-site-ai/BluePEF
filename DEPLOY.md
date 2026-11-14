# Deploying BluePEF

This repository is open source and **is not deployed by its maintainers**. Anyone can run their own instance.

## Docker (recommended)

1. `cp .env.docker.example .env.docker` and set at least: `APP_SECRET` (random), `MARIADB_PASSWORD`,
   `MARIADB_ROOT_PASSWORD`, `DATABASE_URL` (same password), `APP_URL`.
2. Set `BLUEPEF_SEED_DEMO=0`.
3. `docker compose up -d --build`. The entrypoint runs migrations, imports reference data and creates the questionnaire.
4. `make admin EMAIL=you@example.org`.
5. Put a reverse proxy with HTTPS in front of port 8080. Back up the `database` volume.
6. Replace `templates/page/privacy.html.twig` with your organisation's privacy notice.

## Shared hosting (PHP 8.2+, MariaDB)

Upload the code, run `composer install --no-dev --optimize-autoloader`, point the web root to `public/`, create
`.env.local` with `APP_ENV=prod` and the values above, then run the same console commands as the Docker entrypoint
(`docker/entrypoint.sh`).

## Updating

`git pull`, then `docker compose up -d --build` (migrations run automatically). If you use your own factor file,
keep it outside `data/` changes or merge new codes from the updated `open-factors-2025.csv`.
