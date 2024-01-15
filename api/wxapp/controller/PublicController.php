<?php
// +----------------------------------------------------------------------
// | ThinkCMF [ WE CAN DO IT MORE SIMPLE ]
// +----------------------------------------------------------------------
// | Copyright (c) 2013-2017 http://www.thinkcmf.com All rights reserved.
// +----------------------------------------------------------------------
// | Author: Dean <zxxjjforever@163.com>
// +----------------------------------------------------------------------
namespace api\wxapp\controller;

use cmf\lib\Storage;
use Exception;
use think\facade\Cache;
use think\facade\Db;
use cmf\lib\Upload;
use think\facade\Log;
use WeChat\Exceptions\InvalidResponseException;
use WeChat\Exceptions\LocalCacheException;
use WeChat\Oauth;
use WeChat\Script;
use WeMini\Crypt;
use WeMini\Qrcode;

header('Access-Control-Allow-Origin:*');
// 响应类型
header('Access-Control-Allow-Methods:*');
// 响应头设置
header('Access-Control-Allow-Headers:*');


error_reporting(0);

class PublicController extends AuthController
{
    public $wx_config;

    public function initialize()
    {
        parent::initialize();// 初始化方法

        $plugin_config        = cmf_get_option('weipay');
        $this->wx_system_type = $plugin_config['wx_system_type'];//默认 读配置可手动修改
        if ($this->wx_system_type == 'wx_mini') {//wx_mini:小程序
            $appid     = $plugin_config['wx_mini_app_id'];
            $appsecret = $plugin_config['wx_mini_app_secret'];
        } else {//wx_mp:公众号
            $appid     = $plugin_config['wx_mp_app_id'];
            $appsecret = $plugin_config['wx_mp_app_secret'];
        }
        $this->wx_config = [
            //微信基本信息
            'token'             => $plugin_config['wx_token'],
            'wx_mini_appid'     => $plugin_config['wx_mini_app_id'],//小程序 appid
            'wx_mini_appsecret' => $plugin_config['wx_mini_app_secret'],//小程序 secret
            'wx_mp_appid'       => $plugin_config['wx_mp_app_id'],//公众号 appid
            'wx_mp_appsecret'   => $plugin_config['wx_mp_app_secret'],//公众号 secret
            'appid'             => $appid,//读取默认 appid
            'appsecret'         => $appsecret,//读取默认 secret
            'encodingaeskey'    => $plugin_config['wx_encodingaeskey'],
            // 配置商户支付参数
            'mch_id'            => $plugin_config['wx_mch_id'],
            'mch_key'           => $plugin_config['wx_v2_mch_secret_key'],
            // 配置商户支付双向证书目录 （p12 | key,cert 二选一，两者都配置时p12优先）
            //	'ssl_p12'        => __DIR__ . DIRECTORY_SEPARATOR . 'cert' . DIRECTORY_SEPARATOR . '1332187001_20181030_cert.p12',
            'ssl_key'           => './upload/' . $plugin_config['wx_mch_secret_cert'],
            'ssl_cer'           => './upload/' . $plugin_config['wx_mch_public_cert_path'],
            // 配置缓存目录，需要拥有写权限
            'cache_path'        => './wx_cache_path',
            'wx_system_type'    => $this->wx_system_type,//wx_mini:小程序 wx_mp:公众号
        ];

    }


    /**
     * 测试接口
     * http://w.site:41001/api/wxapp/public/index
     * https://lscs001.jscxkf.net/api/wxapp/public/index
     * @return void
     */
    public function index()
    {
        $data1 = cmf_random_string(10, 3);
        $data2 = cmf_random_string(102, 3);

        dump($data2);
        $hash = sha1($data1);
        $md5  = md5($data2);
        dump($md5);
        dump($hash);
        exit();
    }


