<?php

return [
    /*
    | Whether search engines may index school websites. Off everywhere except production,
    | so staging and local copies never compete with the real site in Google.
    */
    'indexable' => (bool) env('SEO_INDEXABLE', env('APP_ENV') === 'production'),
];
