<?php

namespace api\wxapp\controller;

/**
 * @ApiController(
 *     "name"                    =>"HouseLandlord",
 *     "controller_name"         =>"HouseLandlord",
 *     "table_name"              =>"house_landlord",
 *     "remark"                  =>"业主委托"
 *     "api_url"                 =>"/api/wxapp/house_landlord/index",
 *     "author"                  =>"",
 *     "create_time"             =>"2024-01-13 17:54:32",
 *     "version"                 =>"1.0",
 *     "use"                     => new \api\wxapp\controller\HouseLandlordController();
 *     "test_environment"        =>"http://localhost:41113/api/wxapp/house_landlord/index",
 *     "official_environment"    =>"https://kf169.aulod.com/api/wxapp/house_landlord/index",
 * )
 */


use think\facade\Db;
use think\facade\Log;
use think\facade\Cache;


error_reporting(0);


class HouseLandlordController extends AuthController
{


    public function initialize()
    {
        //业主委托

        parent::initialize();
    }


    /**
     * 默认接口
     * /api/wxapp/house_landlord/index
     * https://kf169.aulod.com/api/wxapp/house_landlord/index
     */
    public function index()
    {
        $this->success('业主委托-接口请求成功');
    }


    /**
     * 业主委托 列表
     * @OA\Post(
     *     tags={"业主委托"},
     *     path="/wxapp/house_landlord/find_house_landlord_list",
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
     *   test_environment: http://localhost:41113/api/wxapp/house_landlord/find_house_landlord_list
     *   official_environment: https://kf169.aulod.com/api/wxapp/house_landlord/find_house_landlord_list
     *
     */
    public function find_house_landlord_list()
    {
        $HouseLandlordInit  = new \init\HouseLandlordInit();//业主委托   (ps:InitController)
        $HouseLandlordModel = new \initmodel\HouseLandlordModel(); //业主委托   (ps:InitModel)

        //参数
        $params            = $this->request->param();
        $params["user_id"] = $this->user_id;

        //查询条件
        $where   = [];
        $where[] = ['id', '>', 0];
        if ($params["keyword"]) $where[] = ["username|phone|address|status|type|remark", "like", "%{$params['keyword']}%"];
        if ($params["status"]) $where[] = ["status", "=", $params["status"]];

        //查询数据
        $result = $HouseLandlordInit->get_list_paginate($where, $params);
        if (empty($result)) $this->error("暂无信息!");

        $this->success("请求成功!", $result);
    }


    /**
     * 业主委托 详情
     * @OA\Post(
     *     tags={"业主委托"},
     *     path="/wxapp/house_landlord/find_house_landlord",
     *
     *
     *
     *    @OA\Parameter(
     *         name="id",
     *         in="query",
     *         description="id",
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
     *   test_environment: http://localhost:41113/api/wxapp/house_landlord/find_house_landlord
     *   official_environment: https://kf169.aulod.com/api/wxapp/house_landlord/find_house_landlord
     *
     */
    public function find_house_landlord()
    {
        $HouseLandlordInit  = new \init\HouseLandlordInit();//业主委托    (ps:InitController)
        $HouseLandlordModel = new \initmodel\HouseLandlordModel(); //业主委托   (ps:InitModel)

        //参数
        $params            = $this->request->param();
        $params["user_id"] = $this->user_id;

        //查询条件
        $where   = [];
        $where[] = ["id", "=", $params["id"]];

        //查询数据
        $result = $HouseLandlordInit->get_find($where, $params);
        if (empty($result)) $this->error("暂无数据");

        $this->success("详情数据", $result);
    }


    /**
     * 业主委托 编辑&添加
     * @OA\Post(
     *     tags={"业主委托"},
     *     path="/wxapp/house_landlord/edit_house_landlord",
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
     *
     *
     *    @OA\Parameter(
     *         name="username",
     *         in="query",
     *         description="姓名",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *    @OA\Parameter(
     *         name="phone",
     *         in="query",
     *         description="联系方式",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *    @OA\Parameter(
     *         name="lnglat",
     *         in="query",
     *         description="经纬度",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *    @OA\Parameter(
     *         name="address",
     *         in="query",
     *         description="详细地址",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *    @OA\Parameter(
     *         name="status",
     *         in="query",
     *         description="状态",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *    @OA\Parameter(
     *         name="type",
     *         in="query",
     *         description="户型",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *    @OA\Parameter(
     *         name="remark",
     *         in="query",
     *         description="备注",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *    @OA\Parameter(
     *         name="images",
     *         in="query",
     *         description="房间图片",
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
     *         name="id",
     *         in="query",
     *         description="id空添加,存在编辑",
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
     *   test_environment: http://localhost:41113/api/wxapp/house_landlord/edit_house_landlord
     *   official_environment: https://kf169.aulod.com/api/wxapp/house_landlord/edit_house_landlord
     *
     */
    public function edit_house_landlord()
    {
        $HouseLandlordInit  = new \init\HouseLandlordInit();//业主委托    (ps:InitController)
        $HouseLandlordModel = new \initmodel\HouseLandlordModel(); //业主委托   (ps:InitModel)

        //参数
        $params            = $this->request->param();
        $params["user_id"] = $this->user_id;


        //更改数据条件 && 或$params中存在id本字段可以忽略
        $map   = [];
        $map[] = ['id', '=', $params['id']];


        //提交更新
        $result = $HouseLandlordInit->api_edit_post($params, $map);
        if (empty($result)) $this->error("失败请重试");


        if (empty($params["id"])) $msg = "添加成功";
        if (!empty($params["id"])) $msg = "编辑成功";
        $this->success($msg);
    }


    /**
     * 业主委托 删除
     * @OA\Post(
     *     tags={"业主委托"},
     *     path="/wxapp/house_landlord/delete_house_landlord",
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
     *
     *
     *    @OA\Parameter(
     *         name="id",
     *         in="query",
     *         description="id",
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
     *   test_environment: http://localhost:41113/api/wxapp/house_landlord/delete_house_landlord
     *   official_environment: https://kf169.aulod.com/api/wxapp/house_landlord/delete_house_landlord
     *
     */
    public function delete_house_landlord()
    {
        $HouseLandlordInit  = new \init\HouseLandlordInit();//业主委托    (ps:InitController)
        $HouseLandlordModel = new \initmodel\HouseLandlordModel(); //业主委托   (ps:InitModel)

        //参数
        $params = $this->request->param();

        //删除数据
        $result = $HouseLandlordInit->delete_post($params["id"]);
        if (empty($result)) $this->error("失败请重试");

        $this->success("删除成功");
    }


}