    /**
     * 查询系统配置信息
     * @OA\Get(
     *     tags={"小程序公共模块接口"},
     *     path="/wxapp/public/find_setting",
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     *
     * http://viewing.site:41113/api/wxapp/public/find_setting
     *
     */
    public function find_setting()
    {
        $config = cmf_config();
        $result = [];
        foreach ($config as $k => $v) {
            if ($v['type'] == 'img') {
                $v['value']         = cmf_get_asset_url($v['value']);
                $result[$v['name']] = $v['value'];
            } elseif ($v['type'] == 'textarea') {
                if ($v['scatter']) $v['value'] = preg_replace("/\r\n/", "", $this->getParams($v['value'], $v['scatter']));
                $result[$v['name']] = $v['value'];
            } elseif ($v['data_type'] == 'array' && $v['type'] == 'custom') {
                $result[$v['name']] = $this->getParams($v['value'], '/');//自定义表格
            } else {
                $result[$v['name']] = $v['value'];
            }

            if ($v['type'] == 'content') {
                // 协议不在这里展示
                unset($result[$v['name']]);
            }

            if ($v['value'] == 'true') $result[$v['name']] = true;
            if ($v['value'] == 'false') $result[$v['name']] = false;


            if (in_array($v['house_type'], ['house_status'])) {
                //插架格式
                $value     = $v['value'];
                $new_value = [];
                foreach ($value as $key => $val) {
                    $new_value[$key]['label'] = $val;
                    $new_value[$key]['value'] = $val;
                }
                $result[$v['name']] = $new_value;
            }

        }
        $this->success("请求成功！", $result);
    }


    /**
     * 查询协议列表
     * @OA\Get(
     *     tags={"小程序公共模块接口"},
     *     path="/wxapp/public/find_agreement_list",
     *
     *
     *      @OA\Parameter(
     *         name="name",
     *         in="query",
     *         description="协议name ,选填,如传详情,不传列表 ",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     *
     * http://viewing.site:41113/api/wxapp/public/find_agreement_list
     *
     */
    public function find_agreement_list()
    {
        $params = $this->request->param();
        if ($params['name']) {
            $result = cmf_replace_content_file_url(htmlspecialchars_decode(cmf_config($params['name'])));
        } else {
            $config = cmf_config();
            $result = [];
            foreach ($config as $k => $v) {
                if ($v['type'] == 'content') {
                    if ($v['value']) $v['value'] = cmf_replace_content_file_url(htmlspecialchars_decode($v['value']));
                    $result[$v['name']] = $v['value'];
                } else {
                    unset($result[$v['name']]);
                }
            }
        }
        $this->success("请求成功！", $result);
    }


    /**
     * 上传图片
     * @OA\Post(
     *     tags={"小程序公共模块接口"},
     *     path="/wxapp/public/upload_asset",
     *
     *
     *      @OA\Parameter(
     *         name="filetype",
     *         in="query",
     *         description="默认image,其他video，audio，file",
     *         required=true,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     *
     * http://viewing.site:41113/api/wxapp/public/upload_asset
     *
     */
    public function upload_asset()
    {
        if ($this->request->isPost()) {
            session('user.id', 1);
            $uploader = new Upload();
            $fileType = $this->request->param('filetype', 'image');
            $uploader->setFileType($fileType);
            $result = $uploader->upload();
            if ($result === false) {
                $this->error($uploader->getError());
            } else {
                // TODO  增其它文件的处理
                $result['preview_url'] = cmf_get_image_preview_url($result["filepath"]);
                $result['url']         = cmf_get_image_url($result["filepath"]);
                $result['filename']    = $result["name"];
                $this->success('上传成功!', $result);
            }
        }
    }


    /**
     * 查询幻灯片
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\db\exception\DbException
     * @OA\Post(
     *     tags={"小程序公共模块接口"},
     *
     *     path="/wxapp/public/find_slide",
     *
     *
     * 	   @OA\Parameter(
     *         name="slide_id",
     *         in="query",
     *         description="幻灯片分类ID，默认传1，可不传",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     *
     * http://viewing.site:41113/api/wxapp/public/find_slide
     *
     */
    public function find_slide()
    {
        $params = $this->request->param();

        if (empty($params['slide_id'])) $params['slide_id'] = 1;

        $map   = [];
        $map[] = ['slide_id', '=', $params['slide_id']];
        $map[] = ['status', '=', 1];

        $list = Db::name('slide_item')->field("*")->where($map)->order('list_order asc')->select()->each(function ($item) {
            $item['image'] = cmf_get_asset_url($item['image']);
            return $item;
        });
        $this->success("请求成功!", $list);
    }


