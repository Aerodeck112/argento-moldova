@extends('layouts.shop', ['title' => $page->seo_title ?: $page->title, 'description' => $page->seo_description ?: Str::limit(strip_tags($page->body), 150), 'canonical' => u('/'.$page->slug).'/', 'breadcrumbs' => [[$page->title, u('/'.$page->slug).'/']]])
@section('content')
<div class="wrap prose"><h1>{{ $page->title }}</h1>{!! $page->body !!}</div>
@endsection
