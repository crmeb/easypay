<?php

use Crmeb\Easypay\Config\AllinpayConfig;
use Crmeb\Easypay\Gateway\AbstractPay;
use Crmeb\Easypay\Gateway\Allinpay\Support;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;

require_once __DIR__ . '/../vendor/autoload.php';

/**
 * 通联收银宝签名/验签测试（不依赖真实商户凭据）
 * Class AllinpayTest
 */
class AllinpayTest extends TestCase
{

    /**
     * 构造测试配置（本地生成RSA密钥对）
     * @return AllinpayConfig
     */
    private function makeConfig(): AllinpayConfig
    {
        $resource = openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);
        $this->assertNotFalse($resource, '生成RSA密钥对失败');

        $privateKey = '';
        openssl_pkey_export($resource, $privateKey);
        $details = openssl_pkey_get_details($resource);

        $config = new AllinpayConfig([
            'appId'      => '00000051',
            'cusId'      => '990605055336000',
            'qrcode'     => '00E0RTd5',
            'privateKey' => $privateKey,
            'publicKey'  => $details['key'],
            'signType'   => 'RSA',
        ]);
        // 测试环境
        $config->isDev = true;

        return $config;
    }

    /**
     * @param AllinpayConfig $config
     * @return Support
     */
    private function makeSupport(AllinpayConfig $config): Support
    {
        $logger = $this->createMock(LoggerInterface::class);
        $cache = $this->createMock(CacheInterface::class);

        return new Support(new TestAbstractPay($config, $logger, $cache));
    }

    /**
     * 待签名串：按参数名升序、过滤空值和数组、剔除sign
     */
    public function testSignContent()
    {
        $support = $this->makeSupport($this->makeConfig());

        $content = $support->signContent([
            'b'     => '2',
            'a'     => '1',
            'sign'  => 'xxxxxxxx',
            'empty' => '',
            'arr'   => ['x'],
        ]);

        $this->assertSame('a=1&b=2', $content);
    }

    /**
     * 签名/验签互逆，篡改后验签失败
     */
    public function testSignAndVerify()
    {
        $support = $this->makeSupport($this->makeConfig());

        $data = [
            'appid'      => '00000051',
            'amt'        => '1',
            'c'          => '00E0RTd5',
            'oid'        => '011700134737',
            'signtype'   => 'RSA',
            'trxreserve' => '测试',
        ];

        $data['sign'] = $support->sign($data);

        $this->assertNotEmpty($data['sign']);
        $this->assertTrue($support->verify($data));

        // 篡改金额后验签失败
        $data['amt'] = '2';
        $this->assertFalse($support->verify($data));
    }

    /**
     * 当面付跳转URL组装与参数验签
     */
    public function testFacePayUrl()
    {
        $config = $this->makeConfig();
        $support = $this->makeSupport($config);

        $url = $support->facePayUrl([
            'appid'      => $config->getAppId(),
            'c'          => $config->getQrcode(),
            'oid'        => '011700134737',
            'amt'        => '1',
            'signtype'   => 'RSA',
            'trxreserve' => '测试',
        ]);

        $this->assertStringStartsWith('https://syb-test.allinpay.com/sappweb/usertrans/cuspay?', $url);

        parse_str(parse_url($url, PHP_URL_QUERY), $query);

        $this->assertSame('00000051', $query['appid']);
        $this->assertSame('00E0RTd5', $query['c']);
        $this->assertSame('011700134737', $query['oid']);
        $this->assertArrayHasKey('sign', $query);
        $this->assertTrue($support->verify($query));
    }
}

/**
 * 测试用支付基类（仅提供配置）
 * Class TestAbstractPay
 */
class TestAbstractPay extends AbstractPay
{
    /**
     * @return void
     */
    public function init()
    {
    }
}
