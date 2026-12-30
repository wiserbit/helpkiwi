<?php

namespace App\Mail;

use App\Models\Conversation;
use App\Models\Lead;
use App\Models\Site;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LeadHandoffMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public Site $site,
        public Lead $lead,
        public ?Conversation $conversation = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: sprintf('New HelpKiwi Lead (%s): %s', $this->site->name, $this->lead->visitor_email),
            replyTo: [
                new Address($this->lead->visitor_email, $this->lead->visitor_name ?? ''),
            ],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.lead-handoff',
        );
    }
}
