<?php

namespace Crmeb\Easypay\Enum;

/**
 * 通联收银宝（网上收银-统一下单）接口枚举
 * Class PayAllinpayEnum
 * @package Crmeb\Easypay\Enum
 */
class PayAllinpayEnum
{
    // 统一支付API
    const UNITORDER_PAY_PATH = 'unitorder/pay';

    // 统一主扫API（聚合收款码，扫码前未生成订单）
    const UNITORDER_NATIVEPAY_PATH = 'unitorder/nativepay';

    // 交易查询
    const QUERY_PATH = 'tranx/query';

    // 交易退款
    const REFUND_PATH = 'tranx/refund';

    // 交易关单
    const CLOSE_PATH = 'tranx/close';

    // 交易方式：微信扫码支付
    const PAY_TYPE_WECHAT_NATIVE = 'W01';

    // 交易方式：支付宝扫码支付
    const PAY_TYPE_ALIPAY_NATIVE = 'A01';

    // 交易方式：微信JS支付
    const PAY_TYPE_WECHAT_JS = 'W02';

    // 交易方式：支付宝JS支付
    const PAY_TYPE_ALIPAY_JS = 'A02';

    // 交易方式：微信APP支付
    const PAY_TYPE_WECHAT_APP = 'W03';

    // 交易方式：支付宝APP支付
    const PAY_TYPE_ALIPAY_APP = 'A03';

    // 交易方式：微信小程序支付
    const PAY_TYPE_WECHAT_MINI = 'W06';

    // 交易方式：微信订单支付
    const PAY_TYPE_WECHAT_ORDER = 'W11';

    // 交易结果：成功
    const TRX_STATUS_SUCCESS = '0000';

    // 签名类型：RSA
    const SIGN_TYPE_RSA = 'RSA';

    // 签名类型：SM2
    const SIGN_TYPE_SM2 = 'SM2';

    // 支付网关映射
    const GATEWAY_MAP = [
        PayGatewayTypeEnum::NATIVE_PAY => self::UNITORDER_PAY_PATH,
        PayGatewayTypeEnum::JSAPI_PAY  => self::UNITORDER_PAY_PATH,
        PayGatewayTypeEnum::APP_PAY    => self::UNITORDER_PAY_PATH,
        PayGatewayTypeEnum::MINI_PAY   => self::UNITORDER_PAY_PATH,
    ];
}
