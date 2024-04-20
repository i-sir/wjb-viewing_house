<?php

namespace app\admin\controller;


/**
 * @adminMenuRoot(
 *     "name"                =>"ShopOrder",
 *     "controller_name"     =>"ShopOrder",
 *     "table_name"          =>"shop_order",
 *     "action"              =>"default",
 *     "parent"              =>"",
 *     "display"             => true,
 *     "order"               => 10000,
 *     "icon"                =>"none",
 *     "remark"              =>"订单管理",
 *     "author"              =>"",
 *     "create_time"         =>"2023-09-29 09:57:21",
 *     "version"             =>"1.0",
 *     "use"                 => new \app\admin\controller\ShopOrderController();
 * )
 */


use api\wxapp\controller\WeChatController;
use think\facade\Cache;
use think\facade\Db;


class ShopOrderController extends BaseController
{


    public function initialize()
    {
        //订单管理

        parent::initialize();

        //$this->params  =  $this->request->param();
        //$this->assign("params",$this->params);


        //处理 get参数
        $get              = $this->request->get();
        $this->params_url = '';
        foreach ($get as $k => $v) {
            $this->params_url .= '&' . $k . '=' . $v;
        }
        $this->params_url = substr_replace($this->params_url, '?', 0, 1);

        //所有参数 赋值
        $params = $this->request->param();
        foreach ($params as $k => $v) {
            $this->assign($k, $v);
        }
        $this->assign("excel", $params);//导出使用


    }

    //检测是否有新订单
    public function order_notification()
    {
        $result = Cache::get('order_notification_admin');
        if (empty($result)) $this->error('无通知');
        Cache::delete('order_notification_admin');
        $this->success('有通知');
    }

    /**
     * 展示
     * @adminMenu(
     *     'name'   => 'ShopOrder',
     *     'parent' => 'default',
     *     'display'=> true,
     *     'hasView'=> true,
     *     'order'  => 10000,
     *     'icon'   => '',
     *     'remark' => '订单管理',
     *     'param'  => ''
     * )
     */
    public function index()
    {
        $params         = $this->request->param();
        $ShopOrderInit  = new \init\ShopOrderInit();//订单管理
        $ShopOrderModel = new \initmodel\ShopOrderModel();//订单管理


        $where = [];
        if ($params['name']) $where[] = ['order_num', 'like', "%{$params['name']}%"];
        if ($params['order_num']) $where[] = ['order_num', 'like', "%{$params['order_num']}%"];
        if ($params['goods_name']) $where[] = ['goods_name', '=', $params['goods_name']];
        if ($params['status']) $where[] = ['status', '=', $params['status']];
        if ($params['order_date']) {
            $order_date_arr = explode(' - ', $params['order_date']);
            $where[]        = $this->getBetweenTime($order_date_arr[0], $order_date_arr[1]);
        }
        //if (empty($params['status'])) $where[] = ['status', 'in', [2, 3]];


        $result = $ShopOrderInit->get_list_paginate($where, 'id desc', $params, true);


        $this->assign("list", $result);
        $this->assign('page', $result->render());//单独提取分页出来


        //数据统计
        $status_arr = $ShopOrderInit->status;
        $count      = [];
        foreach ($status_arr as $key => $status) {
            $map                    = [];
            $map[]                  = ['status', '=', $key];
            $count[$key]['count']   = $ShopOrderModel->where($map)->count();
            $count[$key]['key']     = $key;
            $count[$key]['name']    = $status;
            $count[$key]['is_ture'] = false;
            if ($params['status'] == $key) $count[$key]['is_ture'] = true;
        }


        $this->assign('count', $count);


        return $this->fetch();
    }

    //编辑详情
    public function edit()
    {
        $params        = $this->request->param();
        $ShopOrderInit = new \init\ShopOrderInit();//订单管理


        $where   = [];
        $where[] = ['id', '=', $params['id']];
        $result  = $ShopOrderInit->get_find($where, [], true);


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
        $params        = $this->request->param();
        $ShopOrderInit = new \init\ShopOrderInit();//订单管理


        $result = $ShopOrderInit->admin_edit_post($params);
        if (empty($result)) $this->error('失败请重试');


        $this->success("保存成功", 'index' . $this->params_url);
    }


    //修改备注
    public function setRemark()
    {
        $params        = $this->request->param();
        $ShopOrderInit = new \init\ShopOrderInit();//订单管理

        $result = $ShopOrderInit->admin_edit_post($params);
        if (empty($result)) $this->error('失败请重试');

        $this->success("保存成功", 'index' . $this->params_url);
    }


    //添加
    public function add()
    {
        return $this->fetch();
    }


    //添加提交
    public function add_post()
    {
        $params        = $this->request->param();
        $ShopOrderInit = new \init\ShopOrderInit();//订单管理


        $result = $ShopOrderInit->admin_edit_post($params);
        if (empty($result)) $this->error('失败请重试');


        $this->success("保存成功", 'index' . $this->params_url);
    }


