<?php

namespace app\admin\controller;

use think\facade\Db;

/**
 * @adminMenuRoot(
 *     'name'   =>'Member',
 *     'action' =>'default',
 *     'parent' =>'',
 *     'display'=> true,
 *     'order'  => 10000,
 *     'icon'   =>'cogs',
 *     'remark' =>'会员管理',
 * )
 */
class MemberController extends BaseController
{


    public function initialize()
    {

        //会员管理

        parent::initialize();


        $params = $this->request->param();
        foreach ($params as $k => $v) {
            $this->assign($k, $v);
        }

    }


    /**
     * 展示
     * @adminMenu(
     *     'name'   => 'Member',
     *     'parent' => 'default',
     *     'display'=> true,
     *     'hasView'=> true,
     *     'order'  => 10000,
     *     'icon'   => '',
     *     'remark' => '会员管理',
     *     'param'  => ''
     * )
     */
    public function index()
    {
        $params     = $this->request->param();
        $MemberInit = new \init\MemberInit();//会员管理

        $this->assign("excel", $params);//导出使用


        $where = [];
        if ($params['name']) $where[] = ['nickname|phone', 'like', "%" . $params['name'] . "%"];
        $result = $MemberInit->get_list_paginate($where, "id desc", $params, true);

        $this->assign("list", $result);
        $this->assign('page', $result->render());//单独提取分页出来


        return $this->fetch();
    }


    //编辑详情
    public function edit()
    {
        $id         = $this->request->param('id');
        $MemberInit = new \init\MemberInit();//会员管理


        $where   = [];
        $where[] = ['id', '=', $id];
        $result  = $MemberInit->get_find($where);


        if (empty($result)) $this->error("暂无数据");

        $toArray = $result->toArray();
        foreach ($toArray as $k => $v) {
            $this->assign($k, $v);
        }

        return $this->fetch();
    }


    //提交编辑
    public function edit_post()
    {
        $params     = $this->request->param();
        $MemberInit = new \init\MemberInit();//会员管理


        $result = $MemberInit->edit_post($params);
        if (empty($result)) $this->error('失败请重试');


        $this->success("保存成功", 'index');
    }


    //添加
    public function add()
    {
        return $this->fetch();
    }


    //添加提交
    public function add_post()
    {
        $params     = $this->request->param();
        $MemberInit = new \init\MemberInit();//会员管理


        $result = $MemberInit->edit_post($params);
        if (empty($result)) $this->error('失败请重试');


        $this->success("保存成功", 'index');
    }


    //查看详情
    public function find()
    {
        $id         = $this->request->param('id');
        $MemberInit = new \init\MemberInit();//会员管理


        $where   = [];
        $where[] = ['id', '=', $id];
        $result  = $MemberInit->get_find($where);


        if (empty($result)) $this->error("暂无数据");


        $toArray = $result->toArray();
        foreach ($toArray as $k => $v) {
            $this->assign($k, $v);
        }


        return $this->fetch();
    }


    //删除
    public function delete()
    {
        $id         = $this->request->param('id/a');
        $MemberInit = new \init\MemberInit();//会员管理

        if (empty($id)) $id = $this->request->param('ids/a');


        $result = $MemberInit->delete_post($id);
        if (empty($result)) $this->error('失败请重试');


        $this->success("删除成功");
    }


    //更新排序
    public function list_order_post()
    {
        $params     = $this->request->param('list_order/a');
        $MemberInit = new \init\MemberInit();//会员管理


        $result = $MemberInit->list_order_post($params);
        if (empty($result)) $this->error('失败请重试');


        $this->success("保存成功");
    }

    //更改状态
    public function batch_post()
    {
        $params     = $this->request->param();
        $MemberInit = new \init\MemberInit();//会员管理


        $id = $this->request->param("id/a");
        if (empty($id)) $id = $this->request->param("ids/a");

        $result = $MemberInit->batch_post($id,$params);
        if (empty($result)) $this->error('失败请重试');


        $this->success("保存成功", 'index');
    }

