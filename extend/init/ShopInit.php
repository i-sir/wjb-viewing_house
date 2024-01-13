<?php

namespace init;


/**
 * @Init(
 *     "name"            =>"Shop",
 *     "table_name"      =>"shop",
 *     "model_name"      =>"ShopModel",
 *     "remark"          =>"店铺管理",
 *     "author"          =>"",
 *     "create_time"     =>"2024-01-12 17:39:20",
 *     "version"         =>"1.0",
 *     "use"             => new \init\ShopInit();
 * )
 */

use think\facade\Db;


class ShopInit extends Base
{

    public $type         = [1 => '美食商家', 2 => '平台商家 '];//类型
    public $is_recommend = [1 => '是', 2 => '否'];//首页推荐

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
        $ShopModel = new \initmodel\ShopModel(); //店铺管理  (ps:InitModel)

        $result = $ShopModel
            ->where($where)
            ->order($order)
            ->field($params['field'] ?? $this->findField)
            ->limit($params["limit"] ?? 10000)
            ->select()
            ->each(function ($item, $key) use ($params) {

                //处理数据
                $item['type_text']         = $this->type[$item['type']];//类型
                $item['is_recommend_text'] = $this->is_recommend[$item['is_recommend']];//首页推荐


                //图片
                if ($item['images']) $item['images'] = $this->getImagesUrl($item['images']);
                if ($item['logo_image']) $item['logo_image'] = cmf_get_asset_url($item['logo_image']);


                //显示距离/km
                if (empty($item['distance'])) $item['distance'] = '0km';
                if ($item['distance']) $item['distance'] = round($item['distance'] / 1000, 2) . 'km';


                if ($item['tag']) $item['tag'] = $this->getParams($item['tag']);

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
     * @param $order    排序
     * @param $params   扩充参数
     * @param $is_admin 访问类型
     * @return mixed
     */
    public function get_list_paginate($where = [], $order = "id desc", $params = [], $is_admin = false)
    {
        $ShopModel = new \initmodel\ShopModel(); //店铺管理  (ps:InitModel)


        $result = $ShopModel
            ->where($where)
            ->order($order)
            ->field($params['field'] ?? $this->findField)
            ->paginate(["list_rows" => $params["page_size"] ?? 15, "query" => $params])
            ->each(function ($item, $key) use ($params) {


                //处理数据
                $item['type_text']         = $this->type[$item['type']];//类型
                $item['is_recommend_text'] = $this->is_recommend[$item['is_recommend']];//首页推荐


                //图片
                if ($item['images']) $item['images'] = $this->getImagesUrl($item['images']);
                if ($item['logo_image']) $item['logo_image'] = cmf_get_asset_url($item['logo_image']);


                //显示距离/km
                if (empty($item['distance'])) $item['distance'] = '0km';
                if ($item['distance']) $item['distance'] = round($item['distance'] / 1000, 2) . 'km';


                if ($item['tag']) $item['tag'] = $this->getParams($item['tag']);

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
        $ShopModel = new \initmodel\ShopModel(); //店铺管理  (ps:InitModel)


        $item = $ShopModel->where($where)->field($params['field'] ?? $this->findField)->find();

        if (empty($item)) return false;


        //公共处理数据
        if ($item['content']) $item['content'] = htmlspecialchars_decode(cmf_replace_content_file_url($item['content']));


        //处理数据
        $item['type_text']         = $this->type[$item['type']];//类型
        $item['is_recommend_text'] = $this->is_recommend[$item['is_recommend']];//首页推荐


        if (!$is_admin) {
            //api处理文件


            //图片
            if ($item['images']) $item['images'] = $this->getImagesUrl($item['images']);
            if ($item['logo_image']) $item['logo_image'] = cmf_get_asset_url($item['logo_image']);


            //显示距离/km
            if (empty($item['distance'])) $item['distance'] = '0km';
            if ($item['distance']) $item['distance'] = round($item['distance'] / 1000, 2) . 'km';


            if ($item['tag']) $item['tag'] = $this->getParams($item['tag']);


        } else {
            //admin处理文件
            if ($item['images']) $item['images'] = $this->getParams($item['images']);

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
        if ($params['images']) $params['images'] = $this->setParams($params['images']);


        $result = $this->edit_post($params);//api提交

        return $result;
    }


    /**
     * 后台  编辑&添加
     * @param $model  类
     * @param $params 参数
     * @param $map    where条件
     * @return void
     */
    public function admin_edit_post($params = [], $map = [])
    {
        $result = false;

        //处理共同数据
        if ($params['images']) $params['images'] = $this->setParams($params['images']);


        $result = $this->edit_post($params, $map);//admin提交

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
        $ShopModel = new \initmodel\ShopModel(); //店铺管理  (ps:InitModel)
        $item      = $this->get_find(["id" => $params["id"]]);


        $lnglat            = explode(',', $params['lnglat']);
        $params['lng']     = $lnglat[0];
        $params['lat']     = $lnglat[1];
        $params['p_name']  = Db::name('region')->where(['code' => $params['province']])->value('name');
        $params['c_name']  = Db::name('region')->where(['code' => $params['city']])->value('name');
        $params['co_name'] = Db::name('region')->where(['code' => $params['county']])->value('name');


        if (!empty($params["id"])) {
            //编辑
            $params["update_time"] = time();
            $result                = $ShopModel->strict(false)->update($params);
            if ($result) $result = $params["id"];
        } elseif ($map) {
            //编辑
            $params["update_time"] = time();
            $result                = $ShopModel->where($map)->strict(false)->update($params);
            if ($result) $result = $params["id"];
        } else {
            //添加
            $params["create_time"] = time();
            $result                = $ShopModel->strict(false)->insert($params, true);
        }

        return $result;
    }


    /**
     * 提交(副本,无任何操作) 编辑&添加
     * @param $params
     * @return void
     */
    public function edit_post_two($params)
    {
        $ShopModel = new \initmodel\ShopModel(); //店铺管理  (ps:InitModel)
        $item      = $this->get_find(["id" => $params["id"]]);


        if (!empty($params["id"])) {
            //编辑
            $params["update_time"] = time();
            $result                = $ShopModel->strict(false)->update($params);
            if ($result) $result = $params["id"];
        } else {
            //添加
            $params["create_time"] = time();
            $result                = $ShopModel->strict(false)->insert($params, true);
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
        $ShopModel = new \initmodel\ShopModel(); //店铺管理  (ps:InitModel)


        if ($type == 1) $result = $ShopModel->destroy($id);//软删除 数据表字段必须有delete_time
        if ($type == 2) $result = $ShopModel->destroy($id, true);//真实删除

        return $result;
    }


    /**
     * 删除数据 版本1.0不用了
     * @param $where     where 条件
     * @param $type      1真实删除 2软删除
     * @param $params    扩充参数
     * @return void
     */
    public function delete_post_v1($where, $type = 1, $params = [])
    {
        $ShopModel = new \initmodel\ShopModel(); //店铺管理  (ps:InitModel)

        if ($type == 1) $result = $ShopModel->where($where)->delete();//真实删除

        if ($type == 2) $result = $ShopModel->where($where)->strict(false)->update(["delete_time" => time()]);//软删除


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
        $ShopModel = new \initmodel\ShopModel(); //店铺管理  (ps:InitModel)

        $where   = [];
        $where[] = ["id", "in", $id];//$id 为数组


        $params["update_time"] = time();
        $result                = $ShopModel->where($where)->strict(false)->update($params);//修改状态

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
        $ShopModel = new \initmodel\ShopModel(); //店铺管理   (ps:InitModel)

        foreach ($list_order as $k => $v) {
            $where   = [];
            $where[] = ["id", "=", $k];
            $result  = $ShopModel->where($where)->strict(false)->update(["list_order" => $v, "update_time" => time()]);//排序
        }

        return $result;
    }


}
