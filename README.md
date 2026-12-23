# Ecommerce with AI

A Laravel 13 and React dashboard for managing products, categories, and users. The app uses Inertia, TypeScript, Tailwind CSS, and the Laravel React starter kit. Administrators can upload product photos manually. One designated local administrator can also generate images with Codex CLI.

## Run locally

Install PHP 8.4 or later with PDO SQLite, Composer, Node.js 22.18+ on the 22.x line or 24.11+, and npm. Enable PHP GD for image generation and image tests.

For a fresh checkout on macOS or Linux, run these commands from the repository root.

```bash
cp .env.example .env
touch database/database.sqlite
composer setup
php artisan storage:link
composer dev
```

The default configuration uses SQLite. For MySQL, create an empty database and update the database settings in `.env` before running `composer setup`. This command installs dependencies, generates an application key, runs migrations, and builds frontend assets. **Use it only for initial setup** to avoid replacing an existing application key.

## Store assistant

The chat bubble uses the same local owner, Codex binary, feature switch, and ChatGPT login as product image generation. Set up the image generation settings below. On an existing checkout, install the updated Composer and npm dependencies, check the database target, run `php artisan migrate`, rebuild assets, and restart `composer dev`. The default queue listener handles chat. No separate API key is required.

Conversations stay scoped to their owner in Laravel. Each question uses a fresh ephemeral Codex process with recent context. For data questions Laravel validates the requested reports, runs read-only queries, and sends the results to Codex for the answer. This uses your ChatGPT allowance. Results can include customer names and purchase amounts. Keep credentials out of messages. Category sales use current membership and gross item values, so categories can overlap. Use Purchases for net totals.

## Create your first product

1. Open [the local app](http://localhost:8000), register, and verify your email. With the default log mailer, find the verification URL in `storage/logs/laravel.log`.
2. In a second terminal, grant access to your verified account. Replace the example email with yours.

    ```bash
    php artisan admin:grant you@example.com
    ```

3. Refresh [Dashboard](http://localhost:8000/dashboard). Open **Categories** and create at least one category.
4. Open **Products → Add product**. Enter a name, price, stock quantity, and description. Select one or more categories.
5. Add up to eight JPG, PNG, or WebP images. Each file can be up to 2 MB. PHP’s total request size limit also applies. Choose a cover and save.

## Optional Codex image generation

On a trusted local machine, run `codex login status` and confirm the worker account is signed in with ChatGPT. Set these values in your private `.env`, replacing the example path and administrator ID.

```dotenv
AI_IMAGE_GENERATION_ENABLED=true
CODEX_BINARY=/absolute/path/to/codex
CODEX_OWNER_USER_ID=1
CODEX_GENERATION_TIMEOUT=300
```

Restart `composer dev` to start the image worker and cleanup scheduler. Choose **Generate image** in the product editor. Review the prompt built from the product details or write your own. Preview the result, select **Add to gallery**, and save the product.

Generation uses your ChatGPT allowance and may consume available credits. There is no API key fallback. See the [image generation guide](docs/product-images.md) for worker configuration, privacy, and troubleshooting.

## Development

Dashboard routes live in [routes/web.php](routes/web.php). Controllers delegate work to injected [actions](app/Actions), and [strategies](app/Strategies) handle sorting and image generation. The [React dashboard pages](resources/js/pages/dashboard) reuse [shared CRUD components](resources/js/components/management.tsx).

Run checks for the area you changed. Image generation tests use fake processes and consume no Codex credits.

```bash
php artisan test tests/Feature/AdminProductsTest.php
php artisan test tests/Feature/ProductImageGenerationTest.php
npm run types:check
npm run check
npm run build
```