    /**
     * 查询导航列表
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\db\exception\DbException
     * @OA\Post(
     *     tags={"小程序公共模块接口"},
     *     path="/wxapp/public/find_navs",
     *
     *
     *    @OA\Parameter(
     *         name="nav_id",
     *         in="query",
     *         description="导航ID 默认为1",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     *
     * http://viewing.site:41113/api/wxapp/public/find_navs
     *
     */
    public function find_navs()
    {
        $params = $this->request->param();

        if (empty($params['nav_id'])) $params['nav_id'] = 1;

        $map   = [];
        $map[] = ['nav_id', '=', $params['nav_id']];
        $map[] = ['status', '=', 1];
        $map[] = ['parent_id', '=', 0];

        $list = Db::name("nav_menu")->where($map)->order('list_order asc')->select()->each(function ($item) {
            if ($item['icon']) $item['icon'] = cmf_get_asset_url($item['icon']);
            return $item;
        });

        $this->success("请求成功！", $list);
    }


    /**
     * 小程序授权登录
     * @throws \WeChat\Exceptions\InvalidDecryptException
     * @throws \WeChat\Exceptions\InvalidResponseException
     * @throws \WeChat\Exceptions\LocalCacheException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     * @OA\Post(
     *     tags={"小程序公共模块接口"},
     *     path="/wxapp/public/wx_app_login",
     *
     *
     *     @OA\Parameter(
     *         name="code",
     *         in="query",
     *         description="code",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *     @OA\Parameter(
     *         name="raw_data",
     *         in="query",
     *         description="raw_data",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     *
     * http://viewing.site:41113/api/wxapp/public/wx_app_login
     *
     */
    public function wx_app_login()
    {
        $MemberModel = new \initmodel\MemberModel();//用户管
        $code        = $this->request->param('code');
        if (empty($code)) $this->error('code不能为空');


        $mini       = new Crypt($this->wx_config);
        $wxUserData = $mini->session($code);
        Log::write('wx_app_login:wxUserData');
        Log::write($wxUserData);
        if (empty($wxUserData) || empty($wxUserData['openid'])) $this->error('登陆失败!');


        $findUserInfo = $this->getUserInfoByOpenid($wxUserData['openid']);


        if (empty($findUserInfo)) {
            $MemberModel->strict(false)
                ->insert([
                    'nickname'    => $this->get_member_wx_nickname(),
                    'avatar'      => cmf_get_asset_url(cmf_config('app_logo')),
                    'openid'      => $wxUserData['openid'],
                    'create_time' => time(),
                    'login_time'  => time(),
                    'ip'          => get_client_ip(),
                    'login_city'  => $this->get_ip_to_city(),
                    'unionid'     => $wxUserData['unionid'],
                ]);
        } else {
            $MemberModel->where(['openid' => $wxUserData['openid']])
                ->strict(false)
                ->update([
                    'unionid'     => $wxUserData['unionid'],
                    'update_time' => time(),
                    'login_time'  => time(),
                    'ip'          => get_client_ip(),
                    'login_city'  => $this->get_ip_to_city(),
                ]);
        }


        //查询会员信息
        $findUserInfo = $this->getUserInfoByOpenid($wxUserData['openid']);


        $this->success("登录成功!", $findUserInfo);
    }


