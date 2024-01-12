<?php

namespace initmodel;

/**
    * @AdminModel(
    *     "name"             =>"MemberRechargeOrder",
    *     "table_name"       =>"member_recharge_order",
    *     "model_name"       =>"MemberRechargeOrderModel",
    *     "remark"           =>"充值记录",
    *     "author"           =>"",
    *     "create_time"      =>"2023-12-25 17:33:40",
    *     "version"          =>"1.0",
    *     "use"              => new \initmodel\MemberRechargeOrderModel();
    * )
    */


use think\facade\Db;
use think\Model;
use think\model\concern\SoftDelete;


class MemberRechargeOrderModel extends Model{

	protected $name = 'member_recharge_order';//充值记录

	//软删除
	protected $hidden            = ['delete_time'];
	protected $deleteTime        = 'delete_time';
    protected $defaultSoftDelete = 0;
    use SoftDelete;
}
