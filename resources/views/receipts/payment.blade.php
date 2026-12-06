<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <style>
        @font-face {
            font-family: receipt;
            font-style: normal;
            font-weight: normal;
            src: url("{{ $fontPath }}") format("truetype");
        }

        @font-face {
            font-family: receipt;
            font-style: normal;
            font-weight: bold;
            src: url("{{ $fontPath }}") format("truetype");
        }

        @page {
            margin: 12mm 10mm 10mm;
        }

        * {
            font-family: receipt, sans-serif;
            font-weight: normal;
        }

        body {
            margin: 0;
            color: #111;
            font-size: 12px;
        }

        h1 {
            margin: 0;
            text-align: center;
            font-size: 22px;
            letter-spacing: 1px;
        }

        .copy {
            margin: 2px 0 10px;
            text-align: center;
            font-size: 14px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .meta td {
            width: 33.33%;
            padding: 3px 0 4px;
            font-size: 12px;
            vertical-align: bottom;
        }

        .meta td.right {
            text-align: right;
        }

        .grid {
            margin-top: 4px;
        }

        .grid th,
        .grid td {
            border: 1px solid #222;
            padding: 5px 3px;
            font-size: 10px;
            text-align: center;
            vertical-align: middle;
        }

        .grid th {
            font-size: 10px;
            line-height: 1.25;
        }

        .grid td.item {
            text-align: left;
            padding-left: 4px;
        }

        .grid td.num {
            text-align: right;
            padding-right: 4px;
        }

        .grid tr.data td {
            height: 28px;
        }

        .grid tr.sum td {
            height: 22px;
            text-align: left;
            padding-left: 6px;
            font-size: 11px;
        }

        .grid tr.sum td.num {
            text-align: right;
            padding-right: 4px;
        }

        .note,
        .cashier {
            margin: 8px 0 0;
            font-size: 12px;
        }

        .cashier {
            margin-top: 6px;
        }
    </style>
</head>
<body>
    <h1>{{ $title }}</h1>
    <p class="copy">收据联</p>

    <table class="meta">
        <tr>
            <td>{{ $codeLabel }}：{{ $code }}</td>
            <td>{{ $metricLabel }}：{{ $metric }}</td>
            <td class="right">票据号码：{{ $receiptNo }}</td>
        </tr>
        <tr>
            <td>收款方式：{{ $paymentMethod }}</td>
            <td>{{ $nameLabel }}：{{ $name }}</td>
            <td class="right">开票日期：{{ $issuedOn }}</td>
        </tr>
    </table>

    <table class="grid">
        <thead>
            <tr>
                <th style="width: 14%;">收费项目</th>
                <th style="width: 16%;">收费时段</th>
                <th style="width: 7%;">上期读数</th>
                <th style="width: 7%;">本期读数</th>
                <th style="width: 8%;">计费用量</th>
                <th style="width: 7%;">单价</th>
                <th style="width: 9%;">应收金额</th>
                <th style="width: 8%;">减免金额</th>
                <th style="width: 8%;">支付方式</th>
                <th style="width: 7%;">滞纳金</th>
                <th style="width: 9%;">收款合计</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($lines as $line)
                <tr class="data">
                    <td class="item">{{ $line['name'] }}</td>
                    <td>{{ $line['period'] }}</td>
                    <td>{{ $line['prev_reading'] }}</td>
                    <td>{{ $line['curr_reading'] }}</td>
                    <td>{{ $line['usage'] }}</td>
                    <td>{{ $line['unit_price'] }}</td>
                    <td class="num">{{ $line['payable'] }}</td>
                    <td class="num">{{ $line['discount'] }}</td>
                    <td>{{ $line['method'] }}</td>
                    <td class="num">{{ $line['late_fee'] }}</td>
                    <td class="num">{{ $line['received'] }}</td>
                </tr>
            @endforeach
            <tr class="sum">
                <td colspan="10">抵账合计（大写）：{{ $offsetChinese }}</td>
                <td class="num">{{ $offsetAmount }}</td>
            </tr>
            <tr class="sum">
                <td colspan="10">实收合计（大写）：{{ $receivedChinese }}</td>
                <td class="num">{{ $received }}</td>
            </tr>
            <tr class="sum">
                <td colspan="10">应收合计（大写）：{{ $payableChinese }}</td>
                <td class="num">{{ $payable }}</td>
            </tr>
        </tbody>
    </table>

    <p class="note">备注：{{ $remark }}</p>
    <p class="cashier">收款人：{{ $operator }}</p>
</body>
</html>
