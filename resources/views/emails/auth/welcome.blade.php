@extends('emails.layout')
@section('title','أهلًا بك في '.\App\Services\Shared\System\StoreIdentity::current()['name'])
@section('eyebrow','بداية حكاية أناقة')
@section('content')
<p>مرحبًا {{ $name }}،</p><p>يسعدنا انضمامك إلى عالم {{ \App\Services\Shared\System\StoreIdentity::current()['name'] }}. نتمنى لك تجربة تسوق مميزة وآمنة.</p><p>بكل الود،<br>فريق {{ \App\Services\Shared\System\StoreIdentity::current()['name'] }}.</p>
@endsection
