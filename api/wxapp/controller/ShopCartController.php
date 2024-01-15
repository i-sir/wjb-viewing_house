<?php

namespace api\wxapp\controller;

/**
 * @ApiMenuRoot(
 *     'name'   =>'ShopCart',
 *     'action' =>'default',
 *     'parent' =>'',
 *     'display'=> true,
 *     'order'  => '',
 *     'icon'   =>'',
 *     'remark' =>'购物车'
 *     'api_url' =>'/api/wxapp/shop_cart/index'
 * )
 */


use think\facade\Db;
use think\facade\Log;
use think\facade\Cache;


error_reporting(0);

class ShopCartController extends AuthController
{

    public function initialize()
    {
        parent::initialize();//初始化方法


    }


    /**
     * 默认接口
     * /api/wxapp/shop_cart/index
     * https://kf152.aulod.com/api/wxapp/shop_cart/index
     */
    public function index()
    {
        $this->success("购物车-接口请求成功");
    }


    /**
     * 编辑&删除 购物车
     * @OA\Post(
     *     tags={"购物车管理"},
     *     path="/wxapp/shop_cart/edit_cart",
     *
     *
     *      @OA\Parameter(
     *         name="openid",
     *         in="query",
     *         description="openid",
     *         required=true,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *      @OA\Parameter(
     *         name="operation",
     *         in="query",
     *         description="add(添加),edit(编辑),delete(删除)",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *      @OA\Parameter(
     *         name="shop_id",
     *         in="query",
     *         description="shop_id (选)",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *      @OA\Parameter(
     *         name="goods_id",
     *         in="query",
     *         description="商品id",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *      @OA\Parameter(
     *         name="sku_id",
     *         in="query",
     *         description="sku_id",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *      @OA\Parameter(
     *         name="sku_name",
     *         in="query",
     *         description="sku_name",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *      @OA\Parameter(
     *         name="count",
     *         in="query",
     *         description="数量",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *      @OA\Parameter(
     *         name="id",
     *         in="query",
     *         description="删除使用 (数组,数字都行)",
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
     */
    public function edit_cart()
    {
        $this->checkAuth();

        $ShopCartModel = new \initmodel\ShopCartModel();

        $params                = $this->request->param();
        $params['user_id']     = $this->user_id;
        $params['create_time'] = time();
        $params['update_time'] = time();


        $where   = [];
        $where[] = ['goods_id', '=', $params['goods_id']];
        $where[] = ['user_id', '=', $params['user_id']];

        if ($params['sku_id']) $where[] = ['sku_id', '=', $params['sku_id']];

        if ($params['operation'] == 'add') {
            $msg  = '加入成功';
            $cart = $ShopCartModel->where($where)->find();
            if ($cart) {
                //已存在编辑下数量
                $params['count'] = $cart['count'] + $params['count'];
                $result          = $ShopCartModel->where($where)->strict(false)->update($params);
            } else {
                $result = $ShopCartModel->where($where)->strict(false)->insert($params, true);
            }
        }


        if ($params['operation'] == 'edit') {
            $msg = '编辑成功';
            if ($params['count']) {
                $result = $ShopCartModel->where($where)->strict(false)->update($params);
            } else {
                $msg    = '删除成功';
                $result = $ShopCartModel->where($where)->update(['delete_time' => time(), 'update_time' => time()]);
            }
        }


        if ($params['operation'] == 'delete') {
            $msg = '删除成功';
            if (isset($params['id']) && $params['id']) {
                unset($where);
                $where[] = ['id', 'in', $params['id']];
            }
            $result = $ShopCartModel->where($where)->update(['delete_time' => time(), 'update_time' => time()]);
        }

        if (!$result) $this->error('失败请重试!');

        $this->success($msg);
    }


    /**
     * 购物车列表
     * @OA\Post(
     *     tags={"购物车管理"},
     *     path="/wxapp/shop_cart/find_cart_list",
     *
     *
     *      @OA\Parameter(
     *         name="openid",
     *         in="query",
     *         description="openid",
     *         required=true,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *      @OA\Parameter(
     *         name="shop_id",
     *         in="query",
     *         description="shop_id (选)",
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
     */
    public function find_cart_list()
    {
        $this->checkAuth();

        $ShopCartModel = new \initmodel\ShopCartModel();


        $params  = $this->request->param();
        $user_id = $this->user_id;

        $where   = [];
        $where[] = ['c.user_id', '=', $user_id];

        //if ($params['shop_id']) $where[] = ['c.shop_id', '=', $params['shop_id']];


        $result = $ShopCartModel->alias('c')
            ->join("shop_goods g", "c.goods_id=g.id")
            ->join("shop_goods_sku s", "c.sku_id=s.id")
            ->field("c.*,g.goods_name,g.image,s.price,s.line_price,s.stock")
            ->where($where)
            ->order('c.id desc')
            ->select()
            ->each(function ($item, $key) {

                if ($item['image']) $item['image'] = cmf_get_asset_url($item['image']);

                $item['show']    = false;
                $item['checked'] = false;
                return $item;
            });


        if (!$result) $this->error('暂无数据!');

        $this->success('购物车列表', $result);
    }


}
