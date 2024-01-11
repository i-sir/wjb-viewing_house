<?php

namespace api\wxapp\controller;

use think\facade\Cache;
use think\facade\Db;
use think\facade\Log;
use WeChat\Media;

// +----------------------------------------------------------------------
// | WeChatDeveloper
// +----------------------------------------------------------------------
// | 版权所有 2014~2020 广州楚才信息科技有限公司 [ http://www.cuci.cc ]
// +----------------------------------------------------------------------
// | 官方网站: http://think.ctolog.com
// +----------------------------------------------------------------------
// | 开源协议 ( https://mit-license.org )
// +----------------------------------------------------------------------
// | github开源项目：https://github.com/zoujingli/WeChatDeveloper
// +----------------------------------------------------------------------


/**
 * 微信通知处理基本类 Class BasicPushEvent
 * ackage:
 * WeChat\Contracts
 *
 * 住: 公众号配置当前服务器ip否则获取到token报错
 */
class SendTempMsgController extends AuthController
{

    public function initialize()
    {
        parent::initialize();//初始化方法

        $plugin_config        = cmf_get_option('weipay');
        $this->wx_system_type = 'wx_mp';//默认 读配置可手动修改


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
            'appid'             => $appid,
            'appsecret'         => $appsecret,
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
     * 公众号配置下 给微信配置域名  关注或取消关注执行
     * 公众号操作,获取用户信息,获取unionid   公众号自动回复等功能
     * @return void
     * @throws \WeChat\Exceptions\InvalidResponseException
     * @throws \think\db\exception\DbException
     * https://lscs001.jscxkf.net/api/wxapp/send_temp_msg/find_official
     *
     * 相关文档:https://developers.weixin.qq.com/doc/offiaccount/Message_Management/Passive_user_reply_message.html
     */
    public function find_official()
    {
        $signature = $_GET["signature"];//微信 返回
        $timestamp = $_GET["timestamp"];//微信 返回
        $nonce     = $_GET["nonce"];//微信 返回
        $token     = $this->wx_config['token'];//配置
        $tmpArr    = array($token, $timestamp, $nonce);


        //处理数据格式
        sort($tmpArr, SORT_STRING);
        $tmpStr = implode($tmpArr);
        $tmpStr = sha1($tmpStr);
        Log::write('get_params');
        Log::write($_GET);
        Log::write('tmpStr');
        Log::write($tmpStr);


        $WeChat      = new \WeChat\Contracts\BasicPushEvent($this->wx_config);
        $getReceive  = $WeChat->getReceive();//获取公众号推送对象
        $openid      = $WeChat->getOpenid();//获取当前用户openid
        $getToOpenid = $WeChat->getToOpenid();//获取当前推送公众号
        $getMsgType  = $WeChat->getMsgType();//获取当前推送消息类型

        Log::write('getReceive');
        Log::write($getReceive);
        Log::write('openid');
        Log::write($openid);
        Log::write('getToOpenid');
        Log::write($getToOpenid);
        Log::write('getMsgType');
        Log::write($getMsgType);


        //拿到access_token
        $access_token = $this->getStableAccessToken();
        Log::write('access_token');
        Log::write($access_token);


        //关注或取消关注操作
        if ($getMsgType == 'event') {
            if ($access_token && $openid) {
                //获取用户信息 拿到unionid
                $user_url = "https://api.weixin.qq.com/cgi-bin/user/info?access_token=$access_token&openid=$openid&lang=zh_CN";
                Log::write('user_url');
                Log::write($user_url);
                $result = $this->getSslPage($user_url);
                $result = json_decode($result, true);
                Log::write('userinfo');
                Log::write($result);
                $update = ['official_openid' => $result['openid'], 'update_time' => time()];
                Log::write('userinfo:update');
                Log::write($update);
                //更新unionid
                $MemberModel = new \initmodel\MemberModel();//用户管理
                $MemberModel->where('unionid', '=', $result['unionid'])->update($update);

                //插入公众号用户表
                Db::name('members')->where(['openid' => $result['openid']])->delete();
                Db::name('members')->insert(['ext' => $result, 'openid' => $result['openid'], 'unionid' => $result['unionid']]);
            }
        }


        //发信息
        if ($getMsgType == 'text') {
            Log::write('Content');
            Log::write($getReceive['Content']);

            if ($getReceive['Content'] == '登录') {
                //用户发送登录文字,回复指定关键字
            }
            $data = [
                'ToUserName'   => $openid,
                'FromUserName' => $getToOpenid,
                'CreateTime'   => time(),
                'MsgType'      => 'text',
                'Content'      => '测试',
            ];
            $send = $WeChat->reply($data, true);

            //想要回复信息,必须执行一下
            exit($send);
        }

        //用于验证设置的token,关联公众号后台,给公众号返回的结果
        if ($tmpStr == $signature) {
            ob_clean();
            echo $_GET['echostr'];
            Log::write('find_official_token_echostr');
            Log::write($_GET);
            exit();
        } else {
            echo '失败';
            exit;
        }
    }


    /**
     * 创建公众号 临时二维码
     * 可带参数
     * https://lscs001.jscxkf.net/api/wxapp/send_temp_msg_test/qrcode_create
     * 用户扫码后,进入公众号会携带参数以及ticket
     *
     *
     *
     * 相关文档:
     * https://developers.weixin.qq.com/doc/offiaccount/Account_Management/Generating_a_Parametric_QR_Code.html
     */
    public function qrcode_create()
    {
        $url = "https://api.weixin.qq.com/cgi-bin/qrcode/create?access_token={$this->getStableAccessToken()}";


        $params['expire_seconds'] = 60;//该二维码有效时间，以秒为单位。 最大不超过2592000（即30天），此字段如果不填，则默认有效期为60秒。
        $params['action_name']    = 'QR_STR_SCENE';//二维码类型，QR_SCENE为临时的整型参数值，QR_STR_SCENE为临时的字符串参数值，QR_LIMIT_SCENE为永久的整型参数值，QR_LIMIT_STR_SCENE为永久的字符串参数值
        $params['action_info']    = ['scene' => ['scene_str' => '9876543210']];

        $result = $this->http_request($url, json_encode($params));
        $result = json_decode($result, true);


        $get_image = "https://mp.weixin.qq.com/cgi-bin/showqrcode?ticket={$result['ticket']}";

        $result1 = $this->getSslPage($get_image);

        //$result['ticket'] 和 scene_str存入数据库,如有人关注公众号扫码,或扫码操作

        $this->success('请求链接,获取临时二维码', $get_image);
        //        header("Location: $get_image");
        //        exit();
    }


    /**
     * 发送模板消息
     * 参考文档 https://developers.weixin.qq.com/doc/offiaccount/Message_Management/Template_Message_Interface.html
     * @param string  $openid
     * @param integer $template_id 模板ID
     * @param array   $data        模板数据
     * @param array   $pagepath    小程序路径
     * @param int     $type        消息模板类型 1:模板消息 2:订阅消息
     * @param string  $url         消息模板跳转url，可不填
     * @param string  $color       主题字体颜色
     * @return  string
     *                             https://lscs001.jscxkf.net/api/wxapp/send_temp_msg/sendTempMsg
     */
    public function sendTempMsg($openid = '', $template_id = '', $arr = [], $pagepath = 'pages/Building/sale', $type = 1, $urls = '', $color = '#173177')
    {
        $template_id = '*******';

        //        $arr = [
        //            'first'    => ['value' => '您好，您有一个订单'],
        //            'keyword1' => ['value' => cmf_get_order_sn()],
        //            'keyword2' => ['value' => date('Y-m-d H:i:s')],
        //            'keyword3' => ['value' => '张三'],
        //            'keyword4' => ['value' => '测试地址'],
        //        ];


        $miniprogram  = ['appid' => $this->wx_config['wx_mini_appid'], 'pagepath' => $pagepath];
        $access_token = $this->getStableAccessToken();//获取token

        //模板消息
        $template_data = $this->_sendTempMsg($openid, $template_id, $urls, $color, $arr, $miniprogram);

        //模板消息类型
        $type = ($type == 1) ? 'send' : 'subscribe';
        $url  = "https://api.weixin.qq.com/cgi-bin/message/template/{$type}?access_token={$access_token}";
        $res  = $this->http_request($url, $template_data);
        $res  = json_decode($res, true);


        //        if ($res['errcode'] == 0) {
        //            return true;
        //        } else {
        //            //失败返回错误信息
        //            return $res;
        //        }


        //        if ($res['errcode'] == 0) {
        //            return '发送成功';
        //        } else {
        //            //失败返回错误信息
        //            return $res;
        //        }
    }


    /**
     * 测试使用
     * @param string $openid
     * @param string $template_id
     * @param array  $arr
     * @param string $pagepath
     * @param int    $type
     * @param string $urls
     * @param string $color
     * https://lscs001.jscxkf.net/api/wxapp/send_temp_msg/sendTempMsg_test
     */
    public function sendTempMsg_test($openid = '', $template_id = '', $arr = [], $pagepath = 'pages/Building/sale', $type = 1, $urls = '', $color = '#173177')
    {
        $openid      = '**********';
        $template_id = '*******';

        $arr = [
            'first'    => ['value' => '您好，您有一个订单'],
            'keyword1' => ['value' => cmf_order_sn(4)],
            'keyword2' => ['value' => date('Y-m-d H:i:s')],
            'keyword3' => ['value' => '张三'],
            'keyword4' => ['value' => '测试地址'],
        ];


        $miniprogram  = ['appid' => $this->wx_config['wx_mini_appid'], 'pagepath' => $pagepath];
        $access_token = $this->getStableAccessToken();//获取token

        //模板消息
        $template_data = $this->_sendTempMsg($openid, $template_id, $urls, $color, $arr, $miniprogram);

        //模板消息类型
        $type = ($type == 1) ? 'send' : 'subscribe';
        $url  = "https://api.weixin.qq.com/cgi-bin/message/template/{$type}?access_token={$access_token}";
        $res  = $this->http_request($url, $template_data);
        $res  = json_decode($res, true);


        $this->success('', $res);
    }


    /**
     * 增加菜单   用浏览器直接访问下 然后就可以直接更新了
     * https://lscs001.jscxkf.net/api/wxapp/send_temp_msg/addWeixinMenu
     */
    public function addWeixinMenu()
    {
        $access_token = $this->getStableAccessToken();//获取token
        $jsonmenu     = '{
                 "button":[
                 {	
                      "type":"view",
                      "name":"拓客文章",
                      "url":"https://dz264.aulod.com/h5/#/"
                  },
                  {	
                      "type":"view",
                      "name":"我的房源",
                      "url":"https://dz264.aulod.com/h5/#/pages/house/index"
                  },
				  {
					 "type":"miniprogram",
					 "name":"快汇收",
					 "url":"http://mp.weixin.qq.com",
					 "appid":"wxaf99fcb7d5c489df",
					 "pagepath":"pages/index/index"
				 }]
             }';
        $url          = "https://api.weixin.qq.com/cgi-bin/menu/create?access_token=" . $access_token;
        $result       = $this->http_request($url, $jsonmenu);
        dump($result);
    }


