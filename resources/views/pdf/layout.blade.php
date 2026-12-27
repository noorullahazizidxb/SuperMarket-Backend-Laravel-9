<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    body { font-family: sans-serif; font-size: @yield('font', '10pt'); color: #111827; }
    h1 { color: {{ $color }}; font-size: 1.5em; margin: 0; }
    .muted { color: #6b7280; }
    .center { text-align: center; }
    .right { text-align: right; }
    .head { border-bottom: 2px solid {{ $color }}; padding-bottom: 6px; margin-bottom: 10px; }
    table.data { width: 100%; border-collapse: collapse; }
    table.data th { background: {{ $color }}; color: #ffffff; text-align: left; padding: 5px; }
    table.data td { border-bottom: 1px solid #e5e7eb; padding: 4px 5px; }
    table.data th.right { text-align: right; }
    table.data tfoot td { font-weight: bold; border-top: 2px solid {{ $color }}; }
    table.plain { width: 100%; border-collapse: collapse; }
    table.plain td, table.plain th { padding: 2px 0; vertical-align: top; }
</style>
</head>
<body>
@yield('content')
</body>
</html>
