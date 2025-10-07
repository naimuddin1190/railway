<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class TicketMail extends Mailable
{
    use Queueable, SerializesModels;

    public $booking;
    public $pdf;

    public function __construct($booking, $pdf)
    {
        $this->booking = $booking;
        $this->pdf = $pdf;
    }

    public function build()
    {
        return $this->subject('Your Train Ticket - ' . $this->booking->pnr)
                    ->view('emails.ticket')
                    ->attachData(
                        $this->pdf->output(),
                        'ticket_' . $this->booking->pnr . '.pdf',
                        ['mime' => 'application/pdf']
                    );
    }
}
