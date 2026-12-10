<?php

use Crmeb\Easypay\Config\AllinpayConfig;
use Crmeb\Easypay\Gateway\AbstractPay;
use Crmeb\Easypay\Gateway\Allinpay\Support;
use Crmeb\Easypay\Gateway\AllinpayService;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;

require_once __DIR__ . '/../vendor/autoload.php';

/**
 * 通联收银宝（网上收银-统一下单）签名与参数测试（不依赖真实商户凭据）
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
            'appId'      => '00259494',
            'cusId'      => '660791057340QWW',
            'payType'    => 'A01',
            'privateKey' => $privateKey,
            'publicKey'  => $details['key'],
            'signType'   => 'RSA',
            'notifyUrl'  => 'https://example.com/api/pay/notify/allin',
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
            'appid'    => '00259494',
            'cusid'    => '660791057340QWW',
            'trxamt'   => '1',
            'reqsn'    => '011700134737',
            'paytype'  => 'A01',
            'signtype' => 'RSA',
        ];

        $data['sign'] = $support->sign($data);

        $this->assertNotEmpty($data['sign']);
        $this->assertTrue($support->verify($data));

        // 篡改金额后验签失败
        $data['trxamt'] = '2';
        $this->assertFalse($support->verify($data));
    }

    /**
     * 统一下单参数构建（默认支付宝扫码）
     */
    public function testBuildScanParams()
    {
        $service = $this->makeService($this->makeConfig());

        $params = $service->exposeBuildScanParams('ORDER123456', '0.01', '测试商品');

        $this->assertSame('1', $params['trxamt']);
        $this->assertSame('ORDER123456', $params['reqsn']);
        $this->assertSame('A01', $params['paytype']);
        $this->assertSame('测试商品', $params['body']);
        $this->assertSame('订单支付', $params['remark']);
        $this->assertSame(5, $params['validtime']);
        $this->assertSame('https://example.com/api/pay/notify/allin', $params['notify_url']);
    }

    /**
     * 统一下单参数构建（自定义微信扫码/有效期/备注）
     */
    public function testBuildScanParamsWithOptions()
    {
        $service = $this->makeService($this->makeConfig());

        $params = $service->exposeBuildScanParams('ORDER123456', '12.34', '测试商品', [
            'paytype'   => 'W01',
            'validtime' => 120,
            'remark'    => '备注信息',
        ]);

        $this->assertSame('1234', $params['trxamt']);
        $this->assertSame('W01', $params['paytype']);
        $this->assertSame(120, $params['validtime']);
        $this->assertSame('备注信息', $params['remark']);
    }

    /**
     * @param AllinpayConfig $config
     * @return TestAllinpayService
     */
    private function makeService(AllinpayConfig $config): TestAllinpayService
    {
        $logger = $this->createMock(LoggerInterface::class);
        $cache = $this->createMock(CacheInterface::class);

        return new TestAllinpayService($logger, $cache, $config);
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

/**
 * 测试用统一下单服务，暴露参数构建方法
 * Class TestAllinpayService
 */
class TestAllinpayService extends AllinpayService
{
    /**
     * @param string $orderId
     * @param string $amount
     * @param string $body
     * @param array $options
     * @return array
     */
    public function exposeBuildScanParams(string $orderId, string $amount, string $body = '', array $options = []): array
    {
        return $this->buildScanParams($orderId, $amount, $body, $options);
    }
}
