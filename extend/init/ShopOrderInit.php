<?php

namespace init;


/**
 * @Init(
 *     "name"            =>"ShopOrder",
 *     "table_name"      =>"shop_order",
 *     "model_name"      =>"ShopOrderModel",
 *     "remark"          =>"订单管理",
 *     "author"          =>"",
 *     "create_time"     =>"2023-09-29 09:57:21",
 *     "version"         =>"1.0",
 *     "use"             => new \init\ShopOrderInit();
 * )
 */

use think\facade\Db;


class ShopOrderInit extends Base
{
    public $status    = [1 => '待付款', 2 => '待配送', 4 => '配送中', 8 => '已完成', 10 => '已取消'];
    public $recommend = [0 => '未推荐', 1 => '已推荐'];
    public $pay_type  = [1 => '微信支付', 2 => '余额支付', 3 => '积分支付', 4 => '支付宝支付'];
    public $findField = '*';
    public $listField = '*';


    /**
     * 获取列表
     * @param $where    条件
     * @param $order    排序
     * @param $params   扩充参数
     * @param $is_admin 访问类型
     * @return false|mixed
     */
    public function get_list($where = [], $order = 'id desc', $params = [], $is_admin = false)
    {
        $model                = new \initmodel\ShopOrderModel(); //订单管理  (ps:InitModel)
        $ShopOrderDetailModel = new \initmodel\ShopOrderDetailModel();//订单详情  (ps:InitModel)
        $MemberInit           = new \init\MemberInit();//会员管理 (ps:InitController)
        $ShopInit             = new \init\ShopInit();//店铺管理   (ps:InitController)


        $result = $model
            ->where($where)
            ->order($order)
            ->field($this->listField)
            ->select()
            ->each(function ($item, $key) use ($params, $is_admin, $MemberInit, $ShopOrderDetailModel, $ShopInit) {

                //处理数据
                $item['recommend']     = $this->recommend[$item['is_recommend']];
                $item['status_name']   = $this->status[$item['status']];
                $item['pay_type_name'] = $this->pay_type[$item['pay_type']];

                $item['shop_info'] = $ShopInit->get_find(['id' => $item['shop_id']]);
                if ($is_admin) $item["user_info"] = $MemberInit->get_find(['id' => $item['user_id']]);
                $item["goods_list"] = $ShopOrderDetailModel->where('order_num', '=', $item['order_num'])->select();


                return $item;
            });

        if (!$is_admin && empty(count($result))) return false;

        return $result;
    }


    /**
     * 分页查询
     * @param $where    条件
     * @param $order    排序
     * @param $params   扩充参数
     * @param $is_admin 访问类型
     * @return mixed
     */
    public function get_list_paginate($where = [], $order = 'id desc', $params = [], $is_admin = false)
    {
        $model                = new \initmodel\ShopOrderModel(); //订单管理 (ps:InitModel)
        $MemberInit           = new \init\MemberInit();//会员管理 (ps:InitController)
        $ShopOrderDetailModel = new \initmodel\ShopOrderDetailModel();//订单详情 (ps:InitModel)
        $ShopInit             = new \init\ShopInit();//店铺管理   (ps:InitController)


        $result = $model
            ->where($where)
            ->order($order)
            ->field($this->listField)
            ->paginate(['list_rows' => 10, 'query' => $params])
            ->each(function ($item, $key) use ($params, $is_admin, $MemberInit, $ShopOrderDetailModel, $ShopInit) {


                //处理数据
                $item['recommend']     = $this->recommend[$item['is_recommend']];
                $item['status_name']   = $this->status[$item['status']];
                $item['pay_type_name'] = $this->pay_type[$item['pay_type']];

                $item['shop_info']  = $ShopInit->get_find(['id' => $item['shop_id']]);
                $item["user_info"]  = $MemberInit->get_find(['id' => $item['user_id']]);
                $item["goods_list"] = $ShopOrderDetailModel->where('order_num', '=', $item['order_num'])->select();


                return $item;
            });


        if (!$is_admin && $result->isEmpty()) return false;


        return $result;
    }


