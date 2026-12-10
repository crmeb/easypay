<?php

namespace Crmeb\Easypay\Config;

/**
 * 通联支付（网上收银-统一下单）配置
 * Class AllinpayConfig
 * @package Crmeb\Easypay
 * @property string $appId 收银宝APPID
 * @property string $cusId 收银宝商户号
 * @property string $payType 交易方式：A01支付宝扫码、W01微信扫码、W02微信JS、A02支付宝JS、W06微信小程序等
 * @property string $privateKey 商户RSA私钥，支持完整PEM内容、.pem/.key文件路径或裸base64
 * @property string $publicKey 通联平台公钥，支持完整PEM内容、.pem文件路径或裸base64
 * @property string $notifyUrl 异步通知地址（统一下单接口必填）
 * @property string $signType 签名类型 RSA/SM2，默认RSA
 * @method string getAppId()
 * @method string getCusId()
 * @method string getPayType()
 * @method string getPrivateKey()
 * @method string getPublicKey()
 * @method string getNotifyUrl()
 * @method string getSignType()
 * @method AllinpayConfig setAppId(string $appId) 设置收银宝APPID
 * @method AllinpayConfig setCusId(string $cusId) 设置收银宝商户号
 * @method AllinpayConfig setPayType(string $payType) 设置交易方式
 * @method AllinpayConfig setPrivateKey(string $privateKey) 设置商户RSA私钥
 * @method AllinpayConfig setPublicKey(string $publicKey) 设置通联平台公钥
 * @method AllinpayConfig setNotifyUrl(string $notifyUrl) 设置异步通知地址
 * @method AllinpayConfig setSignType(string $signType) 设置签名类型 RSA/SM2
 */
class AllinpayConfig extends CommonConfig
{
    /**
     * 正式环境
     * @var string
     */
    protected $baseUrl = 'https://vsp.allinpay.com/apiweb/';

    /**
     * 测试环境
     * @var string
     */
    protected $devBaseUrl = 'https://syb-test.allinpay.com/apiweb/';

    /**
     * 是否测试环境
     * @var bool
     */
    public $isDev = false;

    /**
     * @var array
     */
    protected $rule = [
        'app_id'      => '',
        'cus_id'      => '',
        'pay_type'    => 'A01',//交易方式，默认支付宝扫码
        'private_key' => '',//商户RSA私钥
        'public_key'  => '',//通联平台公钥
        'notify_url'  => '',//异步通知地址
        'sign_type'   => 'RSA',//签名类型 RSA/SM2
    ];
}
