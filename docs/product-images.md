# Local product image generation

Use this feature only on a trusted local machine. The CLI sends the editable prompt to OpenAI under the worker's ChatGPT login. No API key fallback is configured. Each generation can consume included usage or credits. Discarding a preview cannot undo a request already sent.

## Setup

1. Run `codex login status` as the OS account that runs Laravel. Verify that it reports ChatGPT. Enable PHP GD and use the database queue.
2. Set `APP_ENV=local`, `AI_IMAGE_GENERATION_ENABLED=true`, `CODEX_BINARY` to the absolute executable path, and `CODEX_OWNER_USER_ID` to your verified administrator ID in the private .env. The default CLI timeout is 300 seconds. The database queue retry interval must exceed the configured timeout plus 30 seconds.
3. Apply migrations and run `composer dev`. Restart it after changing configuration. Run `php artisan dev:list` to verify the product-images worker and scheduler are registered.
4. Open Products → Add product or Edit. Choose Generate image. Review the prefilled prompt or write your own, generate, and add the preview to the gallery. Choose the cover and save the product.

## Operation

The CLI adapter expects a macOS or Linux host, a ChatGPT login in the default Codex home, and the JSON thread events and generated_images directory layout tested with Codex CLI 0.179.0. If an extension update changes the executable path, update CODEX_BINARY and restart the worker.

The preview is private. Adding it to the gallery copies it to the browser as a JPEG and discards the temporary server preview. Normal upload limits apply. Only saving the form publishes it. Abandoned previews expire after 24 hours and the scheduler purges expired files hourly.

Run `php artisan test tests/Feature/ProductImageGenerationTest.php` for isolated tests with fake processes. No live requests run during these tests.
