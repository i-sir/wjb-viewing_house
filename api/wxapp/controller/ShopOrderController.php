<?php

namespace api\wxapp\controller;

/**
 * @ApiController(
 *     "name"                    =>"ShopOrder",
 *     "controller_name"         =>"ShopOrder",
 *     "table_name"              =>"shop_order",
 *     "remark"                  =>"订单管理"
 *     "api_url"                 =>"/api/wxapp/shop_order/index",
 *     "author"                  =>"",
 *     "create_time"             =>"2023-05-20 10:22:00",
 *     "version"                 =>"1.0",
 *     "use"                     => new \api\wxapp\controller\ShopOrderController();
 *     "test_environment"        =>"http://localhost:41113/api/wxapp/shop_order/index",
 *     "official_environment"    =>"https://kf169.aulod.com/api/wxapp/shop_order/index",
 * )
 */


use initmodel\MemberModel;
use plugins\weipay\lib\PayController;
use think\facade\Db;
use think\facade\Log;
use think\facade\Cache;


error_reporting(0);


class ShopOrderController extends AuthController
{
    public function initialize()
    {
        //订单管理

        parent::initialize();

    }


    /**
     * 默认接口
     * /api/wxapp/shop_order/index
     * https://kf169.aulod.com/api/wxapp/shop_order/index
     */
    public function index()
    {
        $this->success("订单管理-接口请求成功");
    }


    /**
     * 订单列表
     * @OA\Post(
     *     tags={"订单管理"},
     *     path="/wxapp/shop_order/find_order_list",
     *
     *     @OA\Parameter(
     *         name="keyword",
     *         in="query",
     *         description="关键字搜索(选填)",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *     @OA\Parameter(
     *         name="is_admin",
     *         in="query",
     *         description="true 管理员",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *     @OA\Parameter(
     *         name="status",
     *         in="query",
     *         description="1待付款,2待发货,4待收货,8已完成,10已取消",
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
     *   test_environment: http://localhost:41113/api/wxapp/shop_order/find_order_list
     *   official_environment: https://kf169.aulod.com/api/wxapp/shop_order/find_order_list
     *
     */
    public function find_order_list()
    {
        $this->checkAuth();


        $params        = $this->request->param();
        $ShopOrderInit = new \init\ShopOrderInit();//订单管理


        $where = [];
        if (empty($params['is_admin'])) $where[] = ['user_id', '=', $this->user_id];
        if ($params['keyword']) $where[] = ['order_num|username|phone|province|city|county|address|remark|exp_num|exp_name', 'like', "%" . $params['keyword'] . "%"];
        if ($params['status']) $where[] = ['status', '=', $params['status']];
        if ($params['is_admin'] && empty($params['status'])) $where[] = ['status', '<>', 1];


        $result = $ShopOrderInit->get_list_paginate($where);
        if (empty($result)) $this->error("暂无信息!");


        $this->success("请求成功!", $result);
    }


    /**
     * 订单详情
     * @OA\Post(
     *     tags={"订单管理"},
     *     path="/wxapp/shop_order/find_order",
     *
     *
     *
     *    @OA\Parameter(
     *         name="id",
     *         in="query",
     *         description="id 二选一",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *    @OA\Parameter(
     *         name="order_num",
     *         in="query",
     *         description="order_num 二选一",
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
     *   test_environment: http://localhost:41113/api/wxapp/shop_order/find_order
     *   official_environment: https://kf169.aulod.com/api/wxapp/shop_order/find_order
     *
     */
    public function find_order()
    {
        $id            = $this->request->param('id');
        $order_num     = $this->request->param('order_num');
        $ShopOrderInit = new \init\ShopOrderInit();//订单管理


        $where = [];
        if ($id) $where[] = ['id', '=', $id];
        if ($order_num) $where[] = ['order_num', '=', $order_num];


        $result = $ShopOrderInit->get_find($where);
        if (empty($result)) $this->error('暂无数据');

        //订单自动取消倒计时
        $result['auto_cancel_second'] = $result['auto_cancel_time'] - time();


        $this->success("详情数据", $result);
    }


