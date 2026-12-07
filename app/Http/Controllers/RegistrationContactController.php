<?php

namespace App\Http\Controllers;

use App\Services\Otp;
use App\Services\SmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Registration: the mobile number (or, when SMS is off, the email) typed on the form is confirmed with a
 * code before the account is made. Used by the new-member form and by "May record na ako sa OSCA".
 * Turned off in System Settings > Security, or when neither SMS nor email can be sent.
 */
class RegistrationContactController extends Controller
{
    public static function required(): bool
    {
        return Otp::enabled('registration') && (Otp::smsAvailable() || Otp::emailAvailable());
    }

    /** The code belongs to this browser session only. */
    public static function subject(): string
    {
        return 'register:' . hash_hmac('sha256', (string) session()->getId(), (string) config('app.key'));
    }

    /** SMS when it can be sent to the number, otherwise email. */
    public static function channelFor(?string $phone, ?string $email): ?array
    {
        if (Otp::smsAvailable() && SmsService::normalize($phone)) {
            return ['sms', (string) $phone];
        }
        $email = mb_strtolower(trim((string) $email));
        if (Otp::emailAvailable() && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['email', $email];
        }

        return null;
    }

    /** "Ipadala ang code" on the form. */
    public function send(Request $request)
    {
        $request->validate([
            'phone' => 'nullable|string|max:255',
            'email' => 'nullable|string|max:255',
            'first_name' => 'nullable|string|max:255',
        ]);
        if (!self::required()) {
            return response()->json(['ok' => true, 'required' => false, 'message' => '']);
        }
        $target = self::channelFor($request->input('phone'), $request->input('email'));
        if (!$target) {
            return response()->json([
                'ok' => false,
                'message' => Otp::smsAvailable()
                    ? 'Ilagay muna ang tamang cellphone number (hal. 0917 123 4567).'
                    : 'Ilagay muna ang tamang email.',
            ], 422);
        }

        [$channel, $destination] = $target;
        $result = Otp::send('registration', self::subject(), $channel, $destination, trim((string) $request->input('first_name')));

        return response()->json($result + ['channel' => $channel, 'required' => true], $result['ok'] ? 200 : 422);
    }

    /**
     * Checks the code given on the form for this phone or email. Returns the code's id (used once the
     * account is made) or null when no code is needed.
     *
     * @throws ValidationException on a missing or wrong code
     */
    public static function check(Request $request, ?string $phone, ?string $email): ?int
    {
        if (!self::required()) {
            return null;
        }
        $target = self::channelFor($phone, $email);
        if (!$target) {
            return null;
        }
        [$channel, $destination] = $target;
        $sentTo = DB::table('otp_codes')->where('purpose', 'registration')->where('subject', self::subject())
            ->whereNull('consumed_at')->orderByDesc('id')->first();
        $sameContact = $sentTo && $sentTo->channel === $channel
            && $sentTo->destination === ($channel === 'sms' ? SmsService::normalize($destination) : $destination);
        if (!$sameContact) {
            throw ValidationException::withMessages(['contact_otp' => $sentTo
                ? 'Napalitan ang ' . ($channel === 'sms' ? 'cellphone number' : 'email') . ' matapos ipadala ang code. Pindutin ulit ang "Ipadala ang code".'
                : 'I-verify muna ang ' . ($channel === 'sms' ? 'cellphone number' : 'email') . ': pindutin ang "Ipadala ang code" at ilagay ang natanggap na code.']);
        }

        $result = Otp::verify('registration', self::subject(), $request->input('contact_otp'), $channel, $destination, false);
        if (!$result['ok']) {
            throw ValidationException::withMessages(['contact_otp' => $result['message']]);
        }

        return (int) $result['row']->id;
    }
}
