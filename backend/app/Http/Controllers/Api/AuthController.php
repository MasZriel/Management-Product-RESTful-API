<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponseHelper;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'     => 'required|string|max:255',
            'email'    => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:6|confirmed',
        ]);

        if ($validator->fails()) {
            return ApiResponseHelper::validationError($validator->errors());
        }

        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
        ]);

        $token = JWTAuth::fromUser($user);

        $data = [
            'user'  => $user,
            'token' => $token,
        ];

        return ApiResponseHelper::created($data, 'User registered successfully.');
    }

    public function login(Request $request)
    {
        $credentials = $request->only('email', 'password');

        try {
            if (!$token = JWTAuth::attempt($credentials)) {
                return ApiResponseHelper::unauthorized('Invalid credentials.');
            }
        } catch (JWTException $e) {
            return ApiResponseHelper::error('Could not create token.', 500);
        }

        return $this->respondWithToken($token);
    }

    public function logout()    
    {
        try {
            JWTAuth::invalidate(JWTAuth::getToken());
            return ApiResponseHelper::success([], 'User logged out successfully.');
        } catch (JWTException $e) {
            return ApiResponseHelper::error('Could not logout user.', 500);
        }
    }

    public function refresh()
    {
        try {
            $token = JWTAuth::refresh(JWTAuth::getToken());
            return $this->respondWithToken($token, 'Token refreshed successfully.');
        } catch (JWTException $e) {
            return ApiResponseHelper::error('Could not refresh token.', 500);
        }
    }

    public function profile()
    {
        $user = JWTAuth::user();
        return ApiResponseHelper::success($user, 'User profile retrieved successfully.');
    }

    protected function respondWithToken($token, $message = 'User logged in successfully.')
    {
        $data = ['token' => $token];
        return ApiResponseHelper::success($data, $message);
    }
}

