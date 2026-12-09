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
            padding: 5px 2px;
            font-size: 10px;
            text-align: center;
            vertical-align: middle;
        }

        .grid th {
            font-size: 10px;
            line-height: 1.25;
            text-align: center;
        }

        .grid td.item,
        .grid td.num,
        .grid tr.sum td,
        .grid tr.sum td.num {
            text-align: center;
            padding-left: 2px;
            padding-right: 2px;
        }

        .grid tr.data td {
            height: 28px;
        }

        .grid tr.sum td {
            height: 22px;
            font-size: 11px;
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
                <th align="center" style="width: 16%;">收费项目</th>
                <th align="center" style="width: 20%;">收费时段</th>
                <th align="center" style="width: 12%;">计费用量</th>
                <th align="center" style="width: 16%;">单价</th>
                <th align="center" style="width: 14%;">应收金额</th>
                <th align="center" style="width: 10%;">滞纳金</th>
                <th align="center" style="width: 12%;">收款合计</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($lines as $line)
                <tr class="data">
                    <td class="item" align="center">{{ $line['name'] }}</td>
                    <td align="center">{{ $line['period'] }}</td>
                    <td align="center">{{ $line['usage'] }}</td>
                    <td align="center">{{ $line['unit_price'] }}</td>
                    <td class="num" align="center">{{ $line['payable'] }}元</td>
                    <td class="num" align="center">{{ $line['late_fee'] }}</td>
                    <td class="num" align="center">{{ $line['received'] }}</td>
                </tr>
            @endforeach
            <tr class="sum">
                <td colspan="6" align="center">应收合计（大写）：{{ $payableChinese }}</td>
                <td class="num" align="center">{{ $payable }}</td>
            </tr>
            <tr class="sum">
                <td colspan="6" align="center">实收合计（大写）：{{ $receivedChinese }}</td>
                <td class="num" align="center">{{ $received }}</td>
            </tr>
        </tbody>
    </table>

    <p class="note">备注：{{ $remark }}</p>
    <p class="cashier">收款人：{{ $operator }}</p>
</body>
</html>
