@extends('layouts.shop', ['title' => $page->seo_title ?: $page->title, 'description' => $page->seo_description ?: Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags(\App\Support\Legal::fill($page->body)))), 150), 'canonical' => u('/'.$page->slug).'/', 'breadcrumbs' => [[$page->title, u('/'.$page->slug).'/']]])
@section('content')
<div class="wrap prose"><h1>{{ $page->title }}</h1>{!! \App\Support\Legal::fill($page->body) !!}</div>
@endsection
