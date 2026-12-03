@php
    $c = $r['current']; $p = $r['previous'];
    $num = fn ($v) => $v === null ? '–' : number_format((float) $v, is_float($v) && floor($v) != $v ? 2 : 0, ',', '.');
    $pct = fn ($v) => $v === null ? '–' : number_format($v * 100, 1, ',', '.').'%';
    $delta = function ($now, $before) {
        if ($now === null || $before === null) return '';
        $d = $now - $before;
        if (abs($d) < 0.005) return '<span style="color:#64748b">=</span>';
        return $d > 0 ? '<span style="color:#16a34a">▲ '.(abs($d) == (int) abs($d) ? (int) abs($d) : round(abs($d), 2)).'</span>'
                      : '<span style="color:#dc2626">▼ '.(abs($d) == (int) abs($d) ? (int) abs($d) : round(abs($d), 2)).'</span>';
    };
    $rev = fn ($list) => $list ? collect($list)->map(fn ($x) => number_format($x['amount'], 2, ',', '.').' '.$x['currency'])->implode(' + ') : '0';
    $rows = [
        'Đăng ký' => [
            ['Tài khoản mới', $c['signups']['total'], $p['signups']['total']],
            ['Đã xác minh email', $c['signups']['verified'], $p['signups']['verified']],
            ['Tỉ lệ xác minh', $c['signups']['verify_rate'], $p['signups']['verify_rate'], 'pct'],
        ],
        'Marketplace' => [
            ['Khách xem source game', $c['marketplace']['view_item_visitors'], $p['marketplace']['view_item_visitors']],
            ['Khách thêm vào giỏ', $c['marketplace']['add_to_cart_visitors'], $p['marketplace']['add_to_cart_visitors']],
            ['Khách vào trang thanh toán', $c['marketplace']['begin_checkout_visitors'], $p['marketplace']['begin_checkout_visitors']],
            ['Đơn đã đặt', $c['marketplace']['orders_placed'], $p['marketplace']['orders_placed']],
            ['Đơn đã trả tiền', $c['marketplace']['orders_paid'], $p['marketplace']['orders_paid']],
            ['  trong đó giá > 0', $c['marketplace']['orders_paid_nonzero'], $p['marketplace']['orders_paid_nonzero']],
            ['Tỉ lệ xem → giỏ', $c['marketplace']['rate_view_to_cart'], $p['marketplace']['rate_view_to_cart'], 'pct'],
            ['Tỉ lệ thanh toán → trả tiền', $c['marketplace']['rate_checkout_to_paid'], $p['marketplace']['rate_checkout_to_paid'], 'pct'],
        ],
        'AI For Game' => [
            ['Khách mở màn hình AI', $c['ai']['workspace_visitors'], $p['ai']['workspace_visitors']],
            ['Lượt chạy AI', $c['ai']['runs'], $p['ai']['runs']],
            ['Lượt lỗi', $c['ai']['failed'], $p['ai']['failed']],
            ['User dùng AI thành công', $c['ai']['users_success'], $p['ai']['users_success']],
            ['User chạm hạn mức', $c['ai']['quota_reached_users'], $p['ai']['quota_reached_users']],
            ['Chi phí AI (USD)', $c['ai']['cost_usd'], $p['ai']['cost_usd']],
        ],
        'Subscription' => [
            ['Khách xem bảng giá', $c['subscription']['paywall_visitors'], $p['subscription']['paywall_visitors']],
            ['Khách bấm đăng ký gói', $c['subscription']['subscribe_click_users'], $p['subscription']['subscribe_click_users']],
            ['Gói trả phí mới', $c['subscription']['new_paid'], $p['subscription']['new_paid']],
            ['Gói trả phí bị hủy', $c['subscription']['cancelled_paid'], $p['subscription']['cancelled_paid']],
            ['Gói trả phí đang chạy', $c['subscription']['active_paid_at_end'], $p['subscription']['active_paid_at_end']],
            ['MRR (USD)', $c['subscription']['mrr_usd'], $p['subscription']['mrr_usd']],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="vi"><head><meta charset="utf-8"><title>Báo cáo tuần {{ $r['week'] }}</title></head>
<body style="margin:0;padding:24px;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a">
<div style="max-width:640px;margin:0 auto;background:#fff;border-radius:12px;padding:24px">
    <h1 style="font-size:20px;margin:0 0 4px">Báo cáo tuần {{ $r['week'] }}</h1>
    <p style="margin:0 0 16px;color:#64748b;font-size:13px">{{ $r['from'] }} → {{ $r['to'] }} ({{ $r['timezone'] }}). So với tuần trước.</p>

    <p style="margin:0 0 16px;font-size:15px"><strong>Doanh thu marketplace:</strong> {{ $rev($c['marketplace']['revenue']) }}
        <span style="color:#64748b">(tuần trước: {{ $rev($p['marketplace']['revenue']) }})</span><br>
        <strong>MRR subscription:</strong> {{ $num($c['subscription']['mrr_usd']) }} USD</p>

    @foreach ($rows as $section => $items)
        <h2 style="font-size:15px;margin:20px 0 6px;border-bottom:1px solid #e2e8f0;padding-bottom:4px">{{ $section }}</h2>
        <table style="width:100%;border-collapse:collapse;font-size:14px">
            <tr style="color:#64748b;font-size:12px"><td></td><td style="text-align:right">Tuần này</td><td style="text-align:right">Tuần trước</td><td style="text-align:right;width:70px"></td></tr>
            @foreach ($items as $row)
                @php $isPct = ($row[3] ?? null) === 'pct'; @endphp
                <tr>
                    <td style="padding:4px 0">{{ $row[0] }}</td>
                    <td style="text-align:right;font-weight:bold">{{ $isPct ? $pct($row[1]) : $num($row[1]) }}</td>
                    <td style="text-align:right;color:#64748b">{{ $isPct ? $pct($row[2]) : $num($row[2]) }}</td>
                    <td style="text-align:right">{!! $isPct ? '' : $delta($row[1], $row[2]) !!}</td>
                </tr>
            @endforeach
        </table>
    @endforeach

    @if ($c['marketplace']['top_items'])
        <h2 style="font-size:15px;margin:20px 0 6px">Source game được xem nhiều</h2>
        <ol style="margin:0;padding-left:20px;font-size:14px">
            @foreach ($c['marketplace']['top_items'] as $item)
                <li><a href="{{ url('/source-game/'.$item['slug']) }}">{{ $item['slug'] }}</a>: {{ $item['visitors'] }} khách</li>
            @endforeach
        </ol>
    @endif

    <p style="margin:24px 0 0;color:#94a3b8;font-size:12px">
        Số liệu lấy từ database (không phụ thuộc cookie/GA4), đã loại bot và tài khoản thử (yopmail, .invalid).
        Lượt xem, giỏ hàng, thanh toán, bảng giá đếm theo khách duy nhất. Xem chi tiết: <code>php artisan report:weekly --show</code>
        hoặc <code>GET /api/manage/metrics/weekly</code>. T-005.
    </p>
</div>
</body></html>
