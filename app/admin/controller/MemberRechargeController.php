<?php
namespace app\admin\controller;


/**
    * @adminMenuRoot(
    *     "name"                =>"MemberRecharge",
    *     "controller_name"     =>"MemberRecharge",
    *     "table_name"          =>"member_recharge",
    *     "action"              =>"default",
    *     "parent"              =>"",
    *     "display"             => true,
    *     "order"               => 10000,
    *     "icon"                =>"none",
    *     "remark"              =>"充值管理",
    *     "author"              =>"",
    *     "create_time"         =>"2023-12-24 10:59:38",
    *     "version"             =>"1.0",
    *     "use"                 => new \app\admin\controller\MemberRechargeController();
    * )
    */


use think\facade\Db;


class MemberRechargeController extends BaseController{
	

	public function initialize(){
		//充值管理

		parent::initialize();

		//所有参数 赋值
		$params  =  $this->request->param();
		$this->assign("excel",$params);//导出使用
		foreach ($params as $k => $v) {
			$this->assign($k,$v);
		}
		//处理 get参数
		$get              = $this->request->get();
		$this->params_url = '';
		foreach ($get as $k => $v) {
			$this->params_url .= '&' . $k . '=' . $v;
		}
		$this->params_url = substr_replace($this->params_url, '?', 0, 1);


}


	/**
	 * 展示
	 * @adminMenu(
	 *     'name'   => 'MemberRecharge',
	 *     'parent' => 'default',
	 *     'display'=> true,
	 *     'hasView'=> true,
	 *     'order'  => 10000,
	 *     'icon'   => '',
	 *     'remark' => '充值管理',
	 *     'param'  => ''
	 * )
	 */
	public function index()
	{
		$MemberRechargeInit = new \init\MemberRechargeInit();//充值管理    (ps:InitController)
		$MemberRechargeModel = new \initmodel\MemberRechargeModel(); //充值管理   (ps:InitModel)
		$params  =  $this->request->param();


		$where = [];
		if($params["name"]) $where[]=["price|balance|give_balance","like","%{$params['name']}%"];
		if($params["test"]) $where[]=["test","=", $params["test"]];
		//if($params["status"]) $where[]=["status","=", $params["status"]];
		//$where[]=["type","=", 1];

		//导出数据
		if ($params["is_export"]) $this->export_excel($where, $params);

		$result = $MemberRechargeInit->get_list_paginate($where, "id desc", $params,true);

		$this->assign("list", $result);
		$this->assign("page", $result->render());//单独提取分页出来

		return $this->fetch();
	}

		//编辑详情
		public function edit()
		{
			$MemberRechargeInit = new \init\MemberRechargeInit();//充值管理  (ps:InitController)
 			$MemberRechargeModel = new \initmodel\MemberRechargeModel(); //充值管理   (ps:InitModel)
			$params     = $this->request->param();

			$where   = [];
			$where[] = ["id", "=", $params["id"]];
			$result = $MemberRechargeInit->get_find($where, [], true);

			if (empty($result)) $this->error("暂无数据");

			$toArray = $result->toArray();
			foreach ($toArray as $k => $v) {
			$this->assign($k, $v);
			}

			return $this->fetch();
		}




		//提交编辑
		public function edit_post()
		{
			$MemberRechargeInit = new \init\MemberRechargeInit();//充值管理   (ps:InitController)
			$MemberRechargeModel = new \initmodel\MemberRechargeModel(); //充值管理   (ps:InitModel)
			$params = $this->request->param();

			$result = $MemberRechargeInit->admin_edit_post($params);
			if (empty($result)) $this->error("失败请重试");

			$this->success("保存成功", "index{$this->params_url}");
		}



		//提交(副本,无任何操作) 编辑&添加
		public function edit_post_two()
		{
			$MemberRechargeInit = new \init\MemberRechargeInit();//充值管理   (ps:InitController)
			$MemberRechargeModel = new \initmodel\MemberRechargeModel(); //充值管理   (ps:InitModel)
			$params = $this->request->param();

			$result = $MemberRechargeInit->edit_post_two($params);
			if (empty($result)) $this->error("失败请重试");

			$this->success("保存成功", "index{$this->params_url}");
		}


		//添加
		public function add()
		{
			return $this->fetch();
		}


