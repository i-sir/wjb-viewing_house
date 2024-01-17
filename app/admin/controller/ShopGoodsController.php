<?php

namespace app\admin\controller;


/**
 * @adminMenuRoot(
 *     "name"                =>"ShopGoods",
 *     "controller_name"     =>"ShopGoods",
 *     "table_name"          =>"shop_goods",
 *     "action"              =>"default",
 *     "parent"              =>"",
 *     "display"             => true,
 *     "order"               => 10000,
 *     "icon"                =>"none",
 *     "remark"              =>"商品管理",
 *     "author"              =>"",
 *     "create_time"         =>"2024-01-15 11:27:50",
 *     "version"             =>"1.0",
 *     "use"                 => new \app\admin\controller\ShopGoodsController();
 * )
 */


use think\facade\Db;


class ShopGoodsController extends BaseController
{


    public function initialize()
    {
        //商品管理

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


        $ShopGoodsClassInit = new \init\ShopGoodsClassInit();//商品分类    (ps:InitController)
        $this->assign('class_list', $ShopGoodsClassInit->get_list(['parent_id' => 0], 'list_order,id desc'));
    }


    public function get_class_list()
    {
        $ShopGoodsClassModel = new \initmodel\ShopGoodsClassModel(); //分类管理   (ps:InitModel)
        $ShopGoodsModel      = new \initmodel\ShopGoodsModel(); //商品管理   (ps:InitModel)

        $params    = $this->request->param();
        $parent_id = $ShopGoodsClassModel->where('parent_id', '=', 0)->order('list_order,id desc')->value('id');//默认值
        if ($params['class_id']) $parent_id = $params['class_id'];
        $where   = [];
        $where[] = ['parent_id', '=', $parent_id];
        //查询信息
        $params = $ShopGoodsModel->where('id', '=', $params['id'])->find();
        $result = $ShopGoodsClassModel
            ->where($where)
            ->select()
            ->each(function ($item, $key) use ($params) {
                //如果详情中,分类存在,回显
                if ($params['second_class_id'] == $item['id']) $item['selected'] = 'selected';
                return $item;
            });
        if (empty(count($result))) $this->error('暂无数据!');
        $this->success("list", '', $result);
    }


    /**
     * 展示
     * @adminMenu(
     *     'name'   => 'ShopGoods',
     *     'parent' => 'default',
     *     'display'=> true,
     *     'hasView'=> true,
     *     'order'  => 10000,
     *     'icon'   => '',
     *     'remark' => '商品管理',
     *     'param'  => ''
     * )
     */
    public function index()
    {
        $ShopGoodsInit  = new \init\ShopGoodsInit();//商品管理    (ps:InitController)
        $ShopGoodsModel = new \initmodel\ShopGoodsModel(); //商品管理   (ps:InitModel)
        $params         = $this->request->param();

        //查询条件
        $where = [];
        if ($params["name"]) $where[] = ["goods_name|description", "like", "%{$params['name']}%"];
        if ($params["test"]) $where[] = ["test", "=", $params["test"]];
        //if($params["status"]) $where[]=["status","=", $params["status"]];
        //$where[]=["type","=", 1];

        //导出数据
        if ($params["is_export"]) $this->export_excel($where, $params);

        //查询数据
        $result = $ShopGoodsInit->get_list_paginate($where, $params, true);

        //数据渲染
        $this->assign("list", $result);
        $this->assign("page", $result->render());//单独提取分页出来

        return $this->fetch();
    }

    //编辑详情
    public function edit()
    {
        $ShopGoodsInit  = new \init\ShopGoodsInit();//商品管理  (ps:InitController)
        $ShopGoodsModel = new \initmodel\ShopGoodsModel(); //商品管理   (ps:InitModel)
        $params         = $this->request->param();

        //查询条件
        $where   = [];
        $where[] = ["id", "=", $params["id"]];

        //查询数据
        $result = $ShopGoodsInit->get_find($where, $params, true);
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
        $ShopGoodsInit  = new \init\ShopGoodsInit();//商品管理   (ps:InitController)
        $ShopGoodsModel = new \initmodel\ShopGoodsModel(); //商品管理   (ps:InitModel)
        $params         = $this->request->param();


        //更改数据条件 && 或$params中存在id本字段可以忽略
        $map = [];
        if ($params['id']) $map[] = ['id', '=', $params['id']];


        //查询数据
        $result = $ShopGoodsInit->admin_edit_post($params, $map);
        if (empty($result)) $this->error("失败请重试");

        $this->success("保存成功", "index{$this->params_url}");
    }


