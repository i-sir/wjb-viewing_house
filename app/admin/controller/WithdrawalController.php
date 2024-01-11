<?php

namespace app\admin\controller;

use think\db\Query;
use think\facade\Db;


class WithdrawalController extends BaseController
{

    public function initialize()
    {
        parent::initialize();

        $this->type_array   = [1 => '支付宝', 2 => '微信'];
        $this->status_array = [1 => '待审核', 2 => '已审核', 3 => '已拒绝'];
    }


    /**
     * 提现记录查询
     */
    public function index()
    {
        $MemberWithdrawalModel = new \initmodel\MemberWithdrawalModel();//提现管理
        $params                = $this->request->param();

        $where[] = ['w.id', '>', 0];


        if (isset($params['keyword']) && $params['keyword']) $where[] = ['m.username|m.phone|w.ali_username|w.ali_account', 'like', "%{$params['keyword']}%"];
        if (isset($params['status']) && $params['status']) $where[] = ['w.status', '=', $params['status']];


        $list = $MemberWithdrawalModel
            ->alias("w")
            ->join("member m", "w.user_id=m.id")
            ->field("w.*,m.nickname,m.avatar,m.phone")
            ->where($where)
            ->order("w.id desc")
            ->paginate(10)
            ->each(function ($item, $key) {
                if ($item['create_time']) $item['create_time'] = date('Y-m-d H:i:s', $item['create_time']);


                $item['type_name']   = $this->type_array[$item['type']];
                $item['status_name'] = $this->status_array[$item['status']];


                return $item;
            });


        $list->appends($params);

        // 获取分页显示
        $page = $list->render();
        $this->assign('page', $page);
        $this->assign('list', $list);

        return $this->fetch();
    }


    /**
     * 修改状态
     */
    public function update_withdrawal()
    {
        // 启动事务
        Db::startTrans();

        $MemberWithdrawalModel = new \initmodel\MemberWithdrawalModel();//提现管理
        $MemberModel           = new \initmodel\MemberModel();//用户管理
        $params                = $this->request->param();
        $params['update_time'] = time();


        $admin_id_and_name = cmf_get_current_admin_id() . '-' . session('name');//管理员信息


        $record = $MemberWithdrawalModel->where('id', $params['id'])->find();
        if ($record['status'] != 1) $this->error("已处理不能重复处理!");


        $result = $MemberWithdrawalModel->where('id', $params['id'])->strict(false)->update($params);


        if ($result) {
            $remark = "操作人[{$admin_id_and_name}];操作说明[提现驳回:{$params['refuse']}];操作类型[管理员驳回提现申请];";//管理备注
            if ($params['status'] == 3) $MemberModel->inc_balance($record['user_id'], $record['price'], '提现驳回:' . $params['refuse'], $remark, $record['order_num']);

            // 提交事务
            Db::commit();

            $this->success("处理成功!");
        } else {
            $this->error("处理失败!");
        }
    }


    /**
     * 删除提现记录
     */
    public function delete_withdrawal()
    {
        $MemberWithdrawalModel = new \initmodel\MemberWithdrawalModel();//提现管理
        $params                = $this->request->param();
        $result                = $MemberWithdrawalModel->where('id', $params['id'])->delete();
        if ($result) {
            $this->success("删除成功!");
        } else {
            $this->error("删除失败!");
        }
    }


    public function refuse()
    {
        $MemberWithdrawalModel = new \initmodel\MemberWithdrawalModel();//提现管理
        $id                    = $this->request->param('id');

        $result = $MemberWithdrawalModel->find($id);
        if (empty($result)) {
            $this->error("not found data");
        }
        $toArray = $result->toArray();

        foreach ($toArray as $k => $v) {
            $this->assign($k, $v);
        }
        return $this->fetch();
    }

}