		//添加提交
		public function add_post()
		{
			$MemberRechargeInit = new \init\MemberRechargeInit();//充值管理   (ps:InitController)
			$MemberRechargeModel = new \initmodel\MemberRechargeModel(); //充值管理   (ps:InitModel)
			$params = $this->request->param();

			$result = $MemberRechargeInit->admin_edit_post($params);
			if (empty($result)) $this->error("失败请重试");

			$this->success("保存成功", "index{$this->params_url}");
		}



		//查看详情
		public function find()
		{
			$MemberRechargeInit = new \init\MemberRechargeInit();//充值管理    (ps:InitController)
			$MemberRechargeModel = new \initmodel\MemberRechargeModel(); //充值管理   (ps:InitModel)
			$params = $this->request->param();

			$where   = [];
			$where[] = ["id", "=", $params["id"]];
			$result = $MemberRechargeInit->get_find($where);
			if (empty($result)) $this->error("暂无数据");

			$toArray = $result->toArray();
			foreach ($toArray as $k => $v) {
			$this->assign($k, $v);
			}

			return $this->fetch();
		}


		//删除
		public function delete()
		{
			$MemberRechargeInit = new \init\MemberRechargeInit();//充值管理   (ps:InitController)
			$MemberRechargeModel = new \initmodel\MemberRechargeModel(); //充值管理   (ps:InitModel)
			$params = $this->request->param();

			if ($params["id"]) $id =   $params["id"];
			if (empty($params["id"]))  $id     = $this->request->param("ids/a");

			$result = $MemberRechargeInit->delete_post($id);
			if (empty($result)) $this->error("失败请重试");

			$this->success("删除成功", "index{$this->params_url}");
		}


		//批量操作
		public function batch_post()
		{
			$MemberRechargeInit = new \init\MemberRechargeInit();//充值管理   (ps:InitController)
			$MemberRechargeModel = new \initmodel\MemberRechargeModel(); //充值管理   (ps:InitModel)
			$params = $this->request->param();

			$id = $this->request->param("id/a");
			if (empty($id)) $id = $this->request->param("ids/a");

			$result = $MemberRechargeInit->batch_post($id, $params);
			if (empty($result)) $this->error("失败请重试");

			$this->success("保存成功", "index{$this->params_url}");
		}


		//更新排序
		public function list_order_post()
		{
			$MemberRechargeInit = new \init\MemberRechargeInit();//充值管理   (ps:InitController)
			$MemberRechargeModel = new \initmodel\MemberRechargeModel(); //充值管理   (ps:InitModel)
			$params = $this->request->param("list_order/a");

			$result = $MemberRechargeInit->list_order_post($params);
			if (empty($result)) $this->error("失败请重试");

			$this->success("保存成功", "index{$this->params_url}");
		}



		/**
		* 导出数据
		* @param array $where 条件
		*/
		public function export_excel($where = [], $params = [])
		{
			$MemberRechargeInit = new \init\MemberRechargeInit();//充值管理   (ps:InitController)
			$MemberRechargeModel = new \initmodel\MemberRechargeModel(); //充值管理   (ps:InitModel)

			$result       = $MemberRechargeInit->get_list($where, "id desc", $params);

			$result = $result->toArray();
			foreach ($result as $k => &$item) {
				$item["update_time"] = date("Y-m-d H:i:s", $item["update_time"]);

				//订单号过长问题
				if ($item["order_num"]) $item["order_num"] = $item["order_num"] . "\t";

				//图片链接 可用默认浏览器打开   后面为展示链接名字 --单独,多图特殊处理一下
				if ($item["image"]) $item["image"] = '=HYPERLINK("' . cmf_get_asset_url($item['image']) . '","图片.png")';
			}

			$headArrValue = [
			["rowName" => "ID", "rowVal" => "id", "width" => 10],
			["rowName" => "名字", "rowVal" => "name", "width" => 10],
			["rowName" => "年龄", "rowVal" => "age", "width" => 10],
			["rowName" => "测试", "rowVal" => "test", "width" => 10],
			["rowName" => "创建时间", "rowVal" => "create_time", "width" => 10],
			];


			//副标题 纵单元格
			//        $subtitle = [
			//            ["rowName" => "列1", "acrossCells" => 2],
			//            ["rowName" => "列2", "acrossCells" => 2],
			//        ];

			$Excel = new ExcelController();
			$Excel->excelExports($result, $headArrValue, ["fileName" => "导出"]);
		}


}
