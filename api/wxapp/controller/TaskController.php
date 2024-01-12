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
     * http://viewing.site:41113/api/wxapp/task/index
     * @return void
     */
    public function index()
    {
        $task = new \init\TaskInit();
        $task->operation_vip();//处理vip


        echo("定时任务,执行成功\n" . cmf_random_string(40,3) . "\n" . date('Y-m-d H:i:s') . "\n\n\n");
        return json("定时任务已执行完毕-------" . date('Y-m-d H:i:s'));
    }


}