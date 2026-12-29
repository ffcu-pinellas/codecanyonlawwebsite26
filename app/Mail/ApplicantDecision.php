<?php

namespace App\Mail;

use App\Models\Applicant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ApplicantDecision extends Mailable
{
    use Queueable, SerializesModels;

    public $applicant;

    public function __construct(Applicant $applicant)
    {
        $this->applicant = $applicant;
    }

    public function build()
    {
        $url = $this->applicant->token ? url('/apply/status/' . $this->applicant->token) : null;
        return $this->subject('Application Decision')
            ->view('emails.applicant-decision', ['applicant' => $this->applicant, 'url' => $url]);
    }
}