    /**
     * 是否可以下单
     * @OA\Post(
     *     tags={"订单管理"},
     *     path="/wxapp/shop_order/is_add_order",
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
     *    @OA\Parameter(
     *         name="address_id",
     *         in="query",
     *         description="地址id",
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
     *   test_environment: http://localhost:41113/api/wxapp/shop_order/is_add_order
     *   official_environment: https://kf169.aulod.com/api/wxapp/shop_order/is_add_order
     *
     */
    public function is_add_order()
    {
        $params           = $this->request->param();
        $ShopAddressModel = new \initmodel\ShopAddressModel();//地址管理
        $ShopModel        = new \initmodel\ShopModel(); //店铺管理   (ps:InitModel)


        //地址信息
        $address_info = $ShopAddressModel->where('id', '=', $params['address_id'])->find();
        if (empty($address_info)) $this->error('地址信息错误');

        $lnglat = $this->getParams($address_info['lnglat']);
        //距离字段
        $field_lat = 'lat';// 数据库字段名 - 纬度
        $field_lng = 'lng';// 数据库字段名 - 经度 34.748014
        $lat       = $lnglat[1];//- 纬度 113.712685
        $lng       = $lnglat[0];// - 经度 34.748014
        $field     = '*';
        if (!empty($lat) && !empty($lng)) {
            //组合距离sql
            $field = "id,name,phone,address, (6378.138 * 2 * asin(sqrt(pow(sin(({$field_lat} * pi() / 180 - {$lat} * pi() / 180) / 2),2) + cos({$field_lat} * pi() / 180) * cos({$lat} * pi() / 180) * pow(sin(({$field_lng} * pi() / 180 - {$lng} * pi() / 180) / 2),2))) * 1000) as distance ";
        }

        //距离多少/m 可下单
        $distance_meters = cmf_config('distance_meters') / 1000;


        //算出正方形距离
        $lat    = $lnglat[1];
        $lng    = $lnglat[0];
        $range  = 180 / pi() * $distance_meters / 6372.797; //里面的 3 就代表搜索 1km 之内，单位km
        $lngR   = $range / cos($lat * pi() / 180);
        $maxLat = $lat + $range;//最大纬度
        $minLat = $lat - $range;//最小纬度
        $maxLng = $lng + $lngR;//最大经度
        $minLng = $lng - $lngR;//最小经度

        $map    = [];
        $map[]  = ['lng', 'between', [$minLng, $maxLng]];
        $map[]  = ['lat', 'between', [$minLat, $maxLat]];
        $result = $ShopModel->field($field)->order('distance')->where($map)->find();
        if (empty($result)) $this->error("暂无数据!!!");

        //显示距离/km
        if (empty($result['distance'])) $result['distance'] = '0km';
        if ($result['distance']) $result['distance'] = round($result['distance'] / 1000, 2) . 'km';


        $this->success('可以配送!', $result);
    }


    /**
     * 获取订单价格
     * @OA\Post(
     *     tags={"订单管理"},
     *     path="/wxapp/shop_order/get_order_price",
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
     *    @OA\Parameter(
     *         name="address_id",
     *         in="query",
     *         description="地址id",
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
     *
     *    @OA\Parameter(
     *         name="cart_ids",
     *         in="query",
     *         description="购物车下单 (数组[1,2,3])",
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
     *         name="goods_id",
     *         in="query",
     *         description="单独下单",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *    @OA\Parameter(
     *         name="sku_id",
     *         in="query",
     *         description="单独下单",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *    @OA\Parameter(
     *         name="sku_name",
     *         in="query",
     *         description="单独下单",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *    @OA\Parameter(
     *         name="count",
     *         in="query",
     *         description="数量  单独下单",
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
     *   test_environment: http://localhost:41113/api/wxapp/shop_order/get_order_price
     *   official_environment: https://kf169.aulod.com/api/wxapp/shop_order/get_order_price
     *
     */
    public function get_order_price()
    {
        $params        = $this->request->param();
        $ShopCartModel = new \initmodel\ShopCartModel();//购物车
        $SkuModel      = new \initmodel\sku\ShopGoodsSkuModel();//sku


        $amount         = 0;//实际支付金额
        $goods_amount   = 0;//商品金额
        $coupon_amount  = 0;//优惠金额
        $freight_amount = 0;//运费
        $total_amount   = 0;//订单总金额,实际支付金额+优惠金额+运费


        //详情信息
        if ($params['cart_ids']) {
            //购物车下单
            $cart = $ShopCartModel->where('id', 'in', $params['cart_ids'])->select();
            if (!count($cart)) $this->error('购物车信息错误!');


            foreach ($cart as $key => $val) {
                $sku_info = $SkuModel->where('id', '=', $val['sku_id'])->find();
                //if ($sku_info['stock'] < $val['count']) $this->error('库存不足请重试!');


                $goods_amount += $sku_info['price'] * $val['count'];//商品金额
            }


            //订单总金额,实际支付金额+优惠金额+运费金额
            $total_amount = $goods_amount + $coupon_amount + $freight_amount;
        } else {
            //单独购买
            $sku_info = $SkuModel->where('id', '=', $params['sku_id'])->find();
            //if ($sku_info['stock'] < $params['count']) $this->error('库存不足请重试!');


            $goods_amount += $sku_info['price'] * $params['count'];//商品金额
            $total_amount = $goods_amount + $coupon_amount + $freight_amount; //订单总金额,实际支付金额+优惠金额+运费金额
        }


        $amount                   = round($goods_amount + $freight_amount, 2); //实际支付金额=商品金额+运费金额
        $result['amount']         = $amount;//实际支付金额
        $result['freight_amount'] = round($freight_amount, 2);//运费
        $result['goods_amount']   = round($goods_amount, 2);//商品金额
        $result['coupon_amount']  = round($coupon_amount, 2);//优惠金额
        $result['total_amount']   = round($total_amount, 2);//订单总金额,实际支付金额+优惠金额+运费金额


        //最低消费金额/如不满收取运费
        $minimum_consumption = cmf_config('minimum_consumption') * 1;//转数字

        //运费价格
        $freight_price = cmf_config('freight_price') * 1;//转数字
        if ($minimum_consumption > $amount) {
            $result['amount']         = round($amount + $freight_price, 2);//实际支付金额
            $result['freight_amount'] = round($freight_price, 2);//不满足最低消费金额,算入运费中
            $result['total_amount']   = round($amount + $freight_price, 2);//总金额为最低消费金额
        }


        $this->success('价格', $result);
    }


