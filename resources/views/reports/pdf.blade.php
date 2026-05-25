<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>BSMS Report</title>
<style>body{font-family:DejaVu Sans,sans-serif;font-size:12px}h1{color:#a21caf}table{width:100%;border-collapse:collapse;margin-top:20px}td,th{border:1px solid #ddd;padding:8px}</style>
</head>
<body>
<h1>Beauty Salon — Financial Report</h1>
<p>Period: {{ $from }} to {{ $to }}</p>
<table>
    <tr><th>Revenue</th><td>${{ number_format($revenue, 2) }}</td></tr>
    <tr><th>Expenses</th><td>${{ number_format($expenses, 2) }}</td></tr>
    <tr><th>Profit</th><td>${{ number_format($revenue - $expenses, 2) }}</td></tr>
</table>
</body>
</html>
