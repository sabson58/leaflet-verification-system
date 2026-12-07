<?php

return [
    // Maximum public verification attempts per minute per IP address.
    'verification_rate_per_minute' => (int) env('VERIFICATION_RATE_PER_MINUTE', 20),

    // Accepted leaflet document types and maximum upload size (kilobytes).
    'document_mimes' => ['pdf', 'jpg', 'jpeg', 'png', 'webp'],
    'document_max_kb' => (int) env('LEAFLET_DOCUMENT_MAX_KB', 10240),
];
