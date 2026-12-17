<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Email and password accounts for customers. Staff sign in through AuthController.
 */
class CustomerAuthController extends Controller
{
    // bcrypt ignores everything after 72 bytes.
    private const NEW_PASSWORD = 'required|string|min:8|max:72';

    // POST /api/auth/register
    public function register(Request $request): JsonResponse
    {
        $this->lowercaseEmail($request);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => self::NEW_PASSWORD,
        ], [
            'email.unique' => 'This email already has an account. Sign in, or use "Forgot password?" to set a password.',
        ]);

        $user = User::create([...$validated, 'role' => User::ROLE_CUSTOMER]);

        return response()->json($user->startCustomerSession(), 201);
    }

    // POST /api/auth/login
    public function login(Request $request): JsonResponse
    {
        $this->lowercaseEmail($request);
        $validated = $request->validate(['email' => 'required|email', 'password' => 'required|string']);

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => ['Wrong email or password.']]);
        }

        if ($user->isStaff()) {
            throw ValidationException::withMessages(['email' => ['This is a staff account. Please use the staff login page.']]);
        }

        return response()->json($user->startCustomerSession());
    }

    // POST /api/auth/forgot-password
    public function forgotPassword(Request $request): JsonResponse
    {
        $this->lowercaseEmail($request);
        $validated = $request->validate(['email' => 'required|email']);

        // Sent after the response, and always answered the same way, so neither the
        // reply nor its speed tells a stranger who has an account.
        defer(fn () => Password::sendResetLink([...$validated, 'role' => User::ROLE_CUSTOMER]));

        return response()->json([
            'status' => 'success',
            'message' => 'If this email has an account, we have sent it a link to set a new password.',
        ]);
    }

    // POST /api/auth/reset-password
    public function resetPassword(Request $request): JsonResponse
    {
        $this->lowercaseEmail($request);
        $validated = $request->validate([
            'token' => 'required|string',
            'email' => 'required|email',
            'password' => self::NEW_PASSWORD,
        ]);

        $status = Password::reset([...$validated, 'role' => User::ROLE_CUSTOMER], function (User $user, string $password): void {
            // The link came by email, so it also proves the address is theirs.
            $user->forceFill(['password' => $password, 'email_verified_at' => $user->email_verified_at ?? now()])->save();
            $user->tokens()->delete();
        });

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json([
                'status' => 'error',
                'message' => 'This link has expired or was already used. Please ask for a new one.',
            ], 410);
        }

        return response()->json(['status' => 'success', 'message' => 'Your password has been changed.']);
    }

    private function lowercaseEmail(Request $request): void
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower($request->input('email'))]);
        }
    }
}
