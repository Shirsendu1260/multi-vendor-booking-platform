<?php

return [
    // Fixed page size for every paginated endpoint. Clients cannot override it.
    'max_paginated_data_count' => (int) env('MAX_PAGINATED_DATA_COUNT', 15),
];
