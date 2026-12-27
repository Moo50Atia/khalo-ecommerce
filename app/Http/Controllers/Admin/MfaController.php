<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\MfaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class MfaController extends Controller
{
    public function __construct(
        protected MfaService $mfa,
    ) {}

    public function showSetup(Request $request)
    {
        $user = Auth::user();
        if ($user->mfa_enabled && (int) $request->session()->get('mfa_verified_for_user_id') !== (int) $user->id) {
            return redirect()->route('admin.mfa.challenge');
        }
        $secret = $request->session()->get('mfa_pending_secret');

        if (! $user->mfa_enabled && ! $secret) {
            $secret = $this->mfa->generateSecret();
            $request->session()->put('mfa_pending_secret', $secret);
        }

        $provisioningUri = $secret ? $this->mfa->getProvisioningUri($user, $secret) : null;
        $recoveryCodes = $request->session()->pull('mfa_new_recovery_codes');

        return view('admin.mfa.setup', [
            'user' => $user,
            'secret' => $secret,
            'provisioningUri' => $provisioningUri,
            'recoveryCodes' => $recoveryCodes,
        ]);
    }

    public function confirmEnrollment(Request $request)
    {
        $request->validate([
            'code' => ['required', 'string', 'max:20'],
        ]);

        $user = Auth::user();
        abort_if($user->mfa_enabled, 403);
        $secret = (string) $request->session()->get('mfa_pending_secret', '');

        if ($secret === '' || ! $this->mfa->verifyCode($secret, $request->string('code')->toString())) {
            throw ValidationException::withMessages(['code' => 'رمز التحقق غير صحيح. يرجى المحاولة مرة أخرى.']);
        }

        $codes = $this->mfa->generateRecoveryCodes();

        $user->forceFill([
            'mfa_secret' => $secret,
            'mfa_enabled' => true,
            'mfa_confirmed_at' => now(),
            'mfa_recovery_codes' => $codes['hashed'],
        ])->save();

        $request->session()->forget('mfa_pending_secret');
        $request->session()->put('mfa_verified_for_user_id', $user->id);
        $request->session()->put('mfa_new_recovery_codes', $codes['plain']);

        $this->audit($user->id, 'mfa_enabled', 'فعّل المدير التحقق الثنائي عبر تطبيق المصادقة.');

        return redirect()->route('admin.mfa.setup')->with('success', 'تم تفعيل التحقق الثنائي بنجاح. احفظ رموز الاسترداد في مكان آمن.');
    }

    public function showChallenge()
    {
        if (! Auth::user()->mfa_enabled) {
            return redirect()->route('admin.mfa.setup');
        }

        return view('admin.mfa.challenge');
    }

    public function verifyChallenge(Request $request)
    {
        $request->validate([
            'code' => ['required', 'string', 'max:30'],
        ]);

        $user = Auth::user();
        abort_unless($user->mfa_enabled, 403);
        $rateKey = 'mfa-verify:'.$user->id;

        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            $seconds = RateLimiter::availableIn($rateKey);
            throw ValidationException::withMessages([
                'code' => "محاولات كثيرة جداً. يرجى الانتظار {$seconds} ثانية.",
            ]);
        }

        $code = $request->string('code')->toString();
        $valid = ($user->mfa_secret && $this->mfa->verifyCode((string) $user->mfa_secret, $code))
            || $this->mfa->consumeRecoveryCode($user, $code);

        if (! $valid) {
            RateLimiter::hit($rateKey, 300);
            $this->audit($user->id, 'mfa_challenge_failed', 'رمز التحقق أو رمز الاسترداد غير صحيح.');
            throw ValidationException::withMessages(['code' => 'رمز التحقق أو رمز الاسترداد غير صحيح.']);
        }

        RateLimiter::clear($rateKey);
        $request->session()->regenerate();
        $request->session()->put('mfa_verified_for_user_id', $user->id);
        $this->audit($user->id, 'mfa_challenge_passed', 'اجتاز المدير تحدي التحقق الثنائي.');

        return redirect()->intended(route('admin.dashboard'));
    }

    public function regenerateRecoveryCodes(Request $request)
    {
        $request->validate([
            'password' => ['required', 'string'],
        ]);

        $user = Auth::user();
        if (! Hash::check($request->string('password')->toString(), $user->password)) {
            throw ValidationException::withMessages(['password' => 'كلمة المرور غير صحيحة.']);
        }

        $codes = $this->mfa->generateRecoveryCodes();
        $user->forceFill(['mfa_recovery_codes' => $codes['hashed']])->save();
        $request->session()->put('mfa_new_recovery_codes', $codes['plain']);

        $this->audit($user->id, 'mfa_recovery_regenerated', 'أعاد المدير إصدار رموز استرداد التحقق الثنائي.');

        return redirect()->route('admin.mfa.setup')->with('success', 'تم إعادة توليد رموز الاسترداد بنجاح.');
    }

    public function disable(Request $request)
    {
        $request->validate([
            'password' => ['required', 'string'],
            'code' => ['required', 'string', 'max:30'],
        ]);

        $user = Auth::user();
        if (! Hash::check($request->string('password')->toString(), $user->password)) {
            throw ValidationException::withMessages(['password' => 'كلمة المرور غير صحيحة.']);
        }

        $code = $request->string('code')->toString();
        $valid = ($user->mfa_secret && $this->mfa->verifyCode((string) $user->mfa_secret, $code))
            || $this->mfa->consumeRecoveryCode($user, $code);

        if (! $valid) {
            throw ValidationException::withMessages(['code' => 'رمز التحقق غير صحيح.']);
        }

        $user->forceFill([
            'mfa_enabled' => false,
            'mfa_confirmed_at' => null,
            'mfa_secret' => null,
            'mfa_recovery_codes' => null,
        ])->save();

        $request->session()->forget('mfa_verified_for_user_id');
        $this->audit($user->id, 'mfa_disabled', 'عطّل المدير التحقق الثنائي عبر تطبيق المصادقة.');

        return redirect()->route('admin.mfa.setup')->with('success', 'تم تعطيل التحقق الثنائي.');
    }

    private function audit(int $userId, string $action, string $description): void
    {
        ActivityLog::query()->create([
            'log_type' => 'mfa',
            'event' => $action,
            'trackable_type' => User::class,
            'trackable_id' => $userId,
            'causer_type' => User::class,
            'causer_id' => $userId,
            'properties' => ['description' => $description],
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}
