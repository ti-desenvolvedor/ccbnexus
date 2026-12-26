@php
    $art = $art ?? \App\Services\Agenda\AgendaReportScreen::artwork(true);
    $closing = $closing ?? false;
@endphp
<table class="cover">
    <tr>
        <td class="cover-shell">
            <table class="cover-frame">
                <tr>
                    <td class="cover-brand">
                        <table class="cover-corners">
                            <tr>
                                <td class="tl"><img src="{{ $art['corners']['tl'] }}" alt=""></td>
                                <td></td>
                                <td class="tr"><img src="{{ $art['corners']['tr'] }}" alt=""></td>
                            </tr>
                        </table>
                        <img class="cover-logo" src="{{ $art['logo'] }}" alt="Congregação Cristã no Brasil">
                    </td>
                </tr>
                <tr>
                    <td class="cover-hero">
                        <h1>{{ $closing ? 'Fim' : ($title ?? 'Agenda') }} <span>{{ $year }}</span></h1>
                        <img class="cover-rule" src="{{ $art['rule'] }}" alt="">
                    </td>
                </tr>
                <tr>
                    <td class="cover-meta">
                        <p class="regional">{{ $regionalName !== '' ? $regionalName : 'Agenda regional' }}</p>
                        <p class="span">Janeiro a dezembro</p>
                        @if (! $closing && ($filterNote ?? '') !== '')
                            <p class="note">{{ $filterNote }}</p>
                        @endif
                        @if (! $closing && ($includesDrafts ?? false))
                            <p class="note">Inclui rascunhos.</p>
                        @endif
                        @if (! $closing && ($truncated ?? false))
                            <p class="note">Um mês passou de 500 ocorrências. Esse mês está incompleto.</p>
                        @endif
                        <p class="cover-close">Congregação Cristã no Brasil</p>
                        <table class="cover-corners">
                            <tr>
                                <td class="bl"><img src="{{ $art['corners']['bl'] }}" alt=""></td>
                                <td></td>
                                <td class="br"><img src="{{ $art['corners']['br'] }}" alt=""></td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
