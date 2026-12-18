<?php

declare(strict_types=1);

return [
    'open_lead' => 'Ouvrir le prospect',
    'open_opportunity' => 'Ouvrir l’opportunité',
    'open_record' => 'Ouvrir la fiche',
    'due_at' => 'Échéance : :date',
    'reason' => 'Raison : :reason',
    'assigned_lead' => [
        'subject' => 'CRM : le prospect :name vous est attribué',
        'line' => 'Vous êtes maintenant responsable du prospect :name (société : :company).',
    ],
    'assigned_opportunity' => [
        'subject' => 'CRM : l’opportunité « :title » vous est attribuée',
        'line' => 'Vous êtes maintenant responsable de l’opportunité « :title » (montant estimé : :amount).',
    ],
    'assigned_activity' => [
        'subject' => 'CRM : nouvelle activité « :subject »',
        'line' => 'Une activité vous a été attribuée : :type « :subject », pour :about.',
    ],
    'opportunity_won' => [
        'subject' => 'CRM : l’opportunité « :title » est gagnée',
        'line' => 'Bonne nouvelle : l’opportunité « :title » (:amount) dont vous êtes responsable a été gagnée.',
    ],
    'opportunity_lost' => [
        'subject' => 'CRM : l’opportunité « :title » est perdue',
        'line' => 'L’opportunité « :title » (:amount) dont vous êtes responsable a été marquée comme perdue.',
    ],
];
