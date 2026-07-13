<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth; 
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rules\Password;
use App\Models\User;

class AuthController extends Controller
{
    /**
     * =========================
     * REGISTER (CLIENT)
     * =========================
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => [
                'required', 'string', 'max:255',
                function ($attribute, $value, $fail) {
                    // Kiểm tra ít nhất 2 từ
                    if (str_word_count(trim($value)) < 2) {
                        $fail('Họ và tên phải có ít nhất 2 từ.');
                    }
                },
            ],
            'email' => 'required|email|unique:users,email',
            'username' => 'nullable|string|unique:users,username',
            'phone' => [
                'required', 
                'string', 
                'regex:/^0\d{9}$/', 
                'unique:users,phone'
            ],
            'password' => [
                'required',
                'confirmed',
                Password::min(8)
                    ->letters()
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
            ],
        ], [
            'phone.regex' => 'Số điện thoại phải bắt đầu bằng số 0 và có đúng 10 chữ số.',
            'phone.unique' => 'Số điện thoại này đã được đăng ký tài khoản khác.',
            'password' => 'Mật khẩu tối thiểu 8 ký tự, gồm chữ hoa, chữ thường, số và ký tự đặc biệt.',
        ]);

        $user = User::create([
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            'username' => $validated['username'] ?? explode('@', $validated['email'])[0] . rand(10, 99),
            'phone'    => $validated['phone'],
            'password' => $validated['password'], // User model tự hash qua Mutator
            'roles'    => 'user',
            'status'   => 1,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return response()->json([
            'message' => 'Đăng ký thành công!',
            'user'    => $user,
        ], 201);
    }

    /**
     * =========================
     * LOGIN (CLIENT)
     * =========================
     */
    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $loginValue = $request->input('username');
        $password   = $request->input('password');

        $field = filter_var($loginValue, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $user = User::where($field, $loginValue)->first();
        if ($user && (int) $user->status !== 1) {
            return response()->json(['message' => 'Tài khoản đã bị khóa!'], 403);
        }

        if (Auth::attempt([$field => $loginValue, 'password' => $password])) {
            $request->session()->regenerate(); // Bảo mật session

            return response()->json([
                'message' => 'Đăng nhập thành công!',
                'user'    => Auth::user(),
            ]);
        }

        return response()->json(['message' => 'Thông tin đăng nhập không chính xác!'], 422);
    }

    /**
     * =========================
     * GET CURRENT USER
     * =========================
     */
    public function me(Request $request) 
    { 
        return response()->json(['user' => $request->user()]); 
    }

    /**
     * =========================
     * UPDATE PROFILE
     * =========================
     */
    public function updateMe(Request $request)
    {
        $user = $request->user();
        $changingPassword = $request->filled('password');

        $validated = $request->validate([
            'name' => [
                'required', 'string', 'max:255',
                function ($attribute, $value, $fail) {
                    if (str_word_count(trim($value)) < 2) {
                        $fail('Họ và tên phải có ít nhất 2 từ.');
                    }
                },
            ],
            'username' => [
                'nullable', 'string', 'max:255',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'phone' => [
                'required', 'string', 'regex:/^0\d{9}$/',
                Rule::unique('users', 'phone')->ignore($user->id),
            ],
            'current_password' => [$changingPassword ? 'required' : 'nullable', 'string'],
            'password' => [
                'nullable', 
                'confirmed', 
                Password::min(8)->letters()->mixedCase()->numbers()->symbols()
            ],
        ]);

        if ($changingPassword) {
            if (!Hash::check($request->current_password, $user->password)) {
                throw ValidationException::withMessages([
                    'current_password' => ['Mật khẩu hiện tại không đúng.'],
                ]);
            }
            $user->password = $validated['password'];
        }

        $user->name     = $validated['name'];
        $user->username = $validated['username'] ?? $user->username;
        $user->email    = $validated['email'];
        $user->phone    = $validated['phone'];
        $user->save();

        return response()->json([
            'message' => 'Cập nhật thông tin thành công!',
            'user'    => $user,
        ]);
    }

    /**
     * =========================
     * LOGOUT
     * =========================
     */
    public function logout(Request $request) 
    {
        Auth::guard('web')->logout(); // Thoát phiên bản Web
        $request->session()->invalidate(); // Hủy session hiện tại
        $request->session()->regenerateToken(); // Tạo lại CSRF token

        return response()->json(['message' => 'Đăng xuất thành công!']);
    }
}