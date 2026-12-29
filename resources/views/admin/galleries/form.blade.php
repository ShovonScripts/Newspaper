@extends('layouts.admin')
@section('title', $gallery->exists ? 'গ্যালারি সম্পাদনা' : 'নতুন গ্যালারি')
@section('header', $gallery->exists ? 'ফটো গ্যালারি সম্পাদনা' : 'নতুন ফটো গ্যালারি তৈরি')
@section('content')
    @php
        $managerProps = [
            'initialItems' => $initialItems,
            'initialCoverId' => old('cover_media_id', $gallery->cover_media_id),
        ];
    @endphp
    <form action="{{ $gallery->exists ? route('admin.galleries.update', $gallery) : route('admin.galleries.store') }}" method="POST" class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        @csrf
        @if ($gallery->exists) @method('PUT') @endif

        {{-- Left Column: Details & Photos --}}
        <div class="lg:col-span-8 space-y-5">
            <div class="rounded-lg border border-line bg-card p-5 space-y-4">
                <div>
                    <label class="block text-xs font-bold mb-1">অ্যালবামের শিরোনাম *</label>
                    <input type="text" name="title" value="{{ old('title', $gallery->title) }}" required class="w-full h-10 rounded border border-line bg-surface px-3 text-sm" placeholder="যেমন: শীতের সকালে ঢাকার জনজীবন">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold mb-1">Slug (ঐচ্ছিক)</label>
                        <input type="text" name="slug" value="{{ old('slug', $gallery->slug) }}" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm" placeholder="winter-morning-dhaka">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">আলোকচিত্রী / ক্রেডিট</label>
                        <input type="text" name="photographer_name" value="{{ old('photographer_name', $gallery->photographer_name) }}" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm" placeholder="যেমন: নিজস্ব আলোকচিত্রী">
                    </div>
                </div>
                @php
                    $galleryDescProps = [
                        'name' => 'description',
                        'label' => 'অ্যালবামের বিবরণ (কাস্টম রিচ এডিটর)',
                        'initialValue' => (string) old('description', $gallery->description ?? ''),
                        'compact' => true,
                        'minHeight' => 180,
                        'canUseTrustedScripts' => auth()->user()?->hasRole('super_admin') ?? false,
                        'allowRelated' => false,
                        'allowMedia' => true,
                        'placeholder' => 'অ্যালবামের প্রেক্ষাপট ও বিস্তারিত বিবরণ লিখুন...',
                    ];
                @endphp
                <div
                    data-admin-island="RichTextEditor"
                    data-props='@json($galleryDescProps, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS)'
                >
                    <textarea name="description" rows="4" class="w-full rounded border border-line bg-surface px-3 py-2 text-sm">{{ old('description', $gallery->description) }}</textarea>
                </div>
            </div>

            <div class="rounded-lg border border-line bg-card p-5">
                <div
                    data-admin-island="GalleryManager"
                    data-props='@json($managerProps, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS)'
                >
                    <p class="text-xs text-ink-secondary">গ্যালারি ম্যানেজার লোড হচ্ছে...</p>
                </div>
            </div>
        </div>

        {{-- Right Column: Publishing Options --}}
        <div class="lg:col-span-4 space-y-5">
            <div class="rounded-lg border border-line bg-card p-5 space-y-4">
                <div>
                    <label class="block text-xs font-bold mb-1">বিভাগ</label>
                    <select name="category_id" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm">
                        <option value="">— নির্বাচন করুন —</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" @selected(old('category_id', $gallery->category_id) == $cat->id)>{{ $cat->name_bn }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold mb-1">প্রকাশের অবস্থা *</label>
                    <select name="status" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm">
                        <option value="published" @selected(old('status', $gallery->status) === 'published')>প্রকাশিত</option>
                        <option value="draft" @selected(old('status', $gallery->status) === 'draft')>খসড়া</option>
                    </select>
                </div>

                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $gallery->is_featured)) class="accent-crimson">
                    <span>হোমপেজ লিড/ফিচার্ড অ্যালবাম</span>
                </label>

                <div class="pt-2 flex gap-2">
                    <button type="submit" class="flex-1 h-10 rounded bg-crimson text-white text-sm font-bold hover:bg-crimson-hover cursor-pointer">
                        {{ $gallery->exists ? 'আপডেট করুন' : 'সংরক্ষণ করুন' }}
                    </button>
                    <a href="{{ route('admin.galleries.index') }}" class="h-10 px-4 inline-flex items-center rounded border border-line bg-muted text-sm hover:border-crimson">
                        বাতিল
                    </a>
                </div>
            </div>
        </div>
    </form>
@endsection