    //提交(副本,无任何操作) 编辑&添加
    public function edit_post_two()
    {
        $ShopGoodsInit  = new \init\ShopGoodsInit();//商品管理   (ps:InitController)
        $ShopGoodsModel = new \initmodel\ShopGoodsModel(); //商品管理   (ps:InitModel)
        $params         = $this->request->param();

        //更改数据条件 && 或$params中存在id本字段可以忽略
        $map = [];
        if ($params['id']) $map[] = ['id', '=', $params['id']];

        //查询数据
        $result = $ShopGoodsInit->edit_post_two($params, $map);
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
        $ShopGoodsInit  = new \init\ShopGoodsInit();//商品管理   (ps:InitController)
        $ShopGoodsModel = new \initmodel\ShopGoodsModel(); //商品管理   (ps:InitModel)
        $params         = $this->request->param();

        //插入数据
        $result = $ShopGoodsInit->admin_edit_post($params);
        if (empty($result)) $this->error("失败请重试");

        $this->success("保存成功", "index{$this->params_url}");
    }


    //查看详情
    public function find()
    {
        $ShopGoodsInit  = new \init\ShopGoodsInit();//商品管理    (ps:InitController)
        $ShopGoodsModel = new \initmodel\ShopGoodsModel(); //商品管理   (ps:InitModel)
        $params         = $this->request->param();

        //查询条件
        $where   = [];
        $where[] = ["id", "=", $params["id"]];

        //查询数据
        $result = $ShopGoodsInit->get_find($where);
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
        $ShopGoodsInit  = new \init\ShopGoodsInit();//商品管理   (ps:InitController)
        $ShopGoodsModel = new \initmodel\ShopGoodsModel(); //商品管理   (ps:InitModel)
        $params         = $this->request->param();

        if ($params["id"]) $id = $params["id"];
        if (empty($params["id"])) $id = $this->request->param("ids/a");

        //删除数据
        $result = $ShopGoodsInit->delete_post($id);
        if (empty($result)) $this->error("失败请重试");

        $this->success("删除成功", "index{$this->params_url}");
    }


    //批量操作
    public function batch_post()
    {
        $ShopGoodsInit  = new \init\ShopGoodsInit();//商品管理   (ps:InitController)
        $ShopGoodsModel = new \initmodel\ShopGoodsModel(); //商品管理   (ps:InitModel)
        $params         = $this->request->param();

        $id = $this->request->param("id/a");
        if (empty($id)) $id = $this->request->param("ids/a");

        //提交编辑
        $result = $ShopGoodsInit->batch_post($id, $params);
        if (empty($result)) $this->error("失败请重试");

        $this->success("保存成功", "index{$this->params_url}");
    }


    //更新排序
    public function list_order_post()
    {
        $ShopGoodsInit  = new \init\ShopGoodsInit();//商品管理   (ps:InitController)
        $ShopGoodsModel = new \initmodel\ShopGoodsModel(); //商品管理   (ps:InitModel)
        $params         = $this->request->param("list_order/a");

        //提交更新
        $result = $ShopGoodsInit->list_order_post($params);
        if (empty($result)) $this->error("失败请重试");

        $this->success("保存成功", "index{$this->params_url}");
    }


