<?php

namespace Crmeb\Easypay\Config;

/**
 * 通联支付（收银宝当面付）配置
 * Class AllinpayConfig
 * @package Crmeb\Easypay
 * @property string $appId 收银宝APPID
 * @property string $cusId 收银宝商户号
 * @property string $qrcode 二维码编号（通联分配的终端/二维码编号 c）
 * @property string $privateKey 商户RSA私钥，支持完整PEM内容、.pem/.key文件路径或裸base64
 * @property string $publicKey 通联平台公钥，支持完整PEM内容、.pem文件路径或裸base64
 * @property string $notifyUrl 异步通知地址（需在收银宝商户平台对接配置中设置）
 * @property string $returnUrl 支付成功跳转地址（4.6接口returl，必须https且不允许带参数）
 * @property string $signType 签名类型 RSA/SM2，默认RSA
 * @method string getAppId()
 * @method string getCusId()
 * @method string getQrcode()
 * @method string getPrivateKey()
 * @method string getPublicKey()
 * @method string getNotifyUrl()
 * @method string getReturnUrl()
 * @method string getSignType()
 * @method AllinpayConfig setAppId(string $appId) 设置收银宝APPID
 * @method AllinpayConfig setCusId(string $cusId) 设置收银宝商户号
 * @method AllinpayConfig setQrcode(string $qrcode) 设置二维码编号
 * @method AllinpayConfig setPrivateKey(string $privateKey) 设置商户RSA私钥
 * @method AllinpayConfig setPublicKey(string $publicKey) 设置通联平台公钥
 * @method AllinpayConfig setNotifyUrl(string $notifyUrl) 设置异步通知地址
 * @method AllinpayConfig setReturnUrl(string $returnUrl) 设置支付成功跳转地址
 * @method AllinpayConfig setSignType(string $signType) 设置签名类型 RSA/SM2
 */
class AllinpayConfig extends CommonConfig
{
    /**
     * 正式环境（查询/退款/关单接口）
     * @var string
     */
    protected $baseUrl = 'https://vsp.allinpay.com/apiweb/';

    /**
     * 测试环境（查询/退款/关单接口）
     * @var string
     */
    protected $devBaseUrl = 'https://syb-test.allinpay.com/apiweb/';

    /**
     * 正式环境（当面付跳转收银台）
     * @var string
     */
    protected $faceBaseUrl = 'https://syb.allinpay.com/sappweb/';

    /**
     * 测试环境（当面付跳转收银台）
     * @var string
     */
    protected $faceDevBaseUrl = 'https://syb-test.allinpay.com/sappweb/';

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
        'qrcode'      => '',//通联分配的二维码编号
        'private_key' => '',//商户RSA私钥
        'public_key'  => '',//通联平台公钥
        'notify_url'  => '',//异步通知地址
        'return_url'  => '',//支付成功跳转地址
        'sign_type'   => 'RSA',//签名类型 RSA/SM2
    ];

    /**
     * 获取当面付跳转基础地址
     * @return string
     */
    public function getFaceBaseUri()
    {
        return $this->isDev ? $this->faceDevBaseUrl : $this->faceBaseUrl;
    }
}
