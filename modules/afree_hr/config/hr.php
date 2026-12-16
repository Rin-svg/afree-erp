<?php

declare(strict_types=1);

return [
    // Jours fériés fixes au format « m-d » (Cameroun). Les fêtes mobiles sont à ajouter par l'admin.
    'fixed_holidays' => ['01-01', '02-11', '05-01', '05-20', '08-15', '12-25'],
    'default_currency' => 'XAF',
    'per_page' => ['default' => 25, 'max' => 100],
];
