<?php

namespace initmodel;

/**
    * @AdminModel(
    *     "name"             =>"House",
    *     "table_name"       =>"house",
    *     "model_name"       =>"HouseModel",
    *     "remark"           =>"房源",
    *     "author"           =>"",
    *     "create_time"      =>"2024-01-15 09:57:07",
    *     "version"          =>"1.0",
    *     "use"              => new \initmodel\HouseModel();
    * )
    */


use think\facade\Db;
use think\Model;
use think\model\concern\SoftDelete;


class HouseModel extends Model{

	protected $name = 'house';//房源

	//软删除
	protected $hidden            = ['delete_time'];
	protected $deleteTime        = 'delete_time';
    protected $defaultSoftDelete = 0;
    use SoftDelete;
}
