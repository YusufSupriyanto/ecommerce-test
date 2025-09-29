<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    // REGISTER
    public function register(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name'=>'required|string',
                'email'=>'required|email|unique:users',
                'password'=>'required|string|min:6'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success'=>false,
                    'message'=>'Validation failed',
                    'errors'=>$validator->errors()
                ], 422);
            }

            $user = User::create([
                'name'=>$request->name,
                'email'=>$request->email,
                'password'=>Hash::make($request->password),
            ]);

            $token = JWTAuth::fromUser($user);

            return response()->json([
                'success'=>true,
                'message'=>'User created successfully',
                'data'=>[
                    'user'=>$user,
                    'token'=>$token
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success'=>false,
                'message'=>'Something went wrong',
                'errors'=>$e->getMessage()
            ], 500);
        }
    }

    // LOGIN
    public function login(Request $request)
    {
        try {
            $credentials = $request->only('email','password');

            if (!$token = JWTAuth::attempt($credentials)) {
                return response()->json([
                    'success'=>false,
                    'message'=>'Invalid credentials',
                    'data'=>null
                ], 401);
            }

            return response()->json([
                'success'=>true,
                'message'=>'Login successful',
                'data'=>[
                    'user'=>auth()->user(),
                    'token'=>$token
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success'=>false,
                'message'=>'Something went wrong',
                'errors'=>$e->getMessage()
            ], 500);
        }
    }

    // GET CURRENT USER
    public function me()
    {
        try {
            $user = auth()->user();
            return response()->json([
                'success'=>true,
                'message'=>'User retrieved successfully',
                'data'=>$user
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success'=>false,
                'message'=>'Something went wrong',
                'errors'=>$e->getMessage()
            ], 500);
        }
    }

    // LOGOUT
    public function logout()
    {
        try {
            JWTAuth::invalidate(JWTAuth::getToken());
            return response()->json([
                'success'=>true,
                'message'=>'Logged out successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success'=>false,
                'message'=>'Something went wrong',
                'errors'=>$e->getMessage()
            ], 500);
        }
    }
}
