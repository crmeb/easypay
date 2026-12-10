<?php

namespace Crmeb\Easypay\Gateway\Allinpay;

use Crmeb\Easypay\Config\AllinpayConfig;
use Crmeb\Easypay\Enum\PayAllinpayEnum;
use Crmeb\Easypay\Exception\InvalidConfigException;
use Crmeb\Easypay\Gateway\AbstractPay;
use Crmeb\Easypay\Support\Str;

/**
 * 通联收银宝签名与验签
 * Class Support
 * @package Crmeb\Easypay\Gateway\Allinpay
 */
class Support
{
    /**
     * RSA 签名算法，通联收银宝默认 SHA1；
     * 若联调时平台要求 SHA256，可调整为 OPENSSL_ALGO_SHA256
     * @var int
     */
    protected $rsaAlgo = OPENSSL_ALGO_SHA1;

    /**
     * @var AllinpayConfig
     */
    private $config;

    /**
     * @var AbstractPay
     */
    private $abstractPay;

    /**
     * @param AbstractPay $abstractPay
     */
    public function __construct(AbstractPay $abstractPay)
    {
        $this->abstractPay = $abstractPay;
        $this->config = $abstractPay->getConfig();
    }

    /**
     * 设置RSA签名算法
     * @param int $algo
     * @return $this
     */
    public function setRsaAlgo(int $algo)
    {
        $this->rsaAlgo = $algo;
        return $this;
    }

    /**
     * 生成待签名明文：去除sign，按参数名ASCII升序，以 key=value& 拼接
     * @param array $data
     * @return string
     */
    public function signContent(array $data): string
    {
        unset($data['sign']);
        ksort($data);

        $buff = '';
        foreach ($data as $key => $value) {
            if (is_array($value) || $value === '' || $value === null) {
                continue;
            }
            $buff .= $key . '=' . $value . '&';
        }

        return trim($buff, '&');
    }

    /**
     * RSA签名
     * @param array $data
     * @return string
     * @throws InvalidConfigException
     */
    public function sign(array $data): string
    {
        $privateKey = $this->config->getPrivateKey();
        if (!$privateKey) {
            throw new InvalidConfigException('Missing Allinpay Config -- [private_key]');
        }

        $resource = $this->keyResource($privateKey, true);
        if ($resource === false) {
            throw new InvalidConfigException('Allinpay private_key is invalid');
        }

        $content = $this->signContent($data);
        $signature = '';
        if (!openssl_sign($content, $signature, $resource, $this->rsaAlgo)) {
            throw new InvalidConfigException('Allinpay sign failed: ' . (openssl_error_string() ?: 'unknown error'));
        }

        return base64_encode($signature);
    }

    /**
     * 验签（异步通知 / 接口响应）
     * @param array $data
     * @param string|null $sign
     * @return bool
     * @throws InvalidConfigException
     */
    public function verify(array $data, ?string $sign = null): bool
    {
        $sign = $sign ?? ($data['sign'] ?? '');
        if (!$sign) {
            return false;
        }

        $publicKey = $this->config->getPublicKey();
        if (!$publicKey) {
            throw new InvalidConfigException('Missing Allinpay Config -- [public_key]');
        }

        $resource = $this->keyResource($publicKey, false);
        if ($resource === false) {
            throw new InvalidConfigException('Allinpay public_key is invalid');
        }

        return 1 === openssl_verify($this->signContent($data), base64_decode($sign), $resource, $this->rsaAlgo);
    }

    /**
     * 组装当面付跳转收银台地址
     * 签名使用原值，拼接到URL时统一 urlencode
     * @param array $params
     * @return string
     * @throws InvalidConfigException
     */
    public function facePayUrl(array $params): string
    {
        $params['sign'] = $this->sign($params);

        $query = [];
        foreach ($params as $key => $value) {
            if ($value === '' || $value === null) {
                continue;
            }
            $query[] = $key . '=' . urlencode((string)$value);
        }

        return $this->config->getFaceBaseUri() . PayAllinpayEnum::FACE_PAY_PATH . '?' . implode('&', $query);
    }

    /**
     * 解析密钥（私钥/公钥）
     * 支持：完整PEM内容、.pem/.key/.crt文件路径、裸base64
     * @param string $key
     * @param bool $isPrivate
     * @return mixed 资源或OpenSSLAsymmetricKey，失败返回 false
     */
    protected function keyResource(string $key, bool $isPrivate)
    {
        $getter = $isPrivate ? 'openssl_pkey_get_private' : 'openssl_pkey_get_public';

        // 完整PEM内容
        if (strpos($key, '-----BEGIN') !== false) {
            return $getter($key);
        }

        // 文件路径
        if (Str::endsWith($key, ['.pem', '.key', '.crt'])) {
            $path = Str::startsWith($key, 'file://') ? $key : 'file://' . $key;
            return $getter($path);
        }

        // 裸base64，补齐PEM头尾
        $body = wordwrap($key, 64, "\n", true);
        $candidates = $isPrivate ? [
            "-----BEGIN RSA PRIVATE KEY-----\n{$body}\n-----END RSA PRIVATE KEY-----",
            "-----BEGIN PRIVATE KEY-----\n{$body}\n-----END PRIVATE KEY-----",
        ] : [
            "-----BEGIN PUBLIC KEY-----\n{$body}\n-----END PUBLIC KEY-----",
        ];

        foreach ($candidates as $pem) {
            $resource = $getter($pem);
            if ($resource !== false) {
                return $resource;
            }
        }

        return false;
    }
}
