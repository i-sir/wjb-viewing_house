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
            $params['balance']      = $recharge_info['balance'];
            $params['give_balance'] = $recharge_info['give_balance'];
            $params['amount']       = $recharge_info['price'];
        }

        //自定义金额充值
        if ($params['balance']) $params['amount'] = $params['balance'];


        //生成订单基本信息
        $params['order_num'] = $this->get_only_num('member_recharge_order');


        $result = $MemberRechargeOrderInit->api_edit_post($params);
        if (empty($result)) $this->error("失败请重试");


        $this->success('下单成功', ['order_num' => $params['order_num']]);
    }


}
