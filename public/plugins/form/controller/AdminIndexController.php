<?php
// +----------------------------------------------------------------------
// | ThinkCMF [ WE CAN DO IT MORE SIMPLE ]
// +----------------------------------------------------------------------
// | Copyright (c) 2013-2014 http://www.thinkcmf.com All rights reserved.
// +----------------------------------------------------------------------
// | Author: Dean <zxxjjforever@163.com>
// +----------------------------------------------------------------------

namespace plugins\form\controller;

//Demo插件英文名，改成你的插件英文就行了

use app\admin\model\AdminMenuModel;
use app\admin\model\AuthRuleModel;
use cmf\controller\PluginAdminBaseController;
use plugins\form\model\FormModel;
use think\facade\Cache;
use think\facade\Db;
use think\facade\Log;
use think\Model;
use tree\Tree;
use function DI\string;

/**
 * Class AdminIndexController.
 */
class AdminIndexController extends PluginAdminBaseController
{


    /**
     * @var Model
     */
    private $model;


    protected function initialize()
    {
        $this->model = new FormModel();
    }

    // 数据库信息
    public function db_info()
    {
        $params = $this->request->param();

        $tableName = config('database.connections.mysql.prefix') . $params['table_name'];
        $db        = config('database.connections.mysql.database');
        $sql       = sprintf(
            "select COLUMN_NAME,COLUMN_COMMENT,DATA_TYPE from information_schema.COLUMNS
	where table_name ='%s' and table_schema ='%s'", $tableName, $db);


        $table_result = Db::query($sql);
        $result       = [];
        $html         = '';
        foreach ($table_result as $k => $v) {
            $COLUMN_NAME    = $v['COLUMN_NAME'];
            $COLUMN_COMMENT = $v['COLUMN_COMMENT'];

            if (empty($COLUMN_COMMENT)) $COLUMN_COMMENT = $COLUMN_NAME;
            $result[$k]['key']   = $COLUMN_NAME;
            $result[$k]['value'] = $COLUMN_COMMENT;
            $html                .= '<input style="margin-left: 10px;" type="checkbox" class="form-control" lay-skin="tag" name="keyword[' . $COLUMN_NAME . ']" title="' . $COLUMN_COMMENT . '" >';
        }

        $result['html'] = $html;


        $sql               = 'SELECT * FROM ';
        $sql               .= 'INFORMATION_SCHEMA.TABLES ';
        $sql               .= 'WHERE ';
        $sql               .= "table_name = '{$tableName}'  AND table_schema = '{$db}'";
        $table_result      = Db::query($sql);
        $table_result_name = $table_result[0]['TABLE_COMMENT'];
        $result['tags']    = $table_result_name;

        $this->success('list', '', $result);
    }


    /**
     * 列表
     */
    public function index()
    {
        $tree     = new Tree();
        $parentId = $this->request->param("parent_id", 0, 'intval');
        $result   = AdminMenuModel::order(["list_order" => "ASC"])->select()->toArray();
        $array    = [];
        foreach ($result as $r) {
            $r['selected'] = $r['id'] == $parentId ? 'selected' : '';
            $array[]       = $r;
        }
        $str = "<option value='\$id' \$selected>\$spacer \$name</option>";
        $tree->init($array);
        $selectCategory = $tree->getTree(0, $str);


        $this->assign("select_category", $selectCategory);

        return $this->fetch('/setting');
    }


    /**
     * 设置
     */
    public function setting()
    {
        //获取当前数据库列表
        $sql     = "show tables";
        $re      = Db::query($sql);
        $db      = config('database.connections.mysql.database');
        $db_list = [];
        $this->i = 0;
        foreach ($re as $k => $v) {
            $this->i++;
            $db_item                         = array_values($v);
            $table_name                      = substr($db_item[0], 4);//去掉前缀
            $db_list[$this->i]['table_name'] = $table_name;
            $tableName                       = $db_item[0];
            $sql                             = 'SELECT * FROM ';
            $sql                             .= 'INFORMATION_SCHEMA.TABLES ';
            $sql                             .= 'WHERE ';
            $sql                             .= "table_name = '{$tableName}'  AND table_schema = '{$db}'";
            $table_result                    = Db::query($sql);
            $TABLE_COMMENT                   = $table_result[0]['TABLE_COMMENT'];
            if (empty($TABLE_COMMENT)) $TABLE_COMMENT = $table_name;
            $db_list[$this->i]['table_remark'] = $TABLE_COMMENT;//获取注释
        }


        //获取左侧菜单栏
        $tree     = new Tree();
        $parentId = $this->request->param("parent_id", 0, 'intval');
        $result   = AdminMenuModel::order(["list_order" => "ASC"])->select()->toArray();
        $array    = [];
        foreach ($result as $r) {
            $r['selected'] = $r['id'] == $parentId ? 'selected' : '';
            $array[]       = $r;
        }
        $str = "<option value='\$id' \$selected>\$spacer \$name</option>";
        $tree->init($array);
        $selectCategory = $tree->getTree(0, $str);
        $this->assign("select_category", $selectCategory);
        $this->assign("db_list", $db_list);

        return $this->fetch('/setting');
    }


    /**
     * 提交数据
     * @return void
     * @throws \Exception
     */
    public function settingPost()
    {
        $parm = $this->request->param();

        //读取域名
        $domain_name_url   = cmf_config('domain_name') . '/plugin/form/AdminIndex/settingPost';//线上域名
        $local_domain_name = cmf_config('local_domain_name') . '/plugin/form/AdminIndex/settingPost';//本地域名
        $http_type         = ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] == 'on') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] == 'https')) ? 'https://' : 'http://';
        $domain_url        = $http_type . $_SERVER['SERVER_NAME'];

        //回去url地址
        if ($domain_url == cmf_config('domain_name')) $visit_url = $local_domain_name;//线上访问本地
        if ($domain_url == cmf_config('local_domain_name')) $visit_url = $domain_name_url;//本地访问线上

        dump( $domain_url);
        dump( $visit_url);
        exit();

        //存入数据库
        if (isset($parm['model_name']) && $parm['model_name']) Db::name('form_model')->insert(['json_params' => serialize($parm), 'type' => 1]);
        $json_params = Db::name('form_model')->where('type', '=', 1)->order('id desc')->find();
        $parm_new    = unserialize($json_params['json_params']);
        unset($parm);
        $parm = $parm_new;


        if (!$parm['model_name']) $this->error('请输入 controller/model 名字');


        $keyword = '';//关键字搜索
        if (!empty($parm['keyword']) && $parm['keyword']) {
            foreach ($parm['keyword'] as $k => $v) {
                $keyword .= $k . '|';
            }
            $keyword = rtrim($keyword, '|');
        }

        $AdminMenuParams               = $this->request->param();
        $AdminMenuParams['controller'] = $parm['model_name'];


        //生成菜单
        if (!empty($AdminMenuParams['name']) && !empty($AdminMenuParams['app']) && isset($AdminMenuParams['admin_menu']) && !empty($AdminMenuParams['admin_menu'])) {
            $app        = $this->request->param("app");
            $controller = $parm['model_name'];
            $menuName   = $this->request->param("name");
            $parent_id  = AdminMenuModel::strict(false)->field(true)->insert($AdminMenuParams, true);

            //处理index权限
            $action            = $this->request->param("action");
            $param             = $this->request->param("param");
            $authRuleName      = "$app/$controller/$action";
            $findAuthRuleCount = AuthRuleModel::where([
                'app'  => $app,
                'name' => $authRuleName,
                'type' => 'admin_url',
            ])->count();
            if (empty($findAuthRuleCount)) {
                AuthRuleModel::insert([
                    "name"  => $authRuleName,
                    "app"   => $app,
                    "type"  => "admin_url", //type 1-admin rule;2-user rule
                    "title" => $menuName,
                    'param' => $param,
                ]);
            }


            $menu['parent_id']  = $parent_id;
            $menu['app']        = $AdminMenuParams['app'];
            $menu['controller'] = $AdminMenuParams['controller'];
            $menu['action']     = 'edit';
            $menu['name']       = '编辑';
            if (!empty($AdminMenuParams['index_edit'])) {
                $AdminMenuCount = AdminMenuModel::where([
                    'app'        => $AdminMenuParams['app'],
                    'controller' => $AdminMenuParams['controller'],
                    'action'     => $menu['action'],
                ])->count();
                if (empty($AdminMenuCount)) {
                    AdminMenuModel::strict(false)->insert($menu);
                }


                $authRuleName      = "$app/$controller/edit";
                $findAuthRuleCount = AuthRuleModel::where([
                    'app'  => $app,
                    'name' => $authRuleName,
                    'type' => 'admin_url',
                ])->count();
                if (empty($findAuthRuleCount)) {
                    AuthRuleModel::insert([
                        "name"  => $authRuleName,
                        "app"   => $app,
                        "type"  => "admin_url", //type 1-admin rule;2-user rule
                        "title" => $menuName . '-' . $menu['name'],
                    ]);
                }
            }


            $menu['action'] = 'add';
            $menu['name']   = '添加';
            if (!empty($AdminMenuParams['index_add'])) {
                $AdminMenuCount = AdminMenuModel::where([
                    'app'        => $AdminMenuParams['app'],
                    'controller' => $AdminMenuParams['controller'],
                    'action'     => $menu['action'],
                ])->count();
                if (empty($AdminMenuCount)) {
                    AdminMenuModel::strict(false)->insert($menu);
                }


                $authRuleName      = "$app/$controller/add";
                $findAuthRuleCount = AuthRuleModel::where([
                    'app'  => $app,
                    'name' => $authRuleName,
                    'type' => 'admin_url',
                ])->count();
                if (empty($findAuthRuleCount)) {
                    AuthRuleModel::insert([
                        "name"  => $authRuleName,
                        "app"   => $app,
                        "type"  => "admin_url", //type 1-admin rule;2-user rule
                        "title" => $menuName . '-' . $menu['name'],
                    ]);
                }
            }


            $menu['action'] = 'find';
            $menu['name']   = '查看';
            if (!empty($AdminMenuParams['index_find'])) {

                $AdminMenuCount = AdminMenuModel::where([
                    'app'        => $AdminMenuParams['app'],
                    'controller' => $AdminMenuParams['controller'],
                    'action'     => $menu['action'],
                ])->count();
                if (empty($AdminMenuCount)) {
                    AdminMenuModel::strict(false)->insert($menu);
                }


                $authRuleName      = "$app/$controller/find";
                $findAuthRuleCount = AuthRuleModel::where([
                    'app'  => $app,
                    'name' => $authRuleName,
                    'type' => 'admin_url',
                ])->count();
                if (empty($findAuthRuleCount)) {
                    AuthRuleModel::insert([
                        "name"  => $authRuleName,
                        "app"   => $app,
                        "type"  => "admin_url", //type 1-admin rule;2-user rule
                        "title" => $menuName . '-' . $menu['name'],
                    ]);
                }
            }


            $menu['action'] = 'delete';
            $menu['name']   = '删除';
            if (!empty($AdminMenuParams['index_delete']) || !empty($AdminMenuParams['index_delete_s'])) {
                $AdminMenuCount = AdminMenuModel::where([
                    'app'        => $AdminMenuParams['app'],
                    'controller' => $AdminMenuParams['controller'],
                    'action'     => $menu['action'],
                ])->count();
                if (empty($AdminMenuCount)) {
                    AdminMenuModel::strict(false)->insert($menu);
                }


                $authRuleName      = "$app/$controller/delete";
                $findAuthRuleCount = AuthRuleModel::where([
                    'app'  => $app,
                    'name' => $authRuleName,
                    'type' => 'admin_url',
                ])->count();
                if (empty($findAuthRuleCount)) {
                    AuthRuleModel::insert([
                        "name"  => $authRuleName,
                        "app"   => $app,
                        "type"  => "admin_url", //type 1-admin rule;2-user rule
                        "title" => $menuName . '-' . $menu['name'],
                    ]);
                }
            }


            $menu['action'] = 'recommend_post';
            $menu['name']   = '推荐';
            if (!empty($AdminMenuParams['index_recommend'])) {
                $AdminMenuCount = AdminMenuModel::where([
                    'app'        => $AdminMenuParams['app'],
                    'controller' => $AdminMenuParams['controller'],
                    'action'     => $menu['action'],
                ])->count();
                if (empty($AdminMenuCount)) {
                    AdminMenuModel::strict(false)->insert($menu);
                }

                $authRuleName      = "$app/$controller/recommend_post";
                $findAuthRuleCount = AuthRuleModel::where([
                    'app'  => $app,
                    'name' => $authRuleName,
                    'type' => 'admin_url',
                ])->count();
                if (empty($findAuthRuleCount)) {
                    AuthRuleModel::insert([
                        "name"  => $authRuleName,
                        "app"   => $app,
                        "type"  => "admin_url", //type 1-admin rule;2-user rule
                        "title" => $menuName . '-' . $menu['name'],
                    ]);
                }
            }

            $menu['action'] = 'list_order_post';
            $menu['name']   = '排序';
            if (!empty($AdminMenuParams['index_list_order'])) {
                $AdminMenuCount = AdminMenuModel::where([
                    'app'        => $AdminMenuParams['app'],
                    'controller' => $AdminMenuParams['controller'],
                    'action'     => $menu['action'],
                ])->count();
                if (empty($AdminMenuCount)) {
                    AdminMenuModel::strict(false)->insert($menu);
                }


                $authRuleName      = "$app/$controller/list_order_post";
                $findAuthRuleCount = AuthRuleModel::where([
                    'app'  => $app,
                    'name' => $authRuleName,
                    'type' => 'admin_url',
                ])->count();
                if (empty($findAuthRuleCount)) {
                    AuthRuleModel::insert([
                        "name"  => $authRuleName,
                        "app"   => $app,
                        "type"  => "admin_url", //type 1-admin rule;2-user rule
                        "title" => $menuName . '-' . $menu['name'],
                    ]);
                }
            }


            $this->_exportAppMenuDefaultLang();
        }


        //规整一个input框中
        $parm['controllers']    = $parm['model_name'];
        $parm['root_menu_name'] = $parm['model_name'];
        $parm['menu']           = $parm['model_name'];
        $parm['menu_parent']    = 'default';


        //查询表备注名字
        $table_name        = env('DATABASE_PREFIX') . $parm['table_name'];
        $database          = env('DATABASE.DATABASE');
        $sql               = 'SELECT * FROM ';
        $sql               .= 'INFORMATION_SCHEMA.TABLES ';
        $sql               .= 'WHERE ';
        $sql               .= "table_name = '{$table_name}'  AND table_schema = '{$database}'";
        $table_result      = Db::query($sql);
        $table_result_name = $table_result[0]['TABLE_COMMENT'];

        if (!empty($parm['tags'])) $table_result_name = $parm['tags'];


        $controllers = $parm['controllers'];

        // 得到表中的所有字段
        $fields = $this->model->getField($parm['table_name']);
        if (count($fields) < 2) $this->error("获取表中的字段少于2");


        $parm['model_name'] = $parm['model_name'] . 'Model';//model


        foreach ($fields as $key => &$val) {
            $field        = '{$vo.' . $val["COLUMN_NAME"] . '}';
            $val['field'] = $field;
            $val['type']  = $this->get_label($val);


            //默认备注信息
            $val['comment_name'] = $val['COLUMN_COMMENT'];

            //备注信息,后面生成信息使用
            $val['comment_name_remark'] = $val['COLUMN_COMMENT'];
            if ($val['DATA_TYPE'] == 'tinyint') {
                $comment_name_remark        = $this->getParams($val['COLUMN_COMMENT'], ':')[0];
                $val['COLUMN_COMMENT']      = $comment_name_remark;
                $val['comment_name_remark'] = $comment_name_remark;
            }


            //default
            $val['value'] = "{\${$val['COLUMN_NAME']}|default=''}";

            //编辑页面
            $val['edit_html'] = '';
            if ($val['type'] == 'image') $val['edit_html'] = $this->get_edit_html('image', $val, "{\${$val['COLUMN_NAME']}}", $key, $val['COLUMN_NAME']);
            if ($val['type'] == 'images') $val['edit_html'] = $this->get_edit_html('images', $val, "{\${$val['COLUMN_NAME']}}", $key, $val['COLUMN_NAME']);
            if ($val['type'] == 'video') $val['edit_html'] = $this->get_edit_html('video', $val, "{\${$val['COLUMN_NAME']}}", $key, $val['COLUMN_NAME']);
            if ($val['type'] == 'file') $val['edit_html'] = $this->get_edit_html('file', $val, "{\${$val['COLUMN_NAME']}}", $key, $val['COLUMN_NAME']);
            if ($val['type'] == 'content') {
                $content_html     = $this->get_edit_html('content', $val, "{\${$val['COLUMN_NAME']}}", $key, $val['COLUMN_NAME']);
                $val['html']      = $content_html;
                $val['edit_html'] = $content_html;
            }


            //index页面
            $val['index_html'] = '';
            if ($val['type'] != 'file' && $val['type'] != 'video' && $val['type'] != 'image') {
                $val['index_html'] = $this->get_index_html('rests', $val, "{\${$val['COLUMN_NAME']}}", $key, $val['COLUMN_NAME']);
            }
            if ($val['type'] == 'image') $val['index_html'] = $this->get_index_html('image', $val, "{\${$val['COLUMN_NAME']}}", $key, $val['COLUMN_NAME']);
            if ($val['type'] == 'video') $val['index_html'] = $this->get_index_html('video', $val, "{\${$val['COLUMN_NAME']}}", $key, $val['COLUMN_NAME']);
            if ($val['type'] == 'file') $val['index_html'] = $this->get_index_html('file', $val, "{\${$val['COLUMN_NAME']}}", $key, $val['COLUMN_NAME']);
            if ($val['type'] == 'user_id') $val['index_html'] = $this->get_index_html('user_id', $val, "{\${$val['COLUMN_NAME']}}", $key, $val['COLUMN_NAME']);


            //find详情页面
            $val['find_html'] = '';
            if ($val['type'] != 'file' && $val['type'] != 'video' && $val['type'] != 'image') {
                $val['find_html'] = $this->get_find_html('rests', $val, "{\${$val['COLUMN_NAME']}}", $key, $val['COLUMN_NAME']);
            }
            if ($val['type'] == 'image') $val['find_html'] = $this->get_find_html('image', $val, "{\${$val['COLUMN_NAME']}}", $key, $val['COLUMN_NAME']);
            if ($val['type'] == 'video') $val['find_html'] = $this->get_find_html('video', $val, "{\${$val['COLUMN_NAME']}}", $key, $val['COLUMN_NAME']);
            if ($val['type'] == 'file') $val['find_html'] = $this->get_find_html('file', $val, "{\${$val['COLUMN_NAME']}}", $key, $val['COLUMN_NAME']);
            if ($val['type'] == 'user_id') $val['find_html'] = $this->get_find_html('user_id', $val, "{\${$val['COLUMN_NAME']}}", $key, $val['COLUMN_NAME']);


            //处理时间字段
            if ($val['COLUMN_NAME'] == 'create_time') $val['index_html'] = "{\$vo.{$val['COLUMN_NAME']}|date='Y-m-d H:i:s'}";


            //特殊处理
            if (in_array($val['COLUMN_NAME'], ['id', 'user_id', 'create_time', 'status'])) {
                $val['COLUMN_COMMENT'] = $val['COLUMN_NAME'];//字段名为注释
                if ($val['COLUMN_NAME'] == 'id') $val['COLUMN_COMMENT'] = 'ID';
                if ($val['COLUMN_NAME'] == 'user_id') $val['COLUMN_COMMENT'] = '用户信息';
                if ($val['COLUMN_NAME'] == 'create_time') $val['COLUMN_COMMENT'] = '创建时间';
                if ($val['COLUMN_NAME'] == 'status') $val['COLUMN_COMMENT'] = '状态';
            }

            //如果字段备注为空
            if (empty($val['COLUMN_COMMENT'])) {
                if ($val['COLUMN_NAME'] == 'name') {
                    $val['COLUMN_COMMENT'] = '名称';
                } else {
                    $val['COLUMN_COMMENT'] = $this->translate($val['COLUMN_NAME']);
                }
            }

        }
        //foreach 循环字段结束


        //如果需要数字转文字,  处理   字段名_text文字格式
        $init_field_value        = $this->get_init_field_text($fields);
        $parm['init_field']      = $init_field_value['init_field'];
        $parm['init_field_text'] = $init_field_value['init_field_text'];


        //api文件
        if (isset($parm['api_controller']) && $parm['api_controller']) {
            $controller_content = $this->ApiControllerViews($parm, $controllers, $fields, $table_result_name, $keyword);//api控制器
            $this->model->template_build(CMF_ROOT . "/api/wxapp/controller/" . ucfirst($parm['controllers']) . 'Controller.php', $controller_content);
        }


        //api模型 && 先关掉
        //        if (isset($parm['api_model']) && $parm['api_model']) {
        //            $model_content = $this->ApiModelViews($parm, $controllers, $fields, $table_result_name);//api模型
        //            $this->model->template_build(CMF_ROOT . "/api/wxapp/model/" . ucfirst($parm['model_name']) . '.php', $model_content);
        //        }


        //后台控制器
        if (isset($parm['admin_controller']) && $parm['admin_controller']) {
            $controller_content = $this->AdminControllerViews($parm, $controllers, $fields, $keyword, $table_result_name);
            $this->model->template_build(APP_PATH . "/admin/controller/" . ucfirst($parm['controllers']) . 'Controller.php', $controller_content);
        }


        //后台模型 && 先关掉
        //        if (isset($parm['admin_model']) && $parm['admin_model']) {
        //            $model_content = $this->AdminModelViews($parm, $controllers, $fields, $table_result_name);
        //            $this->model->template_build(APP_PATH . "/admin/model/" . ucfirst($parm['model_name']) . '.php', $model_content);
        //        }


        //init 公共模型Model
        $initmodel_content = $this->InitModelViews($parm, $controllers, $fields, $table_result_name);
        $this->model->template_build(CMF_ROOT . "/extend/initmodel/" . ucfirst($parm['model_name']) . '.php', $initmodel_content);


        //init
        if (isset($controllers) && $controllers) {
            $controller_content = $this->InitViews($controllers, $parm, $table_result_name, $fields);
            $this->model->template_build(CMF_ROOT . "/extend/init/" . ucfirst($parm['controllers']) . 'Init.php', $controller_content);
        }


        //后台视图
        if (isset($parm['admin_view']) && $parm['admin_view']) {
            $this->model->template_View($parm,
                $this->indexViews($parm, $controllers, $fields, $table_result_name),
                $this->addViews($parm, $controllers, $fields, $table_result_name),
                $this->editViews($parm, $controllers, $fields, $table_result_name),
                $this->formViews($parm, $controllers, $fields),
                $this->findViews($parm, $controllers, $fields));
        }


        $remark = "表名:{$parm['table_name']}  -------  控制器(tags):{$parm['tags']}";
        Db::name('form_model')->insert(['json_params' => $visit_url, 'type' => 2, 'remark' => $remark]);

        $this->error("操作成功数据保存");
    }


    /**
     * 翻译
     * @param string $value 转入翻译内容
     * @return mixed
     *                      https://kf104.aulod.com/plugin/form/AdminIndex/translate?value=你好
     */
    public function translate($value = 'undefined')
    {
        $translate = new \init\TranslateInit();
        $result    = $translate->translate($value, 'en', 'zh');

        if (isset($result['trans_result']) && !empty($result['trans_result'])) return $result['trans_result'][0]['dst'];
        if (empty($result['trans_result'])) return '';

    }


    //获取url
    public function get_url()
    {
        $res = Db::name('form_model')->where('type', '=', 2)->order('id desc')->find();
        $this->success("请求成功", '', $res);
    }


    /**
     * 导出后台菜单语言包
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    private function _exportAppMenuDefaultLang()
    {
        $menus         = AdminMenuModel::order(["app" => "ASC", "controller" => "ASC", "action" => "ASC"])->select();
        $langDir       = cmf_current_lang();
        $adminMenuLang = CMF_DATA . "lang/" . $langDir . "/admin_menu.php";

        if (!empty($adminMenuLang) && !file_exists_case($adminMenuLang)) {
            mkdir(dirname($adminMenuLang), 0777, true);
        }

        $lang = [];

        foreach ($menus as $menu) {
            $lang_key        = strtoupper($menu['app'] . '_' . $menu['controller'] . '_' . $menu['action']);
            $lang[$lang_key] = $menu['name'];
        }

        $langStr = var_export($lang, true);
        $langStr = preg_replace("/\s+\d+\s=>\s(\n|\r)/", "\n", $langStr);

        if (!empty($adminMenuLang)) {
            file_put_contents($adminMenuLang, "<?php\nreturn $langStr;");
        }
    }


    /**
     * 获取字段 数字对应文字  1=未支付
     * @param $fields
     */
    public function get_init_field_text($fields)
    {
        $init_field      = '';
        $init_field_text = '';
        foreach ($fields as $key => $val) {
            if ($val['DATA_TYPE'] == 'tinyint') {
                $comment_name = $this->getParams($val['comment_name'], ':');
                if (!isset($comment_name[1]) || empty($comment_name[1])) break; // 退出循环
                $comment_name_remark = $this->getParams($comment_name[1]);
                //处理数组值
                $temporary_value = '';
                foreach ($comment_name_remark as $k => $v) {
                    $v_key           = (int)$v;
                    $v_value         = preg_replace('/[0-9]/', '', $v);
                    $temporary_value .= "$v_key=>'$v_value',";
                }
                $temporary_value = rtrim($temporary_value, ",");
                $init_field      .= "public $" . "{$val['COLUMN_NAME']} =[{$temporary_value}];//$comment_name[0] \n";
                $init_field_text .= '$item' . "['{$val['COLUMN_NAME']}_text']=" . '$this->' . "{$val['COLUMN_NAME']}" . '[$item' . "['{$val['COLUMN_NAME']}']];//$comment_name[0] \n";
            }
        }


        return ['init_field' => $init_field, 'init_field_text' => $init_field_text];
    }

    /**
     * 生成代码 form
     * @param $type         类型 images
     * @param $field        字段信息
     * @param $fields_value 模板展示文件
     * @param $i            下标
     * @param $f            名字去除{}
     * @return void
     */
    public function get_edit_html($type, $field, $fields_value, $i, $f)
    {
        $result = '';


        if ($type == 'images') {
            $f_i  = '$' . $f;
            $key  = '{$key}';
            $vo   = '{$vo}';
            $vos  = '$vo';
            $keys = '$key';

            $saved  = "$('#saved-goods-image{$key}')";
            $saved  = "{{$saved}remove();}";
            $remove = "<a href='javascript:(function()$saved)();'>移除</a>";

            $result .= "<if condition='!empty($f_i)'>" . "\n";
            $result .= "<ul id='photos-goods-$i' class='pic-list list-unstyled form-inline'>" . "\n";
            $result .= "<foreach name='$f' item='vo'>" . "\n";
            $result .= "<li id='saved-goods-image$key'>" . "\n";
            $result .= "<div style='float:left; width:90px;'>" . "\n";
            $result .= "<input id='photo-goods-$key' type='hidden' name='images[]' value='$vo ='>" . "\n";
            $result .= "<img id='photo-goods-$key-preview' src='{:cmf_get_image_preview_url($vos)}' width='80' onclick='parent.imagePreviewDialog(this.src);'>" . "\n";
            $result .= '<a href="javascript:uploadOneImage(' . "'图片上传'" . ',' . "#photo-goods-$key" . ');">替换</a>' . "\n";
            $result .= $remove . "\n";
            $result .= "</div>" . "\n";
            $result .= "</li>" . "\n";
            $result .= "</foreach>" . "\n";
            $result .= "</ul>" . "\n";
            $result .= "<else/>" . "\n";
            $result .= "<ul id='photos-goods' class='pic-list list-unstyled form-inline'>" . "\n";
            $result .= "<li id='saved-goods-image'>" . "\n";
            $result .= "<div style='float:left; width:90px;'>" . "\n";
            $result .= "</div>" . "\n";
            $result .= "</li>" . "\n";
            $result .= "</ul>" . "\n";
            $result .= "</if>" . "\n";
            $result .= '<a  class="btn btn-sm btn-default" href="javascript:uploadOneImage(' . "'图片上传'" . ',' . "'#photos-goods'" . ',' . "photos-goods-item-tpl-$i" . '); ">选择图片</a>' . "\n";

            $result .= "<script type='text/html' id='photos-goods-item-tpl-$i'>
            <li id='saved-goods-image{id}'>
                <div style='float:left; width:90px;'>
                    <input id='photo-goods-{id}' type='hidden' name='images[]' value='{filepath}'>
                    <img id='photo-goods-{id}-preview' src='{url}' width='80'
                         onclick='imagePreviewDialog(this.src);'>
                    <a href='javascript:uploadOneImage('图片上传','#photo-goods-{id}');'>替换</a>
            " . $remove . "
                </div>
            </li>
        </script>";
        }


        if ($type == 'video') {
            $f_i    = '$' . $f;
            $result .= '<input type="text" class="form-control post-params item-left"  name="' . $f . '"  id="file-video-000000' . $i . '"  
                         readonly="readonly"  value="{' . $f_i . '}">' . "\n";
            $result .= "<if condition='!empty($f_i)'>" . "\n";
            $result .= '<a id="file-video-000000' . $i . '-preview" href="{:cmf_get_file_download_url(' . $f_i . ')}"
										target="_blank">下载</a>' . "\n";
            $result .= '</if>' . "\n";
            $result .= '<a href="javascript:uploadOne(' . "'视频上传'" . ',' . "'#file-video-000000$i'" . ',' . "'video'" . ');">上传</a>' . "\n";
        }

        if ($type == 'file') {
            $f_i    = '$' . $f;
            $result .= '<input type="text" class="form-control post-params item-left" name="' . $f . '"  id="file-000000' . $i . '"  
                          readonly="readonly" value="{' . $f_i . '}">' . "\n";
            $result .= "<if condition='!empty($f_i)'>" . "\n";
            $result .= '<a id="file-000000' . $i . '-preview" href="{:cmf_get_file_download_url(' . $f_i . ')}"
										target="_blank">下载</a>' . "\n";
            $result .= '</if>' . "\n";
            $result .= '<a href="javascript:uploadOne(' . "'文件上传'" . ',' . "'#file-000000$i'" . ',' . "'file'" . ');">上传</a>' . "\n";
        }


        if ($type == 'image') {
            $f_i    = '$' . $f;
            $f_i_a  = "'{:cmf_get_asset_url($f_i)}'";//a链接打开图片
            $result .= '<input type="hidden" class="form-control post-params item-left" name="' . $f . '"  id="photo-000000' . $i . '"  
                           value="{' . $f_i . '}">' . "\n";
            $result .= "<if condition='!empty($f_i)'>" . "\n";
            $result .= '<a href="javascript:imagePreviewDialog(' . $f_i_a . ');">' . "\n";
            $result .= "<img src='{:cmf_get_image_preview_url($f_i)}' id='photo-000000$i-preview' style='width: 85px;height: 80px'>" . "\n";
            $result .= '</a>' . "\n";
            $result .= '<else/>' . "\n";
            $result .= "<img src='/static/images/default.png' id='photo-000000$i-preview' style='width: 85px;height: 80px'>" . "\n";
            $result .= '</if>' . "\n";
            $result .= '<a href="javascript:uploadOneImage(' . "'图片上传'" . ',' . "'#photo-000000$i'" . ',' . "'image'" . ');">上传</a>' . "\n";
            $result .= '<a onclick="' . "$('#photo-000000$i-preview').attr('src','__TMPL__/public/assets/images/default-thumbnail.png');$('#photo-000000$i').val('');return false;" . '">取消图片</a>' . "\n";
        }


        if ($type == 'content') {
            $f_i    = '$' . $f;
            $result .= '{:cmf_replace_content_file_url(htmlspecialchars_decode(' . $f_i . '))}';
        }


        return $result;
    }


    /**
     * 生成代码 index
     * @param $type         类型 images
     * @param $field        字段信息
     * @param $fields_value 模板展示文件
     * @param $i            下标
     * @param $f            名字去除{}
     * @return void
     */
    public function get_index_html($type, $field, $fields_value, $i, $f)
    {
        $result = '';
        $f_i    = '$vo.' . $f;

        if ($type == 'video') {
            $result .= "<if condition='!empty($f_i)'>" . "\n";
            $result .= '<a href="{:cmf_get_file_download_url(' . $f_i . ')}"
										target="_blank">下载</a>' . "\n";
            $result .= '</a>' . "\n";
            $result .= '<else/>' . "\n";
            $result .= '暂无上传' . "\n";
            $result .= '</if>' . "\n";
        }

        if ($type == 'file') {
            $result .= "<if condition='!empty($f_i)'>" . "\n";
            $result .= '<a href="{:cmf_get_file_download_url(' . $f_i . ')}"
										target="_blank">下载</a>' . "\n";
            $result .= '</a>' . "\n";
            $result .= '<else/>' . "\n";
            $result .= '暂无上传' . "\n";
            $result .= '</if>' . "\n";
        }

        if ($type == 'image') {
            $get_image = "'{:cmf_get_asset_url($f_i)}'";
            $result    .= "<if condition='!empty($f_i)'>" . "\n";
            $result    .= '<a href="javascript:imagePreviewDialog(' . $get_image . ');">' . "\n";
            $result    .= "<img src='{:cmf_get_asset_url($f_i)}' style='width: 35px;height: 35px'>" . "\n";
            $result    .= '</a>' . "\n";
            $result    .= '<else/>' . "\n";
            $result    .= '暂无上传' . "\n";
            $result    .= '</if>' . "\n";
        }


        if ($type == 'rests') {
            //如果字段类型为 tinyint那么会有一个  字段名_text 文本展示字段 替换一下
            if ($field['DATA_TYPE'] == 'tinyint') $f_i = $f_i . '_text';
            $result = '{' . $f_i . '}';
        }


        if ($type == 'user_id') {
            $avatar_a     = "'" . '{:cmf_get_asset_url($vo.user_info.avatar)}' . "'";
            $avatar       = '$vo.user_info.avatar';
            $openid       = "'" . '{$vo.user_info.openid}' . "'";
            $nickname     = '{$vo.user_info.nickname}';
            $is_user_info = '$vo.user_info';
            $result       .= "<if condition='!empty($is_user_info)'>" . "\n";
            $result       .= '<div style="">' . "\n";
            $result       .= '<p>(ID:{$vo.user_info.id})</p>' . "\n";
            $result       .= '<a href="javascript:imagePreviewDialog(' . $avatar_a . ');">' . "\n";
            $result       .= "<img src='{:cmf_get_asset_url($avatar)}' style='width: 35px;height: 35px;border-radius:30px;'>" . "\n";
            $result       .= '</a>' . "\n";
            $result       .= '<span ondblclick="copyContent(' . $openid . ')">' . $nickname . '</span>' . "\n";
            $result       .= '</div>' . "\n";
            $result       .= '<else/>' . "\n";
            $result       .= '已删除' . "\n";
            $result       .= '</if>' . "\n";
        }


        return $result;
    }


    /**
     * 生成代码 find详情页
     * @param $type         类型 images
     * @param $field        字段信息
     * @param $fields_value 模板展示文件
     * @param $i            下标
     * @param $f            名字去除{}
     * @return void
     */
    public function get_find_html($type, $field, $fields_value, $i, $f)
    {
        $result = '';
        $f_i    = "$" . $f;

        if ($type == 'video') {
            $result .= "<if condition='!empty($f_i)'>" . "\n";
            $result .= '<a href="{:cmf_get_file_download_url(' . $f_i . ')}"
										target="_blank">下载</a>' . "\n";
            $result .= '</a>' . "\n";
            $result .= '<else/>' . "\n";
            $result .= '暂无上传' . "\n";
            $result .= '</if>' . "\n";
        }

        if ($type == 'file') {
            $result .= "<if condition='!empty($f_i)'>" . "\n";
            $result .= '<a href="{:cmf_get_file_download_url(' . $f_i . ')}"
										target="_blank">下载</a>' . "\n";
            $result .= '</a>' . "\n";
            $result .= '<else/>' . "\n";
            $result .= '暂无上传' . "\n";
            $result .= '</if>' . "\n";
        }

        if ($type == 'image') {
            $get_image = "'{:cmf_get_asset_url($f_i)}'";
            $result    .= "<if condition='!empty($f_i)'>" . "\n";
            $result    .= '<a href="javascript:imagePreviewDialog(' . $get_image . ');">' . "\n";
            $result    .= "<img src='{:cmf_get_asset_url($f_i)}' style='width: 35px;height: 35px'>" . "\n";
            $result    .= '</a>' . "\n";
            $result    .= '<else/>' . "\n";
            $result    .= '暂无上传' . "\n";
            $result    .= '</if>' . "\n";
        }

        if ($type == 'rests') {
            //如果字段类型为 tinyint那么会有一个  字段名_text 文本展示字段 替换一下
            if ($field['DATA_TYPE'] == 'tinyint') $f_i = $f_i . '_text';
            $result = '{' . $f_i . "|default=''" . '}';
        }


        if ($type == 'user_id') {
            $avatar_a     = "'" . '{:cmf_get_asset_url($user_info.avatar)}' . "'";
            $avatar       = '$user_info.avatar';
            $openid       = "'" . '{$user_info.openid}' . "'";
            $nickname     = '{$user_info.nickname}';
            $is_user_info = '$user_info';
            $result       .= "<if condition='!empty($is_user_info)'>" . "\n";
            $result       .= '<div style="">' . "\n";
            $result       .= '<p>(ID:{$user_info.id})</p>' . "\n";
            $result       .= '<a href="javascript:imagePreviewDialog(' . $avatar_a . ');">' . "\n";
            $result       .= "<img src='{:cmf_get_asset_url($avatar)}' style='width: 35px;height: 35px;border-radius:30px;'>" . "\n";
            $result       .= '</a>' . "\n";
            $result       .= '<span ondblclick="copyContent(' . $openid . ')">' . $nickname . '</span>' . "\n";
            $result       .= '</div>' . "\n";
            $result       .= '<else/>' . "\n";
            $result       .= '已删除' . "\n";
            $result       .= '</if>' . "\n";
        }

        return $result;
    }


    /**
     * 获取 对应标签
     * @param $fields
     * @return void
     */
    public function get_label($field)
    {
        $template = [
            'user_id',
            'password',
            'image',
            'images',
            'video',
            'file',
            'ids',
            'id',
            'is',
            'textarea',
            'date',
            'ext',
            'lnglat',
        ];


        if ($field['COLUMN_NAME'] == 'id') return 'number';


        foreach ($template as $k => $v) {
            if ($field['COLUMN_NAME'] == $v) {
                return $v;
            } else {
                $name     = explode("_", $field['COLUMN_NAME']);
                $count    = count($name);
                $new_name = $name[$count - 1];
                if ($new_name == 'content' && $field['DATA_TYPE'] == 'text') return 'content';

                if ($v == $new_name) return $v;
            }

            //文本域
            if ($field['COLUMN_NAME'] == 'abstract' || $field['COLUMN_NAME'] == 'introduce') {
                return 'textarea';
            }
        }

        if (!isset($template_id) || empty($template_id)) {
            return 'text';
        }

    }


    /**
     * 后台控制 渲染代码
     * @param $parm
     * @param $controllers
     * @param $fields
     * @param $keyword            搜索关键字
     * @param $table_result_name  表备注
     * @return array|false|string|string[]
     */
    private function AdminControllerViews($parm, $controllers, $fields, $keyword = 'id', $table_result_name)
    {
        $content   = file_get_contents(CMF_ROOT . 'public/plugins/form/view/template/controller/FooController.html');
        $InitName  = "{$controllers}Init";
        $InitModel = "{$controllers}Model";


        $root_menu_name = '';
        $date           = date('Y-m-d H:i:s');
        $Controller     = "new \app\admin\controller\\" . ucfirst($parm['controllers']) . 'Controller();';
        if ($parm['root_menu_name']) {
            $root_menu_name = <<<EOF
/**
    * @adminMenuRoot(
    *     "name"                =>"{$parm['root_menu_name']}",
    *     "controller_name"     =>"{$parm['controllers']}",
    *     "table_name"          =>"{$parm['table_name']}",
    *     "action"              =>"default",
    *     "parent"              =>"",
    *     "display"             => true,
    *     "order"               => 10000,
    *     "icon"                =>"none",
    *     "remark"              =>"$table_result_name",
    *     "author"              =>"",
    *     "create_time"         =>"$date",
    *     "version"             =>"1.0",
    *     "use"                 => $Controller
    * )
    */
EOF;
        }

        $get_list = '';

        //admin 是否开启分页
        if (isset($parm['admin_paginate']) && !empty($parm['admin_paginate'])) $get_list = 'get_list_paginate';
        if (!isset($parm['admin_paginate']) && empty($parm['admin_paginate'])) $get_list = 'get_list';

        $content = str_replace(
            ['%InitName%', '%InitModel%', '%root_menu_name%', '%menu%', '%menu_parent%', '%controller_name%', '%model_name%', '%keyword%', '%table_result_name%', '%get_list%'],
            [$InitName, $InitModel, $root_menu_name, $parm['menu'], $parm['menu_parent'], $parm['controllers'], $parm['model_name'], $keyword, $table_result_name, $get_list],
            $content
        );


        return $content;
    }


    /**
     * 后台模型 渲染代码
     * @param $parm
     * @param $controllers
     * @param $fields
     * @param $table_result_name 表备注
     * @return array|false|string|string[]
     */
    private function AdminModelViews($parm, $controllers, $fields, $table_result_name)
    {
        $content = file_get_contents(CMF_ROOT . '/public/plugins/form/view/template/model/Foo.html');


        $paginate = '';


        $root_menu_name = '';
        $date           = date('Y-m-d H:i:s');
        $Controller     = "new \app\admin\model\\" . ucfirst($parm['controllers']) . 'Model();';
        if ($parm['root_menu_name']) {
            $root_menu_name = <<<EOF
/**
    * @AdminModel(
    *     "name"             =>"{$parm['root_menu_name']}",
    *     "table_name"       =>"{$parm['table_name']}",
    *     "model_name"       =>"{$parm['model_name']}",
    *     "remark"           =>"$table_result_name",
    *     "author"           =>"",
    *     "create_time"      =>"$date",
    *     "version"          =>"1.0",
    *     "use"              => $Controller
    * )
    */
EOF;
        }


        $this->assign('model_name', $parm['model_name']);
        $this->assign('table_name', $parm['table_name']);


        $content = str_replace(
            ['%model_name%', '%table_name%', '%table_result_name%', '%paginate%', '%root_menu_name%'],
            [$parm['model_name'], $parm['table_name'], $table_result_name, $paginate, $root_menu_name],
            $content
        );
        return $content;
    }


    /**
     * init公共配置 渲染代码
     * @param $controllers init名字
     * @return array|false|string|string[]
     */
    private function InitViews($controllers, $parm, $table_result_name, $fields)
    {
        $content = file_get_contents(CMF_ROOT . '/public/plugins/form/view/template/model/Init.html');


        $date           = date('Y-m-d H:i:s');
        $InitController = "new \init\\" . ucfirst($parm['controllers']) . 'Init();';
        $InitModel      = "new \initmodel\\" . ucfirst($parm['controllers']) . 'Model();';

        //用于变量名字
        $InitName  = ucfirst($parm['controllers']) . 'Init';
        $ModelName = ucfirst($parm['controllers']) . 'Model';

        $root_menu_name = '';
        if ($parm['root_menu_name']) {
            $root_menu_name = <<<EOF
/**
    * @Init(
    *     "name"            =>"{$parm['controllers']}",
    *     "table_name"      =>"{$parm['table_name']}",
    *     "model_name"      =>"{$parm['model_name']}",
    *     "remark"          =>"$table_result_name",
    *     "author"          =>"",
    *     "create_time"     =>"$date",
    *     "version"         =>"1.0",
    *     "use"             => $InitController
    * )
    */
EOF;
        }


        //处理数据源-ApiModel
        $find_images_list  = '';
        $find_images       = '';
        $find_image_list   = '';
        $find_image        = '';
        $find_content      = '';
        $edit_images       = '';
        $find_video        = '';
        $find_file         = '';
        $member_model      = '';//会员model
        $user_info         = '';//用户信息
        $user_info_list    = '';
        $find_admin_images = '';//后台处理图片

        $use = "each(function (\$item, \$key) use(\$params)";

        //过滤字段
        $filtration_array = ['id', 'create_time', 'update_time', 'delete_time'];
        foreach ($fields as $k => $v) {
            if (!in_array($v['COLUMN_NAME'], $filtration_array)) {
                $name = $v['COLUMN_NAME'];

                if ($v['type'] == 'images') {
                    //列表图片处理
                    $find_admin_images .= "if(\$item['{$name}']) \$item['{$name}']=\$this->getParams(\$item['{$name}']);\n";
                    $find_images       .= "if(\$item['{$name}']) \$item['{$name}']=\$this->getImagesUrl(\$item['{$name}']);\n";
                    $find_images_list  .= "if(\$item['{$name}']) \$item['{$name}']=\$this->getImagesUrl(\$item['{$name}']);\n";
                    $edit_images       .= "if(\$params['{$name}']) \$params['{$name}']=\$this->setParams(\$params['{$name}']);\n";
                }


                if ($v['type'] == 'image') {
                    //详情图片处理
                    $find_image      .= "if(\$item['{$name}']) \$item['{$name}']=cmf_get_asset_url(\$item['{$name}']);\n";
                    $find_image_list .= "if(\$item['{$name}']) \$item['{$name}']=cmf_get_asset_url(\$item['{$name}']);\n";
                }


                if ($v['type'] == 'video') $find_video .= "if(\$item['{$name}']) \$item['{$name}']=cmf_get_asset_url(\$item['{$name}']);\n";


                if ($v['type'] == 'file') $find_file .= "if(\$item['{$name}']) \$item['{$name}']=cmf_get_asset_url(\$item['{$name}']);\n";


                //富文本
                if ($v['type'] == 'content') $find_content .= "if(\$item['{$name}']) \$item['{$name}']=htmlspecialchars_decode(cmf_replace_content_file_url(\$item['{$name}']));\n";


                if ($v['type'] == 'user_id') {
                    //用户信息
                    $use            = "each(function (\$item, \$key) use(\$params,\$is_admin,\$MemberInit)";
                    $member_model   = "\$MemberInit= new \init\MemberInit();//会员管理 (ps:InitController)";
                    $user_info      = "\$user_info=\$MemberInit->get_find(['id'=>\$item['user_id']]);\n \$item['user_info']=\$user_info;";
                    $user_info_list = "\$user_info=\$MemberInit->get_find(['id'=>\$item['user_id']]);\n \$item['user_info']=\$user_info;";
                }
            }
        }


        //处理数据源-InitModel
        $content = str_replace(
            ['%InitName%', '%use%', '%member_model%', '%user_info%', '%user_info_list%', '%InitModel%', '%root_menu_name%', '%find_images_list%', '%find_image_list%', '%find_image%', '%find_video%', '%find_file%', '%find_content%', '%edit_images%', '%find_images%', '%find_admin_images%', '%table_result_name%', '%init_field%', '%init_field_text%', '%ModelName%'],
            [$InitName, $use, $member_model, $user_info, $user_info_list, $InitModel, $root_menu_name, $find_images_list, $find_image_list, $find_image, $find_video, $find_file, $find_content, $edit_images, $find_images, $find_admin_images, $table_result_name, $parm['init_field'], $parm['init_field_text'], $ModelName],
            $content
        );

        return $content;
    }


    /**
     * Init公共模型 渲染代码
     * @param $parm
     * @param $controllers
     * @param $fields
     * @param $table_result_name 表备注
     * @return array|false|string|string[]
     */
    private function InitModelViews($parm, $controllers, $fields, $table_result_name)
    {
        $content = file_get_contents(CMF_ROOT . '/public/plugins/form/view/template/model/InitModel.html');

        $root_menu_name = '';
        $date           = date('Y-m-d H:i:s');
        $Controller     = "new \initmodel\\" . ucfirst($parm['controllers']) . 'Model();';
        if ($parm['root_menu_name']) {
            $root_menu_name = <<<EOF
/**
    * @AdminModel(
    *     "name"             =>"{$parm['root_menu_name']}",
    *     "table_name"       =>"{$parm['table_name']}",
    *     "model_name"       =>"{$parm['model_name']}",
    *     "remark"           =>"$table_result_name",
    *     "author"           =>"",
    *     "create_time"      =>"$date",
    *     "version"          =>"1.0",
    *     "use"              => $Controller
    * )
    */
EOF;
        }


        $this->assign('model_name', $parm['model_name']);
        $this->assign('table_name', $parm['table_name']);


        $content = str_replace(
            ['%model_name%', '%table_name%', '%table_result_name%', '%root_menu_name%'],
            [$parm['model_name'], $parm['table_name'], $table_result_name, $root_menu_name],
            $content
        );
        return $content;
    }


    /**
     * 后台index页面渲染
     * @param $parm
     * @param $controllers
     * @param $fields
     * @return mixed|string
     * @throws \Exception
     */
    protected function indexViews($parm, $controllers, $fields, $table_result_name)
    {

        //提交数据渲染到
        foreach ($parm as $k => $v) {
            $this->assign($k, $v);
        }


        //处理隐藏字段
        $unset_fields      = ['images', 'password', 'content', 'textarea', 'ext'];//类型
        $unset_COLUMN_NAME = ['update_time', 'delete_time', 'updatetime', 'deletetime', 'list_order'];//字段名字
        foreach ($fields as $k => $v) {
            if (in_array($v['type'], $unset_fields) || in_array($v['COLUMN_NAME'], $unset_COLUMN_NAME)) {
                unset($fields[$k]);
            }
        }

        $fields = array_merge($fields);

        //渲染
        $this->assign('head', ' <include file="public@header"/>');
        $this->assign('foreach', ' <foreach name="list" item="vo">');
        $this->assign('foreachEnd', '</foreach>');
        $this->assign('id', '{$vo.id}');
        $this->assign('list_name', $table_result_name);
        $this->assign('page', '<div class="pagination">{$page|default=\'\'}</div>');
        //字段
        $this->assign('fields', $fields);
        $this->assign("url_list", "{:url('index',['params'=>\$params])}");
        $this->assign("url_add", "{:url('add',['params'=>\$params])}");
        $this->assign("url_edit", "{:url('edit',['id'=>\$vo.id,'params'=>\$params])}");
        $this->assign("url_edit_id", "{:url('edit',['id'=>\$id,'params'=>\$params])}");//编辑id
        $this->assign("url_delete_all", "{:url('delete',['params'=>\$params])}");


        $delete_id = "{:url('delete',['id'=>\$vo.id,'params'=>\$params])}";
        $find_id   = "{:url('find',['id'=>\$vo.id,'params'=>\$params])}";
        $find_name = "{\$vo.name}";


        $url_delete = '<a class="btn btn-xs btn-danger js-ajax-delete" href="' . $delete_id . '">删除</a>' . "\n";


        $this->assign("url_delete", $url_delete);
        $this->assign("find_id", $find_id);
        $this->assign("find_name", $find_name);


        $this->assign("recommend_post", "{:url('batch_post',['is_recommend'=>2])}");
        $this->assign("no_recommend_post", "{:url('batch_post',['is_recommend'=>1])}");
        $this->assign("list_order_post", "{:url('list_order_post')}");

        $this->assign("name_list_order", 'list_order[{$vo.id}]');//排序条件
        $this->assign("value_list_order", '{$vo.list_order}');//排序条件

        $this->assign("import", "{:url('test_import')}");
        $this->assign("export", "{:url('excel/test_export',['excel'=>\$excel])}");

        $this->assign("name", "{:input('request.name/s','')}");//搜索条件
        $this->assign("admin_js", "__STATIC__/js/admin.js");//引入admin.js文件


        //权限管理
        $authRuleName = "'" . "admin/{$controllers}/";
        $this->assign("menu_add", '<if condition="cmf_auth_check(cmf_get_current_admin_id(),' . $authRuleName . 'add' . "'" . ')">' . "\n");
        $this->assign("menu_edit", '<if condition="cmf_auth_check(cmf_get_current_admin_id(),' . $authRuleName . 'edit' . "'" . ')">' . "\n");
        $this->assign("menu_find", '<if condition="cmf_auth_check(cmf_get_current_admin_id(),' . $authRuleName . 'find' . "'" . ')">' . "\n");
        $this->assign("menu_delete", '<if condition="cmf_auth_check(cmf_get_current_admin_id(),' . $authRuleName . 'delete' . "'" . ')">' . "\n");
        $this->assign("menu_recommend", '<if condition="cmf_auth_check(cmf_get_current_admin_id(),' . $authRuleName . 'batch_post' . "'" . ')">' . "\n");
        $this->assign("menu_list_order", '<if condition="cmf_auth_check(cmf_get_current_admin_id(),' . $authRuleName . 'list_order_post' . "'" . ')">' . "\n");
        $this->assign("end_if", "</if>" . "\n");


        $this->assign('fields', array_filter($fields, static function ($item) {

            $not_show = ['delete_time'];
            if (in_array(strtolower($item['COLUMN_NAME']), $not_show)) {
                return false;
            }
            return true;
        }));


        return $this->fetch("/template/view/index");
    }


    /**
     * 后台add页面渲染
     * @param $parm
     * @param $controllers
     * @param $fields
     * @return mixed|string
     * @throws \Exception
     */
    protected function addViews($parm, $controllers, $fields, $table_result_name)
    {
        $this->assign('controllers_name', $this->model->uncamelize($controllers));//控制器
        $this->assign('head', '<include file="public@header"/>');
        $this->assign('list_name', $table_result_name);

        $this->assign("url_list", "{:url('index',['params'=>\$params])}");
        $this->assign("url_add", "{:url('add',['params'=>\$params])}");
        $this->assign("url_add_post", "{:url('add_post',['params'=>\$params])}");
        $this->assign("url_edit_id", "{:url('edit',['id'=>\$id,'params'=>\$params])}");//编辑id
        $this->assign("admin_js", "__STATIC__/js/admin.js");//引入admin.js文件

        return $this->fetch("/template/view/add");
    }


    /**
     * 后台edit页面渲染
     * @param $parm
     * @param $controllers
     * @param $fields
     * @return mixed|string
     * @throws \Exception
     */
    protected function editViews($parm, $controllers, $fields, $table_result_name)
    {
        //权限管理
        $authRuleName = "admin/{$controllers}/";

        $menu_add = <<<EOT
         <if condition="cmf_auth_check(cmf_get_current_admin_id(), '{$authRuleName}add')">
        EOT;
        $this->assign("menu_add", "{$menu_add}\n");

        $menu_edit = <<<EOT
         <if condition="cmf_auth_check(cmf_get_current_admin_id(), '{$authRuleName}edit')">
        EOT;
        $this->assign("menu_edit", "{$menu_edit}\n");
        $this->assign("end_if", "</if>\n");


        $this->assign('head', ' <include file="public@header"/>');
        $this->assign('id', '{$id}');
        $this->assign('list_name', $table_result_name);
        $this->assign('controllers_name', $this->model->uncamelize($controllers));//控制器

        $this->assign("url_list", "{:url('index',['params'=>\$params])}");
        $this->assign("url_add", "{:url('add',['params'=>\$params])}");
        $this->assign("url_edit_id", "{:url('edit',['id'=>\$id,'params'=>\$params])}");//编辑id
        $this->assign("url_edit_post", "{:url('edit_post',['id'=>\$id,'params'=>\$params])}");
        $this->assign("admin_js", "__STATIC__/js/admin.js");//引入admin.js文件

        return $this->fetch("/template/view/edit");
    }


    /**
     * 后台find页面渲染
     * @param $parm
     * @param $controllers
     * @param $fields
     * @return mixed|string
     * @throws \Exception
     */
    protected function findViews($parm, $controllers, $fields)
    {
        $this->assign('head', ' <include file="public@header"/>');
        $this->assign('id', '{$id}');
        $this->assign('controllers_name', $this->model->uncamelize($controllers));//控制器
        $this->assign("admin_js", "__STATIC__/js/admin.js");//引入admin.js文件
        $this->assign("url_find_id", "{:url('find',['id'=>\$id,'params'=>\$params])}");//编辑id


        $this->assign('fields', array_filter($fields, static function ($item) {

            $not_show = ['id', 'create_time', 'update_time', 'delete_time'];
            if (in_array(strtolower($item['COLUMN_NAME']), $not_show)) {
                return false;
            }
            return true;
        }));


        return $this->fetch("/template/view/find");
    }


    /**
     * 后台form页面渲染
     * @param $parm
     * @param $controllers
     * @param $fields
     * @return mixed|string
     * @throws \Exception
     */
    protected function formViews($parm, $controllers, $fields)
    {
        $this->assign('fields', array_filter($fields, static function ($item) {

            //隐藏字段
            $not_show = ['id', 'create_time', 'update_time', 'delete_time', 'list_order', 'is_recommend', 'status'];
            if (in_array(strtolower($item['COLUMN_NAME']), $not_show)) {
                return false;
            }
            return true;
        }));

        return $this->fetch("/template/view/form");
    }


    /**
     * 驼峰命名转下划线命名
     * 思路:
     * 小写和大写紧挨一起的地方,加上分隔符,然后全部转小写
     */
    function uncamelize($camelCaps, $separator = '_')
    {
        return strtolower(preg_replace('/([a-z])([A-Z])/', "$1" . $separator . "$2", $camelCaps));
    }


    /**
     * Api控制 渲染代码
     * @param $parm
     * @param $controllers
     * @param $fields
     * @param $table_result_name
     * @param $keyword = 'id' 关键字搜索
     * @return array|false|string|string[]
     */
    private function ApiControllerViews($parm, $controllers, $fields, $table_result_name, $keyword = 'id')
    {
        $content = file_get_contents(CMF_ROOT . 'public/plugins/form/view/template/controller/ApiFooController.html');


        $paginate = '';

        //api 是否开启分页
        if (isset($parm['api_paginate']) && !empty($parm['api_paginate'])) $get_list = 'get_list_paginate';
        if (!isset($parm['api_paginate']) && empty($parm['api_paginate'])) $get_list = 'get_list';


        //api方法名字
        $api_function_name = $this->uncamelize($parm['controllers']);

        //api 登录访问
        $api_checkAuth = '';
        $user_id_where = "\$where[]=['id','>',0];";
        if (isset($parm['api_checkAuth']) && !empty($parm['api_checkAuth'])) {
            $api_checkAuth .= "\$this->checkAuth();\n";
            $user_id_where = "\$where[]=['user_id','=',\$this->user_id];\n";
        }


        $api_url = strtolower(preg_replace('/(?<=[a-z])([A-Z])/', '_$1', $parm['root_menu_name']));

        $domain_name          = cmf_config('domain_name');//线上域名
        $official_environment = "{$domain_name}/api/wxapp/{$api_url}/index";

        $http_type        = ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] == 'on') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] == 'https')) ? 'https://' : 'http://';
        $domain_name_api  = $http_type . $_SERVER['HTTP_HOST'];
        $test_environment = "{$domain_name_api}/api/wxapp/{$api_url}/index";


        $InitName  = "{$controllers}Init";
        $InitModel = "{$controllers}Model";


        $root_menu_name = '';
        $date           = date('Y-m-d H:i:s');
        $Controller     = "new \api\wxapp\controller\\" . ucfirst($parm['controllers']) . "Controller();";
        if ($parm['root_menu_name']) {
            $root_menu_name = <<<EOF
/**
    * @ApiController(
    *     "name"                    =>"{$parm['root_menu_name']}",
    *     "controller_name"         =>"{$parm['controllers']}",
    *     "table_name"              =>"{$parm['table_name']}",
    *     "remark"                  =>"{$table_result_name}"
    *     "api_url"                 =>"/api/wxapp/{$api_url}/index",
    *     "author"                  =>"",
    *     "create_time"             =>"{$date}",
    *     "version"                 =>"1.0",
    *     "use"                     => $Controller
    *     "test_environment"        =>"{$test_environment}",
    *     "official_environment"    =>"{$official_environment}",
    * )
    */
EOF;
        }


        //默认接口
        $success_url = "/api/wxapp/{$api_url}/index\n";
        $success_url .= cmf_config('domain_name') . "/api/wxapp/{$api_url}/index\n";
        $success     = "'{$table_result_name}-接口请求成功'";

        //引入
        $use_auth_controllers = 'use think\facade\Db;' . "\n";
        $use_auth_controllers .= 'use think\facade\Log;' . "\n";
        $use_auth_controllers .= 'use think\facade\Cache;' . "\n";

        //api接口名字
        $table_name = $parm['table_name'];
        $api_openid = $parm['api_openid'];

        /**
         * api接口生成
         * api_index:查询列表 find_.$table_name._list
         * api_add:添加操作  $table_name.add
         * api_edit:编辑操作  $table_name.edit
         * api_delete:删除操作   $table_name.delete
         */


        //获取tags标签备注
        if ($table_result_name) {
            $tags_i = $table_result_name;
            $tags   = '{"' . $table_result_name . '"}';
        } else {
            $tags_i = $parm['tags'];
            $tags   = '{"' . $parm['tags'] . '"}';
        }
        //控制器转下划线
        $controllers_i = $this->toUnderScore($controllers);


        //声明备注内容
        $api_index        = '';
        $api_index_field  = '';
        $api_index_opneid = '';
        $api_index_id     = '';

        //图片+富文本处理
        $find_images      = '';
        $find_image       = '';
        $find_images_list = '';
        $find_image_list  = '';
        $find_content     = '';
        $edit_images      = '';


        //过滤字段
        $filtration_array = ['id', 'create_time', 'update_time', 'delete_time', 'user_id'];
        foreach ($fields as $k => $v) {
            if (!in_array($v['COLUMN_NAME'], $filtration_array)) {
                $api_index_field .= <<<EOF
\n         *
         *
         *    @OA\Parameter(
         *         name="{$v['COLUMN_NAME']}",
         *         in="query",
         *         description="{$v['COLUMN_COMMENT']}",
         *         required=false,
         *         @OA\Schema(
         *             type="string",
         *         )
         *     ), 
         *
EOF;


                $name = $v['COLUMN_NAME'];

                if ($v['type'] == 'images') {
                    //列表图片处理
                    $find_image .= "if(\$result['$name']) \$result['$name']=\$this->getImagesUrl(\$result['$name']);" . "\n";
                    $find_image .= "if(\$item['$name']) \$item['$name']=\$this->getImagesUrl(\$item['$name']);" . "\n";
                    $find_image .= "if(\$params['$name']) \$params['$name']=\$this->setParams(\$params['$name']);" . "\n";
                }


                if ($v['type'] == 'image') {
                    //详情图片处理
                    $find_image .= "if(\$result['$name']) \$result['$name']=cmf_get_asset_url(\$result['$name']);" . "\n";
                    $find_image .= "if(\$item['$name']) \$item['$name']=cmf_get_asset_url(\$item['$name']);" . "\n";
                }

                if ($v['type'] == 'video') {
                    $find_image .= "if(\$result['$name']) \$result['$name']=cmf_get_asset_url(\$result['$name']);" . "\n";
                }


                if ($v['type'] == 'file') {
                    $find_image .= "if(\$result['$name']) \$result['$name']=cmf_get_asset_url(\$result['$name']);" . "\n";
                }

                if ($v['type'] == 'content') {
                    //富文本
                    $find_content .= "if(\$result['$name']) \$result['$name']=htmlspecialchars_decode(cmf_replace_content_file_url(\$result['$name']);\n";
                }
            }
        }


        //id
        $api_index_id = <<<EOF
