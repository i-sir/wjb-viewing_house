<?php

namespace init;

/**
 * @Init(
 *     "name"            =>"Stock",
 *     "table_name"      =>"shop_stock",
 *     "model_name"      =>"shop_stock",
 *     "remark"          =>"更改库存",
 *     "author"          =>"",
 *     "create_time"     =>"2023-05-20 10:22:00",
 *     "version"         =>"1.0",
 *     "use"             => new \init\StockInit();
 * )
 */
class StockInit
{

    /**
     * 增加库存
     * @param $sku_id    规格id
     * @param $count     处理库存数量
     * @param $goods_id  商品id
     * @param $order_num 订单号
     * @return void
     */
    public function inc_stock($sku_id, $count, $goods_id = 0, $order_num = 0)
    {
        $SkuModel       = new \initmodel\sku\ShopGoodsSkuModel();//规格
        $ShopGoodsModel = new \initmodel\ShopGoodsModel();
        $ShopStockModel = new \initmodel\ShopStockModel();

        //增加对应库存规格
        $SkuModel->where('id', '=', $sku_id)->inc('stock', $count)->update();
        //售出数量扣除
        $ShopGoodsModel->where('id', '=', $goods_id)->dec('sell_count', $count)->update();


        $insert['type']        = 2;//1增加销量  2减少销量
        $insert['goods_id']    = $goods_id;
        $insert['sku_id']      = $sku_id;
        $insert['count']       = -$count;
        $insert['order_num']   = $order_num;
        $insert['create_time'] = time();
        $ShopStockModel->strict(false)->insert($insert);
    }


    /**
     * 减少库存
     * @param $sku_id    规格id
     * @param $count     处理库存数量
     * @param $goods_id  商品id
     * @param $order_num 订单号
     * @return void
     */
    public function dec_stock($sku_id, $count, $goods_id = 0, $order_num = 0)
    {
        $SkuModel       = new \initmodel\sku\ShopGoodsSkuModel();//规格
        $ShopGoodsModel = new \initmodel\ShopGoodsModel();
        $ShopStockModel = new \initmodel\ShopStockModel();

        //扣除对应库存规格
        $SkuModel->where('id', '=', $sku_id)->dec('stock', $count)->update();
        //售出数量增加
        $ShopGoodsModel->where('id', '=', $goods_id)->inc('sell_count', $count)->update();

        $insert['type']        = 1;//1增加销量  2减少销量
        $insert['goods_id']    = $goods_id;
        $insert['sku_id']      = $sku_id;
        $insert['count']       = $count;
        $insert['order_num']   = $order_num;
        $insert['create_time'] = time();
        $ShopStockModel->strict(false)->insert($insert);
    }


}