<?php

return [
    // Cloudinary folder that stores private government ID PDFs.
    'government_id_pdfs_path' => env('VENDOR_GOVERNMENT_ID_PDFS_PATH', 'booking-platform-api-uploads/vendor-documents'),

    // Signed URLs grant temporary access, so keep the expiry short.
    'government_id_url_ttl_seconds' => (int) env('VENDOR_GOVERNMENT_ID_URL_TTL_SECONDS', 300), //5 mins
];