\n         *
         *
         *    @OA\Parameter(
         *         name="id",
         *         in="query",
         *         description="id",
         *         required=false,
         *         @OA\Schema(
         *             type="string",
         *         )
         *     ), 
         *
         *
EOF;

        //edit_id
        $api_edit_id = <<<EOF
\n         *
         *
         *    @OA\Parameter(
         *         name="id",
         *         in="query",
         *         description="id空添加,存在编辑",
         *         required=false,
         *         @OA\Schema(
         *             type="string",
         *         )
         *     ), 
         *
         *
EOF;

        //openid
        $api_index_opneid = <<<EOF
\n         *
         *
         *    @OA\Parameter(
         *         name="{$api_openid}",
         *         in="header",
         *         description="{$api_openid}",
         *         required=false,
         *         @OA\Schema(
         *             type="string",
         *         )
         *     ),  
         *
         * 
EOF;


        //index
        $api_index = <<<EOF
        /**
         * $tags_i 列表
         * @OA\Post(
         *     tags={$tags},
         *     path="/wxapp/{$controllers_i}/find_{$controllers_i}_list",
         *     
         *
         *
         *     @OA\Parameter(
         *         name="keyword",
         *         in="query",
         *         description="(选填)关键字搜索",
         *         required=false,
         *         @OA\Schema(
         *             type="string",
         *         )
         *     ), 
         *
         *     {$api_index_opneid}
         *
         *     @OA\Response(response="200", description="An example resource"),
         *     @OA\Response(response="default", description="An example resource")
         * )
         *
         *
         *   test_environment: $domain_name_api/api/wxapp/{$controllers_i}/find_{$controllers_i}_list
         *   official_environment: $domain_name/api/wxapp/{$controllers_i}/find_{$controllers_i}_list
         *
         */
