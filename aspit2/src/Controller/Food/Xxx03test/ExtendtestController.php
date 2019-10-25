<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx03test;

//App\Common
use App\Common\Enum\ConnectionNo;
use App\Common\Exception\AspitException;

//App\Controller
use App\Controller\Food\Xxx03test\Dao\ExtendtestDao;

/**
 * 国分機能用接続の実験用コントローラー。
 *
 * PHP版の暫定版。
 * URL:/ASPIT_BASE/food/xxx03test/extendtest/ と対応。
 *
 * @category Controller
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 */
class ExtendtestController extends BaseAspitTestController
{
    /**
     * 共通で呼び出される初期処理
     *
     * @throws AspitException DBエラー発生時
     */
    public function initialize()
    {
        //Aspit業務基盤コントローラーの初期処理を呼ぶ
        parent::initialize();
        //・DB接続（国分機能用接続）
        $this->connectDatabase(ConnectionNo::EXTEND);
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/xxx03test/extendtest/index で呼ばれる
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('国分機能用接続の実験用画面初期表示');
        $this->logger->debug('ExtendtestController->index：画面表示');

        $dao = new ExtendtestDao($this);
        $resultList = $dao->selectList();
        //・画面固有View変数の初期化
        $this->set(compact('resultList'));
    }
}
