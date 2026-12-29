<?php

namespace App\Mail;

use App\Models\Applicant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class StaffWelcomeMagicLink extends Mailable
{
    use Queueable, SerializesModels;

    public $applicant;
    public $magicToken;

    public function __construct(Applicant $applicant, $magicToken)
    {
        $this->applicant = $applicant;
        $this->magicToken = $magicToken;
    }

    public function build()
    {
        $url = url('/magic-login/' . $this->magicToken);
        return $this->subject('Welcome - Set Up Your Account')
            ->view('emails.staff-welcome-magic-link', ['applicant' => $this->applicant, 'url' => $url]);
    }
}