    //查看详情
    public function details()
    {
        $params        = $this->request->param();
        $ShopOrderInit = new \init\ShopOrderInit();//订单管理


        $where   = [];
        $where[] = ['id', '=', $params['id']];
        $result  = $ShopOrderInit->get_find($where);


        if (empty($result)) $this->error("暂无数据");


        $toArray = $result->toArray();
        foreach ($toArray as $k => $v) {
            $this->assign($k, $v);
        }


        return $this->fetch();
    }


    //发货
    public function send()
    {
        $params        = $this->request->param();
        $ShopOrderInit = new \init\ShopOrderInit();//订单管理
        $where         = [];
        $where[]       = ['id', '=', $params['id']];
        $result        = $ShopOrderInit->get_find($where);
        if (empty($result)) $this->error("暂无数据");
        $toArray = $result->toArray();
        foreach ($toArray as $k => $v) {
            $this->assign($k, $v);
        }

        //快递公司
        $express = Db::name('express')->select();
        $this->assign('express', $express);

        return $this->fetch();
    }

    //发货提交
    public function send_post()
    {
        $ShopOrderInit = new \init\ShopOrderInit();//订单管理

        $params = $this->request->param();
        $info   = $ShopOrderInit->get_find(['id' => $params['id']]);
        if (empty($info)) $this->error('订单信息错误');

        //快递信息
        //$express_info = Db::name('express')->find($params['exp_id']);

        //更改订单信息
        //        $params['exp_name']  = $express_info['name'];//快递名称
        $params['status']    = 4;
        $params['send_time'] = time();


        //自动收货时间
        $automatic_receipt              = cmf_config('automatic_receipt');
        $params['auto_accomplish_time'] = time() + $automatic_receipt * 86400;

        $ShopOrderInit->edit_post($params);


        //微信支付&发货
        //        if ($info['pay_type']) {
        //            //发货
        //            $openid = $info['openid'];
        //            $WeChat = new \plugins\weipay\lib\WeChatPlugin();
        //            $res    = $WeChat->uploadShippingInfo($info['pay_order_num'], $openid, '订单发货', 1, $express_info['abbr'], $exp_num, $phone);
        //            if ($res['code'] != 1) Log::write('uploadShippingInfo-' . $res['msg'], $info['pay_order_num']);
        //        }


        // 发送订阅消息
        $WeChat     = new WeChatController();
        $templateId = 'Qq8AdEvte8s_HjfedaH3SBf8Yq9-SAkEr7-am3Vm8Hk';
        $send_date  = [
            'character_string1' => ['value' => $info['order_num']],
            'time2'             => ['value' => date('Y-m-d H:i:s', $info['create_time'])],
            'thing3'            => ['value' => '订单配送中'],
        ];
        $result     = $WeChat->sendSubscribeMessage($info['openid'], $templateId, $send_date);


        $this->success('发货成功');
    }


    //删除
    public function delete()
    {
        $params        = $this->request->param();
        $ShopOrderInit = new \init\ShopOrderInit();//订单管理


        $where = [];
        if ($params['id']) $where[] = ['id', '=', $params['id']];
        if (empty($params['id'])) {
            $ids     = $this->request->param('ids/a');
            $where[] = ['id', 'in', $ids];
        }


        $result = $ShopOrderInit->delete_post($where);
        if (empty($result)) $this->error('失败请重试');


        $this->success("删除成功", 'index' . $this->params_url);
    }


    //修改推荐
    public function recommend_post()
    {
        $params        = $this->request->param();
        $is_recommend  = $this->request->param('is_recommend');
        $ShopOrderInit = new \init\ShopOrderInit();//订单管理


        $id = $this->request->param('id/a');
        if (empty($id)) $id = $this->request->param('ids/a');


        $result = $ShopOrderInit->recommend_post($id, $is_recommend);
        if (empty($result)) $this->error('失败请重试');


        $this->success("保存成功", 'index' . $this->params_url);
    }


    //修改状态
    public function status_post()
    {
        $params        = $this->request->param();
        $status        = $this->request->param('status');
        $ShopOrderInit = new \init\ShopOrderInit();//订单管理


        $id = $this->request->param('id/a');


        if (empty($id)) $id = $this->request->param('ids/a');
        if (empty($id) || $status == '') $this->error('参数错误');


        $result = $ShopOrderInit->status_post($id, $status);
        if (empty($result)) $this->error('失败请重试');


        $this->success("保存成功", 'index' . $this->params_url);
    }


    //更新排序
    public function list_order_post()
    {
        $params        = $this->request->param('list_order/a');
        $ShopOrderInit = new \init\ShopOrderInit();//订单管理


        $result = $ShopOrderInit->list_order_post($params);
        if (empty($result)) $this->error('失败请重试');


        $this->success("保存成功", 'index' . $this->params_url);
    }

}
