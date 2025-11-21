<?php

namespace App\Observers;

use App\Models\OutlookCalendarModule;

class OutlookCalendarModuleObserver
{
    public function creating(OutlookCalendarModule $doc)
    {
        if (company()) {
            $doc->company_id = company()->id;
        }
    }
}