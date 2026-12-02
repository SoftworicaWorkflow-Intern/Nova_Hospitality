<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

class ContactController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:120', 'not_regex:/[\r\n]/'],
            'email' => ['required', 'email', 'max:254'],
            'phone' => ['required', 'string', 'min:7', 'max:30', 'regex:/^[0-9+\s()-]+$/'],
            'subject' => ['required', 'string', 'max:160', 'not_regex:/[\r\n]/'],
            'message' => ['required', 'string', 'max:5000'],
            'return_to' => ['nullable', 'in:home,contact'],
        ]);

        if ($validator->fails()) {
            return redirect()->to($this->formReturnUrl($request->input('return_to')))
                ->withErrors($validator)
                ->withInput();
        }

        $validated = $validator->validated();
        $returnTo = $validated['return_to'] ?? null;
        unset($validated['return_to']);

        ContactMessage::query()->create($validated);
        $body = implode("\n\n", [
            "From: {$validated['name']} <{$validated['email']}>",
            "Phone: {$validated['phone']}",
            $validated['message'],
        ]);

        Mail::raw($body, function ($mail) use ($validated): void {
            $mail->to('sagarshrestha813@gmail.com')
                ->replyTo($validated['email'], $validated['name'])
                ->subject($validated['subject']);
        });

        return redirect()->to($this->formReturnUrl($returnTo))->with('success', 'Thank you. Your message has been sent.');
    }

    private function formReturnUrl(mixed $returnTo): string
    {
        return $returnTo === 'contact'
            ? route('pages.contact').'#contact-form'
            : route('home').'#contact';
    }
}
