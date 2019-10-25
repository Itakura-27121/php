<?php

namespace App\Controller\Food\Xxx03test;

use App\Common\Exception\AspitException;
use App\Controller\Food\Xxx03test\Dao\TestDao;

class AspitPathTestController extends BaseAspitTestController
{
    public function index()
    {
        $dao = new TestDao($this);

        try {
            $menuLinkUrlList = $dao->selectMenuLinkUrlList();
        } catch (AspitException $e) {
            $menuLinkUrlList = [];
        }

        $this->set(compact('menuLinkUrlList'));
    }
}