    /**
     * 小程序静默授权登录
     * @throws \WeChat\Exceptions\LocalCacheException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     * @OA\Get(
     *     tags={"小程序公共模块接口"},
     *     path="/wxapp/public/wx_app_silent_login",
     *
     *
     *     @OA\Parameter(
     *         name="code",
     *         in="query",
     *         description="code",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *     @OA\Parameter(
     *         name="user_id",
     *         in="query",
     *         description="用户id",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     *
     * http://viewing.site:41113/api/wxapp/public/wx_app_silent_login
     *
     */
    public function wx_app_silent_login()
    {
        $MemberModel = new \initmodel\MemberModel();//用户管理
        $params      = $this->request->param();
        if (empty($params['code'])) $this->error('code不能为空');

        $mini       = new Crypt($this->wx_config);
        $wxUserData = $mini->session($params['code']);
        Log::write('wx_app_silent_login:wxUserData');
        Log::write($wxUserData);
        if (empty($wxUserData) || empty($wxUserData['openid'])) $this->error('登陆失败!');


        $findUserInfo = $this->getUserInfoByOpenid($wxUserData['openid']);


        if (empty($findUserInfo)) {
            $MemberModel->strict(false)
                ->insert([
                    'nickname'    => $this->get_member_wx_nickname(),
                    'avatar'      => cmf_config('app_logo'),
                    'openid'      => $wxUserData['openid'],
                    'create_time' => time(),
                    'login_time'  => time(),
                    'ip'          => get_client_ip(),
                    'login_city'  => $this->get_ip_to_city(),
                    'unionid'     => $wxUserData['unionid'],
                ]);
        } else {
            $MemberModel->where(['openid' => $wxUserData['openid']])
                ->strict(false)
                ->update([
                    'unionid'     => $wxUserData['unionid'],
                    'update_time' => time(),
                    'login_time'  => time(),
                    'ip'          => get_client_ip(),
                    'login_city'  => $this->get_ip_to_city(),
                ]);
        }


        //查询会员信息
        $findUserInfo = $this->getUserInfoByOpenid($wxUserData['openid']);

        $this->success("登录成功!", $findUserInfo);
    }


    /**
     * 小程序授权手机号
     * @throws \WeChat\Exceptions\InvalidDecryptException
     * @throws \WeChat\Exceptions\InvalidResponseException
     * @throws \WeChat\Exceptions\LocalCacheException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     * @OA\Post(
     *     tags={"小程序公共模块接口"},
     *     path="/wxapp/public/wx_app_phone",
     *
     *
     *     @OA\Parameter(
     *         name="code",
     *         in="query",
     *         description="code",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *     @OA\Parameter(
     *         name="encrypted_data",
     *         in="query",
     *         description="encrypted_data",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *     @OA\Parameter(
     *         name="iv",
     *         in="query",
     *         description="iv",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     *
     * http://viewing.site:41113/api/wxapp/public/wx_app_phone
     *
     */
    public function wx_app_phone()
    {
        $MemberModel  = new \initmodel\MemberModel();//用户管理
        $params       = $this->request->param();
        $check_result = $this->validate($params, 'WxLogin');
        if ($check_result !== true) $this->error($check_result);


        $mini       = new Crypt($this->wx_config);
        $wxUserData = $mini->userInfo($params['code'], $params['iv'], $params['encrypted_data']);
        Log::write('wx_app_phone:wxUserData');
        Log::write($wxUserData);
        if (empty($wxUserData)) $this->error('授权失败!');


        // 授权手机号
        $user_phone   = $wxUserData['purePhoneNumber'];
        $findUserInfo = $this->getUserInfoByOpenid($wxUserData['openid']);
        if (empty($findUserInfo)) $this->error('请先授权登录');


        $map   = [];
        $map[] = ['id', '=', $findUserInfo['id']];
        $MemberModel->where($map)->update(['phone' => $user_phone]);


        //查询会员信息
        $findUserInfo = $this->getUserInfoById($findUserInfo['id']);


        $this->success("授权成功!", $findUserInfo);
    }


