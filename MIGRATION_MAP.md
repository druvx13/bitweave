# Migration Map

This document maps the legacy files to their new locations in the Slim 4 application.

| Legacy File | New Location / Component | Description |
|---|---|---|
| `public/index.php` | `public/index.php` (Front Controller) | Entry point, handles routing and DI container setup. |
| `src/functions.php` | `src/Service/CryptoService.php` | Logic moved to `CryptoService` class. |
| `views/main.view.php` | `templates/main.php` | View template, rendered by `PhpRenderer`. |
| `public/style.css` | `public/style.css` | Static asset, preserved. |
| `public/app.js` | `public/app.js` | Static asset, preserved. |

## Routing Logic

| Legacy Route | New Route | Method | Controller |
|---|---|---|---|
| `/` (GET) | `/` | GET | `App\Controller\HomeController::index` |
| `/` (POST) | `/` | POST | `App\Controller\HomeController::process` |
