<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <style>
        @font-face {
            font-family: receipt;
            font-style: normal;
            font-weight: normal;
            src: url("{{ $fontPath }}") format("opentype");
        }

        * { font-family: receipt, sans-serif; }

        body {
            margin: 0;
            color: #1c2430;
            font-size: 13px;
        }

        h1 {
            margin: 0 0 4px;
            text-align: center;
            font-size: 22px;
        }

        .sub {
            margin: 0 0 16px;
            text-align: center;
            color: #667085;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .meta td {
            padding: 4px 0;
            vertical-align: top;
        }

        .meta td.label {
            width: 88px;
            color: #667085;
        }

        .items {
            margin-top: 16px;
        }

        .items th,
        .items td {
            border: 1px solid #d0d5dd;
            padding: 6px 8px;
            text-align: left;
        }

        .items th {
            background: #f4f7f2;
        }

        .items td.money,
        .items th.money {
            text-align: right;
        }

        .total {
            margin-top: 12px;
        }

        .total td {
            padding: 3px 0;
        }

        .total td.value {
            text-align: right;
            font-size: 15px;
        }
    </style>
</head>
<body>
    <h1>{{ $communityName }}</h1>
    <p class="sub">缴费收据</p>

    <table class="meta">
        <tr>
            <td class="label">收据编号</td>
            <td>{{ $receiptNo }}</td>
            <td class="label">缴费时间</td>
            <td>{{ $paidAt }}</td>
        </tr>
        <tr>
            <td class="label">房屋信息</td>
            <td colspan="3">{{ $houseText }}</td>
        </tr>
        <tr>
            <td class="label">业主</td>
            <td>{{ $ownerName }}</td>
            <td class="label">支付方式</td>
            <td>{{ $paymentMethod }}</td>
        </tr>
        <tr>
            <td class="label">操作员</td>
            <td colspan="3">{{ $operator }}</td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>费用名称</th>
                <th>账期</th>
                <th class="money">金额</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($lines as $line)
                <tr>
                    <td>{{ $line['name'] }}</td>
                    <td>{{ $line['period'] }}</td>
                    <td class="money">{{ $line['amount'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="total">
        <tr>
            <td>应收金额</td>
            <td class="value">{{ $payable }} 元</td>
        </tr>
        <tr>
            <td>实收金额</td>
            <td class="value">{{ $received }} 元</td>
        </tr>
    </table>
</body>
</html>