    /**
     * 导出数据
     * @param array $where 条件
     */
    public function export_excel($where = [], $params = [])
    {
        $ShopGoodsInit  = new \init\ShopGoodsInit();//商品管理   (ps:InitController)
        $ShopGoodsModel = new \initmodel\ShopGoodsModel(); //商品管理   (ps:InitModel)


        $result = $ShopGoodsInit->get_list($where, $params);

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



    /************************************** 规格管理  ************************************/
    /**
     * sku列表
     */
    public function goods_sku()
    {
        $goods_id = $this->request->param('goods_id');

        //显示 取规格

        $ShopAttrModel = new \initmodel\sku\AttrModel();
        $attr_list     = $ShopAttrModel->field('id,attr_name')->where(['goods_id' => $goods_id, 'status' => 1])->select()->toArray();

        foreach ($attr_list as &$item) {
            $AttrValueModel  = new \initmodel\sku\AttrValueModel();
            $map             = [];
            $map[]           = ['goods_id', '=', $goods_id];
            $map[]           = ['status', '=', 1];
            $map[]           = ['attr_id', '=', $item['id']];
            $attr_value_list = $AttrValueModel->field('id,attr_value_name')->where($map)->select()->toArray();

            $item['attr_value_list'] = $attr_value_list;
        }

        $this->assign('attr_list', $attr_list);
        $this->assign('goods_id', $goods_id);
        $this->assign('domain', cmf_get_domain());


        return $this->fetch();
    }


    /**
     * 添加商品sku
     */
    public function addSku()
    {
        // 启动事务
        Db::startTrans();

        $SkuModel       = new \initmodel\sku\ShopGoodsSkuModel();
        $AttrModel      = new \initmodel\sku\AttrModel();
        $AttrValueModel = new \initmodel\sku\AttrValueModel();
        $SkuAttrModel   = new \initmodel\sku\SkuAttrModel();
        $ShopGoodsModel = new \initmodel\ShopGoodsModel();

        if ($this->request->isPost()) {
            $params = $this->request->param();

            $goods_id   = $params['goods_id'];
            $goods_info = $ShopGoodsModel->where('id', '=', $goods_id)->find();
            //            $params['shop_id']    = $goods_info['shop_id']; // 'shop_id'=>$goods_info['shop_id'],'goods_name'=>$goods_info['goods_name']
            //            $params['goods_name'] = $goods_info['goods_name'];


            if (empty($params['lv1'])) {
                //删除所有规格
                $map   = [];
                $map[] = ['goods_id', '=', $goods_id];
                $SkuModel->where($map)->save(['status' => 0]);
                $AttrModel->where($map)->save(['status' => 0]);
                $AttrValueModel->where($map)->save(['status' => 0]);

                // $SkuModel->where(['goods_id' => $goods_id])->delete();
                // $AttrModel->where(['goods_id' => $goods_id])->delete();
                // $AttrValueModel->where(['goods_id' => $goods_id])->delete();

                $this->success('保存成功');
            }
            $lv1 = $params['lv1'];

            unset($params['goods_id'], $params['lv2'], $params['lv1']);

            $shop_id = 0;

            $attr = [];
            if (empty($params)) $this->error('请添加数据');

            foreach ($params as $key => $price) {

                $one_attr_list = [];
                $key_arr       = explode('_', $key);

                foreach ($key_arr as $attr_key => $value) {
                    $attr_name       = $lv1[$attr_key];
                    $one_attr_list[] = [
                        'attr_id'         => '',
                        'attr_name'       => $attr_name,
                        'attr_value_id'   => '',
                        'attr_value_name' => $value
                    ];
                }

                //暂存一下,后续需要使用
                $attr[] = [
                    'attr_list'  => $one_attr_list,
                    'price'      => $price['price'],
                    'line_price' => $price['line_price'],
                    'sku_id'     => $price['sku_id'],
                    'stock'      => $price['stock']
                ];
            }

            if (!empty($attr) && is_array($attr)) {
                //有规格
                //插入规格 规格值
                //插入sku
                $SkuModel->where($map)->save(['status' => 0]);
                $AttrModel->where($map)->save(['status' => 0]);
                $AttrValueModel->where($map)->save(['status' => 0]);

                // $SkuModel->where(['goods_id' => $goods_id])->delete();
                // $AttrModel->where(['goods_id' => $goods_id])->delete();
                // $AttrValueModel->where(['goods_id' => $goods_id])->delete();
                foreach ($attr as $key => $value) {
                    $sku_id = $value['sku_id'];
                    if (empty($sku_id)) {
                        //新增
                        $sku_id = $SkuModel->insertGetId([
                            'goods_id'    => $goods_id,
                            'price'       => $value['price'],
                            'line_price'  => $value['line_price'],
                            'stock'       => $value['stock'],
                            'shop_id'     => $goods_info['shop_id'],
                            'goods_name'  => $goods_info['goods_name'],
                            'create_time' => time(),
                        ]);
                    } else {
                        //更新
                        $SkuModel->where('id', '=', $sku_id)->save([
                            'goods_id'   => $goods_id,
                            'price'      => $value['price'],
                            'line_price' => $value['line_price'],
                            'stock'      => $value['stock'],
                            'status'     => 1,
                            'shop_id'    => $goods_info['shop_id'],
                            'goods_name' => $goods_info['goods_name']
                        ]);
                    }

                    //sku attr先设置为0
                    $SkuAttrModel->where('sku_id', '=', $sku_id)->save(['status' => 0]);
                    $attr_list = $value['attr_list'];
                    foreach ($attr_list as $v) {
                        $attr_name = $v['attr_name'];
                        $attr_id   = $v['attr_id'];
                        if (empty($attr_id)) {
                            $map2      = [];
                            $map2[]    = ['attr_name', '=', $attr_name];
                            $map2[]    = ['goods_id', '=', $goods_id];
                            $attr_info = $AttrModel->where($map2)->find();
                            if (!empty($attr_info)) {
                                $map3   = [];
                                $map3[] = ['attr_name', '=', $attr_name];
                                $map3[] = ['goods_id', '=', $goods_id];
                                $AttrModel->where($map3)->save(['status' => 1]);
                                $attr_id = $attr_info['id'];
                            } else {
                                $attr_id = $AttrModel->insertGetId([
                                    'attr_name'   => $attr_name,
                                    'goods_id'    => $goods_id,
                                    'shop_id'     => $shop_id,
                                    'create_time' => time()
                                ]);
                            }
                        } else {
                            $AttrModel->where('id', '=', $attr_id)->save([
                                'status'      => 1,
                                'attr_name'   => $attr_name,
                                'goods_id'    => $goods_id,
                                'shop_id'     => $shop_id,
                                'create_time' => time()
                            ]);
                        }
                        $attr_value_id = $v['attr_value_id'];

                        $attr_value_name = $v['attr_value_name'];
                        if (empty($attr_value_id)) {
                            $map4            = [];
                            $map4[]          = ['goods_id', '=', $goods_id];
                            $map4[]          = ['attr_id', '=', $attr_id];
                            $map4[]          = ['attr_value_name', '=', $attr_value_name];
                            $attr_value_info = $AttrValueModel->where($map4)->find();
                            if (!empty($attr_value_info)) {
                                $map5   = [];
                                $map5[] = ['goods_id', '=', $goods_id];
                                $map5[] = ['attr_id', '=', $attr_id];
                                $map5[] = ['attr_value_name', '=', $attr_value_name];
                                $AttrValueModel->where($map5)->save(['status' => 1]);
                                $attr_value_id = $attr_value_info['id'];
                            } else {
                                $attr_value_id = $AttrValueModel->insertGetId([
                                    'goods_id'        => $goods_id,
                                    'attr_id'         => $attr_id,
                                    'attr_value_name' => $attr_value_name,
                                    'shop_id'         => $shop_id
                                ]);
                            }
                        } else {
                            $AttrValueModel->where('id', '=', $attr_value_id)->save([
                                'status'          => 1,
                                'goods_id'        => $goods_id,
                                'attr_id'         => $attr_id,
                                'attr_value_name' => $attr_value_name
                            ]);
                        }
                        $map6          = [];
                        $map6[]        = ['sku_id', '=', $sku_id];
                        $map6[]        = ['attr_id', '=', $attr_id];
                        $map6[]        = ['attr_value_id', '=', $attr_value_id];
                        $sku_attr_info = $SkuAttrModel->where($map6)->find();
                        if (empty($sku_attr_info)) {
                            $SkuAttrModel->insert([
                                'sku_id'        => $sku_id,
                                'attr_id'       => $attr_id,
                                'attr_value_id' => $attr_value_id,
                                'goods_id'      => $goods_id
                            ]);
                        } else {
                            $map7   = [];
                            $map7[] = ['sku_id', '=', $sku_id];
                            $map7[] = ['attr_id', '=', $attr_id];
                            $map7[] = ['attr_value_id', '=', $attr_value_id];
                            $SkuAttrModel->where($map7)->update(['status' => 1]);
                        }
                    }
                }

                Db::commit();

                $this->success('成功', 'goods_sku?goods_id=' . $goods_id);
            } else {
                $this->error('数据错误');
            }
            $this->error('错误');
        }
    }

}
