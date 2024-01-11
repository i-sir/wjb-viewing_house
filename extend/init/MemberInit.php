<?php

namespace init;


/**
 * @Init(
 *     "name"            =>"Member",
 *     "table_name"      =>"Member",
 *     "model_name"      =>"MemberModel",
 *     "remark"          =>"用户管理",
 *     "author"          =>"",
 *     "create_time"     =>"2023-12-13 10:57:08",
 *     "version"         =>"1.0",
 *     "use"             => new \init\MemberInit();
 * )
 */
class MemberInit extends Base
{
    public $findField = '*';
    public $listField = '*';

    /**
     * 获取微信昵称
     * @return void
     */
    public function get_member_wx_nickname()
    {
        $MemberModel = new \initmodel\MemberModel();//用户管理
        $max_id      = $MemberModel->max('id');
        return '微信用户_' . ($max_id + 1);
    }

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
        $MemberModel = new \initmodel\MemberModel(); //会员管理  (ps:InitModel)

        $result = $MemberModel
            ->where($where)
            ->order($order)
            ->field($this->listField)
            ->limit($params['limit'] ?? 10000)
            ->select()
            ->each(function ($item, $key) use ($params, $is_admin) {

                if ($params['is_export']) {
                    //导出数据处理
                    $item['create_time'] = date('Y-m-d H:i:s', $item['create_time']);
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
    public function get_list_paginate($where = [], $order = 'id desc', $params = [], $is_admin = false)
    {
        $MemberModel = new \initmodel\MemberModel(); //会员管理  (ps:InitModel)

        $result = $MemberModel
            ->where($where)
            ->order($order)
            ->field($this->listField)
            ->paginate(['list_rows' => $params['page_size'] ?? 15, 'query' => $params])
            ->each(function ($item, $key) use ($params, $is_admin) {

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
        $MemberModel = new \initmodel\MemberModel(); //会员管理  (ps:InitModel)
        $item        = $MemberModel->where($where)->field($this->findField)->find();

        if (empty($item)) return false;


        //公共处理数据
        if ($item['avatar']) $item['avatar'] = cmf_get_asset_url($item['avatar']);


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
        $MemberModel = new \initmodel\MemberModel(); //会员管理  (ps:InitModel)
        $item        = $this->get_find(['id' => $params['id']]);

        //密码
        if ($params['pass']) $params['pass'] = cmf_password($params['pass']);
        if (empty($params['pass'])) unset($params['pass']);

        //用户基本信息生成
        $params['nickname'] = $this->get_member_wx_nickname();
        $params['avatar']   = cmf_config('app_logo');
        $params['openid']   = sha1(md5($params['phone'] . cmf_random_string(16, 3)));


        if (!empty($params['id'])) {
            //检测,如果手机号发生变化,手机号是否已经存在问题
            if ($item['phone'] != $params['phone']) {
                $member_info = $MemberModel->where('phone', '=', $params['phone'])->find();
                if (!empty($member_info)) $this->error('手机号已经存在');
            }

            //编辑
            $params['update_time'] = time();
            $result                = $MemberModel->strict(false)->update($params);
            if ($result) $result = $params['id'];
        } else {

            //检测手机号是否已经存在
            $map      = [];
            $map[]    = ['phone', '=', $params['phone']];
            $is_phone = $MemberModel->where($map)->count();
            if ($is_phone) $this->error('手机号已存在!');


            //如密码为空,生成一个默认密码
            if (empty($params['pass'])) $params['pass'] = cmf_password($params['phone']);


            //添加
            $params['create_time'] = time();
            $result                = $MemberModel->strict(false)->insert($params, true);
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
        $MemberModel = new \initmodel\MemberModel(); //会员管理  (ps:InitModel)
        $item        = $this->get_find(['id' => $params['id']]);


        if (!empty($params['id'])) {
            //编辑
            $params['update_time'] = time();
            $result                = $MemberModel->strict(false)->update($params);
            if ($result) $result = $params['id'];
        } else {
            //添加
            $params['create_time'] = time();
            $result                = $MemberModel->strict(false)->insert($params, true);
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
        $MemberModel = new \initmodel\MemberModel(); //会员管理  (ps:InitModel)

        if ($type == 1) $result = $MemberModel->destroy($id);//软删除 数据表字段必须有delete_time
        if ($type == 2) $result = $MemberModel->destroy($id, true);//真实删除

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
        $MemberModel = new \initmodel\MemberModel(); //会员管理  (ps:InitModel)

        if ($type == 1) $result = $MemberModel->where($where)->delete();//真实删除
        if ($type == 2) $result = $MemberModel->where($where)->strict(false)->update(['delete_time' => time()]);//软删除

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
        $MemberModel = new \initmodel\MemberModel(); //会员管理  (ps:InitModel)

        $where   = [];
        $where[] = ['id', 'in', $id];//$id 为数组

        $params['update_time'] = time();
        $result                = $MemberModel->where($where)->strict(false)->update($params);//修改状态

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
        $MemberModel = new \initmodel\MemberModel(); //会员管理  (ps:InitModel)

        foreach ($list_order as $k => $v) {
            $where   = [];
            $where[] = ['id', '=', $k];
            $result  = $MemberModel->where($where)->strict(false)->update(['list_order' => $v, 'update_time' => time()]);//排序
        }

        return $result;
    }


}