EOF;


        //编辑
        $api_edit = <<<EOF
        /**
         * $tags_i 编辑&添加
         * @OA\Post(
         *     tags={$tags},
         *     path="/wxapp/{$controllers_i}/edit_{$controllers_i}",
         *     {$api_index_opneid}
         *     {$api_index_field}
         *     {$api_edit_id}
         *
         *     @OA\Response(response="200", description="An example resource"),
         *     @OA\Response(response="default", description="An example resource")
         * )
         *
         *   test_environment: $domain_name_api/api/wxapp/{$controllers_i}/edit_{$controllers_i}
         *   official_environment: $domain_name/api/wxapp/{$controllers_i}/edit_{$controllers_i}
         *
         */
EOF;

        //delete
        $api_delete = <<<EOF
        /**
         * $tags_i 删除
         * @OA\Post(
         *     tags={$tags},
         *     path="/wxapp/{$controllers_i}/delete_{$controllers_i}",
         *     {$api_index_opneid}
         *     {$api_index_id}
         *
         *     @OA\Response(response="200", description="An example resource"),
         *     @OA\Response(response="default", description="An example resource")
         * )
         *  
         *   test_environment: $domain_name_api/api/wxapp/{$controllers_i}/delete_{$controllers_i}
         *   official_environment: $domain_name/api/wxapp/{$controllers_i}/delete_{$controllers_i}
         *
         */
