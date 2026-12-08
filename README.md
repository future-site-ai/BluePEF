<p align="center">
  <img src="public/images/logo.png" alt="BluePEF" height="90">
</p>

<h1 align="center">BluePEF</h1>

<p align="center">
  <strong>A free, open-source self-assessment of the climate footprint of diving centres and marine tourism.</strong><br>
  Travel, boats, equipment, water, energy and waste, with anonymous accounts and open emission factors.
</p>

<p align="center">
  <a href="LICENSE"><img alt="License: MIT" src="https://img.shields.io/badge/license-MIT-green.svg"></a>
  <a href="DATA_SOURCES.md"><img alt="Open data" src="https://img.shields.io/badge/data-open%20licences-blue.svg"></a>
  <img alt="PHP 8.2+" src="https://img.shields.io/badge/PHP-8.2%2B-777bb4.svg">
  <img alt="Symfony 6.4" src="https://img.shields.io/badge/Symfony-6.4-black.svg">
</p>

---

BluePEF lets a diving centre estimate its yearly greenhouse-gas emissions (kg CO2 eq) in a few minutes. It answers
questionnaires about how divers travel, the fuel the boats use, the equipment and tank filling, waste and
wastewater, electricity and water. Every answer is multiplied by an **open emission factor** with a public source.

**No email or name is needed:** a centre picks its country and city and gets a random login and password.

Its sister project [GreenBluePEF](https://github.com/future-site-ai/greenbluepef) covers more services and products,
with studies per period and per unit. Both share the same open emission factor file.

> ⚠️ **Results are estimates** for awareness and research. They are **not** a certified Product Environmental
> Footprint (PEF) study. See [DATA_SOURCES.md](DATA_SOURCES.md).

## Features

- **Six categories**: travelling (with a map), equipment and gear, diving operations (boat fuel), waste management
  (diving and office waste, waste transport, wastewater), water and energy, green practices (text answers)
- **Anonymous accounts** with a strong random password shown once, login throttling
- **Country-aware electricity**: the grid factor of the centre's country (Ember data for EU countries)
- **Admin back office**: dive centres, users, questions, each centre's results, and an overall report
- **Open data only**: UK DESNZ 2025, Ember, IPCC, Our World in Data; illustrative values are clearly labelled
- **Demo data**: four AI-generated dive centres with answers (semi-real, not from official datasets)

## Quick start (Docker)

You need [Docker](https://docs.docker.com/get-docker/) with Compose.

```bash
git clone https://github.com/future-site-ai/bluepef.git && cd bluepef
docker compose up -d --build
```

Open <http://localhost:8080>. The first start creates the database, imports the reference data, the questionnaire
and the demo data:

| Account | Login | Password |
|---|---|---|
| Administrator | `admin@example.org` | `demo-password` |
| Dive centre | `user@example.org` | `demo-password` |

`make` lists handy shortcuts (`make logs`, `make admin EMAIL=you@example.org`, …).

### Your own instance

1. `cp .env.docker.example .env.docker` and set `APP_SECRET`, the database passwords and `APP_URL`.
2. Set `BLUEPEF_SEED_DEMO=0` (the demo accounts have a public password).
3. `docker compose up -d --build`, then `make admin EMAIL=you@example.org`.
4. Put HTTPS in front (reverse proxy), and replace the privacy page `templates/page/privacy.html.twig` with your details.

More in [SECURITY.md](SECURITY.md) and [DEPLOY.md](DEPLOY.md).

## Emission factors and your own data

The calculators read `data/emission-factors/open-factors-2025.csv` (set by `EMISSION_FACTORS_FILE`). To use your
own values, copy the file, change the values (keep the codes) and point `EMISSION_FACTORS_FILE` to it. A row with an
empty `country_iso2` is generic; add rows with a country code to override it for that country. Columns and sources:
[DATA_SOURCES.md](DATA_SOURCES.md).

## Development

Requirements: PHP 8.2+ with `intl`, `pdo_mysql`, `pdo_sqlite`; Composer; MariaDB 10.11+ (or the Docker one).
There is **no Node build**: front-end libraries are committed in `public/vendor/` (`tools/update-vendor.sh` updates them).

```bash
composer install
# .env.local (gitignored):
#   APP_SECRET=<random>
#   DATABASE_URL="mysql://user:pass@127.0.0.1:3306/bluepef?serverVersion=11.4.0-MariaDB&charset=utf8mb4"
php bin/console doctrine:migrations:migrate -n
php bin/console app:reference:import
php bin/console app:seed --demo
php -S 127.0.0.1:8000 -t public
```

Tests use SQLite and need no services: `php bin/phpunit` (or `make qa` for lint + tests).

| Command | What it does |
|---|---|
| `app:reference:import` | Countries, cities, airports (GeoNames, OurAirports) |
| `app:seed [--demo]` | Questionnaire; `--demo` adds fictional dive centres and answers |
| `app:create-admin <email>` | Create an administrator (asks for the password) |

## Contributing

Bug reports, open emission factors, translations and code are welcome. Please read
[CONTRIBUTING.md](CONTRIBUTING.md) and the [Code of Conduct](CODE_OF_CONDUCT.md). Report security problems
privately (see [SECURITY.md](SECURITY.md)).

## Citing

If you use BluePEF in research, please cite it (see [CITATION.cff](CITATION.cff)) and the data sources of the
factors you used.

> **Note on the demo data:** the demo dive centres, accounts and answers were **AI-generated**.
> They are semi-real (realistic values, close to real-world cases) but they **do not come from official datasets**
> and do not describe any real business or person. The photos and illustrations in the app are also AI-generated.
> The emission factors are a separate thing: they come from the open sources listed in [DATA_SOURCES.md](DATA_SOURCES.md).

## About the project

BluePEF was built by **[Future Site](https://futuresite.it)** for the **[ecoRoute project](https://ecoroute.eu/)**,
funded by the European Union.

<p>
  <img src="public/images/ecoroute.png" alt="ecoRoute" height="70">
  &nbsp;&nbsp;
  <img src="public/images/eu-funded.png" alt="Funded by the European Union" height="56">
</p>

Views and opinions expressed are those of the author(s) only and do not necessarily reflect those of the European
Union. Neither the European Union nor the granting authority can be held responsible for them.

## License

BluePEF is open source under the [MIT License](LICENSE). The bundled data keeps the licence of its source
(Open Government Licence v3.0, CC BY 4.0, public domain): see [DATA_SOURCES.md](DATA_SOURCES.md).

---

<p align="center">Made by <a href="https://futuresite.it"><strong>Future Site</strong></a> for the <a href="https://ecoroute.eu/"><strong>ecoRoute project</strong></a></p>
