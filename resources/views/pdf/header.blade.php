<table class="plain head">
    <tr>
        @if ($logo)<td style="width:64px"><img src="{{ $logo }}" style="max-height:52px;max-width:56px"></td>@endif
        <td>
            <h1>{{ $store }}</h1>
            <div class="muted">{{ $title }}</div>
        </td>
        <td class="right muted">{{ now()->format('Y-m-d H:i') }}</td>
    </tr>
</table>
