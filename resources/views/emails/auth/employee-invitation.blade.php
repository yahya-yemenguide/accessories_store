@extends('emails.layout')
@section('title','دعوة للانضمام إلى فريق '.\App\Services\Shared\System\StoreIdentity::current()['name'])
@section('eyebrow','حساب الموظف')
@section('content')
<p>مرحبًا {{ $name }}،</p><p>تمت دعوتك للانضمام إلى فريق {{ \App\Services\Shared\System\StoreIdentity::current()['name'] }}. افتح رابط الدعوة الآمن لتعيين كلمة مرورك وتفعيل الحساب.</p><table role="presentation" width="100%" cellspacing="0" cellpadding="0"><tr><td align="center" style="padding:14px 0;"><a href="{{ $invitationUrl }}" style="display:inline-block;background:#87522c;border:1px solid #bb8b4b;color:#fff0ce;padding:13px 30px;border-radius:26px;text-decoration:none;font-weight:bold;">تفعيل الحساب</a></td></tr></table><p style="font-size:13px;color:#79543a;">تنتهي الدعوة وفق مدة الصلاحية المحددة. إذا لم تكن تتوقعها، تجاهل الرسالة.</p>
@endsection
