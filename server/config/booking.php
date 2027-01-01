<?php

return [
    // Cancel within this many hours before slot start -> refund 50%. More than this -> full refund.
    'cancellation_refund_cutoff_hours' => (int) env('CANCELLATION_REFUND_CUTOFF_HOURS', 4),
    'late_cancellation_refund_percentage' => 50,
];
