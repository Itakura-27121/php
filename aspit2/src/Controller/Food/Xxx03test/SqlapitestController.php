<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx03test;

//App\Common
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;

//App\Controller
use App\Controller\Food\Xxx03test\Dao\SqlapitestDao;

/**
 * SQL発行APIの実験用コントローラー。
 *
 * URL:/ASPIT_BASE/food/xxx03test/sqlapitest/ と対応。
 *
 * @category Controller
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 */
class SqlapitestController extends BaseAspitTestController
{
    /**
     * 共通で呼び出される初期処理
     */
    public function initialize()
    {
        //Aspit業務基盤コントローラーの初期処理を呼ぶ
        parent::initialize();
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/xxx03test/sqlapitest/index で呼ばれる
     */
    public function index()
    {
        $this->logger->debug('SQL発行APIの実験用画面初期表示');
        $this->logger->debug('SqlapitestController->index：画面表示');

        $dao = new SqlapitestDao($this);

        $timeList['00_START'] = microtime(true);
        try {
            $selectExistData_1 = $dao->selectExistData_1();
            $timeList['01_selectExistData_1'] = microtime(true);
            $selectExistData_2 = $dao->selectExistData_2();
            $timeList['02_selectExistData_2'] = microtime(true);
            $selectCaluculateFirst = $dao->selectCaluculateFirst();
            $timeList['03_selectCaluculateFirst'] = microtime(true);
            $selectFirst_bitValue = $dao->selectFirst_bitValue();
            $selectFirst_tinyintValue = $dao->selectFirst_tinyintValue();
            $selectFirst_smallintValue = $dao->selectFirst_smallintValue();
            $selectFirst_intValue = $dao->selectFirst_intValue();
            $selectFirst_numericValue = $dao->selectFirst_numericValue();
            $selectFirst_moneyValue = $dao->selectFirst_moneyValue();
            $selectFirst_varcharValue = $dao->selectFirst_varcharValue();
            $timeList['04_selectFirstValue*7'] = microtime(true);
            $selectFirstRow = $dao->selectFirstRow();
            $timeList['05_selectFirstRow'] = microtime(true);
            $selectFirstCol = $dao->selectFirstCol();
            $timeList['06_selectFirstCol'] = microtime(true);
            $selectKeyValueData = $dao->selectKeyValueData();
            $timeList['07_selectKeyValueData'] = microtime(true);
            $selectArrayData = $dao->selectArrayData();
            $timeList['08_selectArrayData'] = microtime(true);

            $pagingData1 = new PagingItem();
            $pagingData1->limit = 15;
            $pagingData1->page = 1;
            $selectPageData_1 = $dao->selectPageData($pagingData1);
            $timeList['09_selectPageData-1'] = microtime(true);

            $pagingData2 = new PagingItem();
            $pagingData2->limit = 5;
            $pagingData2->page = 2;
            $selectPageData_2 = $dao->selectPageData($pagingData2);
            $timeList['10_selectPageData-2'] = microtime(true);

            $dao->executeSql();
            $timeList['11_executeSql'] = microtime(true);
        } catch (AspitException $e) {
            $this->logger->error($e->getMessage());
        } finally {
            $timeList['99_END'] = microtime(true);
            $beforeTime = 0;
            $str = 'Tmf480Controller->loadMeisai：各処理の経過時間情報';
            foreach ($timeList as $key => $time) {
                if ($beforeTime) {
                    $diff = $time - $beforeTime;
                    $str .= sprintf("\n%34s : %-16f : %f秒", $key, $time, $diff);
                } else {
                    $str .= sprintf("\n%34s : %-16f", $key, $time);
                }
                $beforeTime = $time;
            }
            $this->logger->info($str);
        }
        //・画面固有View変数の初期化
        $this->set(compact(
            'selectExistData_1',
            'selectExistData_2',
            'selectCaluculateFirst',
            'selectFirst_bitValue',
            'selectFirst_tinyintValue',
            'selectFirst_smallintValue',
            'selectFirst_intValue',
            'selectFirst_numericValue',
            'selectFirst_moneyValue',
            'selectFirst_varcharValue',
            'selectFirstRow',
            'selectFirstCol',
            'selectKeyValueData',
            'selectArrayData',
            'selectPageData_1',
            'selectPageData_2'
        ));
    }
}
