<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Customer\LoginRequest;
use App\Http\Requests\Api\V1\Customer\RegisterRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use App\Rules\LibyanNationalIdRule;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(RegisterRequest $request)
    {
        $user = User::create([
            'name' => $request->name,
            'phone' => $request->phone,
            'national_id' => $request->national_id,
            'email' => $request->email,
            'password' => $request->password,
            'status' => 'active',
        ]);

        $token = $user->createToken('customer-token', ['customer'])->plainTextToken;

        return ApiResponse::created([
            'token' => $token,
            'user' => new UserResource($user),
        ], 'تم إنشاء الحساب بنجاح');
    }

    public function login(LoginRequest $request)
    {
        $key = strtolower(trim($request->phone_or_email));

        $user = User::query()
            ->where('phone', $key)
            ->orWhere('email', $key)
            ->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return ApiResponse::error('رقم الهاتف أو كلمة المرور غير صحيحة', 'INVALID_CREDENTIALS', null, 401);
        }

        if ($user->status === 'blocked') {
            return ApiResponse::forbidden('حسابك محظور');
        }

        $user->update(['last_login_at' => now()]);

        $token = $user->createToken('customer-token', ['customer'])->plainTextToken;

        return ApiResponse::success([
            'token' => $token,
            'user' => new UserResource($user),
        ], 'تم تسجيل الدخول بنجاح');
    }

    public function logout(Request $request)
    {
        $request->user('customer')?->currentAccessToken()?->delete();

        return ApiResponse::success(null, 'تم تسجيل الخروج');
    }

    public function me(Request $request)
    {
        return ApiResponse::success(new UserResource($request->user('customer')));
    }

    public function update(Request $request)
    {
        /** @var User $user */
        $user = $request->user('customer');

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'unique:users,email,'.$user->id],
            'phone' => ['sometimes', 'string', 'regex:/^09[0-9]{8}$/', 'unique:users,phone,'.$user->id],
            'national_id' => ['sometimes', 'string', new LibyanNationalIdRule, 'unique:users,national_id,'.$user->id],
        ], [
            'email.email' => 'البريد الإلكتروني غير صحيح.',
            'email.unique' => 'البريد الإلكتروني مسجّل مسبقًا.',
            'national_id.string' => 'الرقم الوطني يجب أن يكون نصًا.',
            'national_id.unique' => 'الرقم الوطني مسجّل مسبقًا.',
        ]);

        $user->update($validated);

        return ApiResponse::success(new UserResource($user), 'تم تحديث البيانات');
    }
}
