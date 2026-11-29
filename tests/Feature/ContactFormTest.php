<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Mail;
use Tests\DatabaseTestCase;

class ContactFormTest extends DatabaseTestCase
{
    public function test_contact_form_delivers_to_configured_support_and_allows_reply(): void
    {
        config(['mail.support_address' => 'support@example.test']);

        $this->postJson('/contact', [
            'name' => 'QA Sender',
            'email' => 'qa-sender@example.test',
            'subject' => 'general',
            'message' => 'Contact form delivery test.',
        ])->assertOk()->assertJsonPath('message', 'تم استلام رسالتك بنجاح. Your message was received successfully.');

        $messages = Mail::mailer()->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $message = $messages->first()->getOriginalMessage();
        $this->assertSame('support@example.test', $message->getTo()[0]->getAddress());
        $this->assertSame('qa-sender@example.test', $message->getReplyTo()[0]->getAddress());
    }

    public function test_contact_form_rejects_missing_fields_and_missing_support_configuration(): void
    {
        $this->postJson('/contact', ['email' => 'not-an-email'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'subject', 'message']);

        config(['mail.support_address' => null]);
        $this->postJson('/contact', [
            'name' => 'QA Sender',
            'email' => 'qa-sender@example.test',
            'subject' => 'general',
            'message' => 'Contact form delivery test.',
        ])->assertServiceUnavailable();
    }
}
