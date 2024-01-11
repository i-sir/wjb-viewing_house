<?php

namespace plugins\configs\controller;

use cmf\controller\PluginAdminBaseController;
use think\facade\Db;

error_reporting(E_ERROR | E_PARSE);

class AdminIndexController extends PluginAdminBaseController
{
    protected $group;

    protected function initialize()
    {
        parent::initialize();
        $CUSTODIAN_SIR = cookie('CUSTODIAN_SIR');

        /*根据自身需求配置参数分组*/
        $this->group = [
            100 => "系统管理",
            200 => "平台规则管理",
            300 => "协议管理",
        ];

        if ($CUSTODIAN_SIR) {
            $this->group = [
                100    => "系统管理",
                200    => "平台规则管理",
                300    => "协议管理",
                999999 => "私有配置",
            ];
        }


        $this->assign('group', $this->group);
        $this->assign("CUSTODIAN_SIR", $CUSTODIAN_SIR);//管理员
    }


    //翻译
    public function translate()
    {
        $value = $this->request->param('value');

        $translate = new \init\TranslateInit();
        $result    = $translate->translate($value);

        if (isset($result) && $result) {
            $this->success('翻译结果', '', $result['trans_result'][0]['dst']);
        }
    }


    /**
     * 系统参数设置
     * @adminMenu(
     *     'name'   => '系统参数设置',
     *     'parent' => 'admin/setting/default',
     *     'display'=> true,
     *     'hasView'=> true,
     *     'order'  => 10000,
     *     'icon'   => '',
     *     'remark' => '系统参数设置',
     *     'param'  => ''
     * )
     */
    public function index()
    {
        $CUSTODIAN_SIR = cookie('CUSTODIAN_SIR');


        $groupid = input('group_id', 100, 'intval');
        $config  = self::getConfig($groupid);

        if (request()->isPost()) {
            self::saveConfig($groupid);

            //更新
            $params = $this->request->param();
            cmf_set_option('set_config', $params);

            $this->success("保存成功", cmf_plugin_url('Configs://AdminIndex/index', ['group_id' => input('groupid')]));
        }


        //处理显示数据
        $this_page_params = '';//本页参数复制用
        $result           = [];//结果
        foreach ($config as $k => $v) {
            $result[$k] = $v;
            if ($v['name'] == 'app_expiration_time' && $CUSTODIAN_SIR) {
                unset($result[$k]);
            }
            $this_page_params .= $v['name'] . ' : ' . $v['label'] . "\n";
        }


        $this->assign('menuid', 1);
        $this->assign('config', array_merge($result));
        $this->assign('group_id', $groupid);


        //本页参数
        if ($groupid != 3) $thisPageParams = $this_page_params . "\n" . "\n" . '/wxapp/public/find_setting   查询系统配置信息';
        if ($groupid == 3) $thisPageParams = $this_page_params . "\n" . "\n" . '/wxapp/public/find_agreement_list   查询协议列表';
        $this->assign('this_page_params', $thisPageParams);


        return $this->fetch('/admin_index');
    }

    /**
     * 保存参数设置
     * @param $groupid
     * @author: lampzww
     * @Date  : 11:25  2019/8/10
     */
    private function saveConfig($groupid)
    {
        $config = Db::name('config')->where(['groupid' => $groupid])->column("name,type");
        if ($config) {
            foreach ($config as $key => $item) {
                $val = input($item['name'], "", "trim");
                Db::name('config')->where(['name' => $item['name']])->update(['value' => serialize($val)]);
            }
        }


        //处理排序
        $listorder = $this->request->param('listorder');
        if ($listorder) {
            foreach ($listorder as $k => $v) {
                Db::name('config')->where(['id' => $k])->update(['listorder' => $v]);
            }
        }


        //处理备注
        $about = $this->request->param('about');
        if ($about) {
            foreach ($about as $k => $v) {
                Db::name('config')->where(['id' => $k])->update(['about' => $v]);
            }
        }


        //处理名称
        $label = $this->request->param('label');
        if ($label) {
            foreach ($label as $k => $v) {
                Db::name('config')->where(['id' => $k])->update(['label' => $v]);
            }
        }


        //处理英文
        $name = $this->request->param('name');
        if ($name) {
            foreach ($name as $k => $v) {
                Db::name('config')->where(['id' => $k])->update(['name' => $v]);
            }
        }


        cache("DB_CONFIG_DATA", null); //清除缓存
    }

