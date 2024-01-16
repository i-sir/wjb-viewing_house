<?php

namespace api\wxapp\controller;

/**
 * @ApiController(
 *     "name"                    =>"House",
 *     "controller_name"         =>"House",
 *     "table_name"              =>"house",
 *     "remark"                  =>"房源"
 *     "api_url"                 =>"/api/wxapp/house/index",
 *     "author"                  =>"",
 *     "create_time"             =>"2024-01-15 09:57:07",
 *     "version"                 =>"1.0",
 *     "use"                     => new \api\wxapp\controller\HouseController();
 *     "test_environment"        =>"http://localhost:41113/api/wxapp/house/index",
 *     "official_environment"    =>"https://kf169.aulod.com/api/wxapp/house/index",
 * )
 */


use think\facade\Db;
use think\facade\Log;
use think\facade\Cache;


error_reporting(0);


class HouseController extends AuthController
{


    public function initialize()
    {
        //房源

        parent::initialize();
    }


    /**
     * 默认接口
     * /api/wxapp/house/index
     * https://kf169.aulod.com/api/wxapp/house/index
     */
    public function index()
    {
        $this->success('房源-接口请求成功');
    }


    /**
     * 房源 列表
     * @OA\Post(
     *     tags={"房源"},
     *     path="/wxapp/house/find_house_list",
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
     *     @OA\Parameter(
     *         name="type",
     *         in="query",
     *         description="房源类型",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *  @OA\Parameter(
     *         name="lat",
     *         in="query",
     *         description="纬度",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *     @OA\Parameter(
     *         name="lng",
     *         in="query",
     *         description="经度",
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
     *         description="true 首页展示",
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
     *   test_environment: http://localhost:41113/api/wxapp/house/find_house_list
     *   official_environment: https://kf169.aulod.com/api/wxapp/house/find_house_list
     *
     */
    public function find_house_list()
    {
        $HouseInit  = new \init\HouseInit();//房源   (ps:InitController)
        $HouseModel = new \initmodel\HouseModel(); //房源   (ps:InitModel)

        //参数
        $params            = $this->request->param();
        $params["user_id"] = $this->user_id;

        //查询条件
        $where   = [];
        $where[] = ['id', '>', 0];
        if ($params["keyword"]) $where[] = ["title|type", "like", "%{$params['keyword']}%"];
        if ($params["status"]) $where[] = ["status", "=", $params["status"]];
        if ($params["type"]) $where[] = ["type", "=", $params["type"]];
        if ($params["is_index"]) $where[] = ["is_show", "=", 1];

        //距离字段
        $field_lat = 'lat';// 数据库字段名 - 纬度
        $field_lng = 'lng';// 数据库字段名 - 经度
        $lat       = $params['lat'];
        $lng       = $params['lng'];
        $field     = '*';
        if (!empty($lat) && !empty($lng)) {
            $field = "*, (6378.138 * 2 * asin(sqrt(pow(sin(({$field_lat} * pi() / 180 - {$lat} * pi() / 180) / 2),2) + cos({$field_lat} * pi() / 180) * cos({$lat} * pi() / 180) * pow(sin(({$field_lng} * pi() / 180 - {$lng} * pi() / 180) / 2),2))) * 1000) as distance";
        }
        $params['field'] = $field;
        $params['order'] = 'distance';


        //查询数据
        $result = $HouseInit->get_list_paginate($where, $params);
        if (empty($result)) $this->error("暂无信息!");

        $this->success("请求成功!", $result);
    }


    /**
     * 房源 详情
     * @OA\Post(
     *     tags={"房源"},
     *     path="/wxapp/house/find_house",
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
     *  @OA\Parameter(
     *         name="lat",
     *         in="query",
     *         description="纬度",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *     @OA\Parameter(
     *         name="lng",
     *         in="query",
     *         description="经度",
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
     *   test_environment: http://localhost:41113/api/wxapp/house/find_house
     *   official_environment: https://kf169.aulod.com/api/wxapp/house/find_house
     *
     */
    public function find_house()
    {
        $HouseInit  = new \init\HouseInit();//房源    (ps:InitController)
        $HouseModel = new \initmodel\HouseModel(); //房源   (ps:InitModel)

        //参数
        $params            = $this->request->param();
        $params["user_id"] = $this->user_id;

        //查询条件
        $where   = [];
        $where[] = ["id", "=", $params["id"]];



        //距离字段
        $field_lat = 'lat';// 数据库字段名 - 纬度
        $field_lng = 'lng';// 数据库字段名 - 经度
        $lat       = $params['lat'];
        $lng       = $params['lng'];
        $field     = '*';
        if (!empty($lat) && !empty($lng)) {
            $field = "*, (6378.138 * 2 * asin(sqrt(pow(sin(({$field_lat} * pi() / 180 - {$lat} * pi() / 180) / 2),2) + cos({$field_lat} * pi() / 180) * cos({$lat} * pi() / 180) * pow(sin(({$field_lng} * pi() / 180 - {$lng} * pi() / 180) / 2),2))) * 1000) as distance";
        }
        $params['field'] = $field;



        //查询数据
        $result = $HouseInit->get_find($where, $params);
        if (empty($result)) $this->error("暂无数据");

        $this->success("详情数据", $result);
    }


}
