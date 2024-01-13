<?php

namespace initmodel;

/**
    * @AdminModel(
    *     "name"             =>"HouseLandlord",
    *     "table_name"       =>"house_landlord",
    *     "model_name"       =>"HouseLandlordModel",
    *     "remark"           =>"业主委托",
    *     "author"           =>"",
    *     "create_time"      =>"2024-01-13 17:54:33",
    *     "version"          =>"1.0",
    *     "use"              => new \initmodel\HouseLandlordModel();
    * )
    */


use think\facade\Db;
use think\Model;
use think\model\concern\SoftDelete;


class HouseLandlordModel extends Model{

	protected $name = 'house_landlord';//业主委托

	//软删除
	protected $hidden            = ['delete_time'];
	protected $deleteTime        = 'delete_time';
    protected $defaultSoftDelete = 0;
    use SoftDelete;
}
