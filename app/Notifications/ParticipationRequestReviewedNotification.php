<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\ParticipationRequestStatusEnum;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ParticipationRequestReviewedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly string $tournamentName,
        public readonly string $tournamentSlug,
        public readonly string $teamName,
        public readonly ?string $shortName,
        public readonly string $referenceCode,
        public readonly string $captainName,
        public readonly int $playerCount,
        public readonly ParticipationRequestStatusEnum $status,
        public readonly ?string $rejectionReason = null,
    ) {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $isApproved = $this->status === ParticipationRequestStatusEnum::Approved;
        $subject = $isApproved
            ? "Team Accepted: {$this->teamName} — {$this->tournamentName}"
            : "Registration Update: {$this->teamName} — {$this->tournamentName}";

        return (new MailMessage())
            ->subject($subject)
            ->view('emails.participation-status', [
                'isApproved'       => $isApproved,
                'tournamentName'   => $this->tournamentName,
                'tournamentUrl'    => url("/tournaments/{$this->tournamentSlug}"),
                'statusLookupUrl'  => url("/tournaments/{$this->tournamentSlug}/register?ref={$this->referenceCode}"),
                'teamName'         => $this->teamName,
                'shortName'        => $this->shortName,
                'referenceCode'    => $this->referenceCode,
                'captainName'      => $this->captainName,
                'playerCount'      => $this->playerCount,
                'rejectionReason'  => $this->rejectionReason,
            ]);
    }
}

