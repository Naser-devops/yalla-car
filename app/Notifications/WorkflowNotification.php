<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WorkflowNotification extends Notification
{
    public function __construct(private string $action, private string $reference) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = match ($this->action) {
            'company.approved' => 'Your company account has been approved.',
            'company.rejected' => 'Your company account was not approved. Sign in to review the decision.',
            'payment.verified' => 'Your payment has been confirmed.',
            'booking.rejected' => 'Your booking request was declined.',
            'booking.cancelled' => 'Your booking was cancelled.',
            'booking.awaiting_payment' => 'Your booking was approved and is awaiting payment.',
            default => 'There is a new update to your account.',
        };

        return (new MailMessage)
            ->subject('YALLA CAR · '.str_replace('.', ' ', $this->action))
            ->line($message)
            ->line($this->reference)
            ->line('Sign in to review the record. No sensitive card or identity details are included in this notification.');
    }
}
