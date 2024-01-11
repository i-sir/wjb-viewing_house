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

    public function index()
    {
        $this->operation_vip();

        echo '执行成功' . date('Y-m-d H:i:s');
    }


    /**
     * 更新vip状态
     */
    public function operation_vip()
    {
        $MemberModel = new \initmodel\MemberModel();//用户管理
        //操作vip   vip_time vip到期时间
        $MemberModel->where('vip_time', '<', time())->update(['is_vip' => 0]);
        echo("更新vip状态,执行成功\n" . cmf_random_string(40,3) . "\n" . date('Y-m-d H:i:s') . "\n");
    }

}