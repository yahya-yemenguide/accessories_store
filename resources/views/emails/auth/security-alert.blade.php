@extends('emails.layout')
@section('title','تنبيه أمان الحساب')
@section('eyebrow','حماية حسابك')
@section('content')
<p>لاحظنا حدثًا أمنيًا متعلقًا بحسابك:</p><p style="padding:14px;border:1px solid #d2a975;border-radius:12px;background:#f9e8cf;">{{ $eventDescription }}</p><p>إذا لم تتعرف على هذه العملية، راجع أمان حسابك وتواصل مع الدعم.</p>
@endsection
