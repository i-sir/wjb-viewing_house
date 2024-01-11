<?php

namespace app\admin\controller;

use cmf\controller\AdminBaseController;
use think\facade\Db;


error_reporting(0);


class BaseController extends AdminBaseController
{

    /**
     * @var \app\common\model\Base
     */
    protected $model     = null;
    protected $where     = [];
    public    $user_info = null;


    public function initialize()
    {
        parent::initialize();
    }

    /**
     * 获取用户信息
     * @param $user_id 用户id
     * @return mixed
     */
    public function get_user_info($user_id)
    {
        $MemberModel = new \initmodel\MemberModel();//用户管理

        $item = $MemberModel->where('id', '=', $user_id)->find();
        if ($item) $item['avatar'] = cmf_get_asset_url($item['avatar']);
        return $item;
    }


    /**
     * 获取时间区间值
     * @param $begin      开始时间 2022-11-1 15:53:55
     * @param $end        结束时间 create_time
     * @param $beginField 开始时间字段名
     * @param $endField   结束时间字段名
     * @return array   [$beginField, 'between', [$beginTime, $endTime]];
     */
    public function getBetweenTime($begin = '', $end = '', $beginField = 'create_time', $endField = 'create_time')
    {
        $where[] = [$beginField, 'between', [0, 999999999999]];

        if (!empty($begin)) {
            unset($where);
            $beginTime = strtotime($begin);
            $where[]   = [$beginField, 'between', [$beginTime, 999999999999]];
        }

        if (!empty($end)) {
            unset($where);
            $strlen = strlen($end);
            if ($strlen > 10) $endTime = strtotime($end);
            if ($strlen == 10) $endTime = strtotime($end . '23:59:59');
            $where[] = [$beginField, 'between', [0, $endTime]];
        }

        if (!empty($begin) && !empty($end)) {
            unset($where);
            $beginTime = strtotime($begin);
            $strlen    = strlen($end);
            if ($strlen > 10) $endTime = strtotime($end);
            if ($strlen == 10) $endTime = strtotime($end . '23:59:59');
            $where = [$beginField, 'between', [$beginTime, $endTime]];
        }
        return $where;
    }

}
