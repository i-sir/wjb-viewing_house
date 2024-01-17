<?php

namespace app\admin\controller;


/**
 * @adminMenuRoot(
 *     "name"                =>"ShopGoodsClass",
 *     "controller_name"     =>"ShopGoodsClass",
 *     "table_name"          =>"shop_goods_class",
 *     "action"              =>"default",
 *     "parent"              =>"",
 *     "display"             => true,
 *     "order"               => 10000,
 *     "icon"                =>"none",
 *     "remark"              =>"商品分类",
 *     "author"              =>"",
 *     "create_time"         =>"2024-01-15 11:30:04",
 *     "version"             =>"1.0",
 *     "use"                 => new \app\admin\controller\ShopGoodsClassController();
 * )
 */


use think\facade\Db;


class ShopGoodsClassController extends BaseController
{


    public function initialize()
    {
        //商品分类

        parent::initialize();

        //所有参数 赋值
        $params = $this->request->param();
        $this->assign("excel", $params);//导出使用
        foreach ($params as $k => $v) {
            $this->assign($k, $v);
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
     *     'name'   => 'ShopGoodsClass',
     *     'parent' => 'default',
     *     'display'=> true,
     *     'hasView'=> true,
     *     'order'  => 10000,
     *     'icon'   => '',
     *     'remark' => '商品分类',
     *     'param'  => ''
     * )
     */
    public function index()
    {
        $ShopGoodsClassInit  = new \init\ShopGoodsClassInit();//商品分类    (ps:InitController)
        $ShopGoodsClassModel = new \initmodel\ShopGoodsClassModel(); //商品分类   (ps:InitModel)
        $params              = $this->request->param();

        //查询条件
        $where = [];
        if ($params["name"]) $where[] = ["name", "like", "%{$params['name']}%"];
        if ($params["test"]) $where[] = ["test", "=", $params["test"]];
        //if($params["status"]) $where[]=["status","=", $params["status"]];
        $where[]=["parent_id","=", 0];

        //导出数据
        if ($params["is_export"]) $this->export_excel($where, $params);

        //查询数据
        $result = $ShopGoodsClassInit->get_list_paginate($where, $params, true);

        //数据渲染
        $this->assign("list", $result);
        $this->assign("page", $result->render());//单独提取分页出来

        return $this->fetch();
    }

    //编辑详情
    public function edit()
    {
        $ShopGoodsClassInit  = new \init\ShopGoodsClassInit();//商品分类  (ps:InitController)
        $ShopGoodsClassModel = new \initmodel\ShopGoodsClassModel(); //商品分类   (ps:InitModel)
        $params              = $this->request->param();

        //查询条件
        $where   = [];
        $where[] = ["id", "=", $params["id"]];

        //查询数据
        $result = $ShopGoodsClassInit->get_find($where, $params, true);
        if (empty($result)) $this->error("暂无数据");

        //数据格式转数组
        $toArray = $result->toArray();
        foreach ($toArray as $k => $v) {
            $this->assign($k, $v);
        }

        return $this->fetch();
    }


    //提交编辑
    public function edit_post()
    {
        $ShopGoodsClassInit  = new \init\ShopGoodsClassInit();//商品分类   (ps:InitController)
        $ShopGoodsClassModel = new \initmodel\ShopGoodsClassModel(); //商品分类   (ps:InitModel)
        $params              = $this->request->param();


        //更改数据条件 && 或$params中存在id本字段可以忽略
        $map = [];
        if ($params['id']) $map[] = ['id', '=', $params['id']];


        //查询数据
        $result = $ShopGoodsClassInit->admin_edit_post($params, $map);
        if (empty($result)) $this->error("失败请重试");

        $this->success("保存成功", "index{$this->params_url}");
    }


    //提交(副本,无任何操作) 编辑&添加
    public function edit_post_two()
    {
        $ShopGoodsClassInit  = new \init\ShopGoodsClassInit();//商品分类   (ps:InitController)
        $ShopGoodsClassModel = new \initmodel\ShopGoodsClassModel(); //商品分类   (ps:InitModel)
        $params              = $this->request->param();

        //更改数据条件 && 或$params中存在id本字段可以忽略
        $map = [];
        if ($params['id']) $map[] = ['id', '=', $params['id']];

        //查询数据
        $result = $ShopGoodsClassInit->edit_post_two($params, $map);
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
        $ShopGoodsClassInit  = new \init\ShopGoodsClassInit();//商品分类   (ps:InitController)
        $ShopGoodsClassModel = new \initmodel\ShopGoodsClassModel(); //商品分类   (ps:InitModel)
        $params              = $this->request->param();

        //插入数据
        $result = $ShopGoodsClassInit->admin_edit_post($params);
        if (empty($result)) $this->error("失败请重试");

        $this->success("保存成功", "index{$this->params_url}");
    }


    //查看详情
    public function find()
    {
        $ShopGoodsClassInit  = new \init\ShopGoodsClassInit();//商品分类    (ps:InitController)
        $ShopGoodsClassModel = new \initmodel\ShopGoodsClassModel(); //商品分类   (ps:InitModel)
        $params              = $this->request->param();

        //查询条件
        $where   = [];
        $where[] = ["id", "=", $params["id"]];

        //查询数据
        $result = $ShopGoodsClassInit->get_find($where);
        if (empty($result)) $this->error("暂无数据");

        //数据格式转数组
        $toArray = $result->toArray();
        foreach ($toArray as $k => $v) {
            $this->assign($k, $v);
        }

        return $this->fetch();
    }


    //删除
    public function delete()
    {
        $ShopGoodsClassInit  = new \init\ShopGoodsClassInit();//商品分类   (ps:InitController)
        $ShopGoodsClassModel = new \initmodel\ShopGoodsClassModel(); //商品分类   (ps:InitModel)
        $params              = $this->request->param();

        if ($params["id"]) $id = $params["id"];
        if (empty($params["id"])) $id = $this->request->param("ids/a");

        //删除数据
        $result = $ShopGoodsClassInit->delete_post($id);
        if (empty($result)) $this->error("失败请重试");

        $this->success("删除成功", "index{$this->params_url}");
    }


    //批量操作
    public function batch_post()
    {
        $ShopGoodsClassInit  = new \init\ShopGoodsClassInit();//商品分类   (ps:InitController)
        $ShopGoodsClassModel = new \initmodel\ShopGoodsClassModel(); //商品分类   (ps:InitModel)
        $params              = $this->request->param();

        $id = $this->request->param("id/a");
        if (empty($id)) $id = $this->request->param("ids/a");

        //提交编辑
        $result = $ShopGoodsClassInit->batch_post($id, $params);
        if (empty($result)) $this->error("失败请重试");

        $this->success("保存成功", "index{$this->params_url}");
    }


    //更新排序
    public function list_order_post()
    {
        $ShopGoodsClassInit  = new \init\ShopGoodsClassInit();//商品分类   (ps:InitController)
        $ShopGoodsClassModel = new \initmodel\ShopGoodsClassModel(); //商品分类   (ps:InitModel)
        $params              = $this->request->param("list_order/a");

        //提交更新
        $result = $ShopGoodsClassInit->list_order_post($params);
        if (empty($result)) $this->error("失败请重试");

        $this->success("保存成功", "index{$this->params_url}");
    }


    /**
     * 导出数据
     * @param array $where 条件
     */
    public function export_excel($where = [], $params = [])
    {
        $ShopGoodsClassInit  = new \init\ShopGoodsClassInit();//商品分类   (ps:InitController)
        $ShopGoodsClassModel = new \initmodel\ShopGoodsClassModel(); //商品分类   (ps:InitModel)


        $result = $ShopGoodsClassInit->get_list($where, $params);

        $result = $result->toArray();
        foreach ($result as $k => &$item) {
            $item["update_time"] = date("Y-m-d H:i:s", $item["update_time"]);

            //订单号过长问题
            if ($item["order_num"]) $item["order_num"] = $item["order_num"] . "\t";

            //图片链接 可用默认浏览器打开   后面为展示链接名字 --单独,多图特殊处理一下
            if ($item["image"]) $item["image"] = '=HYPERLINK("' . cmf_get_asset_url($item['image']) . '","图片.png")';


            //用户信息
            $user_info        = $item['user_info'];
            $item['userInfo'] = "(ID:{$user_info['id']}) {$user_info['nickname']}  {$user_info['phone']}";

        }

        $headArrValue = [
            ["rowName" => "ID", "rowVal" => "id", "width" => 10],
            ["rowName" => "用户信息", "rowVal" => "userInfo", "width" => 30],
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
