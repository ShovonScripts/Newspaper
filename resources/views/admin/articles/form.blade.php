@extends('layouts.admin')

@section('title', $article->exists ? 'সংবাদ সম্পাদনা' : 'নতুন সংবাদ')
@section('header', $article->exists ? "সংবাদ সম্পাদনা (#{$article->id})" : 'নতুন সংবাদ লিখুন')

@section('content')
    <div class="mb-3">
        <a href="{{ route('admin.articles.index') }}" class="text-xs text-ink-secondary hover:text-crimson">← সংবাদ তালিকায় ফিরুন</a>
    </div>

    <div data-admin-island="ArticleEditor" data-props='@json($editorProps, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS)'>
        <div class="p-8 text-center text-sm text-ink-secondary bg-card rounded-lg border border-line">
            এডিটর লোড হচ্ছে...
        </div>
    </div>
@endsection
