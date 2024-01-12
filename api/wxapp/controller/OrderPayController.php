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
     * http://viewing.site:41113/api/wxapp/order_pay/wx_pay_mini
     *
     */
    public function wx_pay_mini()
    {
        $this->checkAuth();

        $params = $this->request->param();
        $openid = $this->openid;

        $Pay           = new PayController();
        $OrderPayModel = new \initmodel\OrderPayModel();

        //查询订单信息
        if ($params['order_type'] == 1) {
            $order = null;
        }


        //订单金额&&订单号
        $amount    = $order['amount'] ?? 0.01;
        $order_num = $order['order_num'] ?? cmf_order_sn(6);

        //支付记录插入一条记录
        $pay_num = $OrderPayModel->add($openid, $order_num, $amount);
        $res     = $Pay->wx_pay_mini($pay_num, $amount, $openid);


        if ($res['code'] != 1) $this->error($res['msg']);
        $this->success('请求成功', $res['data']);
    }

    /**
     * 微信公众号支付
     * @OA\Post(
     *     tags={"订单支付"},
     *     path="/wxapp/order_pay/wx_pay_mp",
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
     * http://viewing.site:41113/api/wxapp/order_pay/wx_pay_mp
     *
     */
    public function wx_pay_mp()
    {
        $this->checkAuth();

        $params = $this->request->param();
        $openid = $this->openid;
        $Pay    = new PayController();


        $order = $this->ShopOrderModel->where('order_num', '=', $params['order_num'])->find();
        if (empty($order)) $this->error('订单不存在');
        if ($order['amount'] < 0.01) $this->error('订单错误');


        $order_num = $order['order_num'];
        $amount    = $order['amount'];
        $res       = $Pay->wx_pay_mp($order_num, $amount, $openid);


        if ($res['code'] != 1) $this->error($res['msg']);
        $this->success('请求成功', $res['data']);

    }

    /**
     * 微信App支付
     * @OA\Post(
     *     tags={"订单支付"},
     *     path="/wxapp/order_pay/wx_pay_app",
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     *
     * http://viewing.site:41113/api/wxapp/order_pay/wx_pay_app
     *
     */
    public function wx_pay_app()
    {
        $Pay       = new PayController();
        $order_num = cmf_order_sn(6);
        $res       = $Pay->wx_pay_app($order_num, 0.01);
        if ($res['code'] != 1) $this->error($res['msg']);
        $this->success('请求成功', $res['data']);
    }

    /**
     * 微信订单退款
     * @OA\Post(
     *     tags={"订单支付"},
     *     path="/wxapp/order_pay/wx_pay_refund",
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
     *
     * 	   @OA\Parameter(
     *         name="amount",
     *         in="query",
     *         description="amount",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     *
     * http://viewing.site:41113/api/wxapp/order_pay/wx_pay_refund
     *
     *
     */
    public function wx_pay_refund()
    {
        $Pay       = new PayController();
        $order_num = $this->request->param('order_num');
        $amount    = $this->request->param('amount');
        $res       = $Pay->wx_pay_refund($order_num, $amount);
        if ($res['code'] != 1) $this->error($res['msg']);
        $this->success('请求成功', $res['data']);
    }


    /**
     * 微信订单退款 测试
     *
     * @return void
     *
     * http://viewing.site:41113/api/wxapp/order_pay/wx_pay_refund_test
     *
     * order_num 订单号
     * amount 退款金额
     */
    public function wx_pay_refund_test()
    {
        $params = $this->request->param();
        //给用户退款
        $Pay           = new PayController();
        $OrderPayModel = new \initmodel\OrderPayModel();
        $order_num     = $OrderPayModel->add($params['order_num'], 0, 2, 0, 1);
        $res           = $Pay->wx_pay_refund($order_num, $params['amount']);
        $res           = json_decode($res['data'], true);
        if (!isset($res['amount'])) $this->error($res['message']);

        $this->success('请求成功', $res);
    }


    /**
     * 支付宝APP支付
     * @OA\Post(
     *     tags={"订单支付"},
     *     path="/wxapp/order_pay/ali_pay_app",
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     *
     * http://viewing.site:41113/api/wxapp/order_pay/ali_pay_app
     *
     *
     */
    public function ali_pay_app()
    {
        $Pay       = new PayController();
        $order_num = cmf_order_sn(6);
        $res       = $Pay->ali_pay_app($order_num, 0.01);
        if ($res['code'] != 1) $this->error($res['msg']);
        $this->success('请求成功', $res['data']);
    }

    /**
     * 支付宝订单退款
     * @OA\Post(
     *     tags={"订单支付"},
     *     path="/wxapp/order_pay/ali_pay_refund",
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
     * 	   @OA\Parameter(
     *         name="amount",
     *         in="query",
     *         description="amount",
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
     * http://viewing.site:41113/api/wxapp/order_pay/ali_pay_refund
     *
     *
     */
    public function ali_pay_refund()
    {
        $Pay       = new PayController();
        $order_num = $this->request->param('order_num');
        $amount    = $this->request->param('amount');
        $res       = $Pay->ali_pay_refund($order_num, $amount);
        if ($res['code'] != 1) $this->error($res['msg']);
        $this->success('请求成功', $res['data']);
    }


    /**
     * 微信支付回调地址
     * /wxapp/order_pay/return_callback_tset
     * @return void
     * @throws \think\db\exception\DbException
     */
    public function return_callback()
    {

    }


    /**
     * 支付宝转账
     * @return void
     * http://viewing.site:41113/api/wxapp/order_pay/ali_transfer_accounts
     */
    public function ali_transfer_accounts()
    {
        $Pay = new PayController();

        $amount    = 0.1;//最少一毛钱
        $identity  = 18888888888;
        $name      = '11';
        $order_num = cmf_order_sn(6);
        $res       = $Pay->ali_pay_transfer($amount, $identity, $name, $order_num);


        if ($res['code'] != 1) $this->error($res['msg']);
        $this->success('请求成功', $res['data']);
    }

}