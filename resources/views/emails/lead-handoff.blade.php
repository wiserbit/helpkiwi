<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>New HelpKiwi Lead</title>
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; color: #1f2937; line-height: 1.6; max-width: 600px; margin: 0 auto; padding: 24px;">
    <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 18px;">
        <span style="display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 8px; background: #16a34a; color: #ffffff;">
            <x-brand-icon width="20" height="20" style="width: 20px; height: 20px; display: block;" />
        </span>
        <span style="font-size: 16px; font-weight: 700; color: #111827;">Help<span style="color: #16a34a;">Kiwi</span></span>
    </div>

    <h2 style="margin-top: 0; color: #111827;">New Lead Handoff for {{ $site->name }}</h2>

    <p>A visitor requested human follow-up through your HelpKiwi widget.</p>

    <div style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px; padding: 16px; margin: 16px 0;">
        <p style="margin: 0 0 8px;"><strong>Visitor Email:</strong> {{ $lead->visitor_email }}</p>
        @if($lead->visitor_name)
            <p style="margin: 0 0 8px;"><strong>Visitor Name:</strong> {{ $lead->visitor_name }}</p>
        @endif
        @if($conversation?->page_url)
            <p style="margin: 0 0 8px;"><strong>Page URL:</strong> <a href="{{ $conversation->page_url }}">{{ $conversation->page_url }}</a></p>
        @endif
        @if($lead->message)
            <p style="margin: 8px 0 0;"><strong>Visitor Message:</strong><br>{{ $lead->message }}</p>
        @endif
    </div>

    @if($lead->ai_summary)
        <h3 style="color: #111827; margin-bottom: 8px;">AI Summary</h3>
        <div style="background: #eff6ff; border-left: 4px solid #2563eb; padding: 12px 16px; border-radius: 4px; white-space: pre-line;">{{ $lead->ai_summary }}</div>
    @endif

    <p style="margin-top: 24px; font-size: 13px; color: #6b7280;">
        Reply directly to this email to respond to {{ $lead->visitor_email }}.
    </p>
</body>
</html>