    /**
     * 获取详情
     * @param $where    条件
     * @param $params   扩充参数
     * @param $is_admin 是否为后台
     * @return false|mixed
     */
    public function get_find($where = [], $params = [], $is_admin = false)
    {
        $model                = new \initmodel\ShopOrderModel(); //订单管理 (ps:InitModel)
        $MemberInit           = new \init\MemberInit();//会员管理 (ps:InitController)
        $ShopOrderDetailModel = new \initmodel\ShopOrderDetailModel();//订单详情 (ps:InitModel)
        $ShopInit             = new \init\ShopInit();//店铺管理   (ps:InitController)


        $item = $model->where($where)->field($this->findField)->find();

        if (empty($item)) return false;


        //公共处理数据
        $item['status_name']   = $this->status[$item['status']];
        $item['pay_type_name'] = $this->pay_type[$item['pay_type']];


        $item['shop_info']  = $ShopInit->get_find(['id' => $item['shop_id']]);
        $item["user_info"]  = $MemberInit->get_find(['id' => $item['user_id']]);
        $item["goods_list"] = $ShopOrderDetailModel->where('order_num', '=', $item['order_num'])->select();


        if (!$is_admin) {
            //api处理文件


        } else {
            //admin处理文件

        }

        return $item;
    }


    /**
     * 前端  编辑&添加
     * @param $params 参数
     * @return void
     */
    public function api_edit_post($params = [])
    {
        $result = false;

        //处理共同数据


        $result = $this->edit_post($params);//api提交

        return $result;
    }


    /**
     * 后台  编辑&添加
     * @param $model  类
     * @param $params 参数
     * @return void
     */
    public function admin_edit_post($params = [])
    {
        $result = false;

        //处理共同数据


        $result = $this->edit_post($params);//admin提交

        return $result;
    }


    /**
     * 提交 编辑&添加
     * @param $params
     * @return void
     */
    public function edit_post($params)
    {
        $model = new \initmodel\ShopOrderModel(); //订单管理  (ps:InitModel)
        $item  = $this->get_find(['id' => $params['id']]);


        if (!empty($params['id'])) {
            //编辑
            $params['update_time'] = time();
            $params['updatetime']  = time();
            $result                = $model->strict(false)->update($params);
            if ($result) $result = $params['id'];
        } else {
            //添加
            $params['create_time'] = time();
            $params['createtime']  = time();
            $result                = $model->strict(false)->insert($params, true);
        }

        return $result;
    }


    /**
     * 删除数据
     * @param $where     where 条件
     * @param $type      1真实删除 2软删除
     * @param $params    扩充参数
     * @return void
     */
    public function delete_post($where, $type = 1, $params = [])
    {
        $model = new \initmodel\ShopOrderModel(); //订单管理 (ps:InitModel)

        if ($type == 1) $result = $model->where($where)->delete();//真实删除

        if ($type == 2) $result = $model->where($where)->strict(false)->update(['delete_time' => time()]);//软删除


        return $result;
    }


    /**
     * 后台  推荐
     * @param $id
     * @param $is_recommend 修改值
     * @param $params       扩充参数
     * @return void
     */
    public function recommend_post($id, $is_recommend, $params = [])
    {
        $model = new \initmodel\ShopOrderModel(); //订单管理 (ps:InitModel)


        $where   = [];
        $where[] = ['id', 'in', $id];//$id 为数组

        $result = $model->where($where)->strict(false)->update(['is_recommend' => $is_recommend, 'update_time' => time()]);//设为推荐

        return $result;
    }


    /**
     * 后台  状态
     * @param $id
     * @param $status 状态值
     * @param $params 扩充参数
     * @return void
     */
    public function status_post($id, $status, $params = [])
    {
        $model = new \initmodel\ShopOrderModel(); //订单管理 (ps:InitModel)


        $where   = [];
        $where[] = ['id', 'in', $id];//$id 为数组

        $result = $model->where($where)->strict(false)->update(['status' => $status, 'update_time' => time()]);//修改状态

        return $result;
    }


    /**
     * 后台  排序
     * @param $list_order 排序
     * @param $params     扩充参数
     * @return void
     */
    public function list_order_post($list_order, $params = [])
    {
        $model = new \initmodel\ShopOrderModel(); //订单管理 (ps:InitModel)

        foreach ($list_order as $k => $v) {
            $where   = [];
            $where[] = ['id', '=', $k];
            $result  = $model->where($where)->strict(false)->update(['list_order' => $v, 'update_time' => time()]);//排序
        }

        return $result;
    }


}
