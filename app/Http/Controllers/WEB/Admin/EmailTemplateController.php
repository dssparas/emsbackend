<?php

namespace App\Http\Controllers\WEB\Admin;

use App\Helpers\EmailTemplateHelper;
use App\Http\Controllers\Controller;
use App\Models\EmailTemplate;
use App\Models\FamilyInvitation;
use Illuminate\Http\Request;

class EmailTemplateController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:admin');
    }

    public function index()
    {
        $templates = EmailTemplate::all();

        return view('admin.email_template', compact('templates'));
    }

    public function edit($id)
    {
        $template = EmailTemplate::findOrFail($id);

        // Dynamically fetch variables using your helper
        $availableVariables = EmailTemplateHelper::getVariables($template->name);

        return view('admin.edit_email_template', compact('template', 'availableVariables'));
    }

    public function update(Request $request, $id)
    {
        $rules = [
            'subject' => 'required',
            'description' => 'required',
        ];
        $customMessages = [
            'subject.required' => trans('admin_validation.Subject is required'),
            'description.required' => trans('admin_validation.Description is required'),
        ];
        $this->validate($request, $rules, $customMessages);

        $template = EmailTemplate::find($id);
        if ($template) {
            $template->subject = $request->subject;
            $template->description = $request->description;
            $template->save();
            $notification = trans('admin_validation.Updated Successfully');
            $notification = ['messege' => $notification, 'alert-type' => 'success'];

            return redirect()->back()->with($notification);
        } else {
            $notification = trans('admin_validation.Something went wrong');
            $notification = ['messege' => $notification, 'alert-type' => 'error'];

            return redirect()->back()->with($notification);
        }
    }

    public function create()
    {
        return view('admin.create_email_template');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'subject' => 'required|string|max:255',
            'description' => 'required',
        ]);

        EmailTemplate::create([
            'name' => $request->name,
            'subject' => $request->subject,
            'description' => $request->description,
        ]);

        return redirect()->route('admin.email-template')->with('success', 'Email Template Created Successfully.');
    }

    public function preview($id)
    {
        $template = EmailTemplate::find($id);

        if (! $template) {
            return redirect()->back()->with('error', 'Email template not found!');
        }

        // Fetch related invitation (dummy fallback if not found)
        $invitation = FamilyInvitation::find($id);

        // Template HTML content from DB
        $content = $template->description;
        $subject = $template->subject;

        // Define dynamic variables
        $variables = [
            'frontend_url' => config('app.frontend_url'),
            'token' => $invitation->token ?? '',
            'head_user_name' => $invitation->headUser->name ?? 'John Doe',
            'user_name' => $invitation->user_name ?? 'Jane Smith',
            'app_name' => config('app.name'),
        ];

        // Replace placeholders {{key}} with actual values
        foreach ($variables as $key => $value) {
            $content = str_replace('{{'.$key.'}}', $value, $content);
        }

        // Pass final rendered content to view
        return view('admin.preview_email_template', [
            'template' => $template,
            'invitation' => $invitation,
            'subject' => $subject,
            'content' => $content,
        ]);
    }
}
