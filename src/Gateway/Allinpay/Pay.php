<?php

namespace Crmeb\Easypay\Gateway\Allinpay;

use Crmeb\Easypay\Config\AllinpayConfig;
use Crmeb\Easypay\Enum\PayAllinpayEnum;
use Crmeb\Easypay\Exception\InvalidConfigException;
use Crmeb\Easypay\Exception\InvalidSignException;
use Crmeb\Easypay\Exception\PayException;
use Crmeb\Easypay\Exception\PayResponseException;
use Crmeb\Easypay\Gateway\AbstractPay;
use Crmeb\Easypay\Interfaces\PayInterface;
use Crmeb\Easypay\Support\Tools;
use GuzzleHttp\Exception\GuzzleException;
use Psr\SimpleCache\InvalidArgumentException;

/**
 * 通联收银宝（当面付）
 * Class Pay
 * @package Crmeb\Easypay\Gateway\Allinpay
 */
class Pay extends AbstractPay implements PayInterface
{
    /**
     * 支持
     * @var Support
     */
    protected $support;

    /**
     * 公共参数
     * @var array
     */
    private $payload = [];

    /**
     * 初始化
     * @return void
     */
    public function init()
    {
        $this->support = new Support($this);

        $this->baseUri = $this->config->getBaseUri();

        /** @var AllinpayConfig $config */
        $config = $this->config;
        $this->payload = [
            'cusid'    => $config->getCusId(),
            'appid'    => $config->getAppId(),
            'signtype' => $config->getSignType() ?: PayAllinpayEnum::SIGN_TYPE_RSA,
        ];
    }

    /**
     * 发起支付：生成当面付跳转收银台URL
     * @param string $gateway
     * @param array $params
     * @return string
     * @throws InvalidConfigException
     * @throws PayException
     */
    public function pay($gateway, array $params = [])
    {
        // 校验支付网关是否支持
        if (!in_array($gateway, array_keys(PayAllinpayEnum::GATEWAY_MAP))) {
            throw new PayException('不支持的支付渠道接口');
        }

        // 合并公共参数并使用RSA签名组装跳转URL
        $params = array_merge($this->payload, $params);

        return $this->support->facePayUrl($params);
    }

    /**
     * 查询订单
     * @param string|array $order
     * @param string $type
     * @return array
     * @throws GuzzleException
     * @throws InvalidArgumentException
     * @throws InvalidSignException
     * @throws PayException
     * @throws PayResponseException
     */
    public function find($order, string $type)
    {
        $params = $this->payload;
        $params['trxdate'] = is_array($order) && !empty($order['trxdate']) ? $order['trxdate'] : date('md');
        $params['orderid'] = is_array($order) ? ($order['orderId'] ?? '') : $order;
        if (is_array($order) && !empty($order['trxid'])) {
            $params['trxid'] = $order['trxid'];
        }

        return $this->request(PayAllinpayEnum::QUERY_ORDER_PATH, $params);
    }

    /**
     * 退款
     * @param array $order 退款参数，refundAmount单位为分
     * @param string $type
     * @return array
     * @throws GuzzleException
     * @throws InvalidArgumentException
     * @throws InvalidSignException
     * @throws PayException
     * @throws PayResponseException
     */
    public function refund(array $order, string $type)
    {
        $params = $this->payload;
        $params['version'] = '11';
        $params['trxamt'] = $order['refundAmount'] ?? 0;
        $params['reqsn'] = $order['refundOrderId'] ?? '';
        $params['oldreqsn'] = $order['orderId'] ?? '';

        if (!empty($order['oldtrxid'])) {
            $params['oldtrxid'] = $order['oldtrxid'];
        }
        if (isset($order['remark'])) {
            $params['remark'] = $order['remark'];
        }
        if (isset($order['notify_url'])) {
            $params['notify_url'] = $order['notify_url'];
        }

        return $this->request(PayAllinpayEnum::REFUND_PATH, $params);
    }

    /**
     * 撤销（委托关单）
     * @param string|array $order
     * @param string $type
     * @return array
     * @throws GuzzleException
     * @throws InvalidArgumentException
     * @throws InvalidSignException
     * @throws PayException
     * @throws PayResponseException
     */
    public function cancel($order, string $type)
    {
        return $this->close(is_array($order) ? ($order['orderId'] ?? '') : $order, $type);
    }

    /**
     * 关闭订单
     * @param string $orderId 原商户订单号
     * @param string $type
     * @param string $srcReserve
     * @return array
     * @throws GuzzleException
     * @throws InvalidArgumentException
     * @throws InvalidSignException
     * @throws PayException
     * @throws PayResponseException
     */
    public function close(string $orderId, string $type, string $srcReserve = '')
    {
        $params = $this->payload;
        $params['version'] = '12';
        $params['oldreqsn'] = $orderId;

        return $this->request(PayAllinpayEnum::CLOSE_PATH, $params);
    }

    /**
     * 验证异步通知
     * @param array $content
     * @return array
     * @throws InvalidSignException
     * @throws InvalidConfigException
     */
    public function verify(array $content)
    {
        if ($this->support->verify($content)) {
            return $content;
        }

        throw new InvalidSignException('Allinpay Sign Verify FAILED');
    }

    /**
     * 发送接口请求（POST表单 + 签名 + 响应验签）
     * @param string $path
     * @param array $params
     * @return array
     * @throws GuzzleException
     * @throws InvalidArgumentException
     * @throws InvalidSignException
     * @throws PayException
     * @throws PayResponseException
     */
    protected function request(string $path, array $params)
    {
        // 过滤空值
        $params = array_filter($params, function ($value) {
            return $value !== '' && $value !== null;
        });

        $params['randomstr'] = Tools::createUuid();
        $params['signtype'] = $params['signtype'] ?? $this->payload['signtype'];
        $params['sign'] = $this->support->sign($params);

        $content = $this->formSendRequest($path, 'post', $params);
        $result = $this->jsonDecode($content);

        if (!is_array($result)) {
            throw new PayResponseException('通联返回数据格式错误', 0, null, $content);
        }

        // 响应验签（有sign时）
        if (isset($result['sign']) && !$this->support->verify($result)) {
            throw new InvalidSignException('Allinpay response sign verify FAILED');
        }

        // 通信层校验，交易结果以 trxstatus 为准
        if (($result['retcode'] ?? '') !== 'SUCCESS') {
            throw new PayResponseException('通联请求失败：' . ($result['retmsg'] ?? ''), 0, null, $result);
        }

        return $result;
    }
}
