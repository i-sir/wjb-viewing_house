<?php

namespace api\wxapp\controller;

/**
 * @ApiController(
 *     "name"                    =>"HouseMake",
 *     "controller_name"         =>"HouseMake",
 *     "table_name"              =>"house_make",
 *     "remark"                  =>"房源预约"
 *     "api_url"                 =>"/api/wxapp/house_make/index",
 *     "author"                  =>"",
 *     "create_time"             =>"2024-01-15 11:08:24",
 *     "version"                 =>"1.0",
 *     "use"                     => new \api\wxapp\controller\HouseMakeController();
 *     "test_environment"        =>"http://localhost:41113/api/wxapp/house_make/index",
 *     "official_environment"    =>"https://kf169.aulod.com/api/wxapp/house_make/index",
 * )
 */


use think\facade\Db;
use think\facade\Log;
use think\facade\Cache;


error_reporting(0);


class HouseMakeController extends AuthController
{


    public function initialize()
    {
        //房源预约

        parent::initialize();
    }


    /**
     * 默认接口
     * /api/wxapp/house_make/index
     * https://kf169.aulod.com/api/wxapp/house_make/index
     */
    public function index()
    {
        $this->success('房源预约-接口请求成功');
    }


    /**
     * 房源预约 列表
     * @OA\Post(
     *     tags={"房源预约"},
     *     path="/wxapp/house_make/find_house_make_list",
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
     *   test_environment: http://localhost:41113/api/wxapp/house_make/find_house_make_list
     *   official_environment: https://kf169.aulod.com/api/wxapp/house_make/find_house_make_list
     *
     */
    public function find_house_make_list()
    {
        $this->checkAuth();

        $HouseMakeInit  = new \init\HouseMakeInit();//房源预约   (ps:InitController)
        $HouseMakeModel = new \initmodel\HouseMakeModel(); //房源预约   (ps:InitModel)

        //参数
        $params            = $this->request->param();
        $params["user_id"] = $this->user_id;

        //查询条件
        $where   = [];
        $where[] = ['user_id', '=', $this->user_id];

        if ($params["keyword"]) $where[] = ["username|phone|title|type", "like", "%{$params['keyword']}%"];
        if ($params["status"]) $where[] = ["status", "=", $params["status"]];

        //查询数据
        $result = $HouseMakeInit->get_list_paginate($where, $params);
        if (empty($result)) $this->error("暂无信息!");

        $this->success("请求成功!", $result);
    }


    /**
     * 房源预约
     * @OA\Post(
     *     tags={"房源预约"},
     *     path="/wxapp/house_make/add_house_make",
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
     *         name="house_id",
     *         in="query",
     *         description="房源id",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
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
     *         description="联系电话",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     *
     *   test_environment: http://localhost:41113/api/wxapp/house_make/add_house_make
     *   official_environment: https://kf169.aulod.com/api/wxapp/house_make/add_house_make
     *
     */
    public function add_house_make()
    {
        $this->checkAuth();

        $HouseMakeInit  = new \init\HouseMakeInit();//房源预约    (ps:InitController)
        $HouseMakeModel = new \initmodel\HouseMakeModel(); //房源预约   (ps:InitModel)

        //参数
        $params            = $this->request->param();
        $params["user_id"] = $this->user_id;


        //提交更新
        $result = $HouseMakeInit->api_edit_post($params);
        if (empty($result)) $this->error("失败请重试");


        $this->success("提交成功");
    }


    /**
     * 房源预约 详情
     * @OA\Post(
     *     tags={"房源预约"},
     *     path="/wxapp/house_make/find_house_make",
     *
     *
     *
     *     @OA\Parameter(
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
     *   test_environment: http://localhost:41113/api/wxapp/house_make/find_house_make
     *   official_environment: https://kf169.aulod.com/api/wxapp/house_make/find_house_make
     *
     */
    public function find_house_make()
    {
        $this->checkAuth();

        $HouseMakeInit  = new \init\HouseMakeInit();//房源预约   (ps:InitController)
        $HouseMakeModel = new \initmodel\HouseMakeModel(); //房源预约   (ps:InitModel)

        //参数
        $params = $this->request->param();

        //查询条件
        $where   = [];
        $where[] = ['id', '=', $params['id']];


        //查询数据
        $result = $HouseMakeInit->get_find($where);
        if (empty($result)) $this->error("暂无信息!");

        $this->success("请求成功!", $result);
    }


}
