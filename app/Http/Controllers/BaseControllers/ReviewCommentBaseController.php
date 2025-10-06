<?php

namespace App\Http\Controllers\BaseControllers;

use App\Http\Controllers\Controller;
use App\Services\ReviewComment\ReviewCommentService;
use App\Services\UsersTaskRoleService;

class ReviewCommentBaseController extends Controller
{
    public function __construct(UsersTaskRoleService $usersTaskRoleService, ReviewCommentService $reviewCommentService)
    {
        $this->usersTaskRoleService = $usersTaskRoleService;
        $this->reviewCommentService = $reviewCommentService;
    }
}
