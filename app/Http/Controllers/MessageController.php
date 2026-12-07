<?php

namespace App\Http\Controllers;

use App\Mail\NewMessageMail;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Throwable;

class MessageController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $message = Message::create($validated);

        try {
            Mail::to(config('mail.contact_to', 'dhikzzportfolio@gmail.com'))
                ->send(new NewMessageMail($message));
        } catch (Throwable $exception) {
            report($exception);

            return back()->with(
                'warning',
                'Pesan tersimpan, tetapi email notifikasi gagal dikirim.'
            );
        }

        return back()->with('success', 'Pesan berhasil dikirim!');
    }
}