EOF;

        //find
        $api_find = <<<EOF
        /**
         * $tags_i 详情
         * @OA\Post(
         *     tags={$tags},
         *     path="/wxapp/{$controllers_i}/find_{$controllers_i}",
         *     {$api_index_id}
         *
         *     @OA\Response(response="200", description="An example resource"),
         *     @OA\Response(response="default", description="An example resource")
         * )
         *
         *   test_environment: $domain_name_api/api/wxapp/{$controllers_i}/find_{$controllers_i}
         *   official_environment: $domain_name/api/wxapp/{$controllers_i}/find_{$controllers_i}
         *
         */
EOF;


        $content = str_replace(
            [
                '%InitName%', '%InitModel%', '%root_menu_name%', '%menu%', '%menu_parent%', '%controller_name%',
                '%model_name%', '%use_auth_controllers%', '%table_name%', '%api_index%',
                '%api_edit%', '%api_delete%', '%api_find%', '%find_images%', '%find_image%', '%find_images_list%',
                '%find_image_list%', '%find_content%', '%edit_images%', '%paginate%', '%api_checkAuth%', '%user_id_where%', '%success_url%',
                '%success%', '%table_result_name%', '%api_function_name%', '%get_list%', '%keyword%'],
            [
                $InitName, $InitModel, $root_menu_name, $parm['menu'], $parm['menu_parent'], $parm['controllers'],
                $parm['model_name'], $use_auth_controllers, $table_name, $api_index,
                $api_edit, $api_delete, $api_find, $find_images, $find_image, $find_images_list, $find_image_list,
                $find_content, $edit_images, $paginate, $api_checkAuth, $user_id_where, $success_url, $success, $table_result_name,
                $api_function_name, $get_list, $keyword],
            $content
        );

        return $content;
    }


    /**
     * Api模型 渲染代码
     * @param $parm
     * @param $controllers
     * @param $fields
     * @param $table_result_name 表备注信息
     * @return array|false|string|string[]
     */
    private function ApiModelViews($parm, $controllers, $fields, $table_result_name)
    {
        $content = file_get_contents(CMF_ROOT . '/public/plugins/form/view/template/model/ApiFoo.html');


        $root_menu_name = '';
        $date           = date('Y-m-d H:i:s');
        $Controller     = "new \api\wxapp\model\\" . ucfirst($parm['controllers']) . 'Model();';
        if ($parm['root_menu_name']) {
            $root_menu_name = <<<EOF
/**
    * @ApiModel(
    *     "name"            =>"{$parm['root_menu_name']}",
    *     "table_name"      =>"{$parm['table_name']}",
    *     "model_name"      =>"{$parm['model_name']}",
    *     "remark"          =>"$table_result_name",
    *     "author"          =>"",
    *     "create_time"     =>"$date",
    *     "version"         =>"1.0",
    *     "use"             => $Controller
    * )
    */
EOF;
        }


        //api 是否开启分页
        if (isset($parm['api_paginate']) && !empty($parm['api_paginate'])) $paginate = 'paginate(20)';
        if (!isset($parm['api_paginate']) && empty($parm['api_paginate'])) $paginate = 'select()';


        $this->assign('model_name', $parm['model_name']);
        $this->assign('table_name', $parm['table_name']);


        $use_auth_controllers = 'use think\facade\Db;' . "\n";
        $use_auth_controllers .= 'use think\Model;' . "\n";


        $content = str_replace(
            ['%model_name%', '%table_name%', '%use_auth_controllers%', '%table_result_name%', '%paginate%', '%root_menu_name%'],
            [$parm['model_name'], $parm['table_name'], $use_auth_controllers, $table_result_name, $paginate, $root_menu_name],
            $content
        );
        return $content;
    }


    /**
     * 大写转下下划线写法
     * @param $str
     * @return string
     */
    function toUnderScore($str)
    {
        $dstr = preg_replace_callback('/([A-Z]+)/', function ($matchs) {
            return '_' . strtolower($matchs[0]);
        }, $str);
        return trim(preg_replace('/_{2,}/', '_', $dstr), '_');
    }


}
