<?php

return [
    // Total digits displayed for odometer-style meter readings (admin manual entry and previews)
    // Example: 5 => 00000, 6 => 000000. You can override via env METER_ODOMETER_DIGITS=6
    'odometer_digits' => env('METER_ODOMETER_DIGITS', 5),
];