<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomerAuthController extends Controller
{
    public function form(Request $request): View|RedirectResponse
    {
        if (Auth::guard('reader')->check()) {
            return redirect()->route('index');
        }

        return view('reader', ['register' => $request->routeIs('reader.register')]);
    }

    public function submit(Request $request): RedirectResponse
    {
        $guard = Auth::guard('reader');
        if ($guard->check()) {
            return redirect()->route('index');
        }

        $register = $request->routeIs('reader.store');
        if (is_string($request->input('email'))) {
            $request->merge(['email' => $request->string('email')->lower()->toString()]);
        }
        $rules = [
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ];
        if ($register) {
            $rules['name'] = ['required', 'string', 'max:32'];
            $rules['password'] = ['required', 'string', 'min:8', 'max:72', 'confirmed'];
        }
        $data = $request->validate($rules, [
            'email.*' => '请输入有效的邮箱地址。',
            'name.*' => '昵称请填写 1 至 32 个字符。',
            'password.confirmed' => '两次输入的密码不一致。',
            'password.*' => $register ? '密码至少 8 个字符，最长 72 字节。' : '请输入密码。',
        ]);

        if (strlen($data['password']) > 72) {
            throw ValidationException::withMessages(['password' => '密码最长 72 字节。']);
        }

        if ($register) {
            try {
                $customer = Customer::create($data);
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['email' => '该邮箱已注册，请直接登录。']);
            }
            $guard->login($customer);
        } elseif (! $guard->attempt($data)) {
            throw ValidationException::withMessages(['email' => '邮箱或密码错误，请重新输入。']);
        }

        $guard->user()->forceFill(['last_login_at' => now()])->save();
        $request->session()->regenerate();

        return redirect()->route('index');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('reader')->logout();
        $request->session()->regenerate(true);

        return redirect()->route('index');
    }
}
