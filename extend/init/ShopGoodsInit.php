<?php

namespace init;


/**
 * @Init(
 *     "name"            =>"ShopGoods",
 *     "table_name"      =>"shop_goods",
 *     "model_name"      =>"ShopGoodsModel",
 *     "remark"          =>"商品管理",
 *     "author"          =>"",
 *     "create_time"     =>"2024-01-15 11:27:50",
 *     "version"         =>"1.0",
 *     "use"             => new \init\ShopGoodsInit();
 * )
 */

use think\facade\Db;


class ShopGoodsInit extends Base
{
    public $status = [1 => '展示', 2 => '隐藏'];//是否展示
    public $is_top = [1 => '是', 2 => '否'];//是否置顶

    public $Field    = '*';//过滤字段,默认全部
    public $Limit    = 100000;//如不分页,展示条数
    public $PageSize = 15;//分页每页,数据条数
    public $Order    = 'id desc';//排序


    /**
     * 获取列表
     * @param $where    条件
     * @param $params   扩充参数 order=排序  field=过滤字段 limit=限制条数
     * @param $is_admin 访问类型
     * @return false|mixed
     */
    public function get_list($where = [], $params = [], $is_admin = false)
    {
        $ShopGoodsModel      = new \initmodel\ShopGoodsModel(); //商品管理  (ps:InitModel)
        $ShopGoodsClassModel = new \initmodel\ShopGoodsClassModel(); //商品分类   (ps:InitModel)


        //查询数据
        $result = $ShopGoodsModel
            ->where($where)
            ->order($params['order'] ?? $this->Order)
            ->field($params['field'] ?? $this->Field)
            ->limit($params["limit"] ?? $this->Limit)
            ->select()
            ->each(function ($item, $key) use ($params, $ShopGoodsClassModel) {

                //处理数据
                $item['status_text'] = $this->status[$item['status']];//是否展示
                $item['is_top_text'] = $this->is_top[$item['is_top']];//是否置顶


                //图片
                if ($item['images']) $item['images'] = $this->getImagesUrl($item['images']);
                if ($item['image']) $item['image'] = cmf_get_asset_url($item['image']);


                //分类名称
                $second_class_info = $ShopGoodsClassModel->where('id', '=', $item['second_class_id'])->find();
                $class_info        = $ShopGoodsClassModel->where('id', '=', $item['class_id'])->find();
                if ($second_class_info) $item['class_name'] = $second_class_info['name'];
                if ($class_info) $item['class_name'] = $class_info['name'];
                if ($second_class_info && $class_info) $item['class_name'] = $class_info['name'] . ' - ' . $second_class_info['name'];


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
        $ShopGoodsModel      = new \initmodel\ShopGoodsModel(); //商品管理  (ps:InitModel)
        $ShopGoodsClassModel = new \initmodel\ShopGoodsClassModel(); //商品分类   (ps:InitModel)


        //查询数据
        $result = $ShopGoodsModel
            ->where($where)
            ->order($params['order'] ?? $this->Order)
            ->field($params['field'] ?? $this->Field)
            ->paginate(["list_rows" => $params["page_size"] ?? $this->PageSize, "query" => $params])
            ->each(function ($item, $key) use ($params, $ShopGoodsClassModel) {


                //处理数据
                $item['status_text'] = $this->status[$item['status']];//是否展示
                $item['is_top_text'] = $this->is_top[$item['is_top']];//是否置顶


                //图片
                if ($item['images']) $item['images'] = $this->getImagesUrl($item['images']);
                if ($item['image']) $item['image'] = cmf_get_asset_url($item['image']);


                //分类名称
                $second_class_info = $ShopGoodsClassModel->where('id', '=', $item['second_class_id'])->find();
                $class_info        = $ShopGoodsClassModel->where('id', '=', $item['class_id'])->find();
                if ($second_class_info) $item['class_name'] = $second_class_info['name'];
                if ($class_info) $item['class_name'] = $class_info['name'];
                if ($second_class_info && $class_info) $item['class_name'] = $class_info['name'] . ' - ' . $second_class_info['name'];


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
        $ShopGoodsModel      = new \initmodel\ShopGoodsModel(); //商品管理  (ps:InitModel)
        $ShopGoodsClassModel = new \initmodel\ShopGoodsClassModel(); //商品分类   (ps:InitModel)


        //查询数据
        $result = $ShopGoodsModel
            ->alias('a')
            ->join('member b', 'a.user_id = b.id')
            ->where($where)
            ->order($params['order'] ?? $this->Order)
            ->field($params['field'] ?? $this->Field)
            ->limit($params["limit"] ?? $this->Limit)
            ->select()
            ->each(function ($item, $key) use ($params, $ShopGoodsClassModel) {

                //处理数据
                $item['status_text'] = $this->status[$item['status']];//是否展示
                $item['is_top_text'] = $this->is_top[$item['is_top']];//是否置顶

                //图片
                if ($item['images']) $item['images'] = $this->getImagesUrl($item['images']);
                if ($item['image']) $item['image'] = cmf_get_asset_url($item['image']);

                //分类名称
                $second_class_info = $ShopGoodsClassModel->where('id', '=', $item['second_class_id'])->find();
                $class_info        = $ShopGoodsClassModel->where('id', '=', $item['class_id'])->find();
                if ($second_class_info) $item['class_name'] = $second_class_info['name'];
                if ($class_info) $item['class_name'] = $class_info['name'];
                if ($second_class_info && $class_info) $item['class_name'] = $class_info['name'] . ' - ' . $second_class_info['name'];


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
        $ShopGoodsModel      = new \initmodel\ShopGoodsModel(); //商品管理  (ps:InitModel)
        $ShopGoodsClassModel = new \initmodel\ShopGoodsClassModel(); //商品分类   (ps:InitModel)


        //查询数据
        $item = $ShopGoodsModel
            ->where($where)
            ->field($params['field'] ?? $this->Field)
            ->find();


        if (empty($item)) return false;


        //公共处理数据
        if ($item['content']) $item['content'] = htmlspecialchars_decode(cmf_replace_content_file_url($item['content']));


        //处理数据
        $item['status_text'] = $this->status[$item['status']];//是否展示
        $item['is_top_text'] = $this->is_top[$item['is_top']];//是否置顶

        //分类名称
        $second_class_info = $ShopGoodsClassModel->where('id', '=', $item['second_class_id'])->find();
        $class_info        = $ShopGoodsClassModel->where('id', '=', $item['class_id'])->find();
        if ($second_class_info) $item['class_name'] = $second_class_info['name'];
        if ($class_info) $item['class_name'] = $class_info['name'];
        if ($second_class_info && $class_info) $item['class_name'] = $class_info['name'] . ' - ' . $second_class_info['name'];


        //分类名称
        if ($item['class_id']) {
            $class_info         = $ShopGoodsClassModel->where('id', '=', $item['class_id'])->find();
            $item['class_name'] = $class_info['name'];
        }

        if (!$is_admin) {
            //api处理文件
            if ($item['image']) $item['image'] = cmf_get_asset_url($item['image']);

            if ($item['images']) $item['images'] = $this->getImagesUrl($item['images']);


        } else {
            //admin处理文件
            if ($item['images']) $item['images'] = $this->getParams($item['images']);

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
        if ($params['images']) $params['images'] = $this->setParams($params['images']);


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
        if ($params['images']) $params['images'] = $this->setParams($params['images']);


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
        $ShopGoodsModel = new \initmodel\ShopGoodsModel(); //商品管理  (ps:InitModel)
        $item           = $this->get_find(["id" => $params["id"]]);

        if ($params['class_id']) $params['search_class_id'] = $params['class_id'];
        if ($params['second_class_id']) $params['search_class_id'] = $params['second_class_id'];


        if (!empty($params["id"])) {
            //如传入id,根据id编辑数据
            $params["update_time"] = time();
            $result                = $ShopGoodsModel->strict(false)->update($params);
            if ($result) $result = $params["id"];
        } elseif (!empty($map)) {
            //传入where条件,根据条件更新数据
            $params["update_time"] = time();
            $result                = $ShopGoodsModel->where($map)->strict(false)->update($params);
            if ($result) $result = $params["id"];
        } else {
            //无更新条件则添加数据
            $params["create_time"] = time();
            $result                = $ShopGoodsModel->strict(false)->insert($params, true);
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
        $ShopGoodsModel = new \initmodel\ShopGoodsModel(); //商品管理  (ps:InitModel)
        $item           = $this->get_find(["id" => $params["id"]]);


        if (!empty($params["id"])) {
            //如传入id,根据id编辑数据
            $params["update_time"] = time();
            $result                = $ShopGoodsModel->strict(false)->update($params);
            if ($result) $result = $params["id"];
        } elseif (!empty($map)) {
            //传入where条件,根据条件更新数据
            $params["update_time"] = time();
            $result                = $ShopGoodsModel->where($map)->strict(false)->update($params);
            if ($result) $result = $params["id"];
        } else {
            //无更新条件则添加数据
            $params["create_time"] = time();
            $result                = $ShopGoodsModel->strict(false)->insert($params, true);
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
        $ShopGoodsModel = new \initmodel\ShopGoodsModel(); //商品管理  (ps:InitModel)


        if ($type == 1) $result = $ShopGoodsModel->destroy($id);//软删除 数据表字段必须有delete_time
        if ($type == 2) $result = $ShopGoodsModel->destroy($id, true);//真实删除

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
        $ShopGoodsModel = new \initmodel\ShopGoodsModel(); //商品管理  (ps:InitModel)

        $where   = [];
        $where[] = ["id", "in", $id];//$id 为数组


        $params["update_time"] = time();
        $result                = $ShopGoodsModel->where($where)->strict(false)->update($params);//修改状态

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
        $ShopGoodsModel = new \initmodel\ShopGoodsModel(); //商品管理   (ps:InitModel)

        foreach ($list_order as $k => $v) {
            $where   = [];
            $where[] = ["id", "=", $k];
            $result  = $ShopGoodsModel->where($where)->strict(false)->update(["list_order" => $v, "update_time" => time()]);//排序
        }

        return $result;
    }


}
