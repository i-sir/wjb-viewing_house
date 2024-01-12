<?php

namespace api\wxapp\controller;

/**
 * @ApiController(
 *     "name"                    =>"MemberRecharge",
 *     "controller_name"         =>"MemberRecharge",
 *     "table_name"              =>"member_recharge",
 *     "remark"                  =>"充值管理"
 *     "api_url"                 =>"/api/wxapp/member_recharge/index",
 *     "author"                  =>"",
 *     "create_time"             =>"2023-12-24 10:59:38",
 *     "version"                 =>"1.0",
 *     "use"                     => new \api\wxapp\controller\MemberRechargeController();
 *     "test_environment"        =>"http://viewing.site:41113/api/wxapp/member_recharge/index",
 *     "official_environment"    =>"https://kf169.aulod.com/api/wxapp/member_recharge/index",
 * )
 */


use think\facade\Db;
use think\facade\Log;
use think\facade\Cache;


error_reporting(0);


class MemberRechargeController extends AuthController
{


    public function initialize()
    {
        //充值管理

        parent::initialize();
    }


    /**
     * 默认接口
     * /api/wxapp/member_recharge/index
     * https://kf169.aulod.com/api/wxapp/member_recharge/index
     */
    public function index()
    {
        $this->success('充值管理-接口请求成功');
    }


    /**
     * 充值管理列表
     * @OA\Post(
     *     tags={"充值管理"},
     *     path="/wxapp/member_recharge/find_recharge_list",
     *
     *
     *
     *     @OA\Parameter(
     *         name="keyword",
     *         in="query",
     *         description="(选填)关键字搜索",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *
     *    @OA\Parameter(
     *         name="openid",
     *         in="header",
     *         description="openid",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     *
     *
     *   test_environment: http://viewing.site:41113/api/wxapp/member_recharge/find_recharge_list
     *   official_environment: https://kf169.aulod.com/api/wxapp/member_recharge/find_recharge_list
     *
     */
    public function find_recharge_list()
    {
        $MemberRechargeInit = new \init\MemberRechargeInit();//充值管理   (ps:InitController)
        $params             = $this->request->param();

        $where   = [];
        $where[] = ['id', '>', 0];
        $result  = $MemberRechargeInit->get_list($where, "list_order", $params);
        if (empty($result)) $this->error("暂无信息!");

        $this->success("请求成功!", $result);
    }


    /**
     * 下单
     * @OA\Post(
     *     tags={"充值管理"},
     *     path="/wxapp/member_recharge/add_order",
     *
     *
     *
     *     @OA\Parameter(
     *         name="recharge_id",
     *         in="query",
     *         description="充值id",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *     @OA\Parameter(
     *         name="balance",
     *         in="query",
     *         description="充值金额 二选一",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *
     *    @OA\Parameter(
     *         name="openid",
     *         in="header",
     *         description="openid",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     *
     *
     *   test_environment: http://viewing.site:41113/api/wxapp/member_recharge/add_order
     *   official_environment: https://kf169.aulod.com/api/wxapp/member_recharge/add_order
     *
     */
    public function add_order()
    {
        $MemberRechargeOrderInit = new \init\MemberRechargeOrderInit();//充值记录    (ps:InitController)
        $MemberRechargeInit      = new \init\MemberRechargeInit();//充值管理   (ps:InitController)

        $params            = $this->request->param();
        $params["user_id"] = $this->user_id;
        $params["openid"]  = $this->openid;

        //根据充值id查询出充值信息
        if ($params['recharge_id']) {
            $map           = [];
            $map[]         = ['id', '=', $params['recharge_id']];
            $recharge_info = $MemberRechargeInit->get_find($map);
            if (empty($recharge_info)) $this->error('信息错误!!');
            $params['balance'] = $recharge_info['balance'];
            $params['amount']  = $recharge_info['price'];
        }

        //自定义金额充值
        if ($params['balance']) $params['amount'] = $params['balance'];


        //生成订单基本信息
        $params['order_num'] = $this->get_order_num('member_recharge_order');


        $result = $MemberRechargeOrderInit->api_edit_post($params);
        if (empty($result)) $this->error("失败请重试");


        $this->success('下单成功', ['order_num' => $params['order_num']]);
    }


    /**
     * 获取卡详情
     * @OA\Post(
     *     tags={"充值管理"},
     *     path="/wxapp/member_recharge/find_block",
     *
     *
     *
     *     @OA\Parameter(
     *         name="code",
     *         in="query",
     *         description="code",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *
     *    @OA\Parameter(
     *         name="openid",
     *         in="header",
     *         description="openid",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     *
     *
     *   test_environment: http://viewing.site:41113/api/wxapp/member_recharge/find_block
     *   official_environment: https://kf169.aulod.com/api/wxapp/member_recharge/find_block
     *
     */
    public function find_block()
    {
        $MemberRechargeBlockInit = new \init\MemberRechargeBlockInit();//充值卡管理    (ps:InitController)

        $params            = $this->request->param();
        $params["user_id"] = $this->user_id;

        $where   = [];
        $where[] = ["code", "=", $params["code"]];

        $result = $MemberRechargeBlockInit->get_find($where, $params);
        if (empty($result)) $this->error("暂无数据");

        $this->success("详情数据", $result);
    }


