<?php

namespace api\wxapp\controller;

/**
 * @ApiMenuRoot(
 *     'name'   =>'Task',
 *     'action' =>'default',
 *     'parent' =>'',
 *     'display'=> true,
 *     'order'  => 10000,
 *     'icon'   =>'cogs',
 *     'remark' =>'定时任务'
 * )
 */

use think\facade\Db;
use think\facade\Log;
use think\facade\Cache;


error_reporting(0);


class TaskController
{

    /**
     * 执行定时任务
     * https://kf169.aulod.com/api/wxapp/task/index
     * @return void
     */
    public function index()
    {
        $task = new \init\TaskInit();
        //$task->operation_vip();//处理vip
        $task->operation_cancel_order();//处理订单,取消订单
        $task->operation_accomplish_order();//处理订单,完成订单
        $task->operation_send_order();//定时发货,通知微信用户
        $task->operation_send_house();//新房源通知用户
        $task->operation_send_goods();//新商品通知用户


        echo("定时任务,执行成功\n" . cmf_random_string(40, 3) . "\n" . date('Y-m-d H:i:s') . "\n\n\n");
        return json("定时任务已执行完毕-------" . date('Y-m-d H:i:s'));
    }


}