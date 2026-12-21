<!doctype html>
<html lang="{{ app()->getLocale() }}">
<body style="margin:0;padding:0;background:#efefeb;font-family:Arial,Helvetica,sans-serif;color:#0b0b0b">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" bgcolor="#efefeb">
        <tr>
            <td align="center" style="padding:36px 16px">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:560px">
                    <tr>
                        <td style="padding:0 0 18px">
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0">
                                <tr>
                                    <td width="34" height="34" align="center" valign="middle" bgcolor="#1f4bff" style="width:34px;height:34px;color:#ffffff;font-size:17px;font-weight:bold">P</td>
                                    <td style="padding-left:10px;font-size:20px;font-weight:bold;letter-spacing:-0.5px">PHONE<span style="color:#1f4bff">BOX</span></td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td bgcolor="#ffffff" style="padding:32px;border:1px solid #e3e3de;border-top:4px solid #1f4bff">
                            @yield('content')
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:18px 2px 0;font-size:12px;line-height:1.6;color:#66665f">
                            {{ __('Primești acest email pentru că ai un cont PhoneBox. Notificările despre comenzi se pot opri din pagina Profilul meu.') }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
