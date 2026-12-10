<?php

namespace Crmeb\Easypay\Gateway;

use Crmeb\Easypay\Config\AllinpayConfig;
use Crmeb\Easypay\Enum\PayGatewayTypeEnum;
use Crmeb\Easypay\Gateway\Allinpay\Pay;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;

/**
 * 通联收银宝（当面付）
 * Class AllinpayService
 * @package Crmeb\Easypay\Gateway
 */
class AllinpayService
{
    /**
     * @var AllinpayConfig
     */
    protected $config;

    /**
     * @var Pay
     */
    protected $payGateway;

    /**
     * AllinpayService constructor.
     * @param LoggerInterface $logger
     * @param CacheInterface $cache
     * @param AllinpayConfig $config
     */
    public function __construct(LoggerInterface $logger, CacheInterface $cache, AllinpayConfig $config)
    {
        $this->config = $config;
        $this->payGateway = new Pay($this->config, $logger, $cache);
    }

    /**
     * 当面付（跳转通联收银台，支持支付宝/微信/云闪付扫码）
     * @param string $orderId 商户订单号
     * @param string $amount 支付金额（元）
     * @param string $returl 支付成功跳转地址（https且不允许带参数）
     * @param string $subject 业务备注（原样返回）
     * @param array $options 其他参数，如 submittime 截止支付时间
     * @return string 跳转URL
     * @throws \Crmeb\Easypay\Exception\InvalidConfigException
     * @throws \Crmeb\Easypay\Exception\PayException
     */
    public function facePay(string $orderId, string $amount, string $returl = '', string $subject = '', array $options = [])
    {
        $params = [
            'c'        => $this->config->getQrcode(),
            'oid'      => $orderId,
            'amt'      => bcmul($amount, 100, 0),
            'signtype' => $this->config->getSignType() ?: 'RSA',
        ];

        if ($returl) {
            $params['returl'] = $returl;
            // 传returl时trxreserve必填
            $params['trxreserve'] = $subject ?: $orderId;
        } elseif ($subject) {
            $params['trxreserve'] = $subject;
        }

        $params = array_merge($params, $options);

        return $this->payGateway->pay(PayGatewayTypeEnum::PAGE_PAY, $params);
    }

    /**
     * 查询订单
     * @param string $orderId 商户订单号
     * @param string $trxDate 交易日期 mmdd，为空默认当天
     * @return array
     * @throws \Crmeb\Easypay\Exception\PayException
     * @throws \Crmeb\Easypay\Exception\PayResponseException
     * @throws \Crmeb\Easypay\Exception\InvalidSignException
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function query(string $orderId, string $trxDate = '')
    {
        return $this->payGateway->find(['orderId' => $orderId, 'trxdate' => $trxDate], 'query');
    }

    /**
     * 退款
     * @param string $orderId 原商户订单号
     * @param string $refundOrderId 退款订单号
     * @param string $amount 退款金额（元）
     * @param array $options 其他参数，如 oldtrxid、remark、notify_url
     * @return array
     * @throws \Crmeb\Easypay\Exception\PayException
     * @throws \Crmeb\Easypay\Exception\PayResponseException
     * @throws \Crmeb\Easypay\Exception\InvalidSignException
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function refund(string $orderId, string $refundOrderId, string $amount, array $options = [])
    {
        $order = array_merge([
            'orderId'       => $orderId,
            'refundOrderId' => $refundOrderId,
            'refundAmount'  => bcmul($amount, 100, 0),
        ], $options);

        return $this->payGateway->refund($order, 'refund');
    }

    /**
     * 关闭订单
     * @param string $orderId 原商户订单号
     * @return array
     * @throws \Crmeb\Easypay\Exception\PayException
     * @throws \Crmeb\Easypay\Exception\PayResponseException
     * @throws \Crmeb\Easypay\Exception\InvalidSignException
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function close(string $orderId)
    {
        return $this->payGateway->close($orderId, 'close');
    }

    /**
     * 验证异步通知并返回通知参数
     * @param array $params 异步通知参数
     * @return array
     * @throws \Crmeb\Easypay\Exception\InvalidConfigException
     * @throws \Crmeb\Easypay\Exception\InvalidSignException
     */
    public function verifyNotify(array $params)
    {
        return $this->payGateway->verify($params);
    }
}
