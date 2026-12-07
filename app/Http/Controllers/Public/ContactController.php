<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ContactMessageRequest;
use App\Models\ContactMessage;
use App\Models\SiteSetting;
use App\Models\VillageProfile;
use App\Services\TurnstileVerifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function show(): View
    {
        $profile = VillageProfile::current();
        $contactFormEnabled = SiteSetting::isEnabled('module_contact_form_enabled', false)
            && (bool) config('services.turnstile.configured');
        $mapEnabled = SiteSetting::isEnabled('module_map_enabled', true);
        $turnstileSiteKey = config('services.turnstile.site_key');

        return view('pages.kontak', compact('profile', 'contactFormEnabled', 'mapEnabled', 'turnstileSiteKey'));
    }

    public function store(ContactMessageRequest $request, TurnstileVerifier $turnstile): RedirectResponse
    {
        if (! SiteSetting::isEnabled('module_contact_form_enabled', false)) {
            abort(404);
        }

        $validated = $request->validated();

        if (! $turnstile->verify($validated['cf-turnstile-response'], $request->ip())) {
            return back()
                ->withInput($request->safe()->except('cf-turnstile-response'))
                ->withErrors(['cf-turnstile-response' => 'Pemeriksaan keamanan gagal. Silakan coba lagi.']);
        }

        ContactMessage::query()->create([
            'sender_name' => strip_tags(trim($validated['sender_name'])),
            'sender_contact' => strip_tags(trim($validated['sender_contact'])),
            'subject' => strip_tags(trim($validated['subject'])),
            'message' => strip_tags(trim($validated['message'])),
            'privacy_consent' => true,
            'status' => 'unread',
            'ip_hash' => hash('sha256', (string) $request->ip().config('app.key')),
        ]);

        return redirect()
            ->route('kontak')
            ->with('success', 'Pesan Anda telah diterima oleh Pemerintah Desa Satria Mekar.');
    }

    public function privacyPolicy(): View
    {
        $profile = VillageProfile::current();

        return view('pages.kebijakan-privasi', compact('profile'));
    }
}
