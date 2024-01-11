<?php
// +----------------------------------------------------------------------
// | ThinkCMF [ WE CAN DO IT MORE SIMPLE ]
// +----------------------------------------------------------------------
// | Copyright (c) 2013-2018 https://www.wzxaini9.cn/ All rights reserved.
// +----------------------------------------------------------------------
// | Author: Powerless <wzxaini9@gmail.com>
// +----------------------------------------------------------------------

namespace plugins\admin_journal;

use cmf\lib\Plugin;
use think\facade\Db;

class AdminJournalPlugin extends Plugin
{
    public $info = [
        'name'        => 'AdminJournal',
        'title'       => '操作日志',
        'description' => '后台操作日志',
        'status'      => 1,
        'author'      => 'Powerless',
        'version'     => '1.2.0',
        'demo_url'    => 'https://www.wzxaini9.cn/',
        'author_url'  => 'https://www.wzxaini9.cn/'
    ];

    public $hasAdmin = 1;//插件是否有后台管理界面

    // 插件安装
    public function install()
    {
        return true;//安装成功返回true，失败false
    }

    // 插件卸载
    public function uninstall()
    {
        return true;//卸载成功返回true，失败false
    }

    public function adminInit()
    {
        /**
         * 屏蔽一些方法,模块(api或admin)控制器+方法
         */
        $NoController = [
            'admin/shop_order/order_notification',
            'admin/member/test',
            'admin/member/test1',
        ];


        $http_type = ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] == 'on') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] == 'https')) ? 'https://' : 'http://';

        $adminId = cmf_get_current_admin_id();
        $time    = time();
        $this->assign("js_debug", APP_DEBUG ? "?v=$time" : "");

        //获取url
        $menu_name = $http_type . $_SERVER['HTTP_HOST'] . $_SERVER['PHP_SELF'] . '?' . $_SERVER['QUERY_STRING'];
        $menu_name = str_replace("api.php?s=", "api/", $menu_name);//修改字符 api.php?s=改为api
//        $menu_name = str_replace("index.php?s=", "index/", $menu_name);//修改字符 index.phps=改为index
//        $menu_name = str_replace(".html", "", $menu_name);//后台带的.html去掉

        //获取所有参数
        $params = request()->param();

        //获取控制器,方法
        $pathinfo = str_replace(".html", "", request()->pathinfo());//后台带的.html去掉


        //如果存在设定方法,不记录日志
        if (in_array($pathinfo, $NoController)) return false;


        //所要写入的数据
        $array_log = [
            'admin_id'    => $adminId,
            'admin_name'  => session('name'),
            'date'        => date('Y-m-d H:i:s'),
            'create_time' => time(),
            'ip'          => get_client_ip(),
            'param'       => json_encode($params),
            'menu_name'   => $menu_name,
        ];


        //写入文件中
        $filename = CMF_ROOT . 'data/journal/';
        !is_dir($filename) && mkdir($filename, 0755, true);
        $file_hwnd = fopen($filename . date('Y-m-d') . ".log", "a+");
        fwrite($file_hwnd, json_encode($array_log) . "\r\n");
        fclose($file_hwnd);


        //数据库同步下
        Db::name('admin_log')->insert([
            'log'         => json_encode($array_log, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'admin_id'    => $adminId,
            'ip'          => get_client_ip(),
            'admin_name'  => session('name'),
            'date'        => date('Y-m-d H:i:s'),
            'create_time' => time(),
            'menu_name'   => $menu_name,
            'param'       => json_encode($params, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        ]);
    }

}
