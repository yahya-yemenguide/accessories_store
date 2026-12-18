<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>دعوة {{ \App\Services\Shared\System\StoreIdentity::current()['name'] }}</title></head>
<body style="margin:0;background:#f5eddd;color:#442c1b;font-family:Tahoma,Arial,sans-serif;direction:rtl">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f5eddd;padding:24px 10px"><tr><td align="center">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:540px;background:#fffaf0;border:1px solid #d7b47f;border-radius:14px;overflow:hidden;text-align:right">
<tr><td style="padding:25px 22px;background:#382315;color:#f6d997;text-align:center;font-size:23px;font-weight:bold">{{ \App\Services\Shared\System\StoreIdentity::current()['full_name'] }}</td></tr>
<tr><td style="padding:25px 22px">
<h1 style="font-size:21px;margin:0 0 14px;color:#8d263e">مرحبًا {{ $employeeName }}</h1>
<p style="font-size:15px;line-height:1.9;margin:0 0 16px">تم إنشاء حسابك للانضمام إلى فريق العمل في {{ \App\Services\Shared\System\StoreIdentity::current()['name'] }}.</p>
<table role="presentation" width="100%" cellspacing="0" cellpadding="10" style="border:1px solid #d7b47f;border-radius:10px;background:#f9f0dc">
<tr><td style="font-size:13px">اسم المستخدم</td><td dir="ltr" style="word-break:break-all;font-weight:bold;text-align:left">{{ $username }}</td></tr>
<tr><td style="font-size:13px">كلمة المرور المؤقتة</td><td dir="ltr" style="word-break:break-all;font-weight:bold;text-align:left">{{ $temporaryPassword }}</td></tr>
</table>
<p style="font-size:14px;line-height:1.9;margin:19px 0">سجّل الدخول بالبيانات أعلاه، ثم أدخل رمز التحقق المرسل إلى بريدك واختر كلمة مرور خاصة بك قبل الوصول إلى لوحة الإدارة.</p>
<table role="presentation" cellspacing="0" cellpadding="0" align="center"><tr><td style="background:#986529;border-radius:9px"><a href="{{ $loginUrl }}" style="display:inline-block;color:#fff;text-decoration:none;padding:13px 27px;font-size:15px;font-weight:bold">تسجيل الدخول</a></td></tr></table>
<p style="font-size:12px;line-height:1.8;margin:20px 0 0;color:#6e553b">هذه كلمة مرور مؤقتة للاستخدام الأول فقط. لا تشاركها مع أحد، ولا تعِد استخدامها في أي حساب آخر.</p>
</td></tr>
</table></td></tr></table>
</body></html>
