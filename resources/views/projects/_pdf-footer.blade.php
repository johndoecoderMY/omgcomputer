<table width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #cbd5df;color:#657789;font-size:7pt;">
    <tr>
        <td width="78%" style="padding-top:4pt;line-height:1.25;">
            @if (filled($companyProfile->address))
                <strong>Business address:</strong><br>{!! nl2br(e(trim($companyProfile->address))) !!}
            @endif
        </td>
        <td width="22%" align="right" valign="bottom" style="padding-top:4pt;white-space:nowrap;">
            Page {PAGENO} of {nb}
        </td>
    </tr>
</table>
