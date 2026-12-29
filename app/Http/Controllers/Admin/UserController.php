<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\HtmlSanitizer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function __construct(
        private readonly HtmlSanitizer $sanitizer
    ) {}
    public function index(Request $request): View
    {
        $role = trim((string) $request->query('role', ''));
        $q = trim((string) $request->query('q', ''));

        $users = User::query()
            ->withCount('articles')
            ->when($role !== '', fn ($query) => $query->where('role', $role))
            ->when($q !== '', fn ($query) => $query
                ->where('name', 'like', "%{$q}%")
                ->orWhere('name_bn', 'like', "%{$q}%")
                ->orWhere('email', 'like', "%{$q}%"))
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'role', 'q'));
    }

    public function create(): View
    {
        return view('admin.users.form', [
            'user' => new User(['role' => 'reporter', 'is_active' => true]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'name_bn' => ['nullable', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140', 'regex:/^[a-z0-9-]+$/', 'unique:users,slug'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in(['super_admin', 'editor', 'sub_editor', 'reporter'])],
            'designation_bn' => ['nullable', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:5000'],
            'avatar' => ['nullable', 'file', 'max:2048', 'mimes:jpg,jpeg,png,webp'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['bio'] = ! empty($data['bio']) ? $this->sanitizer->clean($data['bio']) : null;

        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $data['avatar_path'] = (string) Storage::disk('public')->putFileAs(
                'media/avatars',
                $file,
                Str::uuid()->toString().'.'.$ext
            );
        }
        unset($data['avatar']);

        $data['slug'] = ! empty($data['slug']) ? $data['slug'] : (Str::slug($data['name']).'-'.Str::lower(Str::random(4)));
        $data['password'] = Hash::make($data['password']);
        $data['is_active'] = $request->boolean('is_active');

        $user = User::create($data);
        ActivityLogger::log('user.created', "নতুন ব্যবহারকারী তৈরি: {$user->email} ({$user->role})", $user);

        return redirect()->route('admin.users.index')->with('success', 'নতুন ব্যবহারকারী তৈরি হয়েছে।');
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', compact('user'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'name_bn' => ['nullable', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:140', 'regex:/^[a-z0-9-]+$/', Rule::unique('users', 'slug')->ignore($user->id)],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'role' => ['required', Rule::in(['super_admin', 'editor', 'sub_editor', 'reporter'])],
            'designation_bn' => ['nullable', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:5000'],
            'avatar' => ['nullable', 'file', 'max:2048', 'mimes:jpg,jpeg,png,webp'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['bio'] = ! empty($data['bio']) ? $this->sanitizer->clean($data['bio']) : null;

        if ($user->id === $request->user()->id && $data['role'] !== 'super_admin') {
            return back()->with('error', 'আপনি নিজের super_admin রোল পরিবর্তন করতে পারবেন না।');
        }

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

        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $data['is_active'] = $user->id === $request->user()->id ? true : $request->boolean('is_active');
        $user->update($data);
        ActivityLogger::log('user.updated', "ব্যবহারকারী আপডেট: {$user->email} ({$user->role})", $user);

        return redirect()->route('admin.users.index')->with('success', 'ব্যবহারকারী আপডেট হয়েছে।');
    }

    public function toggle(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'আপনি নিজেকে নিষ্ক্রিয় করতে পারবেন না।');
        }

        $user->update(['is_active' => ! $user->is_active]);
        ActivityLogger::log('user.toggled', "ব্যবহারকারী অবস্থা পরিবর্তন: {$user->email}", $user);

        return back()->with('success', 'ব্যবহারকারীর অবস্থা আপডেট হয়েছে।');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'আপনি নিজেকে মুছে ফেলতে পারবেন না।');
        }

        $email = $user->email;
        $user->delete();
        ActivityLogger::log('user.deleted', "ব্যবহারকারী মুছে ফেলা হয়েছে: {$email}");

        return redirect()->route('admin.users.index')->with('success', 'ব্যবহারকারী মুছে ফেলা হয়েছে।');
    }
}
