<?php

declare(strict_types=1);

return [
    'open_lead' => 'Open the lead',
    'open_opportunity' => 'Open the opportunity',
    'open_record' => 'Open the record',
    'due_at' => 'Due: :date',
    'reason' => 'Reason: :reason',
    'assigned_lead' => [
        'subject' => 'CRM: the lead :name is assigned to you',
        'line' => 'You are now in charge of the lead :name (company: :company).',
    ],
    'assigned_opportunity' => [
        'subject' => 'CRM: the opportunity “:title” is assigned to you',
        'line' => 'You are now in charge of the opportunity “:title” (estimated amount: :amount).',
    ],
    'assigned_activity' => [
        'subject' => 'CRM: new activity “:subject”',
        'line' => 'An activity was assigned to you: :type “:subject”, for :about.',
    ],
    'opportunity_won' => [
        'subject' => 'CRM: the opportunity “:title” is won',
        'line' => 'Good news: the opportunity “:title” (:amount) you are in charge of has been won.',
    ],
    'opportunity_lost' => [
        'subject' => 'CRM: the opportunity “:title” is lost',
        'line' => 'The opportunity “:title” (:amount) you are in charge of has been marked as lost.',
    ],
];
