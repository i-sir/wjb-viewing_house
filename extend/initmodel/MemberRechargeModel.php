<?php

namespace initmodel;

/**
    * @AdminModel(
    *     "name"             =>"MemberRecharge",
    *     "table_name"       =>"member_recharge",
    *     "model_name"       =>"MemberRechargeModel",
    *     "remark"           =>"充值管理",
    *     "author"           =>"",
    *     "create_time"      =>"2023-12-24 10:59:38",
    *     "version"          =>"1.0",
    *     "use"              => new \initmodel\MemberRechargeModel();
    * )
    */


use think\facade\Db;
use think\Model;
use think\model\concern\SoftDelete;


class MemberRechargeModel extends Model{

	protected $name = 'member_recharge';//充值管理

	//软删除
	protected $hidden            = ['delete_time'];
	protected $deleteTime        = 'delete_time';
    protected $defaultSoftDelete = 0;
    use SoftDelete;
}
