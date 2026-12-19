<?php

return [
    'intake_enabled' => env('ADMISSION_EXAM_INTAKE_ENABLED', false),
    // Populate only with approved term/program policies; an empty list never grants an exemption.
    'policies' => [],
];
