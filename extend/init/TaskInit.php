<?php

namespace init;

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

}