<?php

namespace App\Controller\Food\Xxx03test;

use App\Common\Utility\AspitPath;
use App\Controller\AppController;
use function readfile;

class UploadTestController extends AppController
{
    public function index()
    {
        //・変数初期化処理
        $requestData = $this->request->getData() + [
                "uploadFlg" => "0"
            ];

        //アップロード
        if ($requestData["uploadFlg"] === "1") {
            foreach ($_FILES as $key => $fileInfo){
                if ($fileInfo["name"] !== ""){
                    //一時ファイル-->移動処理
                    move_uploaded_file($fileInfo['tmp_name'], AspitPath::getPathOfFileServerPdf()."\\".$fileInfo['name']);
                }
            }
        }
    }
}