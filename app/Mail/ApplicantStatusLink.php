<?php

namespace App\Mail;

use App\Models\Applicant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ApplicantStatusLink extends Mailable
{
    use Queueable, SerializesModels;

    public $applicant;

    public function __construct(Applicant $applicant)
    {
        $this->applicant = $applicant;
    }

    public function build()
    {
        $url = url('/apply/status/' . $this->applicant->token);
        return $this->subject('Check Your Application Status')
            ->view('emails.applicant-status-link', ['applicant' => $this->applicant, 'url' => $url]);
    }
}
