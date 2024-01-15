<?php

namespace api\wxapp\controller;

/**
 * @ApiController(
 *     "name"                    =>"ShopGoods",
 *     "controller_name"         =>"ShopGoods",
 *     "table_name"              =>"shop_goods",
 *     "remark"                  =>"商品管理"
 *     "api_url"                 =>"/api/wxapp/shop_goods/index",
 *     "author"                  =>"",
 *     "create_time"             =>"2024-01-15 11:27:50",
 *     "version"                 =>"1.0",
 *     "use"                     => new \api\wxapp\controller\ShopGoodsController();
 *     "test_environment"        =>"http://localhost:41113/api/wxapp/shop_goods/index",
 *     "official_environment"    =>"https://kf169.aulod.com/api/wxapp/shop_goods/index",
 * )
 */


use think\facade\Db;
use think\facade\Log;
use think\facade\Cache;


error_reporting(0);


class ShopGoodsController extends AuthController
{


    public function initialize()
    {
        //商品管理

        parent::initialize();
    }


    /**
     * 默认接口
     * /api/wxapp/shop_goods/index
     * https://kf169.aulod.com/api/wxapp/shop_goods/index
     */
    public function index()
    {
        $this->success('商品管理-接口请求成功');
    }

    /**
     * 商品分类管理
     * @OA\Post(
     *     tags={"商品管理"},
     *     path="/wxapp/shop_goods/find_class_list",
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
     *   test_environment: http://localhost:41113/api/wxapp/shop_goods/find_class_list
     *   official_environment: https://kf169.aulod.com/api/wxapp/shop_goods/find_class_list
     *
     */
    public function find_class_list()
    {
        $ShopGoodsClassInit  = new \init\ShopGoodsClassInit();//商品分类   (ps:InitController)
        $ShopGoodsClassModel = new \initmodel\ShopGoodsClassModel(); //商品分类   (ps:InitModel)

        //参数
        $params            = $this->request->param();
        $params["user_id"] = $this->user_id;

        //查询条件
        $where   = [];
        $where[] = ['id', '>', 0];
        if ($params["keyword"]) $where[] = ["name", "like", "%{$params['keyword']}%"];
        if ($params["status"]) $where[] = ["status", "=", $params["status"]];

        //查询数据
        $result = $ShopGoodsClassInit->get_list($where, $params);
        if (empty($result)) $this->error("暂无信息!");

        $this->success("请求成功!", $result);
    }

    /**
     * 商品管理 列表
     * @OA\Post(
     *     tags={"商品管理"},
     *     path="/wxapp/shop_goods/find_goods_list",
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
     *   test_environment: http://localhost:41113/api/wxapp/shop_goods/find_goods_list
     *   official_environment: https://kf169.aulod.com/api/wxapp/shop_goods/find_goods_list
     *
     */
    public function find_goods_list()
    {
        $ShopGoodsInit  = new \init\ShopGoodsInit();//商品管理   (ps:InitController)
        $ShopGoodsModel = new \initmodel\ShopGoodsModel(); //商品管理   (ps:InitModel)

        //参数
        $params            = $this->request->param();
        $params["user_id"] = $this->user_id;

        //查询条件
        $where   = [];
        $where[] = ['id', '>', 0];
        if ($params["keyword"]) $where[] = ["goods_name|description", "like", "%{$params['keyword']}%"];
        if ($params["status"]) $where[] = ["status", "=", $params["status"]];

        //查询数据
        $result = $ShopGoodsInit->get_list_paginate($where, $params);
        if (empty($result)) $this->error("暂无信息!");

        $this->success("请求成功!", $result);
    }


    /**
     * 商品管理 详情
     * @OA\Post(
     *     tags={"商品管理"},
     *     path="/wxapp/shop_goods/find_goods",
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
     *   test_environment: http://localhost:41113/api/wxapp/shop_goods/find_goods
     *   official_environment: https://kf169.aulod.com/api/wxapp/shop_goods/find_goods
     *
     */
    public function find_goods()
    {
        $ShopGoodsInit  = new \init\ShopGoodsInit();//商品管理    (ps:InitController)
        $ShopGoodsModel = new \initmodel\ShopGoodsModel(); //商品管理   (ps:InitModel)

        //参数
        $params            = $this->request->param();
        $params["user_id"] = $this->user_id;

        //查询条件
        $where   = [];
        $where[] = ["id", "=", $params["id"]];

        //查询数据
        $result = $ShopGoodsInit->get_find($where, $params);
        if (empty($result)) $this->error("暂无数据");
        $result = $this->get_sku($result, $params["id"]);//获取规格信息


        $this->success("详情数据", $result);
    }


