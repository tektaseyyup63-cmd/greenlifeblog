<?php

return [
    'blocked_terms' => array_values(array_filter(array_map('trim', explode(',', (string) env('COMMENT_BLOCKED_TERMS', ''))))),
];
