<?php

namespace App\Http\Services\Auth;

use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function login(array $data): array
    {
        return DB::transaction(function () use ($data): array {
            $user = User::where('email', $data['email'])->first();

            if (!$user || !Hash::check($data['password'], $user->password)) {
                throw ValidationException::withMessages([
                    'email' => ['Incorrect credentials!'],
                ]);
            }

            $token = $user->createToken('auth_token')->plainTextToken;

            $user->load('roles');

            return [
                'user' => new UserResource($user),
                'token' => $token,
            ];
        });
    }

    public function register(array $data): UserResource
    {
        return DB::transaction(function () use ($data): UserResource {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);

            $user->roles()->attach($data['role_id']);

            $user->load('roles');

            return new UserResource($user);
        });
    }

    public function me()
    {
        $user = Auth::user();

        $user->load('roles');

        return new UserResource($user);
    }

    public function logout(): void
    {
        Auth::user()->tokens()->delete();
    }
}
