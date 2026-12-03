<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * T-005: weekly business report for the owner (report:weekly --send).
 */
class WeeklyReportMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public array $report) {}

    public function build(): self
    {
        return $this->subject('[LamGame] Báo cáo tuần '.$this->report['week'].' ('.$this->report['from'].' – '.$this->report['to'].')')
            ->view('emails.weekly-report', ['r' => $this->report]);
    }
}