    /**
     * 小程序授权手机号(授权登录)
     * @throws \WeChat\Exceptions\InvalidDecryptException
     * @throws \WeChat\Exceptions\InvalidResponseException
     * @throws \WeChat\Exceptions\LocalCacheException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     * @OA\Post(
     *     tags={"小程序公共模块接口"},
     *     path="/wxapp/public/wx_app_phone2",
     *
     *
     *
     *
     *     @OA\Parameter(
     *         name="code",
     *         in="query",
     *         description="code",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *     @OA\Parameter(
     *         name="encrypted_data",
     *         in="query",
     *         description="encrypted_data",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *     @OA\Parameter(
     *         name="iv",
     *         in="query",
     *         description="iv",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     *
     *  http://viewing.site:41113/api/wxapp/public/wx_app_phone2
     *
     */
    public function wx_app_phone2()
    {
        $MemberModel  = new \initmodel\MemberModel();//用户管理
        $params       = $this->request->param();
        $check_result = $this->validate($params, 'WxLogin');
        if ($check_result !== true) $this->error($check_result);


        $mini       = new Crypt($this->wx_config);
        $wxUserData = $mini->userInfo($params['code'], $params['iv'], $params['encrypted_data']);
        Log::write('wx_app_phone:wxUserData');
        Log::write($wxUserData);
        if (empty($wxUserData)) $this->error('授权失败!');


        // 授权手机号
        $user_phone   = $wxUserData['purePhoneNumber'];
        $findUserInfo = $this->getUserInfoByOpenid($wxUserData['openid']);

        if (empty($findUserInfo)) {
            $MemberModel->strict(false)
                ->insert([
                    'nickname'    => $this->get_member_wx_nickname(),
                    'avatar'      => cmf_get_asset_url(cmf_config('app_logo')),
                    'openid'      => $wxUserData['openid'],
                    'create_time' => time(),
                    'login_time'  => time(),
                    'ip'          => get_client_ip(),
                    'login_city'  => $this->get_ip_to_city(),
                    'phone'       => $user_phone,
                    'unionid'     => $wxUserData['unionid'],
                ]);
        } else {
            $MemberModel->where(['openid' => $wxUserData['openid']])
                ->strict(false)
                ->update([
                    'phone'       => $user_phone,
                    'unionid'     => $wxUserData['unionid'],
                    'update_time' => time(),
                    'login_time'  => time(),
                    'ip'          => get_client_ip(),
                    'login_city'  => $this->get_ip_to_city(),
                ]);
        }

        //查询会员信息
        $findUserInfo = $this->getUserInfoByOpenid($wxUserData['openid']);


        $this->success("授权成功!", $findUserInfo);
    }


    /**
     * H5授权登录
     * @throws \WeChat\Exceptions\InvalidResponseException
     * @throws \WeChat\Exceptions\LocalCacheException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     * @OA\Post(
     *     tags={"小程序公共模块接口"},
     *     path="/wxapp/public/h5_login",
     *
     *
     *
     *     @OA\Parameter(
     *         name="code",
     *         in="query",
     *         description="code",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *     @OA\Parameter(
     *         name="state",
     *         in="query",
     *         description="state",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     *
     * http://viewing.site:41113/api/wxapp/public/h5_login
     *
     */
    public function h5_login()
    {
        $MemberModel = new \initmodel\MemberModel();//用户管理
        $params      = $this->request->param();

        if (empty($params['code'])) $this->error('code不能为空');
        if (empty($params['state'])) $this->error('state不能为空');
        $state_arr = explode('/', $params['state']);
        $http      = $state_arr[0] . '//';
        $host      = $state_arr[2];

        $WeChat = new Oauth($this->wx_config);
        $return = $WeChat->getOauthAccessToken($params['code']);
        if (empty($return)) $this->error('登陆失败!');


        $h5_access_token = $return['access_token'];
        $openid          = $return['openid'];
        $UserData        = $WeChat->getUserInfo($h5_access_token, $openid);
        Log::write('h5_login:UserData');
        Log::write($UserData);


        $findUserInfo = $this->getUserInfoByOpenid($openid);
        if (empty($findUserInfo)) {
            $MemberModel->strict(false)
                ->insert([
                    'nickname'    => urldecode($UserData['nickname']),
                    'avatar'      => $UserData['headimgurl'],
                    'openid'      => $UserData['openid'],
                    'createtime'  => time(),
                    'create_time' => time(),
                    'login_time'  => time(),
                    'ip'          => get_client_ip(),
                    'login_city'  => $this->get_ip_to_city(),
                ]);
        } else {
            $MemberModel->strict(false)
                ->where('openid', $openid)
                ->update([
                    'nickname'   => urldecode($UserData['nickname']),
                    'avatar'     => $UserData['headimgurl'],
                    'login_time' => time(),
                    'ip'         => get_client_ip(),
                    'login_city' => $this->get_ip_to_city(),
                ]);
        }

        header('Location:' . $http . $host . '/h5/#/pages/public/login?openid=' . $openid);
    }


