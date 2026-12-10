# EasyPay

#### 介绍
EasyPay包,内部包含银联商务、支付宝、通联收银宝（网上收银）等支付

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

// 通联收银宝（网上收银-统一下单）
$config = new AllinpayConfig([
    'appId'      => '收银宝APPID',
    'cusId'      => '收银宝商户号',
    'payType'    => 'A01',          // 交易方式：A01支付宝扫码 / W01微信扫码
    'privateKey' => '商户RSA私钥',
    'publicKey'  => '通联平台公钥',
    'notifyUrl'  => 'https://example.com/api/pay/notify/allin',
    'signType'   => 'RSA',
]);
// 使用测试环境
$config->isDev = true;

$facade = app(Facade::class);

// 统一下单（扫码支付）：返回 payinfo 二维码串，由商户自行渲染二维码
$result = $facade->allinpay($config)->scanPay('订单号', '0.01', '商品描述');
$qrCode = $result['payinfo'];

// 订单查询（trxId 可传可不传，建议优先使用平台流水）
$result = $facade->allinpay($config)->query('订单号');

// 退款（金额单位：元）
$result = $facade->allinpay($config)->refund('订单号', '退款单号', '0.01');

// 关闭订单
$result = $facade->allinpay($config)->close('订单号');

// 异步通知验签（验签通过返回通知参数，失败抛 InvalidSignException）
$notify = $facade->allinpay($config)->verifyNotify($post);
if (($notify['trxstatus'] ?? '') === '0000') {
    // 支付成功，$notify['cusorderid'] 为下单时的 reqsn（商户订单号）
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

$result = $facade->allinpay($config)->scanPay('订单号', '0.01', '商品描述');
```

#### 通联收银宝（网上收银）接入说明
1. 接口体系：统一下单 `vsp.allinpay.com/apiweb/unitorder/pay`（POST表单，JSON返回），测试环境 `syb-test.allinpay.com`
2. 交易方式 `paytype`：A01支付宝扫码、W01微信扫码、W02微信JS、A02支付宝JS、W06微信小程序、W03/A03 APP 等
3. 扫码支付返回 `payinfo` 二维码串，商户自行渲染二维码；支付结果以异步通知 `cusorderid`（即下单 reqsn）为准
4. 签名规范：除 sign 外的非空字段按字段名 ASCII 升序拼接 `key=value&`，使用商户 RSA 私钥 SHA1WithRSA 签名后 base64，验签使用通联平台公钥
5. 异步通知地址通过统一下单接口 `notify_url` 参数传递（不可带参数）；退款接口同样支持 `notify_url`
6. 接口金额单位为分，SDK中金额参数统一使用元，内部自动转换

#### 官方地址
