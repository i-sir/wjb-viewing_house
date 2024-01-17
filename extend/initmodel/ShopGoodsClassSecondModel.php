<?php

namespace initmodel;

/**
    * @AdminModel(
    *     "name"             =>"ShopGoodsClassSecond",
    *     "table_name"       =>"shop_goods_class",
    *     "model_name"       =>"ShopGoodsClassSecondModel",
    *     "remark"           =>"分类二级",
    *     "author"           =>"",
    *     "create_time"      =>"2023-12-20 15:58:18",
    *     "version"          =>"1.0",
    *     "use"              => new \initmodel\ShopGoodsClassSecondModel();
    * )
    */


use think\facade\Db;
use think\Model;
use think\model\concern\SoftDelete;


class ShopGoodsClassSecondModel extends Model{

	protected $name = 'shop_goods_class';//分类二级

	//软删除
	protected $hidden            = ['delete_time'];
	protected $deleteTime        = 'delete_time';
    protected $defaultSoftDelete = 0;
    use SoftDelete;
}
