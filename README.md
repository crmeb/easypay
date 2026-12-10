# EasyPay

#### 介绍
EasyPay包,内部包含银联商务、支付宝、通联收银宝等支付

#### 使用示例

thinkphp6.*中使用
```php
<?php

use Crmeb\Easypay\Facade;
use Crmeb\Easypay\Config\UnionMerConfig;
use Crmeb\Easypay\Config\AllinpayConfig;

// 银联商务
$config = new UnionMerConfig([
    'appId'  => '收银宝appId',
    'appKey' => '收银宝appKey',
    'mchId'  => '商户号',
    'tid'    => '终端号',
]);

// 通联收银宝当面付（查询/退款/关单服务端请求自动使用 Facade 注入的 cache/logger）
$config = new AllinpayConfig([
    'appId'      => '收银宝APPID',
    'cusId'      => '收银宝商户号',
    'qrcode'     => '通联分配的二维码编号',
    'privateKey' => '商户RSA私钥',
    'publicKey'  => '通联平台公钥',
    'signType'   => 'RSA',
]);
// 使用测试环境
$config->isDev = true;

$facade = app(Facade::class);

// 当面付：生成跳转收银台URL（用户支付宝/微信扫码）
$url = $facade->allinpay($config)->facePay('订单号', '0.01', 'https://example.com/return', '商品描述');

// 订单查询
$result = $facade->allinpay($config)->query('订单号');

// 退款（金额单位：元）
$result = $facade->allinpay($config)->refund('订单号', '退款单号', '0.01');

// 关闭订单
$result = $facade->allinpay($config)->close('订单号');

// 异步通知验签（验签通过返回通知参数，失败抛 InvalidSignException）
$notify = $facade->allinpay($config)->verifyNotify($post);
if (($notify['trxstatus'] ?? '') === '0000') {
    // 支付成功，处理业务
    // 返回 success 给通联，否则通联会重复通知
    echo 'success';
}
```

laravel8.*中使用
```php
<?php

use Crmeb\Easypay\Facade;
use Crmeb\Easypay\Config\AllinpayConfig;

$facade = new Facade();
$facade->registerCache(app('cache.store'));
$facade->registerLogger(app('log'));

$config = new AllinpayConfig([...]);

$url = $facade->allinpay($config)->facePay('订单号', '0.01');
```

#### 通联收银宝接入说明
1. 异步通知地址无法通过下单接口传递，需要在收银宝商户平台「对接配置」中设置
2. 商户平台生成RSA密钥对：商户保存私钥、向通联填写公钥；通联平台公钥用于验签
3. 测试环境：`https://syb-test.allinpay.com`，生产环境：`https://syb.allinpay.com` / `https://vsp.allinpay.com`
4. 接口金额单位为分，SDK中金额参数统一使用元，内部自动转换

#### 官方地址
