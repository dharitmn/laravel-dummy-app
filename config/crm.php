<?php

/*
|--------------------------------------------------------------------------
| CRM retirement switches (decision D1)
|--------------------------------------------------------------------------
|
| The CRM (customers and projects) is retired with these switches, not by deleting code
| or data. Turning a switch off hides that part of the CRM; turning it back on restores
| it, because no CRM data is changed.
|
| web_enabled: the admin portal's customer and project pages, their sidebar links and
|              the CRM dashboard widgets. Turn off after taking a CRM backup
|              (php artisan crm:backup /path/outside/the/app).
| api_enabled: the CRM staff API used by the staff mobile app. Stays on until the
|              customer app replaces the staff app (Phase 7).
|
*/

return [

    'web_enabled' => (bool) env('CRM_WEB_ENABLED', true),

    'api_enabled' => (bool) env('CRM_API_ENABLED', true),

];
