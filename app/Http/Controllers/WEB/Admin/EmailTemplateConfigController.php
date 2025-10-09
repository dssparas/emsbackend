<?php

namespace App\Http\Controllers\WEB\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailTemplate;
use App\Models\EmailTemplateConfig;
use Illuminate\Http\Request;

class EmailTemplateConfigController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:admin');
    }

    /**
     * Display the email template configuration page
     */
    public function index()
    {
        $templates = EmailTemplate::all();
        $configs = EmailTemplateConfig::pluck('value', 'key')->toArray();

        return view('admin.email_template_config', compact('templates', 'configs'));
    }

    public function update(Request $request)
    {
        foreach ($request->except('_token') as $key => $value) {
            if ($value) {
                EmailTemplateConfig::updateOrCreate(
                    ['key' => $key],
                    ['value' => $value]
                );
            }
        }

        return redirect()->back()->with('success', 'Email template configurations saved successfully!');
    }
}
