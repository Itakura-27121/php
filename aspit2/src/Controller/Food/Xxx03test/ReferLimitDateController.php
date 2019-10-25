<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx03test;

//インポート
use App\Common\Dao\Food\MTableStoragePeriodManagementDao;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;


/**
 * コントローラー側での実験用コントローラー。
 *
 * PHP版の暫定版。
 * URL:/ASPIT_BASE/food/xxx03test/refer-limit-date/ と対応
 *
 * @category Controller
 */
class ReferLimitDateController extends BaseAspitTestController
{
    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/xxx03test/refer-limit-date/index で呼ばれる
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('ReferLimitDate(テーブル参照下限日付関連部品)のテスト画面初期表示');
        $this->logger->debug('ReferLimitDateController->index：画面表示');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(0, 0);
        $this->browserTitle = 'ReferLimitDateのテスト';
        $this->mainTitle = 'ReferLimitDate(テーブル参照下限日付関連部品)のテスト';

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_VIEW02', 'ReferLimitDate', 'loadView02');
    }

    /**
     * 明細表示処理。
     *
     * URL:/ASPIT_BASE/food/xxx03test/refer-limit-date/loadView02 で呼ばれる。
     *
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function loadView02()
    {
        $this->logger->operation('明細表示処理');
        $this->logger->debug('ReferLimitDateController->loadView02：明細表示処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'tableName' => '',
                'kigyoCode' => '',
            ];

        $dao = new MTableStoragePeriodManagementDao($this);
        $tableNameList = explode("\n", $meisaiFormData['tableName']);
        $kigyoCodeList = explode("\n", $meisaiFormData['kigyoCode']);
        $referLimitDate = $dao->selectReferLimitDateByTableList($tableNameList, $kigyoCodeList);

        //View変数の初期化
        $this->set(compact('referLimitDate'));
    }
}
