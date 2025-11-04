<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    use ApiResponse;

    /**
     * Register
     */
    public function register(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                "name"     => "required|string|max:255",
                "email"    => "required|email|unique:users,email",
                "phone"    => "required|unique:users,phone",
                "password" => "required|min:6",
                "role"     => "sometimes|in:admin,manager,customer,staff",
                "status"   => "sometimes|in:active,inactive"
            ]);

            if ($validator->fails()) {
                return $this->errorResponse(
                    "Validation error",
                    $validator->errors(),
                    422
                );
            }

            $user = User::create([
                "name"     => $request->name,
                "email"    => $request->email,
                "phone"    => $request->phone,
                "role"     => $request->role ?? 'customer',
                "status"   => $request->status ?? 'active',
                "password" => Hash::make($request->password),
            ]);

            $token = $user->createToken("authToken")->plainTextToken;

            return $this->successResponse(
                "User registered successfully",
                [
                    "user"  => $user,
                    "token" => $token
                ],
                201
            );
        } catch (\Exception $e) {
            return $this->errorResponse(
                "Something went wrong",
                $e->getMessage(),
                500
            );
        }
    }

    /**
     * Login
     */
    public function login(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                "email"    => "required|email",
                "password" => "required"
            ]);

            if ($validator->fails()) {
                return $this->errorResponse(
                    "Validation error",
                    $validator->errors(),
                    422
                );
            }

            $user = User::where('email', $request->email)->first();

            if (!$user || !Hash::check($request->password, $user->password)) {
                return $this->errorResponse(
                    "Invalid credentials",
                    [],
                    401
                );
            }

            $token = $user->createToken('authToken')->plainTextToken;

            return $this->successResponse(
                "Logged in successfully",
                [
                    "user"  => $user,
                    "token" => $token
                ],
                200
            );
        } catch (\Exception $e) {
            return $this->errorResponse(
                "Something went wrong",
                $e->getMessage(),
                500
            );
        }
    }

    /**
     * Logout
     */
    public function logout(Request $request)
    {
        try {
            $request->user()->currentAccessToken()->delete();

            return $this->successResponse(
                "Logged out successfully",
                [],
                200
            );
        } catch (\Exception $e) {
            return $this->errorResponse(
                "Something went wrong",
                $e->getMessage(),
                500
            );
        }
    }

    /**
     * Get logged user
     */
    public function me(Request $request)
    {
        try {
            return $this->successResponse(
                "User retrieved successfully",
                [
                    "user" => $request->user()
                ],
                200
            );
        } catch (\Exception $e) {
            return $this->errorResponse(
                "Something went wrong",
                $e->getMessage(),
                500
            );
        }
    }
}
