<!DOCTYPE html>
<html>
<head><meta charset="utf-8"></head>
<body style="margin:0;padding:24px;background:#faf9f7;font-family:Helvetica,Arial,sans-serif;color:#1c1917">
    <div style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #e7e5e4;padding:28px">
        <p style="margin:0 0 16px;font-size:12px;letter-spacing:2px;text-transform:uppercase;color:#78716c">{{ __('emails.contact_heading') }}</p>
        <p style="margin:0 0 4px"><strong>{{ $contact->name }}</strong></p>
        <p style="margin:0 0 4px;color:#78716c;font-size:13px">{{ $contact->email }} @if($contact->phone) · {{ $contact->phone }} @endif</p>
        <p style="margin:0 0 16px;color:#78716c;font-size:13px">{{ $contact->subject }}</p>
        <div style="border-top:1px solid #e7e5e4;padding-top:16px;font-size:14px;line-height:1.7;white-space:pre-line">{{ $contact->message }}</div>
    </div>
</body>
</html>
