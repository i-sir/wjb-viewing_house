<?php

namespace app\admin\controller;


/**
 * @adminMenuRoot(
 *     "name"                =>"House",
 *     "controller_name"     =>"House",
 *     "table_name"          =>"house",
 *     "action"              =>"default",
 *     "parent"              =>"",
 *     "display"             => true,
 *     "order"               => 10000,
 *     "icon"                =>"none",
 *     "remark"              =>"房源",
 *     "author"              =>"",
 *     "create_time"         =>"2024-01-15 09:57:07",
 *     "version"             =>"1.0",
 *     "use"                 => new \app\admin\controller\HouseController();
 * )
 */


use think\facade\Db;


class HouseController extends BaseController
{


    public function initialize()
    {
        //房源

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


        //房屋户型
        $house_type = cmf_config('house_type');
        //房屋状态
        $house_status = cmf_config('house_status');

        $this->assign('type_list', $this->getParams($house_type, '/'));
        $this->assign('status_list', $this->getParams($house_status, '/'));
    }


    public function reverse_address_i()
    {   //经纬度转地址
        $lnglat = $this->request->param('lnglat');
        $url    = "https://apis.map.qq.com/ws/geocoder/v1/?location={$lnglat}&key=GGVBZ-DUV6J-N33FQ-FX3AE-HTJ56-N6FDP";//&get_poi=1 附近信息
        $result = file_get_contents($url);
        $result = json_decode($result, true);
        $this->success('', '', $result['result']['formatted_addresses']['recommend']);
    }

    public function search_address_i()
    {   //地址转经纬度
        $address  = $this->request->param('address');
        $url      = "https://apis.map.qq.com/ws/geocoder/v1/?key=GGVBZ-DUV6J-N33FQ-FX3AE-HTJ56-N6FDP&address={$address}";
        $result   = file_get_contents($url);
        $result   = json_decode($result, true);
        $location = $result['result']['location'];
        $this->success('', '', $location);
    }

    /**
     * 展示
     * @adminMenu(
     *     'name'   => 'House',
     *     'parent' => 'default',
     *     'display'=> true,
     *     'hasView'=> true,
     *     'order'  => 10000,
     *     'icon'   => '',
     *     'remark' => '房源',
     *     'param'  => ''
     * )
     */
    public function index()
    {
        $HouseInit  = new \init\HouseInit();//房源    (ps:InitController)
        $HouseModel = new \initmodel\HouseModel(); //房源   (ps:InitModel)
        $params     = $this->request->param();

        //查询条件
        $where = [];
        if ($params["name"]) $where[] = ["title|type", "like", "%{$params['name']}%"];
        if ($params["test"]) $where[] = ["test", "=", $params["test"]];
        //if($params["status"]) $where[]=["status","=", $params["status"]];
        //$where[]=["type","=", 1];

        //导出数据
        if ($params["is_export"]) $this->export_excel($where, $params);

        //查询数据
        $result = $HouseInit->get_list_paginate($where, $params, true);

        //数据渲染
        $this->assign("list", $result);
        $this->assign("page", $result->render());//单独提取分页出来

        return $this->fetch();
    }

    //编辑详情
    public function edit()
    {
        $HouseInit  = new \init\HouseInit();//房源  (ps:InitController)
        $HouseModel = new \initmodel\HouseModel(); //房源   (ps:InitModel)
        $params     = $this->request->param();

        //查询条件
        $where   = [];
        $where[] = ["id", "=", $params["id"]];

        //查询数据
        $result = $HouseInit->get_find($where, $params, true);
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
        $HouseInit  = new \init\HouseInit();//房源   (ps:InitController)
        $HouseModel = new \initmodel\HouseModel(); //房源   (ps:InitModel)
        $params     = $this->request->param();


        //更改数据条件 && 或$params中存在id本字段可以忽略
        $map   = [];
        $map[] = ['id', '=', $params['id']];


        //查询数据
        $result = $HouseInit->admin_edit_post($params, $map);
        if (empty($result)) $this->error("失败请重试");

        $this->success("保存成功", "index{$this->params_url}");
    }


    //提交(副本,无任何操作) 编辑&添加
    public function edit_post_two()
    {
        $HouseInit  = new \init\HouseInit();//房源   (ps:InitController)
        $HouseModel = new \initmodel\HouseModel(); //房源   (ps:InitModel)
        $params     = $this->request->param();

        //更改数据条件 && 或$params中存在id本字段可以忽略
        $map   = [];
        $map[] = ['id', '=', $params['id']];

        //查询数据
        $result = $HouseInit->edit_post_two($params, $map);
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
        $HouseInit  = new \init\HouseInit();//房源   (ps:InitController)
        $HouseModel = new \initmodel\HouseModel(); //房源   (ps:InitModel)
        $params     = $this->request->param();

        //插入数据
        $result = $HouseInit->admin_edit_post($params);
        if (empty($result)) $this->error("失败请重试");

        $this->success("保存成功", "index{$this->params_url}");
    }


    //查看详情
    public function find()
    {
        $HouseInit  = new \init\HouseInit();//房源    (ps:InitController)
        $HouseModel = new \initmodel\HouseModel(); //房源   (ps:InitModel)
        $params     = $this->request->param();

        //查询条件
        $where   = [];
        $where[] = ["id", "=", $params["id"]];

        //查询数据
        $result = $HouseInit->get_find($where);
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
        $HouseInit  = new \init\HouseInit();//房源   (ps:InitController)
        $HouseModel = new \initmodel\HouseModel(); //房源   (ps:InitModel)
        $params     = $this->request->param();

        if ($params["id"]) $id = $params["id"];
        if (empty($params["id"])) $id = $this->request->param("ids/a");

        //删除数据
        $result = $HouseInit->delete_post($id);
        if (empty($result)) $this->error("失败请重试");

        $this->success("删除成功", "index{$this->params_url}");
    }


    //批量操作
    public function batch_post()
    {
        $HouseInit  = new \init\HouseInit();//房源   (ps:InitController)
        $HouseModel = new \initmodel\HouseModel(); //房源   (ps:InitModel)
        $params     = $this->request->param();

        $id = $this->request->param("id/a");
        if (empty($id)) $id = $this->request->param("ids/a");

        //提交编辑
        $result = $HouseInit->batch_post($id, $params);
        if (empty($result)) $this->error("失败请重试");

        $this->success("保存成功", "index{$this->params_url}");
    }


    //更新排序
    public function list_order_post()
    {
        $HouseInit  = new \init\HouseInit();//房源   (ps:InitController)
        $HouseModel = new \initmodel\HouseModel(); //房源   (ps:InitModel)
        $params     = $this->request->param("list_order/a");

        //提交更新
        $result = $HouseInit->list_order_post($params);
        if (empty($result)) $this->error("失败请重试");

        $this->success("保存成功", "index{$this->params_url}");
    }


    /**
     * 导出数据
     * @param array $where 条件
     */
    public function export_excel($where = [], $params = [])
    {
        $HouseInit  = new \init\HouseInit();//房源   (ps:InitController)
        $HouseModel = new \initmodel\HouseModel(); //房源   (ps:InitModel)


        $result = $HouseInit->get_list($where, $params);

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