    /**
     * 获取公众号分享签名
     * @OA\Post(
     *     tags={"小程序公共模块接口"},
     *     path="/wxapp/public/get_js_sign",
     *
     *
     *
     * 	   @OA\Parameter(
     *         name="url",
     *         in="query",
     *         description="url",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     *
     * http://viewing.site:41113/api/wxapp/public/get_js_sign
     *
     */
    public function get_js_sign()
    {
        $url    = $this->request->param('url');
        $WeChat = new Script($this->wx_config);
        $res    = $WeChat->getJsSign(urldecode($url));
        $this->success("请求成功！", $res);
    }


    /**
     * 小程序程序二维码
     * @OA\Post(
     *     tags={"小程序公共模块接口"},
     *     path="/wxapp/public/wx_qrcode",
     *
     *
     *
     * 	   @OA\Parameter(
     *         name="scene",
     *         in="query",
     *         description="scene",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *
     * 	   @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="小程序跳转路径  默认pages/index/index ",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *
     *
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     *
     * http://viewing.site:41113/api/wxapp/public/wx_qrcode
     *
     */
    public function wx_qrcode()
    {
        $scene = $this->request->param('scene');
        $page  = $this->request->param('page');
        if (empty($scene)) $scene = cmf_random_string(16, 2);
        if (empty($page)) $page = 'pages/index/index';


        //使用存储库
        $storage      = cmf_get_option('storage');
        $pluginClass  = cmf_get_plugin_class($storage['type']);
        $this->plugin = new $pluginClass();
        $this->config = $this->plugin->getConfig();//获取仓库信息
        $dz           = $this->config['dir'];
        $date         = date('Ymd');
        $qrcode       = 'wxqrcode';
        $image_name   = md5(md5($scene)) . '.png';//图片名字

        //生成路径
        $path     = "upload/{$dz}/{$qrcode}/{$date}/{$image_name}";
        $rel_path = "{$dz}/{$qrcode}/{$date}/{$image_name}";
        $this->is_mkdirs("upload/{$dz}/{$qrcode}/{$date}/");


        $url = cmf_get_asset_url($rel_path);
        // 实例SDK
        $mini = new Qrcode($this->wx_config);
        // 要打开的小程序版本。正式版为 release，体验版为 trial，开发版为 develop
        // $result = $mini->createMiniScene($scene, $page, 'release');
        $result = $mini->createMiniScene($scene, $page, 'release');
        file_put_contents($path, $result);
        // 上传Oss储存
        $storage = cmf_get_option('storage');
        $storage = new Storage($storage['type'], $storage['storages'][$storage['type']]);
        $storage->upload($rel_path, $path);
        //删除单个文件方法
        unlink(app()->getRootPath() . "public/{$path}");

        $this->success("请求成功！", $url);
    }


    /**
     * 处理图片
     * @param $scene
     * @param $page
     * @return void
     * @throws InvalidResponseException
     * @throws LocalCacheException
     */
    public function wx_qrcode2($scene = '', $page = 'pages/detail/courseDetail')
    {
        $params = $this->request->param();
        if (empty($scene)) $scene = $params['scene'];

        //使用存储库
        $storage      = cmf_get_option('storage');
        $pluginClass  = cmf_get_plugin_class($storage['type']);
        $this->plugin = new $pluginClass();
        $this->config = $this->plugin->getConfig();//获取仓库信息
        $dz           = $this->config['dir'];
        $date         = date('Ymd');
        $qrcode       = 'wxqrcode';

        //生成路径
        $path     = "upload/{$dz}/{$qrcode}/{$date}/" . md5(md5($scene)) . ".png";
        $rel_path = "{$dz}/{$qrcode}/{$date}/" . md5(md5($scene)) . ".png";
        $this->is_mkdirs("upload/{$dz}/{$qrcode}/{$date}/");


        $url = cmf_get_asset_url($rel_path);
        // 实例SDK
        $mini = new Qrcode($this->wx_config);
        // 要打开的小程序版本。正式版为 release，体验版为 trial，开发版为 develop
        // $result = $mini->createMiniScene($scene, $page, 'release');
        $result = $mini->createMiniScene($scene, $page, 'trial');
        file_put_contents($path, $result);
        // 上传Oss储存

        $eq        = new \init\QrInit();
        $rel_path2 = $eq->drawing($path, $params['pid']);//处理图片
        $storage   = cmf_get_option('storage');
        $storage   = new Storage($storage['type'], $storage['storages'][$storage['type']]);

        $storage->upload($rel_path, $rel_path2);
        //删除单个文件方法
        unlink(app()->getRootPath() . "public/{$path}");

        $this->success("请求成功！", $url);
    }


