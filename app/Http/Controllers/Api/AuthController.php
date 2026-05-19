<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Models\User;

class AuthController extends Controller
{
    /**
     * Handle user login.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string|min:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        // Check if user exists
        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid credentials'
            ], 401);
        }

        // Create token with no expiration
        $token = $user->createToken('auth_token', ['*'], null)->plainTextToken;

        // Get user role
        $role = $user->role;

        return response()->json([
            'status' => true,
            'message' => 'Successfully logged in',
            'data' => [
                'token' => $token,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $role,
                    'first_name' => $user->first_name,
                    'last_name' => $user->last_name,
                    'designation' => $user->designation,
                    'mobile' => $user->mobile,
                    'profile_image' => $user->profile_image ? asset('storage/' . $user->profile_image) : null,
                    'department' => $user->department ? [
                        'id' => $user->department->id,
                        'name' => $user->department->name
                    ] : null,
                    'reporting_to' => $user->reporting_to,
                    'address' => [
                        'line1' => $user->address_line1,
                        'line2' => $user->address_line2,
                        'city' => $user->city,
                        'state' => $user->state,
                        'country' => $user->country,
                        'zip' => $user->zip
                    ],
                    'settings' => [
                        'location_interval' => $user->location_interval,
                        'assign_forms' => $user->assign_forms,
                        'meeting_target' => $user->meeting_target,
                        'calling_target' => $user->calling_target,
                        'target_completion' => $user->target_completion,
                        'web_access' => $user->web_access,
                        'email_reports' => $user->email_reports
                    ]
                ]
            ]
        ]);
    }

    /**
     * Handle user logout.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function logout(Request $request)
    {
        // Revoke all tokens
        $request->user()->tokens()->delete();

        return response()->json([
            'status' => true,
            'message' => 'Successfully logged out'
        ]);
    }

    /**
     * Get the authenticated user.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function user(Request $request)
    {
        $user = $request->user();
        
        return response()->json([
            'status' => true,
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'first_name' => $user->first_name,
                    'last_name' => $user->last_name,
                    'designation' => $user->designation,
                    'mobile' => $user->mobile,
                    'profile_image' => $user->profile_image ? asset('storage/' . $user->profile_image) : null,
                    'department' => $user->department ? [
                        'id' => $user->department->id,
                        'name' => $user->department->name
                    ] : null,
                    'reporting_to' => $user->reporting_to,
                    'address' => [
                        'line1' => $user->address_line1,
                        'line2' => $user->address_line2,
                        'city' => $user->city,
                        'state' => $user->state,
                        'country' => $user->country,
                        'zip' => $user->zip
                    ],
                    'settings' => [
                        'location_interval' => $user->location_interval,
                        'assign_forms' => $user->assign_forms,
                        'meeting_target' => $user->meeting_target,
                        'calling_target' => $user->calling_target,
                        'target_completion' => $user->target_completion,
                        'web_access' => $user->web_access,
                        'email_reports' => $user->email_reports
                    ]
                ]
            ]
        ]);
    }
	
	 public function changePassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'current_password' => 'required',
            'new_password' => 'required|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'status' => false,
                'message' => 'Current password is incorrect.'
            ], 403);
        }

        $user->password = Hash::make($request->new_password);
        $user->save();

        return response()->json([
            'status' => true,
            'message' => 'Password changed successfully.'
        ]);
    }
}
