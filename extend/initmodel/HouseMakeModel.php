<?php

namespace initmodel;

/**
    * @AdminModel(
    *     "name"             =>"HouseMake",
    *     "table_name"       =>"house_make",
    *     "model_name"       =>"HouseMakeModel",
    *     "remark"           =>"房源预约",
    *     "author"           =>"",
    *     "create_time"      =>"2024-01-15 11:08:24",
    *     "version"          =>"1.0",
    *     "use"              => new \initmodel\HouseMakeModel();
    * )
    */


use think\facade\Db;
use think\Model;
use think\model\concern\SoftDelete;


class HouseMakeModel extends Model{

	protected $name = 'house_make';//房源预约

	//软删除
	protected $hidden            = ['delete_time'];
	protected $deleteTime        = 'delete_time';
    protected $defaultSoftDelete = 0;
    use SoftDelete;
}
