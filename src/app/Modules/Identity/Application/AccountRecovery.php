<?php

namespace App\Modules\Identity\Application;

use App\Modules\Identity\Infrastructure\User;
use App\Modules\Identity\Contracts\ConferencePermissions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

final class AccountRecovery
{
    public function request(string $email): void
    {
        $message = DB::transaction(function () use ($email): ?array {
            $user = User::where('email', strtolower($email))->where('active', true)->lockForUpdate()->first();
            if ($user === null) {
                return null;
            }
            $previous = DB::table('account_recoveries')->where('user_id', $user->id)->first();
            if ($previous && Carbon::parse($previous->created_at)->gt(now()->subMinute())) {
                return null;
            }
            $code = Str::random(64);
            DB::table('account_recoveries')->updateOrInsert(['user_id' => $user->id], [
                'token_hash' => Hash::make($code), 'expires_at' => now()->addMinutes(30), 'created_at' => now(),
            ]);
            return [$user->email, $code];
        }, 3);
        if ($message !== null) {
            try {
                // The recovery channel never uses the log mailer, which would expose the code.
                $mailer = config('mail.recovery_mailer', 'array');
                if (in_array($mailer, ['array', 'smtp'], true)) {
                    Mail::mailer($mailer)->to($message[0])->send(new RecoveryCode($message[1]));
                }
            } catch (Throwable) {
                // Keep the response uniform. The holder may request a new code after throttling.
            }
        }
    }

    public function reset(string $email, string $code, string $password): void
    {
        DB::transaction(function () use ($email, $code, $password): void {
            $user = User::where('email', strtolower($email))->where('active', true)->lockForUpdate()->first();
            $record = $user ? DB::table('account_recoveries')->where('user_id', $user->id)->lockForUpdate()->first() : null;
            if (! $record || Carbon::parse($record->expires_at)->lte(now()) || ! Hash::check($code, $record->token_hash)) {
                throw ValidationException::withMessages(['code' => __('auth.recovery_invalid')]);
            }
            $user->password = $password;
            $user->session_version++;
            $user->setRememberToken(Str::random(60));
            $user->save();
            DB::table('account_recoveries')->where('user_id', $user->id)->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            app(ConferencePermissions::class)->audit($user->id,null,'account_recovered','success',$user->id);
        }, 3);
    }
}
