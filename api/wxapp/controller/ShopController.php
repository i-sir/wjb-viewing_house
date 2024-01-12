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



class ShopController extends AuthController{
	


	public function initialize(){
		//店铺管理

		parent::initialize();
	}



	/**
	* 默认接口
	* /api/wxapp/shop/index
https://kf169.aulod.com/api/wxapp/shop/index

	*/
	public function index(){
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
		$ShopInit = new \init\ShopInit();//店铺管理   (ps:InitController)
		$ShopModel = new \initmodel\ShopModel(); //店铺管理   (ps:InitModel)

		$params = $this->request->param();
		$params["user_id"] = $this->user_id;

		$where=[];
		$where[]=['id','>',0];
		if ($params["keyword"]) $where[] = ["name|phone", "like", "%{$params['keyword']}%"];
		if($params["status"]) $where[]=["status","=", $params["status"]];


		$result = $ShopInit->get_list_paginate($where,"id desc",$params);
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
		$ShopInit = new \init\ShopInit();//店铺管理    (ps:InitController)
		$ShopModel = new \initmodel\ShopModel(); //店铺管理   (ps:InitModel)

	 	$params = $this->request->param();
		$params["user_id"] = $this->user_id;

		$where   = [];
		$where[] = ["id", "=", $params["id"]];

        $result = $ShopInit->get_find($where,$params);
		if (empty($result)) $this->error("暂无数据");

        $this->success("详情数据",$result);
    }




	        /**
         * 店铺管理 编辑&添加
         * @OA\Post(
         *     tags={"店铺管理"},
         *     path="/wxapp/shop/edit_shop",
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
         *         name="type",
         *         in="query",
         *         description="类型",
         *         required=false,
         *         @OA\Schema(
         *             type="string",
         *         )
         *     ), 
         *
         *
         *
         *    @OA\Parameter(
         *         name="name",
         *         in="query",
         *         description="店铺名字",
         *         required=false,
         *         @OA\Schema(
         *             type="string",
         *         )
         *     ), 
         *
         *
         *
         *    @OA\Parameter(
         *         name="logo_image",
         *         in="query",
         *         description="logo",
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
         *         description="轮播图",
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
         *         description="手机号",
         *         required=false,
         *         @OA\Schema(
         *             type="string",
         *         )
         *     ), 
         *
         *
         *
         *    @OA\Parameter(
         *         name="time",
         *         in="query",
         *         description="营业时间",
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
         *         description="地址信息",
         *         required=false,
         *         @OA\Schema(
         *             type="string",
         *         )
         *     ), 
         *
         *
         *
         *    @OA\Parameter(
         *         name="lat",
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
         *    @OA\Parameter(
         *         name="lng",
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
         *         name="province",
         *         in="query",
         *         description="省",
         *         required=false,
         *         @OA\Schema(
         *             type="string",
         *         )
         *     ), 
         *
         *
         *
         *    @OA\Parameter(
         *         name="city",
         *         in="query",
         *         description="市",
         *         required=false,
         *         @OA\Schema(
         *             type="string",
         *         )
         *     ), 
         *
         *
         *
         *    @OA\Parameter(
         *         name="county",
         *         in="query",
         *         description="区",
         *         required=false,
         *         @OA\Schema(
         *             type="string",
         *         )
         *     ), 
         *
         *
         *
         *    @OA\Parameter(
         *         name="p_name",
         *         in="query",
         *         description="p_name",
         *         required=false,
         *         @OA\Schema(
         *             type="string",
         *         )
         *     ), 
         *
         *
         *
         *    @OA\Parameter(
         *         name="c_name",
         *         in="query",
         *         description="",
         *         required=false,
         *         @OA\Schema(
         *             type="string",
         *         )
         *     ), 
         *
         *
         *
         *    @OA\Parameter(
         *         name="co_name",
         *         in="query",
         *         description="",
         *         required=false,
         *         @OA\Schema(
         *             type="string",
         *         )
         *     ), 
         *
         *
         *
         *    @OA\Parameter(
         *         name="content",
         *         in="query",
         *         description="介绍",
         *         required=false,
         *         @OA\Schema(
         *             type="string",
         *         )
         *     ), 
         *
         *
         *
         *    @OA\Parameter(
         *         name="list_order",
         *         in="query",
         *         description="排序",
         *         required=false,
         *         @OA\Schema(
         *             type="string",
         *         )
         *     ), 
         *
         *
         *
         *    @OA\Parameter(
         *         name="is_recommend",
         *         in="query",
         *         description="首页推荐",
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
         *   test_environment: http://localhost:41113/api/wxapp/shop/edit_shop
         *   official_environment: https://kf169.aulod.com/api/wxapp/shop/edit_shop
         *
         */
	public function edit_shop(){
		$ShopInit = new \init\ShopInit();//店铺管理    (ps:InitController)
		$ShopModel = new \initmodel\ShopModel(); //店铺管理   (ps:InitModel)


		$params = $this->request->param();
		$params["user_id"]=$this->user_id;


		$result = $ShopInit->api_edit_post($params);
		if (empty($result)) $this->error("失败请重试");


		if (empty($params["id"])) $msg = "添加成功";
		if (!empty($params["id"])) $msg = "编辑成功";
		$this->success($msg);
	}


	        /**
         * 店铺管理 删除
         * @OA\Post(
         *     tags={"店铺管理"},
         *     path="/wxapp/shop/delete_shop",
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
         *   test_environment: http://localhost:41113/api/wxapp/shop/delete_shop
         *   official_environment: https://kf169.aulod.com/api/wxapp/shop/delete_shop
         *
         */
	public function delete_shop()
{
		$ShopInit = new \init\ShopInit();//店铺管理    (ps:InitController)
		$ShopModel = new \initmodel\ShopModel(); //店铺管理   (ps:InitModel)
		$params      = $this->request->param();


		$result = $ShopInit->delete_post($params["id"]);
		if (empty($result)) $this->error("失败请重试");

		$this->success("删除成功");
	}





}
