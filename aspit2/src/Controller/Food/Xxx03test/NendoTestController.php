<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx03test;

//インポート


/**
 * 年度月度テストの実験用コントローラー。
 *
 * URL:/ASPIT_BASE/food/xxx03test/nendoTest/ と対応。
 *
 * @category Controller
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 */
class NendoTestController extends BaseAspitTestController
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
     * URL:/ASPIT_BASE/food/xxx03test/nendoTest/index で呼ばれる
     */
    public function index()
    {
        $this->logger->debug('年度月度テストの実験用画面初期表示');
        $this->logger->debug('NendoTestController->index：画面表示');

        //getGetsudo(string $date, string $shimeDay, string $getsudoFlag): string
        //getGetsudoDate(string $getsudo, string $shimeDay, string $getsudoFlag): array ['from': 月度開始日(yyyy/MM/dd), 'to': 月度終了日(yyyy/MM/dd)]
        //getGetsudoDateByDate(string $date, string $shimeDay): array ['from': 月度開始日(yyyy/MM/dd), 'to': 月度終了日(yyyy/MM/dd)]
        //public function getNendoByDate(string $date, string $shimeMonth, string $shimeDay, string $nendoFlag, string $getsudoFlag): string
        //public function getNendoByGetsudo(string $getsudo, string $shimeMonth, string $nendoFlag): string
        //public function getNendoGetsudoByNendo(string $nendo, string $shimeMonth, string $nendoFlag): array ['from': 年度開始月度(yyyy/MM), 'to': 年度終了月度(yyyy/MM)]
        //public function getNendoDateByNendo(string $nendo, string $shimeMonth, string $shimeDay, string $nendoFlag, string $getsudoFlag): array ['from': 年度開始日(yyyy/MM/dd), 'to': 年度終了日(yyyy/MM/dd)]

        $testData = $this->request->getData();
        if ($testData) {
            $testRequest = [$testData];
        } else {
            $testRequest =
                [
                    ['name' => 'getGetsudo：ケース１-Ｆ', 'type' => 'getGetsudo', 'date' => '2018/03/16', 'shimeDay' => '15', 'getsudoFlag' => '0', 'assume' => '2018/03',],
                    ['name' => 'getGetsudo：ケース１-Ｍ1', 'type' => 'getGetsudo', 'date' => '2018/02/28', 'shimeDay' => '15', 'getsudoFlag' => '0', 'assume' => '2018/02',],
                    ['name' => 'getGetsudo：ケース１-Ｍ2', 'type' => 'getGetsudo', 'date' => '2018/03/31', 'shimeDay' => '15', 'getsudoFlag' => '0', 'assume' => '2018/03',],
                    ['name' => 'getGetsudo：ケース１-Ｔ', 'type' => 'getGetsudo', 'date' => '2018/04/15', 'shimeDay' => '15', 'getsudoFlag' => '0', 'assume' => '2018/03',],
                    ['name' => 'getGetsudo：ケース２-Ｆ', 'type' => 'getGetsudo', 'date' => '2018/02/16', 'shimeDay' => '15', 'getsudoFlag' => '1', 'assume' => '2018/03',],
                    ['name' => 'getGetsudo：ケース２-Ｍ1', 'type' => 'getGetsudo', 'date' => '2018/02/28', 'shimeDay' => '15', 'getsudoFlag' => '1', 'assume' => '2018/03',],
                    ['name' => 'getGetsudo：ケース２-Ｍ2', 'type' => 'getGetsudo', 'date' => '2018/03/31', 'shimeDay' => '15', 'getsudoFlag' => '1', 'assume' => '2018/04',],
                    ['name' => 'getGetsudo：ケース２-Ｔ', 'type' => 'getGetsudo', 'date' => '2018/03/15', 'shimeDay' => '15', 'getsudoFlag' => '1', 'assume' => '2018/03',],
                    ['name' => 'getGetsudo：ケース５-Ｆ', 'type' => 'getGetsudo', 'date' => '2018/03/01', 'shimeDay' => '99', 'getsudoFlag' => '0', 'assume' => '2018/03',],
                    ['name' => 'getGetsudo：ケース５-Ｍ', 'type' => 'getGetsudo', 'date' => '2018/03/15', 'shimeDay' => '99', 'getsudoFlag' => '0', 'assume' => '2018/03',],
                    ['name' => 'getGetsudo：ケース５-Ｔ', 'type' => 'getGetsudo', 'date' => '2018/03/31', 'shimeDay' => '99', 'getsudoFlag' => '0', 'assume' => '2018/03',],

                    ['name' => 'getGetsudoDate：ケース１', 'type' => 'getGetsudoDate', 'getsudo' => '2018/03', 'shimeDay' => '15', 'getsudoFlag' => '0', 'assume' => '2018/03/16-2018/04/15',],
                    ['name' => 'getGetsudoDate：ケース２', 'type' => 'getGetsudoDate', 'getsudo' => '2018/03', 'shimeDay' => '15', 'getsudoFlag' => '1', 'assume' => '2018/02/16-2018/03/15',],
                    ['name' => 'getGetsudoDate：ケース５', 'type' => 'getGetsudoDate', 'getsudo' => '2018/03', 'shimeDay' => '99', 'getsudoFlag' => '0', 'assume' => '2018/03/01-2018/03/31',],

                    ['name' => 'getGetsudoDateByDate：ケース１-Ｆ', 'type' => 'getGetsudoDateByDate', 'date' => '2018/03/16', 'shimeDay' => '15', 'assume' => '2018/03/16-2018/04/15',],
                    ['name' => 'getGetsudoDateByDate：ケース１-Ｍ', 'type' => 'getGetsudoDateByDate', 'date' => '2018/03/31', 'shimeDay' => '15', 'assume' => '2018/03/16-2018/04/15',],
                    ['name' => 'getGetsudoDateByDate：ケース１-Ｔ', 'type' => 'getGetsudoDateByDate', 'date' => '2018/04/15', 'shimeDay' => '15', 'assume' => '2018/03/16-2018/04/15',],
                    ['name' => 'getGetsudoDateByDate：ケース５-Ｆ', 'type' => 'getGetsudoDateByDate', 'date' => '2018/03/01', 'shimeDay' => '99', 'assume' => '2018/03/01-2018/03/31',],
                    ['name' => 'getGetsudoDateByDate：ケース５-Ｍ', 'type' => 'getGetsudoDateByDate', 'date' => '2018/03/15', 'shimeDay' => '99', 'assume' => '2018/03/01-2018/03/31',],
                    ['name' => 'getGetsudoDateByDate：ケース５-Ｔ', 'type' => 'getGetsudoDateByDate', 'date' => '2018/03/31', 'shimeDay' => '99', 'assume' => '2018/03/01-2018/03/31',],

                    ['name' => 'getNendoByDate：ケース１-Ｆ', 'type' => 'getNendoByDate', 'date' => '2018/04/16', 'shimeMonth' => '3', 'shimeDay' => '15', 'nendoFlag' => '0', 'getsudoFlag' => '0', 'assume' => '2018',],
                    ['name' => 'getNendoByDate：ケース１-Ｔ', 'type' => 'getNendoByDate', 'date' => '2019/04/15', 'shimeMonth' => '3', 'shimeDay' => '15', 'nendoFlag' => '0', 'getsudoFlag' => '0', 'assume' => '2018',],
                    ['name' => 'getNendoByDate：ケース２-Ｆ', 'type' => 'getNendoByDate', 'date' => '2018/03/16', 'shimeMonth' => '3', 'shimeDay' => '15', 'nendoFlag' => '0', 'getsudoFlag' => '1', 'assume' => '2018',],
                    ['name' => 'getNendoByDate：ケース２-Ｔ', 'type' => 'getNendoByDate', 'date' => '2019/03/15', 'shimeMonth' => '3', 'shimeDay' => '15', 'nendoFlag' => '0', 'getsudoFlag' => '1', 'assume' => '2018',],
                    ['name' => 'getNendoByDate：ケース３-Ｆ', 'type' => 'getNendoByDate', 'date' => '2017/04/16', 'shimeMonth' => '3', 'shimeDay' => '15', 'nendoFlag' => '1', 'getsudoFlag' => '0', 'assume' => '2018',],
                    ['name' => 'getNendoByDate：ケース３-Ｔ', 'type' => 'getNendoByDate', 'date' => '2018/04/15', 'shimeMonth' => '3', 'shimeDay' => '15', 'nendoFlag' => '1', 'getsudoFlag' => '0', 'assume' => '2018',],
                    ['name' => 'getNendoByDate：ケース４-Ｆ', 'type' => 'getNendoByDate', 'date' => '2017/03/16', 'shimeMonth' => '3', 'shimeDay' => '15', 'nendoFlag' => '1', 'getsudoFlag' => '1', 'assume' => '2018',],
                    ['name' => 'getNendoByDate：ケース４-Ｔ', 'type' => 'getNendoByDate', 'date' => '2018/03/15', 'shimeMonth' => '3', 'shimeDay' => '15', 'nendoFlag' => '1', 'getsudoFlag' => '1', 'assume' => '2018',],
                    ['name' => 'getNendoByDate：ケース５-Ｆ', 'type' => 'getNendoByDate', 'date' => '2018/04/01', 'shimeMonth' => '3', 'shimeDay' => '99', 'nendoFlag' => '0', 'getsudoFlag' => '0', 'assume' => '2018',],
                    ['name' => 'getNendoByDate：ケース５-Ｔ', 'type' => 'getNendoByDate', 'date' => '2019/03/31', 'shimeMonth' => '3', 'shimeDay' => '99', 'nendoFlag' => '0', 'getsudoFlag' => '0', 'assume' => '2018',],
                    ['name' => 'getNendoByDate：ケース６-Ｆ', 'type' => 'getNendoByDate', 'date' => '2017/04/01', 'shimeMonth' => '3', 'shimeDay' => '99', 'nendoFlag' => '1', 'getsudoFlag' => '0', 'assume' => '2018',],
                    ['name' => 'getNendoByDate：ケース６-Ｔ', 'type' => 'getNendoByDate', 'date' => '2018/03/31', 'shimeMonth' => '3', 'shimeDay' => '99', 'nendoFlag' => '1', 'getsudoFlag' => '0', 'assume' => '2018',],
                    ['name' => 'getNendoByDate：ケース７-Ｆ', 'type' => 'getNendoByDate', 'date' => '2018/01/01', 'shimeMonth' => '12', 'shimeDay' => '99', 'nendoFlag' => '0', 'getsudoFlag' => '0', 'assume' => '2018',],
                    ['name' => 'getNendoByDate：ケース７-Ｔ', 'type' => 'getNendoByDate', 'date' => '2018/12/31', 'shimeMonth' => '12', 'shimeDay' => '99', 'nendoFlag' => '0', 'getsudoFlag' => '0', 'assume' => '2018',],

                    ['name' => 'getNendoByDate：ケース８-Ｆ', 'type' => 'getNendoByDate', 'date' => '2018/01/16', 'shimeMonth' => '12', 'shimeDay' => '15', 'nendoFlag' => '0', 'getsudoFlag' => '0', 'assume' => '2018',],
                    ['name' => 'getNendoByDate：ケース８-Ｔ', 'type' => 'getNendoByDate', 'date' => '2019/01/15', 'shimeMonth' => '12', 'shimeDay' => '15', 'nendoFlag' => '0', 'getsudoFlag' => '0', 'assume' => '2018',],
                    ['name' => 'getNendoByDate：ケース９-Ｆ', 'type' => 'getNendoByDate', 'date' => '2017/12/16', 'shimeMonth' => '12', 'shimeDay' => '15', 'nendoFlag' => '0', 'getsudoFlag' => '1', 'assume' => '2018',],
                    ['name' => 'getNendoByDate：ケース９-Ｔ', 'type' => 'getNendoByDate', 'date' => '2018/12/15', 'shimeMonth' => '12', 'shimeDay' => '15', 'nendoFlag' => '0', 'getsudoFlag' => '1', 'assume' => '2018',],
                    ['name' => 'getNendoByDate：ケース10-Ｆ', 'type' => 'getNendoByDate', 'date' => '2018/01/16', 'shimeMonth' => '12', 'shimeDay' => '15', 'nendoFlag' => '1', 'getsudoFlag' => '0', 'assume' => '2018',],
                    ['name' => 'getNendoByDate：ケース10-Ｔ', 'type' => 'getNendoByDate', 'date' => '2019/01/15', 'shimeMonth' => '12', 'shimeDay' => '15', 'nendoFlag' => '1', 'getsudoFlag' => '0', 'assume' => '2018',],
                    ['name' => 'getNendoByDate：ケース11-Ｆ', 'type' => 'getNendoByDate', 'date' => '2017/12/16', 'shimeMonth' => '12', 'shimeDay' => '15', 'nendoFlag' => '1', 'getsudoFlag' => '1', 'assume' => '2018',],
                    ['name' => 'getNendoByDate：ケース11-Ｔ', 'type' => 'getNendoByDate', 'date' => '2018/12/15', 'shimeMonth' => '12', 'shimeDay' => '15', 'nendoFlag' => '1', 'getsudoFlag' => '1', 'assume' => '2018',],

                    ['name' => 'getNendoByDate：うるう年A', 'type' => 'getNendoByDate', 'date' => '2020/02/29', 'shimeMonth' => '2', 'shimeDay' => '99', 'nendoFlag' => '0', 'getsudoFlag' => '0', 'assume' => '2019',],
                    ['name' => 'getNendoByDate：うるう年B', 'type' => 'getNendoByDate', 'date' => '2020/02/29', 'shimeMonth' => '2', 'shimeDay' => '99', 'nendoFlag' => '1', 'getsudoFlag' => '0', 'assume' => '2020',],

                    ['name' => 'getNendoByGetsudo：ケース１-Ｆ', 'type' => 'getNendoByGetsudo', 'getsudo' => '2018/04', 'shimeMonth' => '3', 'nendoFlag' => '0', 'assume' => '2018',],
                    ['name' => 'getNendoByGetsudo：ケース１-Ｔ', 'type' => 'getNendoByGetsudo', 'getsudo' => '2019/03', 'shimeMonth' => '3', 'nendoFlag' => '0', 'assume' => '2018',],
                    ['name' => 'getNendoByGetsudo：ケース３-Ｆ', 'type' => 'getNendoByGetsudo', 'getsudo' => '2017/04', 'shimeMonth' => '3', 'nendoFlag' => '1', 'assume' => '2018',],
                    ['name' => 'getNendoByGetsudo：ケース３-Ｔ', 'type' => 'getNendoByGetsudo', 'getsudo' => '2018/03', 'shimeMonth' => '3', 'nendoFlag' => '1', 'assume' => '2018',],
                    ['name' => 'getNendoByGetsudo：ケース７-Ｆ', 'type' => 'getNendoByGetsudo', 'getsudo' => '2018/01', 'shimeMonth' => '12', 'nendoFlag' => '0', 'assume' => '2018',],
                    ['name' => 'getNendoByGetsudo：ケース７-Ｔ', 'type' => 'getNendoByGetsudo', 'getsudo' => '2018/12', 'shimeMonth' => '12', 'nendoFlag' => '0', 'assume' => '2018',],

                    ['name' => 'getNendoGetsudoByNendo：ケース１', 'type' => 'getNendoGetsudoByNendo', 'nendo' => '2018', 'shimeMonth' => '3', 'nendoFlag' => '0', 'assume' => '2018/04-2019/03',],
                    ['name' => 'getNendoGetsudoByNendo：ケース３', 'type' => 'getNendoGetsudoByNendo', 'nendo' => '2018', 'shimeMonth' => '3', 'nendoFlag' => '1', 'assume' => '2017/04-2018/03',],
                    ['name' => 'getNendoGetsudoByNendo：ケース７', 'type' => 'getNendoGetsudoByNendo', 'nendo' => '2018', 'shimeMonth' => '12', 'nendoFlag' => '0', 'assume' => '2018/01-2018/12',],

                    ['name' => 'getNendoDateByNendo：ケース１', 'type' => 'getNendoDateByNendo', 'nendo' => '2018', 'shimeMonth' => '3', 'shimeDay' => '15', 'nendoFlag' => '0', 'getsudoFlag' => '0', 'assume' => '2018/04/16-2019/04/15',],
                    ['name' => 'getNendoDateByNendo：ケース２', 'type' => 'getNendoDateByNendo', 'nendo' => '2018', 'shimeMonth' => '3', 'shimeDay' => '15', 'nendoFlag' => '0', 'getsudoFlag' => '1', 'assume' => '2018/03/16-2019/03/15',],
                    ['name' => 'getNendoDateByNendo：ケース３', 'type' => 'getNendoDateByNendo', 'nendo' => '2018', 'shimeMonth' => '3', 'shimeDay' => '15', 'nendoFlag' => '1', 'getsudoFlag' => '0', 'assume' => '2017/04/16-2018/04/15',],
                    ['name' => 'getNendoDateByNendo：ケース４', 'type' => 'getNendoDateByNendo', 'nendo' => '2018', 'shimeMonth' => '3', 'shimeDay' => '15', 'nendoFlag' => '1', 'getsudoFlag' => '1', 'assume' => '2017/03/16-2018/03/15',],
                    ['name' => 'getNendoDateByNendo：ケース５', 'type' => 'getNendoDateByNendo', 'nendo' => '2018', 'shimeMonth' => '3', 'shimeDay' => '99', 'nendoFlag' => '0', 'getsudoFlag' => '0', 'assume' => '2018/04/01-2019/03/31',],
                    ['name' => 'getNendoDateByNendo：ケース６', 'type' => 'getNendoDateByNendo', 'nendo' => '2018', 'shimeMonth' => '3', 'shimeDay' => '99', 'nendoFlag' => '1', 'getsudoFlag' => '0', 'assume' => '2017/04/01-2018/03/31',],
                    ['name' => 'getNendoDateByNendo：ケース７', 'type' => 'getNendoDateByNendo', 'nendo' => '2018', 'shimeMonth' => '12', 'shimeDay' => '99', 'nendoFlag' => '0', 'getsudoFlag' => '0', 'assume' => '2018/01/01-2018/12/31',],

                    ['name' => 'getNendoDateByNendo：ケース８', 'type' => 'getNendoDateByNendo', 'nendo' => '2018', 'shimeMonth' => '12', 'shimeDay' => '15', 'nendoFlag' => '0', 'getsudoFlag' => '0', 'assume' => '2018/01/16-2019/01/15',],
                    ['name' => 'getGetsudoDate：ケース８(開始月)', 'type' => 'getGetsudoDate', 'getsudo' => '2018/01', 'shimeDay' => '15', 'getsudoFlag' => '0', 'assume' => '2018/01/16-2018/02/15',],
                    ['name' => 'getGetsudoDate：ケース８(終了月)', 'type' => 'getGetsudoDate', 'getsudo' => '2018/12', 'shimeDay' => '15', 'getsudoFlag' => '0', 'assume' => '2018/12/16-2019/01/15',],

                    ['name' => 'getNendoDateByNendo：ケース９', 'type' => 'getNendoDateByNendo', 'nendo' => '2018', 'shimeMonth' => '12', 'shimeDay' => '15', 'nendoFlag' => '0', 'getsudoFlag' => '1', 'assume' => '2017/12/16-2018/12/15',],
                    ['name' => 'getGetsudoDate：ケース９(開始月)', 'type' => 'getGetsudoDate', 'getsudo' => '2018/01', 'shimeDay' => '15', 'getsudoFlag' => '1', 'assume' => '2017/12/16-2018/01/15',],
                    ['name' => 'getGetsudoDate：ケース９(終了月)', 'type' => 'getGetsudoDate', 'getsudo' => '2018/12', 'shimeDay' => '15', 'getsudoFlag' => '1', 'assume' => '2018/11/16-2018/12/15',],

                    ['name' => 'getNendoDateByNendo：ケース10', 'type' => 'getNendoDateByNendo', 'nendo' => '2018', 'shimeMonth' => '12', 'shimeDay' => '15', 'nendoFlag' => '1', 'getsudoFlag' => '0', 'assume' => '2018/01/16-2019/01/15',],
                    ['name' => 'getGetsudoDate：ケース10(開始月)', 'type' => 'getGetsudoDate', 'getsudo' => '2018/01', 'shimeDay' => '15', 'getsudoFlag' => '0', 'assume' => '2018/01/16-2018/02/15',],
                    ['name' => 'getGetsudoDate：ケース10(終了月)', 'type' => 'getGetsudoDate', 'getsudo' => '2018/12', 'shimeDay' => '15', 'getsudoFlag' => '0', 'assume' => '2018/12/16-2019/01/15',],

                    ['name' => 'getNendoDateByNendo：ケース11', 'type' => 'getNendoDateByNendo', 'nendo' => '2018', 'shimeMonth' => '12', 'shimeDay' => '15', 'nendoFlag' => '1', 'getsudoFlag' => '1', 'assume' => '2017/12/16-2018/12/15',],
                    ['name' => 'getGetsudoDate：ケース11(開始月)', 'type' => 'getGetsudoDate', 'getsudo' => '2018/01', 'shimeDay' => '15', 'getsudoFlag' => '1', 'assume' => '2017/12/16-2018/01/15',],
                    ['name' => 'getGetsudoDate：ケース11(終了月)', 'type' => 'getGetsudoDate', 'getsudo' => '2018/12', 'shimeDay' => '15', 'getsudoFlag' => '1', 'assume' => '2018/11/16-2018/12/15',],

                    ['name' => 'getNendoDateByNendo：うるう年A', 'type' => 'getNendoDateByNendo', 'nendo' => '2019', 'shimeMonth' => '2', 'shimeDay' => '99', 'nendoFlag' => '0', 'getsudoFlag' => '0', 'assume' => '2019/03/01-2020/02/29',],
                    ['name' => 'getNendoDateByNendo：うるう年B', 'type' => 'getNendoDateByNendo', 'nendo' => '2020', 'shimeMonth' => '2', 'shimeDay' => '99', 'nendoFlag' => '1', 'getsudoFlag' => '0', 'assume' => '2019/03/01-2020/02/29',],
                ];
        }

        $testResult = [];
        foreach ($testRequest as $testData) {
            switch ($testData['type']) {
                case 'getGetsudo':
                    $testData['return'] = $this->getGetsudo($testData['date'], $testData['shimeDay'], $testData['getsudoFlag']);
                    if ($testData['return'] === $testData['assume']) {
                        $testData['result'] = 'successful';
                    } else {
                        $testData['result'] = 'failed';
                    }
                    break;
                case 'getGetsudoDate':
                    $testData['return'] = $this->getGetsudoDate($testData['getsudo'], $testData['shimeDay'], $testData['getsudoFlag']);
                    if ($testData['return']['from'] . '-' . $testData['return']['to'] === $testData['assume']) {
                        $testData['result'] = 'successful';
                    } else {
                        $testData['result'] = 'failed';
                    }
                    break;
                case 'getGetsudoDateByDate':
                    $testData['return'] = $this->getGetsudoDateByDate($testData['date'], $testData['shimeDay']);
                    if ($testData['return']['from'] . '-' . $testData['return']['to'] === $testData['assume']) {
                        $testData['result'] = 'successful';
                    } else {
                        $testData['result'] = 'failed';
                    }
                    break;
                case 'getNendoByDate':
                    $testData['return'] = $this->getNendoByDate($testData['date'], $testData['shimeMonth'], $testData['shimeDay'], $testData['nendoFlag'], $testData['getsudoFlag']);
                    if ($testData['return'] === $testData['assume']) {
                        $testData['result'] = 'successful';
                    } else {
                        $testData['result'] = 'failed';
                    }
                    break;
                case 'getNendoByGetsudo':
                    $testData['return'] = $this->getNendoByGetsudo($testData['getsudo'], $testData['shimeMonth'], $testData['nendoFlag']);
                    if ($testData['return'] === $testData['assume']) {
                        $testData['result'] = 'successful';
                    } else {
                        $testData['result'] = 'failed';
                    }
                    break;
                case 'getNendoGetsudoByNendo':
                    $testData['return'] = $this->getNendoGetsudoByNendo($testData['nendo'], $testData['shimeMonth'], $testData['nendoFlag']);
                    if ($testData['return']['from'] . '-' . $testData['return']['to'] === $testData['assume']) {
                        $testData['result'] = 'successful';
                    } else {
                        $testData['result'] = 'failed';
                    }
                    break;
                case 'getNendoDateByNendo':
                    $testData['return'] = $this->getNendoDateByNendo($testData['nendo'], $testData['shimeMonth'], $testData['shimeDay'], $testData['nendoFlag'], $testData['getsudoFlag']);
                    if ($testData['return']['from'] . '-' . $testData['return']['to'] === $testData['assume']) {
                        $testData['result'] = 'successful';
                    } else {
                        $testData['result'] = 'failed';
                    }
                    break;
                default:
                    //public function getNendoByDate(string $date, string $shimeMonth, string $shimeDay, string $nendoFlag, string $getsudoFlag): string
                    //public function getNendoByGetsudo(string $getsudo, string $shimeMonth, string $nendoFlag): string
                    //public function getNendoGetsudoByNendo(string $nendo, string $shimeMonth, string $nendoFlag): array ['from': 年度開始月度(yyyy/MM), 'to': 年度終了月度(yyyy/MM)]
                    //public function getNendoDateByNendo(string $nendo, string $shimeMonth, string $shimeDay, string $nendoFlag, string $getsudoFlag): array ['from': 年度開始日(yyyy/MM/dd), 'to': 年度終了日(yyyy/MM/dd)]
                    $testData['return'] = '';
                    $testData['result'] = 'Unknown type';
                    break;
            }
            $testResult[] = $testData;
        }


        //・画面固有View変数の初期化
        $this->set(compact('testResult'));
    }
}
