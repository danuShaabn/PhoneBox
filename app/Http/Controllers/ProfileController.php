<?php

namespace App\Http\Controllers;

use App\Services\Mailer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Profile/Edit', [
            // doar setările afișate pe pagină
            'notifications' => [
                'notification_email' => $user->notification_email,
                'notify_orders' => $user->notify_orders,
            ],
            'mailConfigured' => filled(config('services.phpmailer.username')),
        ]);
    }

    /** Adresa (de exemplu Gmail) pentru notificări și dacă vrea emailuri despre comenzi. */
    public function updateNotifications(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'notification_email' => ['nullable', 'email', 'max:255'],
            'notify_orders' => ['required', 'boolean'],
        ]);

        // validate() întoarce doar câmpurile de mai sus: dacă cineva trimite și is_admin, e ignorat
        $request->user()->update($data);

        return back()->with('success', __('Setările de notificări au fost salvate'));
    }

    /** Email de test, ca utilizatorul să vadă că adresa merge. */
    public function sendTestEmail(Request $request, Mailer $mailer): RedirectResponse
    {
        $user = $request->user();

        $sent = $mailer->sendTo($user, 'Test notificări PhoneBox', [], 'test', [
            'name' => $user->name,
        ]);

        return $sent
            ? back()->with('success', __('Ți-am trimis un email de test la :email', ['email' => $user->notificationAddress()]))
            : back()->with('error', __('Emailul nu a putut fi trimis. Verifică adresa și încearcă din nou.'));
    }

    /** Actualizează numele, emailul și telefonul. */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        $user->update($data);

        return back()->with('success', __('Profilul a fost actualizat'));
    }

    /** Schimbă parola (cere parola curentă). */
    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $request->user()->update(['password' => $data['password']]);

        return back()->with('success', __('Parola a fost schimbată'));
    }
}
