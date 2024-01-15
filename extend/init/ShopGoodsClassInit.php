<?php

namespace init;


/**
 * @Init(
 *     "name"            =>"ShopGoodsClass",
 *     "table_name"      =>"shop_goods_class",
 *     "model_name"      =>"ShopGoodsClassModel",
 *     "remark"          =>"商品分类",
 *     "author"          =>"",
 *     "create_time"     =>"2024-01-15 11:34:24",
 *     "version"         =>"1.0",
 *     "use"             => new \init\ShopGoodsClassInit();
 * )
 */

use think\facade\Db;


class ShopGoodsClassInit extends Base
{


    public $Field    = '*';//过滤字段,默认全部
    public $Limit    = 100000;//如不分页,展示条数
    public $PageSize = 15;//分页每页,数据条数
    public $Order    = 'list_order,id desc';//排序


    /**
     * 获取列表
     * @param $where    条件
     * @param $params   扩充参数 order=排序  field=过滤字段 limit=限制条数
     * @param $is_admin 访问类型
     * @return false|mixed
     */
    public function get_list($where = [], $params = [], $is_admin = false)
    {
        $ShopGoodsClassModel = new \initmodel\ShopGoodsClassModel(); //商品分类  (ps:InitModel)


        //查询数据
        $result = $ShopGoodsClassModel
            ->where($where)
            ->order($params['order'] ?? $this->Order)
            ->field($params['field'] ?? $this->Field)
            ->limit($params["limit"] ?? $this->Limit)
            ->select()
            ->each(function ($item, $key) use ($params) {

                //处理数据


                if ($item['image']) $item['image'] = cmf_get_asset_url($item['image']);


                if ($params["is_export"]) {
                    //导出数据处理
                    $item["create_time"] = date("Y-m-d H:i:s", $item["create_time"]);
                }

                return $item;
            });

        if (!$is_admin && empty(count($result))) return false;

        return $result;
    }


    /**
     * 分页查询
     * @param $where    条件
     * @param $params   扩充参数 order=排序  field=过滤字段 page_size=每页条数
     * @param $is_admin 访问类型
     * @return mixed
     */
    public function get_list_paginate($where = [], $params = [], $is_admin = false)
    {
        $ShopGoodsClassModel = new \initmodel\ShopGoodsClassModel(); //商品分类  (ps:InitModel)


        //查询数据
        $result = $ShopGoodsClassModel
            ->where($where)
            ->order($params['order'] ?? $this->Order)
            ->field($params['field'] ?? $this->Field)
            ->paginate(["list_rows" => $params["page_size"] ?? $this->PageSize, "query" => $params])
            ->each(function ($item, $key) use ($params) {


                //处理数据


                if ($item['image']) $item['image'] = cmf_get_asset_url($item['image']);


                return $item;
            });


        if (!$is_admin && $result->isEmpty()) return false;


        return $result;
    }

    /**
     * 获取列表
     * @param $where    条件
     * @param $params   扩充参数 order=排序  field=过滤字段 limit=限制条数
     * @param $is_admin 访问类型
     * @return false|mixed
     */
    public function get_join_list($where = [], $params = [], $is_admin = false)
    {
        $ShopGoodsClassModel = new \initmodel\ShopGoodsClassModel(); //商品分类  (ps:InitModel)


        //查询数据
        $result = $ShopGoodsClassModel
            ->alias('a')
            ->join('member b', 'a.user_id = b.id')
            ->where($where)
            ->order($params['order'] ?? $this->Order)
            ->field($params['field'] ?? $this->Field)
            ->limit($params["limit"] ?? $this->Limit)
            ->select()
            ->each(function ($item, $key) use ($params) {

                //处理数据


                if ($item['image']) $item['image'] = cmf_get_asset_url($item['image']);


                if ($params["is_export"]) {
                    //导出数据处理
                    $item["create_time"] = date("Y-m-d H:i:s", $item["create_time"]);
                }

                return $item;
            });

        if (!$is_admin && empty(count($result))) return false;

        return $result;
    }