    /**
     * 手机号密码注册
     * @throws \think\Exception
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     * @OA\Post(
     *     tags={"小程序公共模块接口"},
     *     path="/wxapp/public/add_user_pass",
     *
     *
     *     @OA\Parameter(
     *         name="phone",
     *         in="query",
     *         description="手机号码",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *     @OA\Parameter(
     *         name="code",
     *         in="query",
     *         description="验证码",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *     @OA\Parameter(
     *         name="pass",
     *         in="query",
     *         description="密码",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     *
     *  http://viewing.site:41113/api/wxapp/public/add_user_pass
     *
     */
    public function add_user_pass()
    {
        $MemberModel     = new \initmodel\MemberModel();//用户管
        $params          = $this->request->param();
        $params['phone'] = trim($params['phone']);
        if (empty($params['phone'])) $this->error("手机号不能为空！");
        if (empty($params['code'])) $this->error("验证码不能为空！");
        if (empty($params['pass'])) $this->error("密码不能为空！");


        $result = cmf_check_verification_code($params['phone'], $params['code']);
        if ($result) $this->error($result);


        $map          = [];
        $map[]        = ['phone', '=', $params['phone']];
        $findUserInfo = $MemberModel->where($map)->find();


        if (empty($findUserInfo)) {
            $insert = [
                'nickname'    => $this->get_member_wx_nickname(),
                'avatar'      => cmf_config('app_logo'),
                'phone'       => $params['phone'],
                'openid'      => md5(md5($params['phone'] . cmf_random_string(12, 3))),
                'pass'        => cmf_password($params['pass']),
                'create_time' => time(),
            ];
            $MemberModel->strict(false)->insert($insert);


            $this->success("注册成功！");
        } else {
            $this->error("你已经注册过了！");
        }
    }


    /**
     * 手机号密码登录
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\db\exception\DbException
     * @OA\Post(
     *     tags={"小程序公共模块接口"},
     *     path="/wxapp/public/pass_login",
     *
     *
     *     @OA\Parameter(
     *         name="phone",
     *         in="query",
     *         description="手机号码",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *     @OA\Parameter(
     *         name="pass",
     *         in="query",
     *         description="密码",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     *
     *  http://viewing.site:41113/api/wxapp/public/pass_login
     *
     */
    public function pass_login()
    {
        $MemberModel     = new \initmodel\MemberModel();//用户管理
        $params          = $this->request->param();
        $params['phone'] = trim($params['phone']);
        if (empty($params['phone'])) $this->error("手机号不能为空！");
        if (empty($params['pass'])) $this->error("密码不能为空！");

        $map          = [];
        $map[]        = ['phone', '=', $params['phone']];
        $findUserInfo = $MemberModel->where($map)->find();
        if (empty($findUserInfo)) $this->error("用户不存在，请先注册！");


        if (cmf_compare_password($params['pass'], $findUserInfo['pass'])) {
            //查询会员信息
            $findUserInfo = $this->getUserInfoById($findUserInfo['id']);
            $this->success("登录成功！", $findUserInfo);
        } else {
            $this->error("密码错误！");
        }
    }


    /**
     * 手机号验证码登录
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\db\exception\DbException|\think\Exception
     * @OA\Post(
     *     tags={"小程序公共模块接口"},
     *     path="/wxapp/public/sms_login",
     *
     *
     *     @OA\Parameter(
     *         name="phone",
     *         in="query",
     *         description="手机号码",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *     @OA\Parameter(
     *         name="code",
     *         in="query",
     *         description="验证码",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     *
     * http://viewing.site:41113/api/wxapp/public/sms_login
     *
     */
    public function sms_login()
    {
        $MemberModel     = new \initmodel\MemberModel();//用户管理
        $params          = $this->request->param();
        $params['phone'] = trim($params['phone']);
        if (empty($params['phone'])) $this->error("手机号不能为空！");
        if (empty($params['code'])) $this->error("验证码不能为空！");

        $map          = [];
        $map[]        = ['phone', '=', $params['phone']];
        $findUserInfo = $MemberModel->where($map)->find();

        if (empty($findUserInfo)) $this->error("用户不存在，请先注册！");
        $result = cmf_check_verification_code($params['phone'], $params['code']);
        if ($result) $this->error($result);

        //查询会员信息
        $findUserInfo = $this->getUserInfoById($findUserInfo['id']);

        $this->success("登录成功！", $findUserInfo);
    }


