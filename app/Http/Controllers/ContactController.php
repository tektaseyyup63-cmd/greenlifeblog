<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function create(): View
    {
        return view('blog.contact');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:254'],
            'subject' => ['required', 'string', 'min:4', 'max:180'],
            'message' => ['required', 'string', 'min:15', 'max:5000'],
        ]);
        ContactMessage::create([...$data, 'user_id' => $request->user()?->id]);

        return back()->with('success', 'Mesajınız GreenLife ekibine iletildi.');
    }

    public function index(): View
    {
        return view('admin.contacts', ['messages' => ContactMessage::latest()->paginate(25)]);
    }

    public function reply(Request $request, ContactMessage $message): RedirectResponse
    {
        $data = $request->validate(['admin_reply' => ['required', 'string', 'min:5', 'max:5000']]);
        $message->update([...$data, 'status' => 'replied', 'replied_by' => $request->user()->id, 'replied_at' => now()]);

        try {
            Mail::raw($data['admin_reply'], function ($mail) use ($message): void {
                $mail->to($message->email)->subject('GreenLife iletişim mesajınız');
            });
        } catch (\Throwable $exception) {
            report($exception);

            return back()->withErrors(['admin_reply' => 'Yanıt kaydedildi; e-posta gönderilemedi. Mail ayarlarını kontrol edin.']);
        }

        return back()->with('success', 'Yanıt kaydedildi ve e-posta adresine gönderildi.');
    }
}
