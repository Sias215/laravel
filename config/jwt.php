<?php

return [

    'secret' => env('JWT_SECRET'),

    'ttl' => (int) env('JWT_TTL', 7200),

    'algo' => 'HS256',

];
