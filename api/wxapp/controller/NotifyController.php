<?php
/**
 * Created by PhpStorm.
 * User: zhang
 * Date: 2021/12/17
 * Time: 11:08
 */

namespace api\wxapp\controller;

use plugins\weipay\lib\PayController;
use think\facade\Db;
use think\facade\Log;

class NotifyController extends AuthController
{


    public function initialize()
    {
        parent::initialize();//初始化方法


    }


    /**
     * /api/wxapp/notify/wxPayNotify
     * 微信支付回调
     */
    public function wxPayNotify()
    {
        $Pay           = new PayController();
        $OrderPayModel = new \initmodel\OrderPayModel();//支付记录表


        $pay_data = $Pay->wx_pay_notify();
        if ($pay_data != 1) Log::write($pay_data['msg'], 'wx_pay_notify');

        $data = $pay_data['data'];

        if ($data['event_type'] === 'TRANSACTION.SUCCESS') {

            Log::write('wxPayNotify:订单回调');
            Log::write($data);

            $result         = $data['resource']['ciphertext'];
            $pay_num        = $result['out_trade_no'];
            $pay_amount     = $result['amount']['total'];
            $transaction_id = $result['transaction_id'];


            //查询出支付信息,以及关联的订单号
            $order_pay = $OrderPayModel->where('pay_num', $pay_num)->find();
            $order_num = $order_pay['order_num'];

            /**
             * 查询订单条件
             */
            $map   = [];
            $map[] = ['order_num', '=', $order_num];


            /**
             * 更新订单 默认字段
             */
            $update['update_time'] = time();
            $update['pay_time']    = time();
            $update['status']      = 2;


            Log::write('wxPayNotify:order_pay');
            Log::write($order_pay);

            /**
             * 处理订单状态
             */
            if ($order_pay['order_type'] == 1) {
                $order  = $order_num;
                $result = false;//更新订单状态
            }


            $data['time'] = time();
            $OrderPayModel->where('pay_num', '=', $pay_num)->strict(false)->update([
                'pay_time'  => time(),
                'trade_num' => $transaction_id,
                'status'    => 2,
                'notify'    => serialize($data)
            ]);


            Log::write('wxPayNotify:order');
            Log::write($order);


            ob_clean();
            if ($result) return $Pay->wx_pay_success();

        } else {
            Log::write('event_type:' . $data['event_type']);
        }
    }

    /**
     * /api/wxapp/notify/returnCallback
     */
    public function returnCallback()
    {
        $data = $this->request->param();
        Log::write($data, 'returnCallback');
    }

    /**
     * /api/wxapp/notify/aliPayNotify
     * 支付宝回调
     */
    public function aliPayNotify()
    {
        $Pay = new PayController();

        $pay_data = $Pay->ali_pay_notify();
        if ($pay_data != 1) Log::write($pay_data['msg'], 'wx_pay_notify');

        $data = $pay_data['date'];

        if (in_array($data['trade_status'], ['TRADE_SUCCESS', 'TRADE_FINISHED'])) {

            Log::write($data, '订单回调');

            $order_num  = $data['out_trade_no'];
            $pay_amount = $data['total_amount'];

            $order_info = Db::name('shop_order')->where('order_num', $order_num)->find();

            Log::write($order_info, 'order_info');
            if (!empty($order_info)) {
                if ($order_info['status'] == 1) {
                    if ($order_info['amount'] != $pay_amount) {
                        Log::write('金额错误', $order_num);
                    } else {
                        //支付完成更改订单状态
                        Log::write('订单支付成功', $order_num);
                    }
                    ob_clean();
                    return $Pay->ali_pay_success();
                } else {
                    Log::write('订单状态错误', $order_num);
                }
            } else {
                Log::write('订单不存在', $order_num);
            }
        } else {
            Log::write('trade_status:' . $data['trade_status']);
        }
    }


    /**
     * /api/wxapp/notify/wxPayNotify_test
     * 微信支付回调 测试
     */
    public function wxPayNotify_test()
    {
        $OrderPayModel = new \initmodel\OrderPayModel();//支付记录表

        $params    = $this->request->param();
        $order_num = $params['order_num'];


        $order_pay = $OrderPayModel->where('pay_num', $order_num)->find();


        /**
         * 查询订单条件
         */
        $map   = [];
        $map[] = ['order_num', '=', $order_pay['order_num']];


        /**
         * 更新订单 默认字段
         */
        $update['update_time'] = time();
        $update['pay_time']    = time();
        $update['status']      = 2;


        Log::write('wxPayNotify:order_pay');
        Log::write($order_pay);

        /**
         * 处理订单状态
         */
        if ($order_pay['order_type'] == 1) {
            $order = $order_pay['order_num'];
        }


        $data['time'] = time();
        $OrderPayModel->where('pay_num', '=', $order_num)->strict(false)->update([
            'pay_time'  => time(),
            'trade_num' => $transaction_id ?? cmf_order_sn(15),
            'status'    => 2,
            'notify'    => serialize($data)
        ]);


        Log::write('wxPayNotify:order');
        Log::write($order);


        $this->success('操作成功', $order);
    }

}