    /**
     * 下单
     * @OA\Post(
     *     tags={"订单管理"},
     *     path="/wxapp/shop_order/add_shop_order",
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
     *    @OA\Parameter(
     *         name="shop_id",
     *         in="query",
     *         description="店铺id",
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
     *         name="address_id",
     *         in="query",
     *         description="地址id",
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
     *
     *    @OA\Parameter(
     *         name="cart_ids",
     *         in="query",
     *         description="购物车下单 (数组[1,2,3])",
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
     *         name="goods_id",
     *         in="query",
     *         description="单独下单",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *    @OA\Parameter(
     *         name="sku_id",
     *         in="query",
     *         description="单独下单",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *    @OA\Parameter(
     *         name="sku_name",
     *         in="query",
     *         description="单独下单",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *    @OA\Parameter(
     *         name="count",
     *         in="query",
     *         description="数量  单独下单",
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
     *   test_environment: http://localhost:41113/api/wxapp/shop_order/add_shop_order
     *   official_environment: https://kf169.aulod.com/api/wxapp/shop_order/add_shop_order
     *
     */
    public function add_shop_order()
    {
        $this->checkAuth();

        // 启动事务
        Db::startTrans();

        $params               = $this->request->param();
        $ShopOrderInit        = new \init\ShopOrderInit();//订单管理
        $ShopAddressModel     = new \initmodel\ShopAddressModel();//地址管理
        $ShopOrderDetailModel = new \initmodel\ShopOrderDetailModel();//订单详情
        $ShopCartModel        = new \initmodel\ShopCartModel();//购物车
        $SkuModel             = new \initmodel\sku\ShopGoodsSkuModel();//sku
        $ShopGoodsModel       = new \initmodel\ShopGoodsModel();//商品

        //规格方法引入
        $StockInit = new \init\StockInit();

        //地址信息
        $address_info = $ShopAddressModel->where('id', '=', $params['address_id'])->find();
        if (empty($address_info)) $this->error('地址信息错误');
        $params['username'] = $address_info['username'];
        $params['phone']    = $address_info['phone'];
        $params['lnglat']   = $address_info['lnglat'];
        $params['address']  = $address_info['address'];
        $params['house']    = $address_info['house'];


        //订单信息
        $order_num           = $this->get_only_num('shop_order');
        $params['user_id']   = $this->user_id;
        $params['openid']    = $this->openid;
        $params['order_num'] = $order_num;

        //订单自动取消时间
        $automatic_cancellation_order = cmf_config('automatic_cancellation_of_orders');
        $params['auto_cancel_time']   = time() + ($automatic_cancellation_order * 60);


        $goods_name     = '';
        $amount         = 0;//实际支付金额
        $goods_amount   = 0;//商品金额
        $coupon_amount  = 0;//优惠金额
        $freight_amount = 0;//运费
        $total_amount   = 0;//订单总金额,实际支付金额+优惠金额+运费

        //详情信息
        if ($params['cart_ids']) {
            //购物车下单
            $cart = $ShopCartModel->where('id', 'in', $params['cart_ids'])->select();
            if (!count($cart)) $this->error('购物车信息错误!');


            foreach ($cart as $key => $val) {
                $sku_info = $SkuModel->where('id', '=', $val['sku_id'])->find();
                if ($sku_info['stock'] < $val['count']) $this->error('库存不足请重试!');

                //扣除库存
                $StockInit->dec_stock($sku_info['id'], $val['count'], $sku_info['goods_id']);

                //商品信息
                $goods_info = $ShopGoodsModel->where('id', '=', $val['goods_id'])->find();

                //订单详情
                $order_detail[$key]['user_id']      = $this->user_id;
                $order_detail[$key]['goods_id']     = $val['goods_id'];
                $order_detail[$key]['goods_name']   = $goods_info['name'];
                $order_detail[$key]['sku_id']       = $val['sku_id'];
                $order_detail[$key]['sku_name']     = $val['sku_name'];
                $order_detail[$key]['count']        = $val['count'];
                $order_detail[$key]['goods_price']  = $sku_info['price'];//单价
                $order_detail[$key]['line_price']   = $sku_info['line_price'];//划线价
                $order_detail[$key]['total_amount'] = round($sku_info['price'] * $val['count'], 2);//合计
                $order_detail[$key]['order_num']    = $order_num;
                $order_detail[$key]['create_time']  = time();
                $order_detail[$key]['goods_name']   = $goods_info['goods_name'];
                $order_detail[$key]['image']        = cmf_get_asset_url($goods_info['image']);


                $goods_name .= $goods_info['goods_name'] . '/';
                //商品金额
                $goods_amount += $sku_info['price'] * $val['count'];
            }


            //订单总金额,商品金额+优惠金额+运费金额
            $total_amount = $goods_amount + $coupon_amount + $freight_amount;

            //插入订单详情
            $ShopOrderDetailModel->strict(false)->insertAll($order_detail);

            //删除购物车&&软删除
            $ShopCartModel->destroy($params['cart_ids']);

        } else {
            //单独购买
            $sku_info = $SkuModel->where('id', '=', $params['sku_id'])->find();
            if ($sku_info['stock'] < $params['count']) $this->error('库存不足请重试!');

            //扣除库存
            $StockInit->dec_stock($sku_info['id'], $params['count'], $sku_info['goods_id']);

            //商品信息
            $goods_info = $ShopGoodsModel->where('id', '=', $sku_info['goods_id'])->find();


            //订单详情
            $order_detail['user_id']      = $this->user_id;
            $order_detail['goods_id']     = $goods_info['id'];
            $order_detail['goods_name']   = $goods_info['name'];
            $order_detail['sku_id']       = $params['sku_id'];
            $order_detail['sku_name']     = $params['sku_name'];
            $order_detail['count']        = $params['count'];
            $order_detail['goods_price']  = $sku_info['price'];//单价
            $order_detail['line_price']   = $sku_info['line_price'];//划线价
            $order_detail['total_amount'] = round($sku_info['price'] * $params['count'], 2);//合计
            $order_detail['order_num']    = $order_num;
            $order_detail['create_time']  = time();
            $order_detail['goods_name']   = $goods_info['goods_name'];
            $order_detail['image']        = cmf_get_asset_url($goods_info['image']);


            //插入订单详情
            $ShopOrderDetailModel->strict(false)->insert($order_detail);

            $goods_name = $goods_info['goods_name'];
            //商品金额
            $goods_amount += $sku_info['price'] * $params['count'];
            //订单总金额,商品金额+优惠金额+运费金额
            $total_amount = $goods_amount + $coupon_amount + $freight_amount;
        }


        //处理价格
        $params['goods_name']     = round($goods_name, 2);//用于模糊查询
        $amount                   = round($goods_amount + $freight_amount, 2);//实际支付金额=商品金额+运费金额
        $params['amount']         = round($amount, 2);//实际支付金额
        $params['freight_amount'] = round($freight_amount, 2);//运费
        $params['goods_amount']   = round($goods_amount, 2);//商品金额
        $params['coupon_amount']  = round($coupon_amount, 2);//优惠金额
        $params['total_amount']   = round($total_amount, 2);//订单总金额,实际支付金额+优惠金额+运费金额


        //最低消费金额/如不满收取运费
        $minimum_consumption = cmf_config('minimum_consumption') * 1;//转数字

        //运费价格
        $freight_price = cmf_config('freight_price') * 1;//转数字
        if ($minimum_consumption > $amount) {
            $result['amount']         = round($amount + $freight_price, 2);//实际支付金额
            $result['freight_amount'] = round($freight_price, 2);//不满足最低消费金额,算入运费中
            $result['total_amount']   = round($amount + $freight_price, 2);//总金额为最低消费金额
        }


        //插入订单
        $result = $ShopOrderInit->edit_post($params);
        if (empty($result)) $this->error('失败请重试');


        // 提交事务
        Db::commit();

        $this->success('下单成功', ['order_num' => $order_num]);
    }


