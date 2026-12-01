<?php

return [
    // true = celý web noindex a robots.txt zakáže vše (testovací prostředí).
    'noindex' => (bool) env('SEO_NOINDEX', false),
];
