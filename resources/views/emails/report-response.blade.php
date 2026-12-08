<!doctype html>
<html lang="{{ $language ?? app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ __('report_response_email.heading') }}</title>
</head>
<body style="margin:0;padding:0;background-color:#f5f7fa;color:var(--pc-brand-deep);font-family:Arial,Helvetica,sans-serif;">
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;">
        {{ __('report_response_email.preheader') }}
    </div>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f5f7fa;padding:32px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellspacing="0" cellpadding="0" style="width:100%;max-width:600px;background-color:#ffffff;border:1px solid #dce7f5;border-radius:18px;overflow:hidden;">
                    <tr>
                        <td style="padding:26px 32px;background-color:var(--pc-brand-dark);background-image:linear-gradient(110deg,var(--pc-brand-dark),var(--pc-brand-deep));">
                            <p style="margin:0;color:#ffffff;font-size:16px;font-weight:700;letter-spacing:2px;">Kosova360</p>
                            <p style="margin:7px 0 0;color:#9dc8ff;font-size:11px;font-weight:700;letter-spacing:2px;">{{ __('navigation.brand_region') }}</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:36px 32px 30px;">
                            <h1 style="margin:0 0 22px;color:var(--pc-brand-deep);font-size:25px;line-height:1.25;">{{ __('report_response_email.heading') }}</h1>
                            <p style="margin:0 0 16px;color:#18385f;font-size:16px;line-height:1.65;">{{ __('report_response_email.greeting') }}</p>
                            <p style="margin:0 0 16px;color:#405a78;font-size:15px;line-height:1.7;">{{ __('report_response_email.message') }}</p>
                            <p style="margin:0 0 26px;color:#405a78;font-size:15px;line-height:1.7;">{{ __('report_response_email.instruction') }}</p>
                            <table role="presentation" cellspacing="0" cellpadding="0" style="margin:0 0 27px;">
                                <tr>
                                    <td align="center" style="border-radius:10px;background-color:var(--pc-brand-primary);background-image:linear-gradient(110deg,var(--pc-brand-primary),var(--pc-brand-blue-500));">
                                        <a href="{{ $reportUrl }}" style="display:inline-block;padding:14px 24px;border:1px solid var(--pc-brand-blue-500);border-radius:10px;color:#ffffff;font-size:15px;font-weight:700;text-decoration:none;">{{ __('report_response_email.button') }}</a>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin:0 0 22px;color:#63758c;font-size:13px;line-height:1.65;">{{ __('report_response_email.security_note') }}</p>
                            <p style="margin:0 0 20px;color:#405a78;font-size:14px;line-height:1.7;">{{ __('report_response_email.thanks') }}</p>
                            <p style="margin:0;color:#18385f;font-size:14px;font-weight:700;line-height:1.6;">{{ __('report_response_email.team') }}</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:18px 32px;border-top:1px solid #e6edf6;background-color:#fbfdff;color:#718198;font-size:12px;line-height:1.6;">
                            {{ __('report_response_email.footer') }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