    /**
     * 取消订单
     * @OA\Post(
     *     tags={"订单管理"},
     *     path="/wxapp/shop_order/cancel_order",
     *
     *
     *     @OA\Parameter(
     *         name="order_num",
     *         in="query",
     *         description="order_num",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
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
     *   test_environment: http://localhost:41113/api/wxapp/shop_order/cancel_order
     *   official_environment: https://kf169.aulod.com/api/wxapp/shop_order/cancel_order
     *
     */
    public function cancel_order()
    {
        $params = $this->request->param();

        $ShopOrderModel       = new \initmodel\ShopOrderModel();//订单管理
        $ShopOrderDetailModel = new \initmodel\ShopOrderDetailModel();//订单详情
        $StockInit            = new \init\StockInit();


        $where = [];
        if ($params['id']) $where[] = ['id', '=', $params['id']];
        if ($params['order_num']) $where[] = ['order_num', '=', $params['order_num']];

        $order = $ShopOrderModel->where($where)->find();
        if (empty($order)) $this->error('暂无数据');


        //处理订单
        $update['status']      = 10;
        $update['update_time'] = time();
        $update['cancel_time'] = time();
        $result                = $ShopOrderModel->where($where)->strict(false)->update($update);


        //添加库存
        $order_detail = $ShopOrderDetailModel->where('order_num', '=', $params['order_num'])->select();
        foreach ($order_detail as $k => $v) {
            $StockInit->inc_stock($v['sku_id'], $v['count'], $v['goods_id']);
        }


        //退款
        if ($order['pay_time'] > 1) {
            if ($order['pay_type'] == 1) {
                //微信支付
                $Pay           = new PayController();
                $OrderPayModel = new \initmodel\OrderPayModel();//支付表

                //查出已支付订单
                $map       = [];
                $map[]     = ['order_num', '=', $order['order_num']];
                $map[]     = ['order_type', '=', 1];
                $map[]     = ['pay_type', '=', 1];
                $map[]     = ['status', '=', 2];
                $order_num = $OrderPayModel->where($map)->value('pay_num');
                $amount    = $order['amount'];
                //退款操作
                $res = $Pay->wx_pay_refund($order_num, $amount);
                if ($res['code'] != 1) $this->error($res['msg']);
            }
            if ($order['pay_type'] == 2) {
                //余额支付
                $remark = "操作人[{$order['user_id']}];操作说明[用户取消订单];操作类型[取消订单增加余额];";//管理备注
                MemberModel::inc_balance($order['user_id'], $order['amount'], '订单取消', $remark, $order['id'], $order['order_num'], 50);
            }
        }


        if (empty($result)) $this->error('失败请重试');

        $this->success("取消成功");
    }


