<?php

namespace init;

use api\wxapp\controller\WeChatController;
use think\facade\Db;
use think\facade\Log;
use think\facade\Cache;

/**
 * 定时任务
 */
class TaskInit
{

    /**
     * 更新vip状态
     */
    public function operation_vip()
    {
        $MemberModel = new \initmodel\MemberModel();//用户管理
        //操作vip   vip_time vip到期时间
        $MemberModel->where('vip_time', '<', time())->update(['is_vip' => 0]);
        echo("更新vip状态,执行成功\n" . cmf_random_string(40, 3) . "\n" . date('Y-m-d H:i:s') . "\n");
    }


    /**
     * 取消订单
     */
    public function operation_cancel_order()
    {
        $ShopOrderModel       = new \initmodel\ShopOrderModel();//订单管理
        $ShopOrderDetailModel = new \initmodel\ShopOrderDetailModel();//订单详情
        $StockInit            = new \init\StockInit();

        $map        = [];
        $map[]      = ['auto_cancel_time', '<', time()];
        $map[]      = ['status', '=', 1];
        $order_list = $ShopOrderModel->where($map)->select();
        foreach ($order_list as $key => $value) {
            //取消订单后增加库存
            $order_detail = $ShopOrderDetailModel->where('order_num', '=', $value['order_num'])->select();
            foreach ($order_detail as $k => $v) {
                $StockInit->inc_stock($v['sku_id'], $v['count'], $v['goods_id']);
            }
            //更改订单状态
            $update['status']      = 10;
            $update['update_time'] = time();
            $update['cancel_time'] = time();
            $ShopOrderModel->where('order_num', '=', $value['order_num'])->strict(false)->update($update);
        }

        echo("取消订单,执行成功\n" . cmf_random_string(40, 3) . "\n" . date('Y-m-d H:i:s') . "\n");

    }

    /**
     * 完成订单
     */
    public function operation_accomplish_order()
    {
        $ShopOrderModel = new \initmodel\ShopOrderModel();//订单管理
        $map            = [];
        $map[]          = ['auto_accomplish_time', '<', time()];
        $map[]          = ['status', '=', 4];
        $ShopOrderModel->where($map)->update([
            'status'          => 8,
            'accomplish_time' => time(),
        ]);

        echo("完成订单,执行成功\n" . cmf_random_string(40, 3) . "\n" . date('Y-m-d H:i:s') . "\n");
    }


    /**
     * 通知发货
     */
    public function operation_send_order()
    {
        $OrderPayModel = new \initmodel\OrderPayModel();//支付表

        $map   = [];
        $map[] = ['is_send', '=', 2];
        $map[] = ['status', '=', 2];
        $map[] = ['pay_type', '=', 1];
        $map[] = ['send_time', '<', time()];
        $list  = $OrderPayModel->where($map)->select();

        $WeChatController = new WeChatController();
        foreach ($list as $k => $v) {
            $WeChatController->uploadShippingInfo($v['pay_num'], $v['openid'], '请前往小程序查看', 3);

            $OrderPayModel->where('id', '=', $v['id'])->update(['is_send' => 1, 'update_time' => time()]);
        }


        echo("通知发货,执行成功\n" . cmf_random_string(40, 3) . "\n" . date('Y-m-d H:i:s') . "\n");
    }


    /**
     * 新房源通知用户
     */
    public function operation_send_house()
    {
        $MemberInit = new \init\MemberInit();//会员管理
        $HouseModel = new \initmodel\HouseModel(); //房源  (ps:InitModel)

        $map        = [];
        $map[]      = ['is_send', '=', 2];//需要通知的
        $house_list = $HouseModel->where($map)->select();
        $HouseModel->where($map)->strict(false)->update(['is_send' => 1, 'update_time' => time()]);

        //通知所有用户,有新房源发布了
        $WeChat     = new WeChatController();
        $templateId = 'W2cKS4U8eVeTftGAF2qG4bk-WXBAiKcGyNeO8esuFBk';


        $member_list = $MemberInit->get_list();
        foreach ($member_list as $k => $v) {
            foreach ($house_list as $key => $value) {
                $send_date = [
                    'thing2' => ['value' => $value['title']],
                    'thing3' => ['value' => '已上传新的房源，快去看看吧'],
                    'time1'  => ['value' => date('Y-m-d H:i:s')],
                ];
                $WeChat->sendSubscribeMessage($v['openid'], $templateId, $send_date);
            }
        }

        echo("新房源通知用户,执行成功\n" . cmf_random_string(40, 3) . "\n" . date('Y-m-d H:i:s') . "\n");
    }


    /**
     * 新商品通知用户
     */
    public function operation_send_goods()
    {
        $MemberInit     = new \init\MemberInit();//会员管理
        $ShopGoodsModel = new \initmodel\ShopGoodsModel(); //商品管理   (ps:InitModel)


        $map        = [];
        $map[]      = ['is_send', '=', 2];//需要通知的
        $goods_list = $ShopGoodsModel->where($map)->select();
        $ShopGoodsModel->where($map)->strict(false)->update(['is_send' => 1, 'update_time' => time()]);

        //通知所有用户,有新房源发布了
        $WeChat     = new WeChatController();
        $templateId = 'TT7a1G9lQ9DAT-T-mCyu4ewa79dTF6bb3doFhUvreBA';


        $member_list = $MemberInit->get_list();
        foreach ($member_list as $k => $v) {
            foreach ($goods_list as $key => $value) {
                $send_date = [
                    'thing1'  => ['value' => $value['goods_name']],
                    'amount2' => ['value' => $value['price']],
                    'thing3'  => ['value' => '产品优惠时间有限，请抓紧时间抢购哦'],
                ];
                $WeChat->sendSubscribeMessage($v['openid'], $templateId, $send_date);
            }
        }

        echo("新房源通知用户,执行成功\n" . cmf_random_string(40, 3) . "\n" . date('Y-m-d H:i:s') . "\n");
    }

}