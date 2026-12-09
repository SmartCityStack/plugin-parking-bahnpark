# DB BahnPark parking source

`smartcitystack/plugin-parking-bahnpark` connects the DB BahnPark API to the
SmartCityStack parking importer. It imports parking facilities and refreshes
the reported ranges of available spaces.

## Installation

The plugin requires PHP 8.5 or later within PHP 8, Laravel 13, and a
SmartCityStack backend that provides `ParkingSource` and `SourceRegistry`.
Run these commands from that backend:

```bash
composer config repositories.bahnpark vcs https://github.com/SmartCityStack/plugin-parking-bahnpark.git
composer require "smartcitystack/plugin-parking-bahnpark:^0.1"
```

Laravel registers the source as `bahnpark` through package discovery.

## Configuration and import

- `BAHNPARK_CLIENT_ID` and `BAHNPARK_SECRET` authenticate against DB BahnPark.
- `BAHNPARK_ZIP_CODE` limits facility discovery and defaults to `661`.

Import facilities and their availability:

```bash
php artisan parking:update bahnpark --facilities
```

When the backend Laravel scheduler is running, its shared parking job
refreshes availability for known facilities every ten minutes.

The plugin is distributed under the [MIT License](LICENSE).
