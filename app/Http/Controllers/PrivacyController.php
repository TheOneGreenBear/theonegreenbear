<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PrivacyController extends Controller
{
    public function __invoke(): View
    {
        $reviewed = Setting::get('privacy.reviewed_on');

        return view('privacy', [
            'controller' => Setting::get('privacy.controller') ?: __('the owner of :site', ['site' => config('app.name')]),
            'email' => Setting::get('privacy.email'),
            // The owner's own additions, e.g. naming the hosting and email providers.
            'notes' => filled(Setting::get('privacy.notes'))
                ? new HtmlString(Str::markdown((string) Setting::get('privacy.notes'), ['html_input' => 'escape', 'allow_unsafe_links' => false]))
                : null,
            'reviewedOn' => $reviewed ? Carbon::parse($reviewed) : null,
            'messageMonths' => config('site.retention.contact_messages_months'),
            'ipDays' => config('site.retention.ip_address_days'),
        ]);
    }
}
