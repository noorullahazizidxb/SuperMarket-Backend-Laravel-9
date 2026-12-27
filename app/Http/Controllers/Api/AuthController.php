<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\ProfileRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\ImageStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::query()->where('email', $request->validated('email'))->first();

        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            throw ValidationException::withMessages(['email' => 'Incorrect email or password.']);
        }

        $expiresAt = now()->addMinutes(config('supermarket.token_lifetime_minutes'));

        return response()->json([
            'token' => $user->createToken('spa', ['*'], $expiresAt)->plainTextToken,
            'user' => UserResource::make($user),
        ]);
    }

    public function me(Request $request): UserResource
    {
        return UserResource::make($request->user());
    }

    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    /** Lets anyone edit their own details; the role can only be changed by an administrator. */
    public function updateProfile(ProfileRequest $request, ImageStorage $images): UserResource
    {
        $user = $request->user();
        $data = $request->safe()->only(['name', 'email']);
        $data['avatar_path'] = $images->replace($user->avatar_path, $request->file('avatar'), 'Users');

        if ($request->filled('password')) {
            $data['password'] = $request->validated('password');
            // A new password signs out every other device.
            $user->tokens()->whereKeyNot($user->currentAccessToken()->getKey())->delete();
        }

        $user->update($data);

        return UserResource::make($user);
    }
}
