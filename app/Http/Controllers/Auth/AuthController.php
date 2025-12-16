<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Services\Auth\AuthService;

class AuthController extends Controller
{
    public function __construct(protected AuthService $auth_service) {}

    public function login(LoginRequest $request)
    {
        $response = $this->auth_service->login($request->validated());

        return ApiResponse::success(false, $response, 'Authenticated with success!', 200);
    }

    public function register(RegisterRequest $request)
    {
        try {
            $this->auth_service->register($request->validated());

            $response = $this->auth_service->login($request->validated());

            return ApiResponse::success(
                false,
                $response,
                'Registered and Authenticated with Success!',
                201
            );
        } catch (\Exception $e) {
            return ApiResponse::error(
                true,
                null,
                $e->getMessage(),
                $e->getCode()
            );
        }
    }

    public function logout()
    {
        try {
            $this->auth_service->logout();

            return ApiResponse::success(false, null, 'Logout successful!');
        } catch (\Exception $e) {
            return ApiResponse::error(true, 'null', $e->getMessage(), $e->getCode());
        }
    }

    public function me()
    {
        try {
            $response = $this->auth_service->me();

            return ApiResponse::success(false, $response, 'Authenticated');
        } catch (\Exception $e) {
            return ApiResponse::error(true, null, $e->getMessage(), $e->getCode());
        }
    }

    public function testRoles()
    {
        return ApiResponse::success(false, null, 'Role Verificada');
    }
}