    /**
     * 获取 规格
     * @param $data 原始数据 会拼接上规格返回
     * @param $id   商品id
     * @return mixed
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException\
     */
    public function get_sku($data, $id)
    {
        //获取sku
        $SkuModel = new \initmodel\sku\ShopGoodsSkuModel();

        $map   = [];
        $map[] = ['goods_id', '=', $id];
        $map[] = ['status', '=', 1];

        $goods_sku = $SkuModel
            ->field('id as sku_id,goods_id,price,line_price,stock')
            ->where($map)
            ->select()
            ->toArray();

        if (!empty($goods_sku)) {
            //$data['price'] = $SkuModel->where($map)->min('price');
            //取sku
            $SkuAttrModel   = new \initmodel\sku\SkuAttrModel();
            $AttrModel      = new \initmodel\sku\AttrModel();
            $AttrValueModel = new \initmodel\sku\AttrValueModel();

            $map       = [];
            $map[]     = ['goods_id', '=', $id];
            $map[]     = ['status', '=', 1];
            $attr_list = $AttrModel->field('id,attr_name name')->where($map)->select();

            foreach ($attr_list as &$item) {
                $map          = [];
                $map[]        = ['goods_id', '=', $id];
                $map[]        = ['status', '=', 1];
                $map[]        = ['attr_id', '=', $item['id']];
                $item['item'] = $AttrValueModel->where($map)->column('attr_value_name');
            }

            foreach ($goods_sku as &$item) {
                $map   = [];
                $map[] = ['a.sku_id', '=', $item['sku_id']];
                $map[] = ['a.status', '=', 1];

                $sku_attr_list = $SkuAttrModel
                    ->alias('a')
                    ->field('b.attr_name,c.attr_value_name')
                    ->join('shop_attr b', 'a.attr_id=b.id')
                    ->join('shop_attr_value c', 'a.attr_value_id=c.id')
                    ->where($map)
                    ->select();

                $sku_arr       = [];
                $sku_value_arr = [];
                foreach ($sku_attr_list as $value) {
                    $sku_value_arr[] = $value['attr_value_name'];
                    $sku_arr[]       = $value['attr_name'] . ':' . $value['attr_value_name'];
                }
                $item['sku']      = implode(';', $sku_value_arr);
                $item['sku_name'] = implode(';', $sku_arr);
            }
            $data['sku_list']  = $goods_sku;
            $data['attr_list'] = $attr_list;
        } else {
            $data['sku'] = [];
        }


        return $data;
    }


    public function getSkuPrice()
    {
        $goods_id = $this->request->param('goods_id');

        $GoodsSkuModel = new \initmodel\sku\ShopGoodsSkuModel();
        $sku_list      = $GoodsSkuModel->field('id,price,line_price,stock')->where(['goods_id' => $goods_id, 'status' => 1])->select()->toArray();

        $SkuAttrModel = new \initmodel\sku\SkuAttrModel();

        $sku_value = [];
        foreach ($sku_list as &$item) {
            $map   = [];
            $map[] = ['a.sku_id', '=', $item['id']];
            $map[] = ['a.status', '=', 1];

            $sku_attr_list = $SkuAttrModel
                ->alias('a')
                ->field('b.attr_name,c.attr_value_name')
                ->join('shop_attr b', 'a.attr_id = b.id')
                ->join('shop_attr_value c', 'a.attr_value_id = c.id')
                ->where($map)
                ->select()
                ->toArray();

            if (!empty($sku_attr_list)) {
                $new_field = [];
                foreach ($sku_attr_list as $value) {
                    $new_field[] = $value['attr_value_name'];
                }

                sort($new_field);

                if (!empty($new_field)) {
                    $new_field = implode('_', $new_field);
                }
                $sku_value[$new_field] = [$item['price'], $item['stock'], $item['id'], $item['line_price']];
            }
        }
        $this->success('获取成功', $sku_value);
    }


}
