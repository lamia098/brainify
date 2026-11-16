<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AccountController extends Controller
{
    public function edit(Request $request)
    {
        return view('app.account', ['user' => $request->user(), 'account' => $request->user()->tiktok, 'xAccount' => $request->user()->xAccount]);
    }

    public function updatePreferences(Request $request)
    {
        $request->user()->update($request->validate([
            'ai_provider' => ['required', Rule::in(array_keys(config('brainify.providers')))],
        ]));

        return back()->with('toast', 'تم حفظ التفضيلات.');
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $user->update($request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => [$user->phone ? 'nullable' : 'required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
        ], [
            'name.required' => 'الاسم مطلوب.',
            'email.unique' => 'هذا البريد مستخدم في حساب آخر.',
        ]));

        return back()->with('toast', 'تم حفظ بيانات الحساب.');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => [$request->user()->password ? 'required' : 'nullable', $request->user()->password ? 'current_password' : 'nullable'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ], [
            'current_password.current_password' => 'كلمة المرور الحالية غير صحيحة.',
            'password.confirmed' => 'تأكيد كلمة المرور غير مطابق.',
            'password.min' => 'كلمة المرور يجب أن تكون 8 أحرف على الأقل.',
        ]);

        $request->user()->update(['password' => $data['password']]);

        return back()->with('toast', 'تم تغيير كلمة المرور.');
    }

    public function destroy(Request $request)
    {
        if ($request->user()->password) {
            $request->validate(['delete_password' => ['required', 'current_password']], [
                'delete_password.current_password' => 'كلمة المرور غير صحيحة.',
                'delete_password.required' => 'اكتب كلمة المرور لتأكيد الحذف.',
            ]);
        } else {
            $request->validate(['delete_confirm' => ['required', 'in:حذف']], [
                'delete_confirm.*' => 'اكتب كلمة «حذف» لتأكيد الحذف.',
            ]);
        }

        $user = $request->user();
        Auth::logout();
        $user->delete();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
