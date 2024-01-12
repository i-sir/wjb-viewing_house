<?php
// +----------------------------------------------------------------------
// | 会员中心
// +----------------------------------------------------------------------
// +----------------------------------------------------------------------
namespace api\wxapp\controller;

use think\facade\Db;

header('Access-Control-Allow-Origin:*');
// 响应类型
header('Access-Control-Allow-Methods:*');
// 响应头设置
header('Access-Control-Allow-Headers:*');

error_reporting(0);

class MemberController extends AuthController
{
    public function initialize()
    {
        parent::initialize();//初始化方法

    }

    /**
     * 测试用
     * https://lscs001.jscxkf.net/api/wxapp/member/index
     */
    public function index(){
        dump($this->get_member_wx_nickname());exit();
        $this->success('请求成功');
    }

    /**
     * 查询会员信息
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @OA\Post(
     *     tags={"会员中心模块"},
     *     path="/wxapp/member/find_member",
     *
     *
     *
     *     @OA\Parameter(
     *         name="openid",
     *         in="query",
     *         description="openid",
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
     */
    public function find_member()
    {
        $this->checkAuth();
        //查询会员信息
        $result = $this->getUserInfoById($this->user_id);

        $this->success("请求成功!", $result);
    }


    /**
     * 更新会员信息
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @OA\Post(
     *     tags={"会员中心模块"},
     *     path="/wxapp/member/update_member",
     *
     *
     *     @OA\Parameter(
     *         name="openid",
     *         in="query",
     *         description="openid",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *     @OA\Parameter(
     *         name="nickname",
     *         in="query",
     *         description="昵称",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *     @OA\Parameter(
     *         name="phone",
     *         in="query",
     *         description="手机号",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *     @OA\Parameter(
     *         name="avatar",
     *         in="query",
     *         description="头像",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *      @OA\Parameter(
     *         name="used_pass",
     *         in="query",
     *         description="旧密码,如需要传,不需要请勿传",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *     @OA\Parameter(
     *         name="pass",
     *         in="query",
     *         description="更改密码,如需要传,不需要请勿传",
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
     *  http://viewing.site:41113/api/wxapp/member/update_member?openid=1&nickname=11
     *
     */
    public function update_member()
    {
        $this->checkAuth();

        $MemberModel = new \initmodel\MemberModel();//用户管理


        $params                = $this->request->param();
        $params['update_time'] = time();
        $member                = $this->getUserInfoByOpenid($this->openid);


        //        $result = $this->validate($params, 'Member');
        //        if ($result !== true) $this->error($result);


        if (empty($member)) $this->error("该会员不存在!");
        if ($member['pid']) unset($params['pid']);


        //修改密码
        if ($params['pass']) {
            if (!cmf_compare_password($params['used_pass'], $member['pass'])) $this->error('旧密码错误');
            $params['pass'] = cmf_password($params['pass']);
        }

        $result = $MemberModel->where('id', $member['id'])->strict(false)->update($params);
        if ($result) {
            $result = $this->getUserInfoById($this->user_id);
            $this->success("保存成功!", $result);
        } else {
            $this->error("保存失败!");
        }
    }


    /**
     * 账户(积分)变动明细
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @OA\Post(
     *     tags={"会员中心模块"},
     *     path="/wxapp/member/find_jifen_list",
     *
     *
     *     @OA\Parameter(
     *         name="openid",
     *         in="header",
     *         description="openid",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function find_jifen_list()
    {
        $this->checkAuth();

        $params = $this->request->param();

        $where   = [];
        $where[] = ['user_id', '=', $this->user_id];

        $list = Db::name("member_jifen")
            ->where($where)
            ->order("id desc")
            ->paginate($params['page_size'])
            ->each(function ($item, $key) {

                if ($item['type'] == 2) {
                    $item['price'] = -$item['price'];
                } else {
                    $item['price'] = '+' . $item['price'];
                }

                return $item;
            });

        $this->success("请求成功！", $list);
    }


    /**
     * 账户(余额)变动明细
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @OA\Post(
     *     tags={"会员中心模块"},
     *     path="/wxapp/member/find_balance_list",
     *
     *
     *     @OA\Parameter(
     *         name="openid",
     *         in="header",
     *         description="openid",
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
     */
    public function find_balance_list()
    {
        $this->checkAuth();

        $params  = $this->request->param();
        $where   = [];
        $where[] = ['user_id', '=', $this->user_id];

        $list = Db::name("member_balance")
            ->where($where)
            ->order("id desc")
            ->paginate($params['page_size'])
            ->each(function ($item, $key) {
                if ($item['type'] == 2) {
                    $item['price'] = -$item['price'];
                } else {
                    $item['price'] = '+' . $item['price'];
                }
                return $item;
            });

        $this->success("请求成功！", $list);
    }


    /**
     * 团队列表查询
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @OA\Post(
     *     tags={"会员中心模块"},
     *     path="/wxapp/member/find_team_list",
     *
     *
     *
     *    @OA\Parameter(
     *         name="type",
     *         in="query",
     *         description="1 直接团队成员列表 2间接团队成员列表",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *     @OA\Parameter(
     *         name="openid",
     *         in="query",
     *         description="openid",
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
     */
    public function find_team_list()
    {
        $this->checkAuth();
        $MemberModel = new \initmodel\MemberModel();//用户管理


        $params  = $this->request->param();
        $user_id = $this->user_id;
        if ($params['user_id']) {
            $user_id = $params['user_id'];
        }

        if ($params['type'] == 2) {
            $list = $MemberModel
                ->where("spid", $user_id)
                ->field('*')
                ->order("id desc")
                ->paginate(10)
                ->each(function ($item, $key) use ($MemberModel) {
                    $item['avatar']            = cmf_get_asset_url($item['avatar']);
                    $item['child_total_fans']  = $MemberModel->where('pid', $item['id'])->count(); //直接下级数
                    $item['second_total_fans'] = $MemberModel->where('spid', $item['id'])->count(); //间接下级数

                    return $item;
                });
        } else {
            $list = $MemberModel
                ->where("pid", $user_id)
                ->field('*')
                ->order("id desc")
                ->paginate(10)
                ->each(function ($item, $key) use ($MemberModel) {
                    $item['avatar']            = cmf_get_asset_url($item['avatar']);
                    $item['child_total_fans']  = $MemberModel->where('pid', $item['id'])->count(); //直接下级数
                    $item['second_total_fans'] = $MemberModel->where('spid', $item['id'])->count(); //间接下级数

                    return $item;
                });
        }
        $this->success("请求成功！", $list);
    }


    /**
     * 获客海报
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @OA\Post(
     *     tags={"会员中心模块"},
     *     path="/wxapp/member/poster",
     *
     *
     *     @OA\Parameter(
     *         name="openid",
     *         in="header",
     *         description="openid",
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
     * https://kf169.aulod.com/api/wxapp/member/poster
     * http://viewing.site:41113/api/wxapp/member/poster
     *
     */
    public function poster()
    {
        $this->checkAuth();

        $wx       = cmf_get_asset_url($this->user_info['wx_image']);
        $avatar   = cmf_get_asset_url($this->user_info['avatar']);
        $username = $this->user_info['username'];

        $Qr    = new \init\QrInit();
        $image = $Qr->drawing($wx, $username, $avatar);

        $this->success('请求成功', cmf_get_asset_url($image));
    }
}