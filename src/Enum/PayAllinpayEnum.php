<?php

namespace Crmeb\Easypay\Enum;

/**
 * 通联收银宝接口枚举
 * Class PayAllinpayEnum
 * @package Crmeb\Easypay\Enum
 */
class PayAllinpayEnum
{
    // 自带参数的当面付订单接口（跳转收银台）
    const FACE_PAY_PATH = 'usertrans/cuspay';

    // 订单交易结果查询
    const QUERY_ORDER_PATH = 'tranx/queryorder';

    // 交易退款
    const REFUND_PATH = 'tranx/refund';

    // 交易关单
    const CLOSE_PATH = 'tranx/close';

    // 交易类型：微信
    const TRX_TYPE_WECHAT = 'VSP501';

    // 交易类型：支付宝
    const TRX_TYPE_ALIPAY = 'VSP511';

    // 交易结果：成功
    const TRX_STATUS_SUCCESS = '0000';

    // 交易结果：未支付
    const TRX_STATUS_UNPAID = '3088';

    // 签名类型：RSA
    const SIGN_TYPE_RSA = 'RSA';

    // 签名类型：SM2
    const SIGN_TYPE_SM2 = 'SM2';

    // 支付网关映射
    const GATEWAY_MAP = [
        PayGatewayTypeEnum::PAGE_PAY => self::FACE_PAY_PATH,
    ];
}
