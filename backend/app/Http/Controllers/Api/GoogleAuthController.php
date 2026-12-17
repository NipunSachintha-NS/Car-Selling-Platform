<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\GoogleIdToken;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class GoogleAuthController extends Controller
{
    // POST /api/auth/google (Customer sign-in; creates the account on first use)
    public function store(Request $request, GoogleIdToken $google): JsonResponse
    {
        $validated = $request->validate(['credential' => 'required|string|max:4096']);

        if (! $google->enabled()) {
            return $this->error('Google sign-in is not available right now.', 503);
        }

        try {
            $claims = $google->verify($validated['credential']);
        } catch (ConnectionException|RequestException $e) {
            report($e);

            return $this->error('We could not reach Google. Please try again.', 503);
        }

        if (! $claims) {
            return $this->error('Google sign-in failed. Please try again.', 401);
        }

        // Accounts are matched on Google's permanent ID, because an email can change owner.
        $user = User::where('google_id', $claims['sub'])->first() ?? $this->linkOrCreate($claims);

        if (! $user) {
            return $this->error('This email already belongs to another account. Please sign in with its password.', 409);
        }

        return response()->json($user->startCustomerSession());
    }

    /**
     * @param  array<string, mixed>  $claims
     * @return User|null Null when the email belongs to an account this Google login may not open.
     */
    private function linkOrCreate(array $claims): ?User
    {
        $email = Str::lower($claims['email']);
        $user = User::where('email', $email)->first();

        if (! $user) {
            $user = User::createOrFirst(['google_id' => $claims['sub']], [
                'name' => $claims['name'] ?? $email,
                'email' => $email,
                'role' => User::ROLE_CUSTOMER,
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();

            return $user;
        }

        // Only for these addresses does Google vouch for who owns the mailbox today.
        $ownsMailbox = str_ends_with($email, '@gmail.com') || filled($claims['hd'] ?? null);

        if ($user->isStaff() || $user->google_id || ! $ownsMailbox) {
            return null;
        }

        // Nobody proved they own this address when the password was set, so it may be a
        // stranger's: drop it, or they could keep using the real owner's account.
        if (! $user->email_verified_at) {
            $user->tokens()->delete();
            $user->password = null;
        }

        $user->forceFill(['google_id' => $claims['sub'], 'email_verified_at' => $user->email_verified_at ?? now()])->save();

        return $user;
    }

    private function error(string $message, int $code): JsonResponse
    {
        return response()->json(['status' => 'error', 'message' => $message], $code);
    }
}
