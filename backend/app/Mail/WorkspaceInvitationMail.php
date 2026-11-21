<?php

namespace App\Mail;

use App\Models\Invitation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class WorkspaceInvitationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Invitation $invitation,
        public string $plainToken
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'You have been invited to join a workspace'
        );
    }

    public function content(): Content
    {
        $frontendUrl = rtrim(
            (string) config('app.frontend_url', 'http://localhost:4200'),
            '/'
        );

        return new Content(
            view: 'emails.workspace-invitation',
            with: [
                'workspaceName' => $this->invitation->workspace->name,
                'inviterName' => $this->invitation->inviter->name,
                'role' => ucfirst($this->invitation->role),
                'invitationUrl' => $frontendUrl
                    . '/accept-invitation?token='
                    . urlencode($this->plainToken),
                'expiresAt' => $this->invitation->expires_at,
            ]
        );
    }
}