    /**
     * 绑定卡
     * @OA\Post(
     *     tags={"充值管理"},
     *     path="/wxapp/member_recharge/use_bind",
     *
     *
     *
     *     @OA\Parameter(
     *         name="code",
     *         in="query",
     *         description="code",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *
     *    @OA\Parameter(
     *         name="openid",
     *         in="header",
     *         description="openid",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     *
     *
     *   test_environment: http://viewing.site:41113/api/wxapp/member_recharge/use_bind
     *   official_environment: https://kf169.aulod.com/api/wxapp/member_recharge/use_bind
     *
     */
    public function use_bind()
    {
        $this->checkAuth();
        $MemberRechargeBlockModel = new \initmodel\MemberRechargeBlockModel(); //充值卡管理   (ps:InitModel)
        $MemberModel              = new \initmodel\MemberModel(); //用户管理   (ps:InitModel)


        $params            = $this->request->param();
        $params["user_id"] = $this->user_id;

        $map   = [];
        $map[] = ['code', '=', $params['code']];
        $block = $MemberRechargeBlockModel->where($map)->find();


        //检测卡是否已经兑换  检测卡是否禁用   检测卡是否过期
        if ($block['status'] != 10 || $block['end_time'] < time()) $this->error('非法操作!');


        //更改兑换卡状态-已绑定
        $result = $MemberRechargeBlockModel->where($map)->update([
            'status'      => 15,
            'user_id'     => $this->user_id,
            'bind_time'   => time(),
            'update_time' => time(),
        ]);


        if (empty($result)) $this->error("失败请重试");


        $this->success('绑定成功');
    }


    /**
     * 兑换/使用卡
     * @OA\Post(
     *     tags={"充值管理"},
     *     path="/wxapp/member_recharge/use_block",
     *
     *
     *
     *     @OA\Parameter(
     *         name="code",
     *         in="query",
     *         description="code",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *
     *    @OA\Parameter(
     *         name="openid",
     *         in="header",
     *         description="openid",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     *
     *
     *   test_environment: http://viewing.site:41113/api/wxapp/member_recharge/use_block
     *   official_environment: https://kf169.aulod.com/api/wxapp/member_recharge/use_block
     *
     */
    public function use_block()
    {
        $this->checkAuth();
        $MemberRechargeBlockModel = new \initmodel\MemberRechargeBlockModel(); //充值卡管理   (ps:InitModel)
        $MemberModel              = new \initmodel\MemberModel(); //用户管理   (ps:InitModel)


        $params            = $this->request->param();
        $params["user_id"] = $this->user_id;

        $map   = [];
        $map[] = ['code', '=', $params['code']];
        $block = $MemberRechargeBlockModel->where($map)->find();


        //检测卡是否已经兑换  检测卡是否禁用   检测卡是否过期
        if ($block['status'] != 15 || $block['end_time'] < time()) $this->error('非法操作!');


        //给用户增加余额
        $MemberModel->inc_balance($this->user_id, $block['balance'], "兑换[{$block['code']}]", $block['id'], $block['order_num'], 10);


        //更改兑换卡状态
        $result = $MemberRechargeBlockModel->where($map)->update([
            'status'      => 20,
            'user_id'     => $this->user_id,
            'use_time'    => time(),
            'update_time' => time(),
        ]);


        if (empty($result)) $this->error("失败请重试");


        $this->success('兑换成功');
    }


    /**
     * 待兑换卡列表
     * @OA\Post(
     *     tags={"充值管理"},
     *     path="/wxapp/member_recharge/block_list",
     *
     *
     *
     *
     *    @OA\Parameter(
     *         name="openid",
     *         in="header",
     *         description="openid",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     *
     *
     *   test_environment: http://viewing.site:41113/api/wxapp/member_recharge/block_list
     *   official_environment: https://kf169.aulod.com/api/wxapp/member_recharge/block_list
     *
     */
    public function block_list()
    {
        $this->checkAuth();
        $MemberRechargeBlockInit = new \init\MemberRechargeBlockInit();//充值卡管理    (ps:InitController)

        $map   = [];
        $map[] = ['user_id', '=', $this->user_id];
        $map[] = ['status', '=', 15];

        $result = $MemberRechargeBlockInit->get_list_paginate($map);
        if (empty($result)) $this->error("暂无数据");

        $this->success('获取成功', $result);
    }

    /**
     * 兑换记录
     * @OA\Post(
     *     tags={"充值管理"},
     *     path="/wxapp/member_recharge/use_block_list",
     *
     *
     *
     *
     *    @OA\Parameter(
     *         name="openid",
     *         in="header",
     *         description="openid",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     *
     *
     *   test_environment: http://viewing.site:41113/api/wxapp/member_recharge/use_block_list
     *   official_environment: https://kf169.aulod.com/api/wxapp/member_recharge/use_block_list
     *
     */
    public function use_block_list()
    {
        $this->checkAuth();
        $MemberRechargeBlockInit = new \init\MemberRechargeBlockInit();//充值卡管理    (ps:InitController)

        $map   = [];
        $map[] = ['user_id', '=', $this->user_id];

        $result = $MemberRechargeBlockInit->get_list_paginate($map);
        if (empty($result)) $this->error("暂无数据");

        $this->success('获取成功', $result);
    }


}
