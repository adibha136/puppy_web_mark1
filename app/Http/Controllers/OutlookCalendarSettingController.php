<?php

namespace App\Http\Controllers;

use App\Helper\Reply;
use App\Http\Requests\OutlookCalendar\StoreOutlookCalendar;
use App\Models\OutlookCalendarModule;
use App\Models\Company;
use Illuminate\Support\Facades\Artisan;

class OutlookCalendarSettingController extends AccountBaseController
{
    public function __construct()
    {
        parent::__construct();
        $this->pageTitle = 'Outlook Calendar Settings';
        $this->activeSettingMenu = 'outlook_calendar_settings';
        $this->middleware(function ($request, $next) {
            abort_403(!(user()->permission('manage_outlook_calendar_setting') == 'all'));
            return $next($request);
        });
    }

    public function index()
    {
        $this->globalSetting = global_setting();
        $this->companyOrGlobalSetting = companyOrGlobalSetting();
        $this->setting = company();
        
        // Get or create Outlook Calendar module settings
        $this->module = OutlookCalendarModule::firstOrCreate(
            ['company_id' => company()->id],
            [
                'lead_status' => 0,
                'leave_status' => 0,
                'invoice_status' => 0,
                'contract_status' => 0,
                'task_status' => 0,
                'event_status' => 0,
                'holiday_status' => 0,
            ]
        );

        return view('outlook-calendar-settings.index', $this->data);
    }

    public function store(StoreOutlookCalendar $request)
    {
        // Save Outlook calendar credentials
        $outlook_calendar_setting = global_setting();
        $outlook_calendar_setting->outlook_calendar_status = $request->status ? 'active' : 'inactive';
        $outlook_calendar_setting->outlook_client_id = $request->outlook_client_id;
        $outlook_calendar_setting->outlook_client_secret = $request->outlook_client_secret;
        $outlook_calendar_setting->outlook_tenant_id = $request->outlook_tenant_id;
        $outlook_calendar_setting->save();

        // Save Outlook calendar notification settings
        $module = OutlookCalendarModule::firstOrCreate(['company_id' => company()->id]);
        $module->lead_status = isset($request->lead_status) ? $request->lead_status : 0;
        $module->leave_status = isset($request->leave_status) ? $request->leave_status : 0;
        $module->invoice_status = isset($request->invoice_status) ? $request->invoice_status : 0;
        $module->contract_status = isset($request->contract_status) ? $request->contract_status : 0;
        $module->task_status = isset($request->task_status) ? $request->task_status : 0;
        $module->event_status = isset($request->event_status) ? $request->event_status : 0;
        $module->holiday_status = isset($request->holiday_status) ? $request->holiday_status : 0;
        $module->save();

        session()->forget('companyOrGlobalSetting');
        session()->forget('user.company');
        session()->forget('company');
        cache()->forget('global_setting');

        if ($request->cache) {
            Artisan::call('optimize');
            Artisan::call('route:clear');
        } else {
            Artisan::call('config:clear');
            Artisan::call('route:clear');
            Artisan::call('view:clear');
            Artisan::call('cache:clear');
        }

        return Reply::success(__('messages.updateSuccess'));
    }
}