<?php

return [
    'enabled' => (bool) env('AI_IMAGE_GENERATION_ENABLED', false),
    'binary' => env('CODEX_BINARY', 'codex'),
    'owner' => (int) env('CODEX_OWNER_USER_ID', 0),
    'timeout' => max(30, min(600, (int) env('CODEX_GENERATION_TIMEOUT', 300))),
];
