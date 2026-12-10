<table width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f6f8;padding:24px;">
    <tr>
        <td style="margin: 0 auto;">
            <table cellpadding="0" cellspacing="0" style="background-color:#ffffff;border-radius:8px;padding:32px;">
                <tr>
                    <td style="font-family:Arial,Helvetica,sans-serif;color:#333333;">
                        <h2 style="margin-top:0;margin-bottom:16px;font-size:20px;font-weight:bold;">
                            A Risk Treatment Action Has Been Assigned To You
                        </h2>

                        <p style="font-size:14px;line-height:1.6;margin-bottom:16px;">
                            Risk <strong>{{ $treatment->risk->reference_no }}</strong>: {{ $treatment->risk->description }}
                        </p>

                        <p style="font-size:14px;line-height:1.6;margin-bottom:16px;">
                            <strong>Action:</strong> {{ $treatment->action }}<br>
                            @if ($treatment->target_date)
                                <strong>Target Date:</strong> {{ $treatment->target_date->format('M d, Y') }}
                            @endif
                        </p>

                        <hr style="border:none;border-top:1px solid #e5e7eb;margin:24px 0;">
                        <p style="font-size:12px;color:#777777;line-height:1.5;margin-bottom:0;">
                            — OnePage Risk Management
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