    /**
     * 获取详情
     * @param $where    条件
     * @param $params   扩充参数 field=过滤字段
     * @param $is_admin 是否为后台
     * @return false|mixed
     */
    public function get_find($where = [], $params = [], $is_admin = false)
    {
        $ShopGoodsClassModel = new \initmodel\ShopGoodsClassModel(); //商品分类  (ps:InitModel)


        //查询数据
        $item = $ShopGoodsClassModel
            ->where($where)
            ->field($params['field'] ?? $this->Field)
            ->find();


        if (empty($item)) return false;


        //公共处理数据


        //处理数据


        if (!$is_admin) {
            //api处理文件
            if ($item['image']) $item['image'] = cmf_get_asset_url($item['image']);


        } else {
            //admin处理文件

        }

        return $item;
    }


    /**
     * 前端  编辑&添加
     * @param $params 参数
     * @param $map    where条件
     * @return void
     */
    public function api_edit_post($params = [], $map = [])
    {
        $result = false;

        //处理共同数据


        $result = $this->edit_post($params, $map);//api提交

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
     * @param $map where条件
     * @return void
     */
    public function edit_post($params, $map = [])
    {
        $ShopGoodsClassModel = new \initmodel\ShopGoodsClassModel(); //商品分类  (ps:InitModel)
        $item                = $this->get_find(["id" => $params["id"]]);


        if (!empty($params["id"])) {
            //如传入id,根据id编辑数据
            $params["update_time"] = time();
            $result                = $ShopGoodsClassModel->strict(false)->update($params);
            if ($result) $result = $params["id"];
        } elseif (!empty($map)) {
            //传入where条件,根据条件更新数据
            $params["update_time"] = time();
            $result                = $ShopGoodsClassModel->where($map)->strict(false)->update($params);
            if ($result) $result = $params["id"];
        } else {
            //无更新条件则添加数据
            $params["create_time"] = time();
            $result                = $ShopGoodsClassModel->strict(false)->insert($params, true);
        }

        return $result;
    }


    /**
     * 提交(副本,无任何操作) 编辑&添加
     * @param $params
     * @return void
     */
    public function edit_post_two($params, $map = [])
    {
        $ShopGoodsClassModel = new \initmodel\ShopGoodsClassModel(); //商品分类  (ps:InitModel)
        $item                = $this->get_find(["id" => $params["id"]]);


        if (!empty($params["id"])) {
            //如传入id,根据id编辑数据
            $params["update_time"] = time();
            $result                = $ShopGoodsClassModel->strict(false)->update($params);
            if ($result) $result = $params["id"];
        } elseif (!empty($map)) {
            //传入where条件,根据条件更新数据
            $params["update_time"] = time();
            $result                = $ShopGoodsClassModel->where($map)->strict(false)->update($params);
            if ($result) $result = $params["id"];
        } else {
            //无更新条件则添加数据
            $params["create_time"] = time();
            $result                = $ShopGoodsClassModel->strict(false)->insert($params, true);
        }

        return $result;
    }


    /**
     * 删除数据 软删除
     * @param $id     传id  int或array都可以
     * @param $type   1软删除 2真实删除
     * @param $params 扩充参数
     * @return void
     */
    public function delete_post($id, $type = 1, $params = [])
    {
        $ShopGoodsClassModel = new \initmodel\ShopGoodsClassModel(); //商品分类  (ps:InitModel)


        if ($type == 1) $result = $ShopGoodsClassModel->destroy($id);//软删除 数据表字段必须有delete_time
        if ($type == 2) $result = $ShopGoodsClassModel->destroy($id, true);//真实删除

        return $result;
    }


    /**
     * 后台批量操作
     * @param $id
     * @param $params 修改值
     * @return void
     */
    public function batch_post($id, $params = [])
    {
        $ShopGoodsClassModel = new \initmodel\ShopGoodsClassModel(); //商品分类  (ps:InitModel)

        $where   = [];
        $where[] = ["id", "in", $id];//$id 为数组


        $params["update_time"] = time();
        $result                = $ShopGoodsClassModel->where($where)->strict(false)->update($params);//修改状态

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
        $ShopGoodsClassModel = new \initmodel\ShopGoodsClassModel(); //商品分类   (ps:InitModel)

        foreach ($list_order as $k => $v) {
            $where   = [];
            $where[] = ["id", "=", $k];
            $result  = $ShopGoodsClassModel->where($where)->strict(false)->update(["list_order" => $v, "update_time" => time()]);//排序
        }

        return $result;
    }


}