    /**
     * 获取微信资源信息,图片,视频,音频
     * @throws \WeChat\Exceptions\InvalidResponseException
     * @throws \WeChat\Exceptions\LocalCacheException
     *  https://lscs001.jscxkf.net/api/wxapp/send_temp_msg/batchGetMaterial
     */
    public function batchGetMaterial()
    {
        $Media = new Media($this->wx_config);
        dump($Media->batchGetMaterial('video'));
        exit();
    }

    /**
     * 处理发送模板消息
     * @param $openid
     * @param $template_id
     * @param $url
     * @param $color
     * @param $data
     * @param $miniprogram
     * @return false|string
     */
    private function _sendTempMsg($openid, $template_id, $url, $color, $data, $miniprogram)
    {
        //模板消息
        $template_data = [
            'touser'      => $openid, //用户openid
            'template_id' => $template_id, //在公众号下配置的模板id
            'miniprogram' => $miniprogram,
            'url'         => $url, //点击模板消息会跳转的链接
            'color'       => $color,//消息字体颜色，不填默认为黑色
            'data'        => $data,
        ];
        $template_data = json_encode($template_data);
        return $template_data;
    }


    /**
     * 公众号,发送模板消息稳定获取token
     * 请求:https://api.weixin.qq.com/cgi-bin/stable_token
     * 获取公众号全局后台接口调用凭据，有效期最长为7200s，开发者需要进行妥善保存；
     * 有两种调用模式: 1. 普通模式，access_token 有效期内重复调用该接口不会更新 access_token，绝大部分场景下使用该模式；2. 强制刷新模式，会导致上次获取的 access_token 失效，并返回新的 access_token；
     * 该接口调用频率限制为 1万次 每分钟，每天限制调用 50w 次；
     * 与获取Access token获取的调用凭证完全隔离，互不影响。该接口仅支持 POST JSON 形式的调用；
     *
     * https://lscs001.jscxkf.net/api/wxapp/send_temp_msg/getStableAccessToken
     */
    public function getStableAccessToken()
    {
        $appid  = $this->wx_config['wx_mp_appid'];
        $secret = $this->wx_config['wx_mp_appsecret'];
        $url2   = 'https://api.weixin.qq.com/cgi-bin/stable_token';
        //小程序信息获取token
        $param['grant_type'] = 'client_credential';
        $param['appid']      = $appid;
        $param['secret']     = $secret;
        $res                 = $this->http_request($url2, json_encode($param));
        $data                = json_decode($res, true);
        $token               = $data['access_token'];

        return $token;
    }


    /**
     * post请求
     * @param      $url
     * @param null $data
     * @return bool|string
     */
    private function http_request($url, $data = null)
    {
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, FALSE);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, FALSE);
        if (!empty($data)) {
            curl_setopt($curl, CURLOPT_POST, 1);
            curl_setopt($curl, CURLOPT_POSTFIELDS, $data);
        }
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
        $output = curl_exec($curl);
        curl_close($curl);
        return $output;
    }


    /**
     * get请求
     * @param $url
     * @return bool|string
     */
    function getSslPage($url)
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
        curl_setopt($ch, CURLOPT_HEADER, false);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_REFERER, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        $result = curl_exec($ch);
        curl_close($ch);
        return $result;
    }

}