<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ActivityLogger;
use App\Support\HtmlSanitizer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProfileController extends Controller
{
    public function __construct(
        private readonly HtmlSanitizer $sanitizer
    ) {}
    public function edit(Request $request): View
    {
        return view('admin.profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'name_bn' => ['nullable', 'string', 'max:120'],
            'designation_bn' => ['nullable', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:5000'],
            'avatar' => ['nullable', 'file', 'max:2048', 'mimes:jpg,jpeg,png,webp'],
        ]);

        $data['bio'] = ! empty($data['bio']) ? $this->sanitizer->clean($data['bio']) : null;

        if ($request->hasFile('avatar')) {
            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $file = $request->file('avatar');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $data['avatar_path'] = (string) Storage::disk('public')->putFileAs(
                'media/avatars',
                $file,
                Str::uuid()->toString().'.'.$ext
            );
        }
        unset($data['avatar']);

        $user->update($data);
        ActivityLogger::log('profile.updated', 'নিজস্ব প্রোফাইল তথ্য আপডেট করা হয়েছে।', $user);

        return redirect()->route('admin.profile.edit')->with('success', 'প্রোফাইল সফলভাবে আপডেট হয়েছে।');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password:web'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.current_password' => 'বর্তমান পাসওয়ার্ডটি সঠিক নয়।',
            'password.confirmed' => 'নতুন পাসওয়ার্ড দুটি মিলছে না।',
        ]);

        $user = $request->user();
        $user->update(['password' => Hash::make($validated['password'])]);

        ActivityLogger::log('profile.password_changed', 'নিজস্ব পাসওয়ার্ড পরিবর্তন করা হয়েছে।', $user);

        return redirect()->route('admin.profile.edit')->with('success', 'পাসওয়ার্ড সফলভাবে পরিবর্তন হয়েছে।');
    }
}
