<?php

namespace App\Mail;

use App\Models\EmailTemplate;
use App\Models\EmailTemplateConfig;
use App\Models\ExpenseUser;
use App\Models\FamilyInvitation;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Carbon;

class FamilyInvitationEmail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  ExpenseUser  $user
     * @param  FamilyInvitation|null  $invitation
     * @param  bool  $isNewUser
     * @param  string|null  $verificationUrl
     */
    public function __construct(
        public ExpenseUser $user,
        public ?FamilyInvitation $invitation = null,
        public bool $isNewUser = false,
        public ?string $verificationUrl = null
    ) {}

    public function build()
    {
        $templateKey = $this->isNewUser ? 'user_verify' : 'user_invitation';
        $config = EmailTemplateConfig::where('key', $templateKey)->first();
        $templateName = $config?->value ?? ($this->isNewUser ? 'User Invitation Verify' : 'User Invitation');
        $template = EmailTemplate::where('name', $templateName)->first();

        if (! $template) {
            return $this->markdown('emails.family-invitation', [
                'user' => $this->user,
                'invitation' => $this->invitation,
                'isNewUser' => $this->isNewUser,
            ]);
        }

        $verifyUrl = $this->verificationUrl 
            ?? URL::temporarySignedRoute(
                'verification.verify',
                Carbon::now()->addMinutes(60),
                ['id' => $this->user->user_id, 'hash' => sha1($this->user->email)]
            );

        $variables = [
            'token' => $this->invitation?->token ?? '',
            'family_head' => $this->invitation?->headUser->user_name ?? '',
            'verify_link' => $verifyUrl,
            'user_name' => $this->user->user_name,
            'frontend_url' => config('app.frontend_url'),
            'app_name' => config('app.name'),
        ];

        $content = $template->description;
        foreach ($variables as $key => $value) {
            $content = str_replace('{{'.$key.'}}', $value, $content);
        }

        return $this->subject($template->subject)
            ->view('admin.emails.layout', [
                'slot' => $content,
                'subject' => $template->subject,
            ]);
    }
}
