<?php

namespace api\wxapp\controller;

use think\facade\Db;

//留言管理

class LeaveController extends AuthController
{

    public function initialize()
    {
        parent::initialize();//初始化方法
    }


    /**
     * 留言
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @OA\Post(
     *     tags={"留言管理"},
     *     path="/wxapp/leave/add_leave",
     *
     *
     *    @OA\Parameter(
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
     *    @OA\Parameter(
     *         name="phone",
     *         in="query",
     *         description="手机号 (选)",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *     @OA\Parameter(
     *         name="title",
     *         in="query",
     *         description="标题 (选)",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *     @OA\Parameter(
     *         name="content",
     *         in="query",
     *         description="留言内容",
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
     * https://kf016.aulod.com/api/wxapp/leave/add_leave
     * http://w.site/api/wxapp/leave/add_leave
     *
     */
    public function add_leave()
    {
        $this->checkAuth();
        $params                = $this->request->param();
        $params['user_id']     = $this->user_id;
        $params['create_time'] = time();
        $result                = Db::name('leave')->strict(false)->insert($params);
        $this->success('成功', $result);  
    }

}