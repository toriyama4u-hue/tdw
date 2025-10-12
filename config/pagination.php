<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Global Pagination Settings
    |--------------------------------------------------------------------------
    |
    | Centralized pagination configuration for Admin and Consumer portals.
    | per_page controls the default items per page. page_name controls the
    | query string parameter used for pagination.
    |
    */
    'per_page' => env('APP_PAGINATION_PER_PAGE', 10),
    'page_name' => env('APP_PAGINATION_PAGE_NAME', 'page'),
];