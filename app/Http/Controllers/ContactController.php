<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ContactController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:150', 'email' => 'required|email|max:255', 'subject' => 'required|in:general,booking,company', 'message' => 'required|string|max:3000']);
        $recipient = config('mail.support_address');
        abort_unless(is_string($recipient) && filter_var($recipient, FILTER_VALIDATE_EMAIL), 503, 'Support email address is not configured.');

        Mail::raw($data['message'], function ($message) use ($data, $recipient) {
            $message->to($recipient)
                ->replyTo($data['email'], $data['name'])
                ->subject('Website contact: '.$data['subject']);
        });

        if (! $request->expectsJson()) {
            return back()->with('notice', 'contact-saved');
        }

        return response()->json(['message' => 'تم استلام رسالتك بنجاح. Your message was received successfully.']);
    }
}
