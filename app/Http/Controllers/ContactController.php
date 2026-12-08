<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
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
        $settings = Setting::query()->get()->mapWithKeys(
            fn (Setting $setting): array => [$setting->key => $setting->value],
        );

        config([
            'mail.from.address' => $settings->get('sender_email') ?: config('mail.from.address'),
            'mail.from.name' => $settings->get('sender_name') ?: ($settings->get('site_name') ?: config('mail.from.name')),
        ]);

        if (filled($settings->get('smtp_host'))) {
            config([
                'mail.default' => 'smtp',
                'mail.mailers.smtp.host' => $settings->get('smtp_host'),
                'mail.mailers.smtp.port' => $settings->get('smtp_port') ?: 587,
                'mail.mailers.smtp.username' => $settings->get('smtp_username') ?: null,
                'mail.mailers.smtp.password' => filled($settings->get('smtp_password'))
                    ? Crypt::decryptString($settings->get('smtp_password'))
                    : null,
                'mail.mailers.smtp.scheme' => match ($settings->get('smtp_encryption', 'tls')) {
                    'ssl' => 'smtps',
                    'none' => null,
                    default => 'smtp',
                },
            ]);
            Mail::purge('smtp');
        }

        Mail::raw($body, function ($mail) use ($validated, $settings): void {
            $mail->to($settings->get('contact_email') ?: 'sagarshrestha813@gmail.com')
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
