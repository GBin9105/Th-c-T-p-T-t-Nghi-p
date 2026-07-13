<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use App\Models\Contact;

class ReplyContactMail extends Mailable
{
    use Queueable, SerializesModels;

    public $originalContact;
    public $replyContent;

    public function __construct(Contact $originalContact, $replyContent)
    {
        $this->originalContact = $originalContact;
        $this->replyContent = $replyContent;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Phản hồi từ Trung tâm Hỗ trợ Power Tool (Ticket #' . $this->originalContact->id . ')',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.reply_contact', // Trỏ đến file giao diện HTML bên dưới
        );
    }

    public function attachments(): array
    {
        return [];
    }
}