    /**
     * 完成订单
     * @OA\Post(
     *     tags={"订单管理"},
     *     path="/wxapp/shop_order/accomplish_order",
     *
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="query",
     *         description="id 二选一",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *     @OA\Parameter(
     *         name="order_num",
     *         in="query",
     *         description="order_num 二选一",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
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
     *   test_environment: http://localhost:41113/api/wxapp/shop_order/accomplish_order
     *   official_environment: https://kf169.aulod.com/api/wxapp/shop_order/accomplish_order
     *
     */
    public function accomplish_order()
    {
        $this->checkAuth();

        $params         = $this->request->param();
        $ShopOrderModel = new \initmodel\ShopOrderModel();//订单管理


        $where = [];
        if ($params['id']) $where[] = ['id', '=', $params['id']];
        if ($params['order_num']) $where[] = ['order_num', '=', $params['order_num']];


        $order = $ShopOrderModel->where($where)->find();
        if (empty($order)) $this->error('暂无数据');
        if ($order['status'] != 4) $this->error('非法操作');


        $update['status']          = 8;
        $update['update_time']     = time();
        $update['accomplish_time'] = time();


        $result = $ShopOrderModel->where($where)->strict(false)->update($update);
        if (empty($result)) $this->error('失败请重试');


        $this->success('已完成');
    }


}
