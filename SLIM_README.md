# Slim 4 Application

This is the migrated version of the Spectral Bitweave Cipher application, running on Slim 4.

## Setup

1. **Install Dependencies**
   ```bash
   composer install
   ```

2. **Environment Configuration**
   Copy `.env.example` to `.env` (optional, no DB required for this app currently but config is ready).
   ```bash
   cp .env.example .env
   ```

3. **Run Locally**
   You can use the built-in PHP server:
   ```bash
   php -S localhost:8000 -t public
   ```
   Access at `http://localhost:8000`.

## Architecture

- **Framework**: Slim 4
- **Container**: PHP-DI
- **View Engine**: PHP-View (Native PHP templates)
- **Structure**:
  - `src/Controller`: Route handlers (Controllers).
  - `src/Service`: Business logic.
  - `templates`: View files.
  - `public`: Web root and static assets.
  - `config`: Configuration files (routes, middleware setup in `public/index.php` for simplicity in this migration).

## Verification

Run the verification script to ensure functionality:
```bash
php tests/verification.php
```

## Rollback

To see the original file structure, refer to the previous git commit. The logic has been preserved with strict parity.
