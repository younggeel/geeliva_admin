<?php

namespace App\Http\Controllers;

use App\Mail\SetEmailData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Sends the admin panel's notification emails (wallet top-up, payouts, ...).
 * Logged-in staff only: without this the route was an open relay that let
 * anyone send mail as the platform's address.
 */
class SendEmailController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function sendMail(Request $request)
    {
        $data = $request->validate([
            'subject' => 'required|string|max:255',
            'message' => 'required|string|max:200000',
            'recipients' => 'required|array|min:1|max:50',
            'recipients.*' => 'required|email:rfc|max:255',
        ]);

        $message = base64_decode($data['message'], true);
        if ($message === false) {
            return response()->json(['message' => 'Invalid message encoding.'], 422);
        }

        try {
            Mail::to($data['recipients'])->send(new SetEmailData($data['subject'], $message));
        } catch (\Throwable $e) {
            Log::warning('Admin email not sent: ' . $e->getMessage());
            return response()->json(['message' => 'Email could not be sent.'], 502);
        }

        return 'email sent successfully!';
    }
}
