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
                $ShopOrderModel = new \initmodel\ShopOrderModel(); //订单管理  (ps:InitModel)
                $order          = $ShopOrderModel->where($map)->find();
                $result         = $ShopOrderModel->where($map)->update($update);//更新订单状态
            }


            /**
             * 充值余额
             */
            if ($order_pay['order_type'] == 2) {
                $MemberRechargeOrderModel = new \initmodel\MemberRechargeOrderModel(); //充值记录  (ps:InitModel)
                $MemberModel              = new \initmodel\MemberModel(); //会员管理  (ps:InitModel)

                $order  = $MemberRechargeOrderModel->where($map)->find();
                $result = $MemberRechargeOrderModel->where($map)->update($update);//更新订单状态


                //给用户充值
                $remark = "操作人[{$order['user_id']}];操作说明[充值余额];操作类型[增加用户余额];";//管理备注
                $MemberModel->inc_balance($order['user_id'], $order['amount'], '充值余额', $remark, $order['id'], $order['order_num'], 20);
            }


            $data['time'] = time();
            $OrderPayModel->where('pay_num', '=', $pay_num)->strict(false)->update([
                'pay_time'  => time(),
                'send_time' => time() + (7200),//12个小时后通知
                'trade_num' => $transaction_id ?? '3200' . cmf_order_sn(15),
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
     * /api/wxapp/notify/wxPayNotify_test
     * 微信支付回调 测试
     */
    public function wxPayNotify_test()
    {
        $OrderPayModel = new \initmodel\OrderPayModel();//支付记录表

        $params  = $this->request->param();
        $pay_num = $params['pay_num'];


        $order_pay = $OrderPayModel->where('pay_num', $pay_num)->find();
        //订单号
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


        /**
         * 充值余额
         */
        if ($order_pay['order_type'] == 2) {
            $MemberRechargeOrderModel = new \initmodel\MemberRechargeOrderModel(); //充值记录  (ps:InitModel)
            $MemberModel              = new \initmodel\MemberModel(); //会员管理  (ps:InitModel)

            $order  = $MemberRechargeOrderModel->where($map)->find();
            $result = $MemberRechargeOrderModel->where($map)->update($update);//更新订单状态


            //给用户充值
            $remark = "操作人[{$order['user_id']}];操作说明[充值余额];操作类型[增加用户余额];";//管理备注
            $MemberModel->inc_balance($order['user_id'], $order['balance'] + $order['give_balance'], '充值余额', $remark, $order['id'], $order['order_num'], 20);
        }


        $data['time'] = time();
        $OrderPayModel->where('pay_num', '=', $pay_num)->strict(false)->update([
            'pay_time'  => time(),
            'trade_num' => $transaction_id ?? '3200' . cmf_order_sn(15),
            'status'    => 2,
            'notify'    => serialize($data)
        ]);


        Log::write('wxPayNotify:order');
        Log::write($order);


        $this->success('操作成功', $order);
    }

}