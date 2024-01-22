<?php

namespace api\wxapp\controller;

use plugins\weipay\lib\PayController;
use think\facade\Db;
use think\facade\Log;

class OrderPayController extends AuthController
{

    public function initialize()
    {
        parent::initialize();//初始化方法

    }


    /**
     * 微信小程序支付
     * @OA\Post(
     *     tags={"订单支付"},
     *     path="/wxapp/order_pay/wx_pay_mini",
     *
     *
     * 	   @OA\Parameter(
     *         name="openid",
     *         in="query",
     *         description="openid",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     * 	   @OA\Parameter(
     *         name="order_type",
     *         in="query",
     *         description="1商城下单,2充值余额",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     * 	   @OA\Parameter(
     *         name="pay_type",
     *         in="query",
     *         description="支付方式:1微信支付,2余额支付",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     * 	   @OA\Parameter(
     *         name="order_num",
     *         in="query",
     *         description="order_num",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     *
     * http://localhost:41113/api/wxapp/order_pay/wx_pay_mini
     *
     */
    public function wx_pay_mini()
    {
        $this->checkAuth();

        $params = $this->request->param();
        $openid = $this->openid;
        $Pay    = new PayController();


        $OrderPayModel            = new \initmodel\OrderPayModel();//支付表
        $MemberRechargeOrderModel = new \initmodel\MemberRechargeOrderModel(); //充值记录  (ps:InitModel)
        $MemberModel              = new \initmodel\MemberModel(); //会员管理  (ps:InitModel)
        $ShopOrderModel           = new \initmodel\ShopOrderModel();//订单管理


        //查询订单信息
        $map   = [];
        $map[] = ['order_num', '=', $params['order_num']];
        if ($params['order_type'] == 1) $order = $ShopOrderModel->where($map)->find();
        if ($params['order_type'] == 2) $order = $MemberRechargeOrderModel->where($map)->find();


        $amount    = $order['amount'] ?? 0.01;
        $order_num = $order['order_num'] ?? cmf_order_sn(6);


        //1微信支付
        if ($params['pay_type'] == 1) {
            //支付记录插入一条记录
            $pay_num = $OrderPayModel->add($openid, $order_num, $amount, $params['order_type'], 1);
            $res     = $Pay->wx_pay_mini($pay_num, $amount, $openid);

            if ($res['code'] != 1) $this->error($res['msg']);
            $this->success('请求成功', $res['data']);
        }


        //2余额支付
        if ($params['pay_type'] == 2) {

            //支付记录插入一条记录
            $pay_num = $OrderPayModel->add($openid, $order_num, $amount, $params['order_type'], 2);

            if ($this->user_info['balance'] < $amount) $this->error('余额不足!');


            //扣除余额
            $remark = "操作人[{$this->user_id}-{$this->user_info['nickname']}];操作说明[支付订单:{$order['order_num']}];操作类型[余额支付订单];";//管理备注
            $MemberModel->dec_balance($this->user_id, $amount, '支付订单', $remark, $order['id'], $order['order_num'], 1);


            //更改订单状态
            $update = [
                'status'      => 2,
                'pay_type'    => $params['pay_type'],
                'pay_time'    => time(),
                'update_time' => time(),
            ];
            $map1   = [];
            $map1[] = ['order_num', '=', $order['order_num']];
            $ShopOrderModel->where($map1)->strict(false)->update($update);


            //更改支付记录状态
            $pay_update = [
                'trade_num'   => '442000' . cmf_order_sn(9),
                'status'      => 2,
                'pay_type'    => $params['pay_type'],
                'pay_time'    => time(),
                'update_time' => time(),
            ];
            $map2       = [];
            $map2[]     = ['pay_num', '=', $pay_num];
            $OrderPayModel->where($map2)->strict(false)->update($pay_update);


            $this->success('支付成功!', ['order_num' => $order['order_num']]);
        }


    }

}