<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $replySubject }}</title>
</head>
<body style="font-family: Arial, sans-serif; color: #333; line-height: 1.6;">
    <p>Hello {{ $inquiry->name }},</p>

    <div style="white-space: pre-wrap;">{{ $replyMessage }}</div>

    <hr style="border: none; border-top: 1px solid #ddd; margin: 24px 0;">
    <p style="color: #777; font-size: 13px;">
        This is a reply to your inquiry:<br>
        <strong>{{ $inquiry->subject }}</strong>
    </p>
</body>
</html>
