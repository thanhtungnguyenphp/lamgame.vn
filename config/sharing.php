<?php

return [
    'image_disk' => env('SHARING_IMAGE_DISK', 'private'),
    'image_max_bytes' => 8 * 1024 * 1024,
    'image_max_pixels' => env('SHARING_IMAGE_MAX_PIXELS', 24_000_000),
    'image_url_minutes' => 5,
    'recipient_token_minutes' => 10,
    'idempotency_days' => 7,
    // Fail closed: the sharing API is never allowed to trust a JWT alone.
    'require_account_lookup' => env('SHARING_REQUIRE_FIREBASE_ACCOUNT_LOOKUP', true),
    'terms_version' => env('SHARING_TERMS_VERSION', '2026-10-19.v1'),
    'invitation_hours_before_draw' => env('SHARING_INVITATION_HOURS_BEFORE_DRAW', 0),
    // Minutes to wait after the region's official draw time before a share result
    // may be concluded. Guards against scraping a half-published result page.
    'result_settle_minutes' => env('SHARING_RESULT_SETTLE_MINUTES', 15),
    // Max times the maintain command will re-dispatch a pending outbox event
    // before dead-lettering it as "failed".
    'outbox_max_attempts' => env('SHARING_OUTBOX_MAX_ATTEMPTS', 8),
];