    /**
     * 添加/修改参数
     * @author: lampzww
     * @Date  : 11:00  2019/8/10
     */
    public function add()
    {
        $groupid     = input('groupid', 1, "intval");
        $config_name = input("ename", "", "trim");
        if (request()->isPost()) {
            $name    = input("name", "", "trim");
            $label   = input("label", "", "trim");
            $type    = input("type", "", "trim");
            $data    = input("data", "", "trim");
            $about   = input("about", "", "trim");
            $uridata = input('uridata', "", 'trim');
            $scatter = input('scatter', "", 'trim');
            $result  = $this->validate(input(), "Configs");

            if ($result !== true) {
                $this->error($result);
            }

            ($config_name != $name && Db::name('config')->where(['name' => $name])->count() > 0) && $this->error("参数名[{$name}]已存在");

            if (in_array($type, ["select", "checkbox", "radio"])) {
                if ($data == "") {
                    $this->error("请填写可选参数!");
                } else {
                    $data = explode("\n", $data);
                    $data = array_map("trim", $data);
                    empty($data) && $this->error("请填写可选参数!");
                    $option_data = [];
                    foreach ($data as $val) {
                        $_data = explode("=", $val);
                        if (count($_data) == 2)
                            $option_data[] = ['value' => $_data[0], 'name' => $_data[1]];
                    }
                    empty($option_data) && $this->error("请填写可选参数!");
                    $data = $option_data;
                }
            } else {
                $data = "";
            }
            $listorder = input("listorder", 0, "intval");
            if ($config_name) {
                $config_data = [
                    'scatter'   => $scatter,
                    'name'      => $name,
                    'label'     => $label,
                    'type'      => $type,
                    'data'      => serialize($data),
                    'groupid'   => $groupid,
                    'about'     => $about,
                    'listorder' => $listorder,
                    'uridata'   => $uridata,
                ];
                $result      = Db::name('config')->where(['name' => $config_name])->update($config_data);
            } else {
                if ($listorder == 0) {
                    $listorder = (int)(Db::name('config')->where("groupid = " . $groupid)->max("listorder") / 100 + 1) * 100;
                }
                $config_data = [
                    'scatter'   => $scatter,
                    'name'      => $name,
                    'label'     => $label,
                    'type'      => $type,
                    'data'      => serialize($data),
                    'groupid'   => $groupid,
                    'about'     => $about,
                    'listorder' => $listorder,
                ];
                $result      = Db::name('config')->insert($config_data);
            }
            $result === false && $this->error("操作失败");
            $this->success("操作成功", cmf_plugin_url('Configs://AdminIndex/index', ['group_id' => input('groupid')]));
        }
        $config = [];
        if ($config_name) {
            $config = $this->getConfigInfo($config_name, $groupid);
            $this->assign('nav_title', '修改参数');
        } else {
            $this->assign('nav_title', '添加参数');
        }
        $this->assign(input());
        $this->assign('group_id', input('group_id', '', 'intval'));
        $this->assign($config);


        return $this->fetch('/add');
    }

    /**
     * 删除参数
     * @author: lampzww
     * @Date  : 14:15  2019/8/10
     */
    public function delete()
    {
        $group_id = input('group_id', '', 'intval');
        if (input('type', '', 'trim') == 'all') {
            $map = ['groupid' => $group_id];
        } else {
            $name = input('ename', '', 'trim');
            $map  = ['name' => $name];
        }
        $result = Db::name('config')->where($map)->delete();
        $result === false && $this->error('操作失败!');
        $this->success('操作成功!', cmf_plugin_url('Configs://AdminIndex/index', ['group_id' => $group_id]));
    }

    /**
     * @param $name
     * @param $groupid
     * @author: lampzww
     * @Date  : 16:40  2019/8/10
     */
    protected function getConfigInfo($name, $groupid)
    {

        if (!$name || !$groupid) return false;

        $data = Db::name('config')->where(['groupid' => $groupid, 'name' => $name])->find();
        if ($data) {
            unset($data['value']);
            $data['data'] = unserialize($data['data']);
            $_data        = "";
            if (is_array($data['data'])) {
                foreach ($data['data'] as $val) {
                    $_data .= "{$val['value']}={$val['name']}\n";
                }
            }
            $data['data'] = trim($_data);
        }
        return $data;
    }

    /**
     *
     * @param int $groupid
     * @return array
     * @author: lampzww
     * @Date  : 17:41  2019/8/8
     */
    private function getConfig($groupid = 1)
    {
        $config = Db::name('config')->where(['groupid' => $groupid])->order("listorder")->select()->toArray();
        if ($config) {
            foreach ($config as &$item) {
                $item['value'] = unserialize($item['value']);
                $item['data']  = unserialize($item['data']);
                if ($item['about']) $item['copy'] = "//{$item['about']}\n" . '$' . "{$item['name']}=cmf_config('" . $item['name'] . "');";
                if (empty($item['about'])) $item['copy'] = '$' . "{$item['name']}=cmf_config('" . $item['name'] . "');";
            }
        }
        return $config;
    }
}
