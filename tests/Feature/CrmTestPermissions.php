<?php

declare(strict_types=1);

namespace Tests\Feature;

trait CrmTestPermissions
{
    /** Every permission of the CRM module. */
    private const array CRM_ALL = [
        'crm.lead.read', 'crm.lead.create', 'crm.lead.update', 'crm.lead.convert',
        'crm.opportunity.read', 'crm.opportunity.create', 'crm.opportunity.update', 'crm.opportunity.close',
        'crm.activity.read', 'crm.activity.manage',
    ];
}
