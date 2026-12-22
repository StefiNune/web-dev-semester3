<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

class DailyStatistics extends Mailable
{
    public function __construct(
        public string $date,
        public int $articleViews,
        public int $commentsCount,
    ) {
    }

    public function build(): self
    {
        return $this->subject('Статистика сайта за '.$this->date)
            ->view('emails.daily-statistics');
    }
}
