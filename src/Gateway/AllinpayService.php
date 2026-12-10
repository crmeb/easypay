<?php

namespace Crmeb\Easypay\Gateway;

use Crmeb\Easypay\Config\AllinpayConfig;
use Crmeb\Easypay\Enum\PayAllinpayEnum;
use Crmeb\Easypay\Enum\PayGatewayTypeEnum;
use Crmeb\Easypay\Gateway\Allinpay\Pay;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;

/**
 * 通联收银宝（网上收银-统一下单）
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
     * 统一下单（扫码支付）
     * 返回 payinfo 二维码串，由商户自行渲染二维码，用户使用对应渠道扫码支付
     * @param string $orderId 商户订单号
     * @param string $amount 支付金额（元）
     * @param string $body 订单标题
     * @param array $options 其他参数：paytype（A01支付宝/W01微信）、validtime、remark、notify_url、acct、sub_appid 等
     * @return array 响应结果，payinfo 为二维码串
     * @throws \Crmeb\Easypay\Exception\PayException
     * @throws \Crmeb\Easypay\Exception\PayResponseException
     * @throws \Crmeb\Easypay\Exception\InvalidSignException
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function scanPay(string $orderId, string $amount, string $body = '', array $options = [])
    {
        $params = $this->buildScanParams($orderId, $amount, $body, $options);

        return $this->payGateway->pay(PayGatewayTypeEnum::NATIVE_PAY, $params);
    }

    /**
     * 构建统一下单参数
     * @param string $orderId
     * @param string $amount
     * @param string $body
     * @param array $options
     * @return array
     */
    protected function buildScanParams(string $orderId, string $amount, string $body = '', array $options = []): array
    {
        $payType = $options['paytype'] ?? ($this->config->getPayType() ?: PayAllinpayEnum::PAY_TYPE_ALIPAY_NATIVE);

        $params = [
            'trxamt'     => bcmul($amount, 100, 0),
            'reqsn'      => $orderId,
            'paytype'    => $payType,
            'body'       => $body ?: $orderId,
            'remark'     => isset($options['remark']) ? $options['remark'] : '订单支付',
            'validtime'  => isset($options['validtime']) ? $options['validtime'] : 5,
            'notify_url' => isset($options['notify_url']) ? $options['notify_url'] : $this->config->getNotifyUrl(),
        ];

        // JS支付等场景附加参数
        if (!empty($options['acct'])) {
            $params['acct'] = $options['acct'];
        }
        if (!empty($options['sub_appid'])) {
            $params['sub_appid'] = $options['sub_appid'];
        }

        // 其余扩展参数透传
        unset($options['paytype'], $options['remark'], $options['validtime'], $options['notify_url'], $options['acct'], $options['sub_appid']);

        return array_merge($params, $options);
    }

    /**
     * 查询订单
     * @param string $orderId 商户订单号
     * @param string $trxId 平台交易流水（可选，建议优先使用）
     * @return array
     * @throws \Crmeb\Easypay\Exception\PayException
     * @throws \Crmeb\Easypay\Exception\PayResponseException
     * @throws \Crmeb\Easypay\Exception\InvalidSignException
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function query(string $orderId, string $trxId = '')
    {
        $order = ['reqsn' => $orderId];
        if ($trxId) {
            $order['trxid'] = $trxId;
        }

        return $this->payGateway->find($order, 'query');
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
