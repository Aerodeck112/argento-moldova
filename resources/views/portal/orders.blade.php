@extends('layouts.shop', ['title' => 'Comenzile firmei', 'noindex' => true])
@section('content')
<div class="wrap" style="padding-top:20px"><h1>Comenzi</h1>@include('portal._nav')
  @include('portal._orders', ['orders' => $orders]){{ $orders->links() }}</div>
@endsection