    /**
     * 获取手机验证码
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\db\exception\DbException
     * @throws Exception
     * @OA\Post(
     *     tags={"小程序公共模块接口"},
     *     path="/wxapp/public/send_sms",
     *
     *
     *     @OA\Parameter(
     *         name="phone",
     *         in="query",
     *         description="手机号码",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     *
     * http://viewing.site:41113/api/wxapp/public/send_sms
     *
     */
    public function send_sms()
    {
        $phone = $this->request->param('phone');
        $phone = trim($phone);
        if (empty($phone)) $this->error("手机号不能为空！");

        $ali_sms = cmf_get_plugin_class("AliSms");
        $sms     = new $ali_sms();
        $code    = cmf_get_verification_code($phone);

        $params = ["mobile" => $phone, "code" => $code];

        cmf_verification_code_log($phone, $code);
        $result = $sms->sendMobileVerificationCode($params);

        if ($result['error'] == 0) {
            $this->success($result['message']);
        } else {
            $this->error($result['message']);
        }
    }


    /**
     * 获取 省市区
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\db\exception\DbException
     * @throws Exception
     * @OA\Post(
     *     tags={"小程序公共模块接口"},
     *     path="/wxapp/public/find_area",
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     *
     * http://viewing.site:41113/api/wxapp/public/find_area
     *
     */
    public function find_area()
    {
        if (cache('region_list')) {
            $area = cache('region_list');
        } else {
            $area = Db::name('region')->where('parent_id', '=', 10000000)->select()->each(function ($item, $key) {
                $item['value']    = $item['id'];
                $item['label']    = $item['name'];
                $item['children'] = Db::name("region")->where(['parent_id' => $item['id']])->select()->each(function ($item1, $key) {

                    $item1['children'] = Db::name("region")->where(['parent_id' => $item1['id']])->select()->each(function ($item2, $key) {
                        $item2['value'] = $item2['id'];
                        $item2['label'] = $item2['name'];

                        return $item2;
                    });

                    $item1['value'] = $item1['id'];
                    $item1['label'] = $item1['name'];
                    return $item1;
                });

                return $item;
            });
            cache("region_list", $area);
        }

        $this->success('list', $area);
    }


    /**
     * 翻译 误删
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\db\exception\DbException
     * @throws Exception
     * @OA\Post(
     *     tags={"小程序公共模块接口"},
     *     path="/wxapp/public/translate",
     *
     *
     *     @OA\Parameter(
     *         name="value",
     *         in="query",
     *         description="value",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     *
     *  http://viewing.site:41113/api/wxapp/public/translate
     *
     */
    public function translate()
    {
        $value = $this->request->param('value');

        $translate = new \init\TranslateInit();
        $result    = $translate->translate($value);

        if (isset($result) && $result) {
            $this->success('翻译结果', $result['trans_result'][0]['dst']);
        }
    }


    /**
     * 获取超稳定 access_token
     * 该接口调用频率限制为 1万次 每分钟，每天限制调用 50万 次
     * @return mixed
     */
    public function getStableAccessToken()
    {
        $appid  = 'wxcecfab687710cd6a';
        $secret = 'c9fee3915c658ed5472b7e5bc328b195';
        $url2   = 'https://api.weixin.qq.com/cgi-bin/stable_token';
        //小程序信息获取token
        $param['grant_type'] = 'client_credential';
        $param['appid']      = $appid;
        $param['secret']     = $secret;
        $res                 = $this->curl_post($url2, json_encode($param));
        $data                = json_decode($res, true);
        $token               = $data['access_token'];
        return $token;
    }
}
