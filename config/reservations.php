<?php

return [
    'hold_minutes' => max(1, min(1440, (int) env('RESERVATION_HOLD_MINUTES', 30))),
    'max_tickets' => 20,
];
