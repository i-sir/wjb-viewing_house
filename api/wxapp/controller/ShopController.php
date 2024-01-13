<?php

namespace api\wxapp\controller;

/**
 * @ApiController(
 *     "name"                    =>"Shop",
 *     "controller_name"         =>"Shop",
 *     "table_name"              =>"shop",
 *     "remark"                  =>"店铺管理"
 *     "api_url"                 =>"/api/wxapp/shop/index",
 *     "author"                  =>"",
 *     "create_time"             =>"2024-01-12 17:39:20",
 *     "version"                 =>"1.0",
 *     "use"                     => new \api\wxapp\controller\ShopController();
 *     "test_environment"        =>"http://localhost:41113/api/wxapp/shop/index",
 *     "official_environment"    =>"https://kf169.aulod.com/api/wxapp/shop/index",
 * )
 */


use think\facade\Db;
use think\facade\Log;
use think\facade\Cache;


error_reporting(0);


class ShopController extends AuthController
{


    public function initialize()
    {
        //店铺管理

        parent::initialize();
    }


    /**
     * 默认接口
     * /api/wxapp/shop/index
     * https://kf169.aulod.com/api/wxapp/shop/index
     */
    public function index()
    {
        $this->success('店铺管理-接口请求成功');
    }


    /**
     * 店铺管理 列表
     * @OA\Post(
     *     tags={"店铺管理"},
     *     path="/wxapp/shop/find_shop_list",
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
     *     @OA\Parameter(
     *         name="is_index",
     *         in="query",
     *         description="true 首页推荐",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *     @OA\Parameter(
     *         name="is_index",
     *         in="query",
     *         description="true 首页推荐",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *     @OA\Parameter(
     *         name="is_index",
     *         in="query",
     *         description="true 首页推荐",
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
     *   test_environment: http://localhost:41113/api/wxapp/shop/find_shop_list
     *   official_environment: https://kf169.aulod.com/api/wxapp/shop/find_shop_list
     *
     */
    public function find_shop_list()
    {
        $ShopInit  = new \init\ShopInit();//店铺管理   (ps:InitController)
        $ShopModel = new \initmodel\ShopModel(); //店铺管理   (ps:InitModel)

        $params            = $this->request->param();
        $params["user_id"] = $this->user_id;


        $where   = [];
        $where[] = ['id', '>', 0];
        if ($params["keyword"]) $where[] = ["name|phone", "like", "%{$params['keyword']}%"];
        if ($params["status"]) $where[] = ["status", "=", $params["status"]];
        if ($params["is_index"]) $where[] = ["is_recommend", "=", 1];


        $result = $ShopInit->get_list_paginate($where, "id desc", $params);
        if (empty($result)) $this->error("暂无信息!");

        $this->success("请求成功!", $result);
    }


    /**
     * 店铺管理 详情
     * @OA\Post(
     *     tags={"店铺管理"},
     *     path="/wxapp/shop/find_shop",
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
     *   test_environment: http://localhost:41113/api/wxapp/shop/find_shop
     *   official_environment: https://kf169.aulod.com/api/wxapp/shop/find_shop
     *
     */
    public function find_shop()
    {
        $ShopInit  = new \init\ShopInit();//店铺管理    (ps:InitController)
        $ShopModel = new \initmodel\ShopModel(); //店铺管理   (ps:InitModel)

        $params            = $this->request->param();
        $params["user_id"] = $this->user_id;

        $where   = [];
        $where[] = ["id", "=", $params["id"]];

        $result = $ShopInit->get_find($where, $params);
        if (empty($result)) $this->error("暂无数据");

        $this->success("详情数据", $result);
    }


}