    /******************************************   余额操作 & 积分操作  ********************************************************/
    //操作 积分 或余额
    public function operate()
    {
        $params = $this->request->param();
        foreach ($params as $k => $v) {
            $this->assign($k, $v);
        }
        return $this->fetch();
    }

    //提交
    public function operate_post()
    {
        $MemberModel       = new \initmodel\MemberModel();//用户管理
        $params            = $this->request->param();
        $member            = $MemberModel->where('id', '=', $params['id'])->find();
        $admin_id_and_name = cmf_get_current_admin_id() . '-' . session('name');//管理员信息


        if ($params['operate_type'] == 1) {
            //余额

            if ($params['type'] == 1) {
                //增加
                $remark = "操作人[{$admin_id_and_name}];操作说明[{$params['content']}];操作类型[增加用户余额];";//管理备注
                $MemberModel->inc_balance($params['id'], $params['price'], $params['content'], $remark, 0, cmf_order_sn(6), 100);
            }

            if ($params['type'] == 2) {
                //扣除
                if ($member['balance'] < $params['price']) $this->error('请输入正确金额');
                $remark = "操作人[{$admin_id_and_name}];操作说明[{$params['content']}];操作类型[扣除用户余额];";//管理备注
                $MemberModel->dec_balance($params['id'], $params['price'], $params['content'], $remark, 0, cmf_order_sn(6), 100);
            }
        }


        if ($params['operate_type'] == 2) {
            //积分

            if ($params['type'] == 1) {
                //增加
                $remark = "操作人[{$admin_id_and_name}];操作说明[{$params['content']}];操作类型[增加用户积分];";//管理备注
                $MemberModel->inc_jifen($params['id'], $params['price'], $params['content'], $remark, 0, cmf_order_sn(6), 100);
            }

            if ($params['type'] == 2) {
                //扣除
                if ($member['jifen'] < $params['price']) $this->error('请输入正确金额');
                $remark = "操作人[{$admin_id_and_name}];操作说明[{$params['content']}];操作类型[扣除用户积分];";//管理备注
                $MemberModel->dec_jifen($params['id'], $params['price'], $params['content'], $remark, 0, cmf_order_sn(6), 100);
            }
        }

        $this->success('操作成功');
    }


    //编辑详情
    public function log()
    {
        $params = $this->request->param();
        foreach ($params as $k => $v) {
            $this->assign($k, $v);
        }

        //数据库
        if ($params['type'] == 1) $name = 'member_balance';
        if ($params['type'] == 2) $name = 'member_jifen';
        if (empty($params['type'])) $name = 'member_balance';

        if ($name == 'member_balance') {
            $this->assign('type', 1);
            $this->assign('type1', 'class="active"');
        }
        if ($name == 'member_jifen') {
            $this->assign('type', 2);
            $this->assign('type2', 'class="active"');
        }


        //筛选条件
        $map   = [];
        $map[] = ['user_id', '=', $params['user_id']];
        $map[] = $this->getBetweenTime($params['beginTime'], $params['endTime']);
        if ($params['name']) $map[] = ['content', 'like', '%' . $params['name'] . '%'];

        $type   = [1 => '收入', 2 => '支出'];
        $result = Db::name($name)
            ->where($map)
            ->order('id desc')
            ->paginate(['list_rows' => 15, 'query' => $params])
            ->each(function ($item, $key) use ($type) {

                $item['type_name'] = $type[$item['type']];

                return $item;
            });


        $this->assign("list", $result);
        $this->assign('page', $result->render());//单独提取分页出来

        return $this->fetch();
    }


    public function children()
    {
        $params     = $this->request->param();
        $MemberInit = new \init\MemberInit();//会员管理

        $where = [];
        if ($params['pid']) {
            $where[] = ['pid', '=', $params['pid']];
            $this->assign("pid", $params['pid']);
        }

        $result = $MemberInit->get_list_paginate($params, $where);


        $this->assign("list", $result);
        $this->assign('page', $result->render());//单独提取分页出来


        return $this->fetch();
    }

}
