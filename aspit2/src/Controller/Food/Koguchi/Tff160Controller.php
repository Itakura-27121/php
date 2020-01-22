<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Koguchi;

//インポート
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\UnauthorizedAccessException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitKoguchiController;
use App\Controller\Food\Koguchi\Dao\Tff160Dao;


/**
 * 「経費売上予算入力」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/koguchi/tff160/ と対応。
 *
 * @category Controller
 * @version  Rev 19.1.10  No.18_057  Be BLOOM様開発案件 新規作成 by 松尾み
 * @version  Rev 19.1.10  No.18_057  Be BLOOM様開発案件 複写、レイヤ周りの処理実装 by 川村
 * @version  Rev 20.1.6   No.19_016  BeBloom カンファレ２次 by 松尾
 */
class Tff160Controller extends BaseAspitKoguchiController
{
    /** 画面Revision。 */
    const REVISION = '19.1.10';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    /**
     * 共通で呼び出される初期処理。
     */
    public function initialize()
    {
        //Aspit業務基盤コントローラーの初期処理を呼ぶ
        parent::initialize();
        //画面Revisionの設定
        $this->revision = self::REVISION;
        //PCのみ
        $this->AspitAuth->disableTablet();
        $this->AspitAuth->disableSmartphone();
        //ポップアップ画面
        $this->setIsPopup();
        $comType = $this->getAspitSession()->workUserType();
        if ($comType === UserType::HONBU || $comType === UserType::TENPO || $comType === UserType::SVR) {
            $this->AspitAuth->disableAuthorizeValidator();
        }
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff160/index で呼ばれる。
     *
     */
    public function index()
    {
        $this->logger->operation('「経費売上予算入力」画面初期表示');
        $this->logger->debug('Tff160Controller->index：検索画面');
        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            $searchFormData = $this->request->getData();
            parent::initializeForIndexPage(6002, 0);

            //・変数初期化処理
            $this->getBaseDate();
            if (!$searchFormData['hidKigyoCode']) {
                //引継ぎ値がない場合、「画面利用不可」エラー
                throw new UnauthorizedAccessException('');
            }

            $kigyoDao = new MKigyoDao($this);
            try {
                $kigyoDao->selectByKigyoCode($searchFormData['hidKigyoCode']);
            } catch (AspitNoRecordException $e) {
                $this->logger->error('{ProgramId}Controller->index：検索画面エラー', $e);
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '企業マスタがありません。');
                return;
            }

            //ログインユーザの取得
            $userType = $this->getAspitSession()->workUserType();
            //表示用年月ラベル
            $nengetsuLabel = str_replace("/", "年", $searchFormData['hidNengetsu']) . "月度";

            $dao = new Tff160Dao($this);
            //地区名称取得
            $chikuName = $dao->selectChikuName($searchFormData);
            $tenpoCodeList = [];
            //店舗リスト取得
            $tenpoList = $dao->selectTenpoList($searchFormData);

            if (!$tenpoList) {
                $this->logger->error('{ProgramId}Controller->index：検索画面エラー');
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '閉店しているため利用できません。');
                return;
            }

            foreach ($tenpoList as $key => $row) {
                array_push($tenpoCodeList, $row['店舗CD']);
            }
            $tenpoSelect = [];
            if ($searchFormData['hidTenpoCode'] === "0" || ($searchFormData['hidTenpoCode'] !== "0" && count($tenpoCodeList) !== 1)) {
                $tenpoSelect = [
                    '0' => '地区計'
                ];
            }
            foreach ($dao->selectTenpoList($searchFormData) as $key => $row) {
                $tenpoSelect += [$row['店舗CD'] => $row['店舗名称']];
            }
            end($tenpoSelect);
            $lastTenpoCode = key($tenpoSelect);
            reset($tenpoSelect);
            $firstTenpoCode = key($tenpoSelect);

            //利益目標金額取得
            try {
                $profitGoal = $dao->selectProfitGoal($searchFormData, $searchFormData['hidNengetsu']);
            } catch (AspitNoRecordException $e) {
                $profitGoal = 0;
            }

            //「経費実績取得規定値」取得
            $keihiResultDefaultValue = $dao->selectKeihiResultDefaultValue($searchFormData['hidKigyoCode']);

            //年月(表示年月の「経費実績取得既定値」か月前)
            $beforeNengetsu = date('Y/m', strtotime($searchFormData['hidNengetsu'] . '/01' . ' -' . $keihiResultDefaultValue . '  month'));
            //明細ヘッダ表示用年月(表示年月の「経費実績取得既定値」か月前)
            $beforeNengetsuLabel = substr($beforeNengetsu, 0, 4) . '年' . substr($beforeNengetsu, 5, 2) . '月';

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tff160', 'loadMeisai');
            $this->addJsUrlParameter('URL_UPDATE', 'tff160', 'update');
            $this->addJsUrlParameter('URL_REQUEST', 'tff160', 'updateRequest');
            $this->addJsUrlParameter('URL_SHONIN', 'tff160', 'updateShonin');
            $this->addJsUrlParameter('URL_SHONIN_CANCEL', 'tff160', 'updateShoninCancel');
            $this->addJsUrlParameter('URL_LOAD_NENGETSU_LAYER', 'Tff160', 'loadNengetsuLayer');
            $this->addJsUrlParameter('URL_UPDATE_BEFORE_RESULTS', 'Tff160', 'updateBeforeResults');
            $this->addJsStringParameter('userType', $userType);

            //・画面固有View変数の初期化
            $this->set(compact('searchFormData', 'userType', 'nengetsuLabel', 'chikuName',
                'tenpoCodeList', 'tenpoSelect', 'lastTenpoCode', 'firstTenpoCode', 'profitGoal', 'beforeNengetsu', 'beforeNengetsuLabel'));
        } catch (AspitException $e) {
            $this->logger->error('{ProgramId}Controller->index：検索画面エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff160/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('HTML読み込み処理');
        $this->logger->debug('Tff160Controller->loadMeisai：HTML読み込み処理' . var_export($this->request->getData(), TRUE));
        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'selectTenpoCode' => '',
                'selectTenpoName' => '',
            ];

        $dao = new Tff160Dao($this);
        $notShoninTenpoExistFlag = "0";
        $tenpoCodeList = [];
        $uriageResults = [
            '過去売上実績' => '0',
            '過去売上客数' => '0',
            '前年売上実績' => '0',
            '前年売上客数' => '0'
        ];
        try {
            $workComCode = $this->getWorkComCode();
            $logonUserId = $this->getLogonUserId();
            $svrTenpoFlag = '';
            if ($meisaiFormData['idUserType'] === "5" && $meisaiFormData['selectTenpoCode'] !== '0') {
                //SVRログインの場合担当店舗フラグを取得
                if ($dao->selectSvrTenpoFlag($meisaiFormData, $workComCode, $logonUserId)) {
                    $svrTenpoFlag = "1";
                } else {
                    $svrTenpoFlag = "0";
                }
            }

            //年月(表示年月の「経費実績取得既定値」か月前)
            $beforeNengetsu = $meisaiFormData['beforeNengetsu'];
            //明細ヘッダ表示用年月(表示年月の「経費実績取得既定値」か月前)
            $beforeNengetsuLabel = substr($beforeNengetsu, 0, 4) . '年' . substr($beforeNengetsu, 5, 2) . '月';
            //年月(表示年月の1年前)
            $lastYearNengetsu = date('Y/m', strtotime($meisaiFormData['nengetsu'] . '/01' . ' -1 year'));

            if ($meisaiFormData['selectTenpoCode'] === '0') {
                //地区計
                $tenpoCodeList = explode(' ', $meisaiFormData['tenpoCodeList']);
            } else {
                //店舗選択
                array_push($tenpoCodeList, $meisaiFormData['selectTenpoCode']);
            }
            //WKテーブル(WF_月度別経費売上予算)事前削除
            $dao->deleteWorkKeihiUriageBudget($meisaiFormData);
            //WKテーブル(WF_月度別経費売上予算)登録用のデータ取得
            //未承認店舗存在フラグ取得
            $shoninStatus = $dao->selectNotShoninTenpoExist($meisaiFormData);
            if (!$shoninStatus) {
                $notShoninTenpoExistFlag = "1";
            } else {
                foreach ($shoninStatus as $key => $row) {
                    if ($row['ステータス'] !== "2") {
                        $notShoninTenpoExistFlag = "1";
                    }
                }
            }
            //WKテーブル(WF_月度別経費売上予算)登録
            if ($notShoninTenpoExistFlag === '1') {
                //未承認店舗が存在する
                $dao->insertWorkKeihiUriageBudget_notAllShonin($meisaiFormData, $tenpoCodeList);
            } else {
                //全店舗承認済み
                $dao->insertWorkKeihiUriageBudget_allShonin($meisaiFormData);
            }
            //▼明細表示用データ取得
            //売上実績取得
            foreach ($dao->selectUriageResults($meisaiFormData['kigyoCode'], $tenpoCodeList, $beforeNengetsu, $lastYearNengetsu) as $key => $row) {
                if ($row['売上年月'] === "$beforeNengetsu") {
                    $uriageResults['過去売上実績'] = $row['純売上'];
                    $uriageResults['過去売上客数'] = $row['客数'];
                } else {
                    $uriageResults['前年売上実績'] = $row['純売上'];
                    $uriageResults['前年売上客数'] = $row['客数'];
                }
            }
            //売上予算取得
            try {
                $uriageBudget = $dao->selectUriageBudget($meisaiFormData);
            } catch (AspitNoRecordException $e) {
                $uriageBudget = [
                    '売上予算金額' => '0',
                    '客数'     => '0'
                ];
            }
            $kigyoDao = new MKigyoDao($this);
            $itemKigyo = $kigyoDao->selectByKigyoCode($meisaiFormData['kigyoCode']);
            $beforeGetsudoDate = $this->getGetsudoDate($beforeNengetsu, $itemKigyo['決算日'], $itemKigyo['月度ﾌﾗｸﾞ']);
            $lastYearGetsudoDate = $this->getGetsudoDate($lastYearNengetsu, $itemKigyo['決算日'], $itemKigyo['月度ﾌﾗｸﾞ']);

            try {
                //ヘッダー部表示用経費実績合計取得
                $headerKeihiResult = $dao->selectKeihiResultsSum($meisaiFormData, $beforeGetsudoDate, $lastYearGetsudoDate, $tenpoCodeList);
            } catch (AspitNoRecordException $e) {
                $headerKeihiResult = [
                    '過去経費実績金額' => '0',
                    '前年経費実績金額' => '0'
                ];
            }
            //経費実績・経費予算取得
            if ($meisaiFormData['selectTenpoCode'] === '0') {
                //地区計
                $keihiMeisai = $dao->selectChikuKeihiMeisai($meisaiFormData, $beforeGetsudoDate, $lastYearGetsudoDate, $tenpoCodeList);
            } else {
                //店舗
                $keihiMeisai = $dao->selectKeihiMeisai($meisaiFormData, $beforeGetsudoDate, $lastYearGetsudoDate, $tenpoCodeList);
            }

            //削除科目の経費予算取得
            $deleteKamokuKeihiBudget = $dao->selectDeleteKamokuBudget($meisaiFormData, $tenpoCodeList);

            if ($keihiMeisai) {
                $resultCode = CODE_SUCCESSFUL;
            } else {
                $resultCode = CODE_NO_RECORD;
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'meisaiFormData', 'beforeNengetsuLabel',
            'uriageResults', 'uriageBudget', 'headerKeihiResult', 'keihiMeisai', 'notShoninTenpoExistFlag', 'svrTenpoFlag', 'deleteKamokuKeihiBudget'));
    }

    /**
     * 確定処理。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff160/update。
     */
    public function update()
    {
        $this->logger->operation('確定処理');
        $this->logger->debug('Tff160Controller->updateで呼ばれる：確定処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $inputFormData = $this->request->getData()
            + [
                'kigyoCode'  => '',
                'chikuCode'  => '',
                'nengetsu'   => '',
                'profitGoal' => ''
            ];
        $dao = new Tff160Dao($this);
        $createDateTime = date_create('now')->format(DateTimeUtility::DATE_TIME);
        $loginUserId = $this->getLogonUserId();

        //・更新処理
        try {
            $this->transaction(function () use ($dao, $inputFormData, $loginUserId, $createDateTime) {
                //「F_地区別月度利益目標」への登録・更新処理
                $dao->chikuProfitGoalMerge($inputFormData, $loginUserId, $createDateTime);
            }, $dao->getConnectionNo());
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $resultMessage = "確定が完了しました。";
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $resultMessage = "確定に失敗しました。";
            $this->logger->error('Tff160Controller->update：確定失敗', $e);
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 申請処理。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff160/requestで呼ばれる。
     */
    public function updateRequest()
    {
        $this->logger->operation('申請処理');
        $this->logger->debug('Tff160Controller->requestで呼ばれる：申請処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $inputFormData = $this->request->getData()
            + [
                'kigyoCode'            => '',
                'chikuCode'            => '',
                'nengetsu'             => '',
                'hiddenUriageBudget'   => '',
                'hiddenUriageCustomer' => '',
            ];
        $dao = new Tff160Dao($this);
        $createDateTime = date_create('now')->format(DateTimeUtility::DATE_TIME);
        $loginTenpoCode = $this->getWorkBrcCode();
        $loginUserId = $this->getLogonUserId();

        //・更新処理
        try {
            $this->transaction(function () use ($dao, $inputFormData, $loginTenpoCode, $loginUserId, $createDateTime) {
                //「F_店舗別月度売上予算申請」への登録・更新処理
                $dao->uriageBudgetRequestMerge($inputFormData, $loginTenpoCode, $loginUserId, $createDateTime);
                //「F_店舗別月度経費予算申請」への登録・更新処理
                $dao->keihiBudgetRequestMerge($inputFormData, $loginTenpoCode, $loginUserId, $createDateTime);
            }, $dao->getConnectionNo());
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = "申請が完了しました。";
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = "申請に失敗しました。";
            $this->logger->error('Tff160Controller->request：申請失敗', $e);
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 承認処理。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff160/requestで呼ばれる。
     */
    public function updateShonin()
    {
        $this->logger->operation('承認処理');
        $this->logger->debug('Tff160Controller->requestで呼ばれる：承認処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $inputFormData = $this->request->getData()
            + [
                'kigyoCode'            => '',
                'chikuCode'            => '',
                'nengetsu'             => '',
                'hiddenUriageBudget'   => '',
                'hiddenUriageCustomer' => '',
                'selectTenpoCode'      => '',
                'changeFlag'           => false,
            ];
        $dao = new Tff160Dao($this);
        $createDateTime = date_create('now')->format(DateTimeUtility::DATE_TIME);
        $loginUserId = $this->getLogonUserId();

        //・更新処理
        try {
            $kigyoDao = new MKigyoDao($this);
            $itemKigyo = $kigyoDao->selectByKigyoCode($inputFormData['kigyoCode']);
            $getsudoDate = $this->getGetsudoDate($inputFormData['nengetsu'], $itemKigyo['決算日'], $itemKigyo['月度ﾌﾗｸﾞ']);
            $from = $getsudoDate['from'];
            $to = $getsudoDate['to'];
            $temp = $from;
            $nendo = $this->getNendoByGetsudo($inputFormData['nengetsu'], $itemKigyo['決算月'], $itemKigyo['年度ﾌﾗｸﾞ']);
            $weekRatioNoRecordFlag = '0';
            $weekRatio = [];
            $dateBudget = [];
            $maxWeekMoneyRatio = 0;
            $maxWeekCustomerRatio = 0;

            $this->transaction(function () use ($dao, $inputFormData, $dateBudget, $nendo, $loginUserId, $createDateTime) {
                //「F_店舗別月度売上予算申請」への登録・更新処理
                $dao->uriageBudgetRequestMerge($inputFormData, $inputFormData['selectTenpoCode'], $loginUserId, $createDateTime);
                if ($inputFormData['changeFlag']) {
                    //もし画面で変更があれば更新する
                    //「F_店舗別月度経費予算申請」への登録・更新処理
                    $dao->keihiBudgetRequestMerge($inputFormData, $inputFormData['selectTenpoCode'], $loginUserId, $createDateTime);
                }
            }, $dao->getConnectionNo());

            try {
                //月度予算金額・客数取得処理
                $getsudoBudget = $dao->selectGetsudoBudget($inputFormData);
            } catch (AspitNoRecordException $e) {
                $getsudoBudget = [
                    '予算金額' => '0',
                    '客数'   => '0'
                ];
            }

            try {
                //曜日金額比率取得処理
                $weekRatio = $dao->selectWeekRatio($inputFormData, $nendo);
            } catch (AspitNoRecordException $e) {
                //曜日金額比率レコード無し
                $weekRatioNoRecordFlag = '1';
            }
            if ($weekRatioNoRecordFlag === '0') {
                for ($num = 0; $num <= 7; $num++) {
                    //最大比率取得
                    if ($maxWeekMoneyRatio < $weekRatio['曜日金額比率' . $num]) {
                        $maxWeekMoneyRatio = $weekRatio['曜日金額比率' . $num];
                    }
                    if ($maxWeekCustomerRatio < $weekRatio['曜日客数比率' . $num]) {
                        $maxWeekCustomerRatio = $weekRatio['曜日客数比率' . $num];
                    }
                }
            }

            //祝祭日取得処理
            $getsudoHoliday = $dao->selectGetsudoHoliday($from, $to);
            while ($temp <= $to) {
                $week = date_create_immutable($temp)->format('w');
                $holidayFlag = '0';
                foreach ($getsudoHoliday as $key => $row) {
                    $holiday = $row['年月日'];
                    $beforeHoliday = date('Y/m/d', strtotime($holiday . ' -1  day'));
                    if ($temp === $holiday) {
                        //祝祭日
                        $week = $weekRatio['祝祭当日計算ﾌﾗｸﾞ'] - 1;
                        $holidayFlag = '1';
                    } elseif ($temp === $beforeHoliday && $holidayFlag === '0') {
                        //祝祭前日
                        $week = $weekRatio['祝祭前日計算ﾌﾗｸﾞ'] - 1;
                    }
                }
                array_push($dateBudget, [
                    '売上日' => $temp,
                    '曜日'  => $week,
                ]);
                $temp = date('Y/m/d', strtotime($temp . ' +1  day'));
            }// end while
            $dateLength = count($dateBudget);

            if ($weekRatioNoRecordFlag === '1' || $maxWeekMoneyRatio === 0) {
                //予算金額：単純日割り計算
                $money = round((int)$getsudoBudget['予算金額'] / $dateLength);
                $differenceMoney = (int)($getsudoBudget['予算金額'] - ($money * $dateLength));
                if ($differenceMoney === 0) {
                    //差額なし
                    foreach ($dateBudget as $key => $row) {
                        $dateBudget[$key]['日別予算金額'] = $money;
                    }
                } else {
                    //差額あり
                    $tempDate = [];
                    for ($i = 0; $i < abs($differenceMoney); $i++) {
                        $tempDate[$i]['売上日'] = $dateBudget[$i]['売上日'];
                    }
                    foreach ($dateBudget as $key => $row) {
                        foreach ($tempDate as $row2) {
                            if ($row['売上日'] === $row2['売上日']) {
                                if ($differenceMoney >= 0) {
                                    $dateBudget[$key]['日別予算金額'] = $money + 1;
                                } else {
                                    $dateBudget[$key]['日別予算金額'] = $money - 1;
                                }
                                break;
                            } else {
                                $dateBudget[$key]['日別予算金額'] = $money;
                            }
                        }
                    }
                }
            } else {
                //予算金額：比率より計算
                $maxMoneyRatioDate = [];
                $moneyRatio = 0;
                $sumMoneyRatio = 0;
                $sumMoney = 0;
                foreach ($dateBudget as $key => $row) {
                    switch ($row['曜日']) {
                        case 0://日
                            $moneyRatio = $weekRatio['曜日金額比率1'];
                            break;
                        case 1://月
                            $moneyRatio = $weekRatio['曜日金額比率2'];
                            break;
                        case 2://火
                            $moneyRatio = $weekRatio['曜日金額比率3'];
                            break;
                        case 3://水
                            $moneyRatio = $weekRatio['曜日金額比率4'];
                            break;
                        case 4://木
                            $moneyRatio = $weekRatio['曜日金額比率5'];
                            break;
                        case 5://金
                            $moneyRatio = $weekRatio['曜日金額比率6'];
                            break;
                        case 6://土
                            $moneyRatio = $weekRatio['曜日金額比率7'];
                            break;
                    };
                    //最大比率の日付配列作成
                    if ($moneyRatio === $maxWeekMoneyRatio) {
                        array_push($maxMoneyRatioDate, ['年月日' => $row['売上日']]);
                    }

                    $dateBudget[$key]['曜日金額比率'] = $moneyRatio;
                    $sumMoneyRatio += $moneyRatio;
                }

                foreach ($dateBudget as $key => $row) {
                    //調整比率を出す
                    $moneyRatio = (float)$row['曜日金額比率'] / $sumMoneyRatio;
                    //配分金額
                    $money = round($moneyRatio * (float)$getsudoBudget['予算金額']);
                    $dateBudget[$key]['日別予算金額'] = $money;
                    $sumMoney += $money;
                }

                //差分を最大比率の日に分配する
                $differenceMoney = (float)$getsudoBudget['予算金額'] - $sumMoney;
                $dayDifferenceMoney = intval($differenceMoney / count($maxMoneyRatioDate));

                if ($dayDifferenceMoney !== 0) {
                    foreach ($maxMoneyRatioDate as $maxMoneyRatioDateKey => $maxMoneyRatioDateRow) {
                        foreach ($dateBudget as $dateBudgetKey => $dateBudgetRow) {
                            if ($dateBudgetRow['売上日'] === $maxMoneyRatioDateRow['年月日']) {
                                $dateBudget[$dateBudgetKey]['日別予算金額'] += $dayDifferenceMoney;
                                break;
                            }
                        }
                    }
                }
                //さらに出た差分を最大比率の最小日付へ加算する
                $sumMoney = 0;
                foreach ($dateBudget as $key => $row) {
                    $sumMoney += $row['日別予算金額'];
                }
                $differenceMoney = (float)$getsudoBudget['予算金額'] - $sumMoney;
                //予算金額
                $tempMaxMoneyRatioDate = [];
                for ($i = 0; $i < abs($differenceMoney); $i++) {
                    $tempMaxMoneyRatioDate[] = $maxMoneyRatioDate[$i];
                }
                foreach ($dateBudget as $key => $row) {
                    foreach ($tempMaxMoneyRatioDate as $row2) {
                        if ($row['売上日'] === $row2['年月日']) {
                            if ($differenceMoney >= 0) {
                                $dateBudget[$key]['日別予算金額'] = $row['日別予算金額'] + 1;
                            } else {
                                $dateBudget[$key]['日別予算金額'] = $row['日別予算金額'] - 1;
                            }
                        }
                    }
                }
            }

            if ($weekRatioNoRecordFlag === '1' || $maxWeekCustomerRatio === 0) {
                //客数：単純日割り計算
                $customer = round((int)$getsudoBudget['客数'] / $dateLength);
                $differenceCustomer = (int)($getsudoBudget['客数'] - ($customer * $dateLength));
                if ($differenceCustomer === 0) {
                    foreach ($dateBudget as $key => $row) {
                        $dateBudget[$key]['日別予算客数'] = $customer;
                    }
                } else {
                    $tempDate = [];
                    for ($i = 0; $i < abs($differenceCustomer); $i++) {
                        $tempDate[$i]['売上日'] = $dateBudget[$i]['売上日'];
                    }
                    foreach ($dateBudget as $key => $row) {
                        foreach ($tempDate as $row2) {
                            if ($row['売上日'] === $row2['売上日']) {
                                if ($differenceCustomer >= 0) {
                                    $dateBudget[$key]['日別予算客数'] = $customer + 1;
                                } else {
                                    $dateBudget[$key]['日別予算客数'] = $customer - 1;
                                }
                                break;
                            } else {
                                $dateBudget[$key]['日別予算客数'] = $customer;
                            }
                        }
                    }
                }
            } else {
                //客数：比率より計算
                $maxCustomerRatioDate = [];
                $customerRatio = 0;
                $sumCustomerRatio = 0;
                $sumCustomer = 0;
                foreach ($dateBudget as $key => $row) {
                    switch ($row['曜日']) {
                        case 0://日
                            $customerRatio = $weekRatio['曜日客数比率1'];
                            break;
                        case 1://月
                            $customerRatio = $weekRatio['曜日客数比率2'];
                            break;
                        case 2://火
                            $customerRatio = $weekRatio['曜日客数比率3'];
                            break;
                        case 3://水
                            $customerRatio = $weekRatio['曜日客数比率4'];
                            break;
                        case 4://木
                            $customerRatio = $weekRatio['曜日客数比率5'];
                            break;
                        case 5://金
                            $customerRatio = $weekRatio['曜日客数比率6'];
                            break;
                        case 6://土
                            $customerRatio = $weekRatio['曜日客数比率7'];
                            break;
                    };
                    //最大比率の日付配列作成
                    if ($customerRatio === $maxWeekCustomerRatio) {
                        array_push($maxCustomerRatioDate, ['年月日' => $row['売上日']]);
                    }

                    $dateBudget[$key]['曜日客数比率'] = $customerRatio;
                    $sumCustomerRatio += $customerRatio;
                }

                foreach ($dateBudget as $key => $row) {
                    //調整比率を出す
                    $customerRatio = (float)$row['曜日客数比率'] / $sumCustomerRatio;
                    //配分金額
                    $customer = round($customerRatio * (float)$getsudoBudget['客数']);
                    $dateBudget[$key]['日別予算客数'] = $customer;
                    $sumCustomer += $customer;
                }

                //差分を最大比率の日に分配する
                $differenceCustomer = (float)$getsudoBudget['客数'] - $sumCustomer;
                $dayDifferenceCustomer = intval($differenceCustomer / count($maxCustomerRatioDate));

                if ($dayDifferenceCustomer !== 0) {
                    foreach ($maxCustomerRatioDate as $maxCustomerRatioDateKey => $maxCustomerRatioDateRow) {
                        foreach ($dateBudget as $dateBudgetKey => $dateBudgetRow) {
                            if ($dateBudgetRow['売上日'] === $maxCustomerRatioDateRow['年月日']) {
                                $dateBudget[$dateBudgetKey]['日別予算客数'] += $dayDifferenceCustomer;
                                break;
                            }
                        }
                    }
                }
                //さらに出た差分を最大比率の最小日付へ加算する
                $sumCustomer = 0;
                foreach ($dateBudget as $key => $row) {
                    $sumCustomer += $row['日別予算客数'];
                }
                $differenceCustomer = (float)$getsudoBudget['客数'] - $sumCustomer;
                //客数
                $tempMaxCustomerRatioDate = [];
                for ($i = 0; $i < abs($differenceCustomer); $i++) {
                    $tempMaxCustomerRatioDate[] = $maxCustomerRatioDate[$i];
                }
                foreach ($dateBudget as $key => $row) {
                    foreach ($tempMaxCustomerRatioDate as $row2) {
                        if ($row['売上日'] === $row2['年月日']) {
                            if ($differenceCustomer >= 0) {
                                $dateBudget[$key]['日別予算客数'] = $row['日別予算客数'] + 1;
                            } else {
                                $dateBudget[$key]['日別予算客数'] = $row['日別予算客数'] - 1;
                            }
                        }
                    }
                }
            }

            $this->transaction(function () use ($dao, $inputFormData, $dateBudget, $nendo, $loginUserId, $createDateTime) {
                $shoninStatus = 2;
                //「F_店舗別月度売上予算申請」のステータス更新処理
                $dao->updateStatus($inputFormData, $shoninStatus);
                //「A_日別売上予算F」への登録・更新処理
                $dao->dayUriageBudgetMerge($inputFormData, $dateBudget, $nendo, $loginUserId, $createDateTime);
                //「A_月別売上予算F」への登録・更新処理
                $dao->uriageBudgetMerge($inputFormData, $nendo, $loginUserId, $createDateTime);
                //「F_経費予算F」への登録・更新処理
                $dao->keihiBudgetMerge($inputFormData, $loginUserId, $createDateTime);

            }, $dao->getConnectionNo());
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $resultMessage = "承認が完了しました。";
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $resultMessage = "承認に失敗しました。";
            $this->logger->error('Tff160Controller->request：承認失敗', $e);
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 承認解除処理。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff160/requestで呼ばれる。
     */
    public function updateShoninCancel()
    {
        $this->logger->operation('承認解除処理');
        $this->logger->debug('Tff160Controller->requestで呼ばれる：承認解除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $inputFormData = $this->request->getData()
            + [
                'kigyoCode'       => '',
                'chikuCode'       => '',
                'nengetsu'        => '',
                'selectTenpoCode' => ''
            ];
        $dao = new Tff160Dao($this);

        //・更新処理
        try {
            $this->transaction(function () use ($dao, $inputFormData) {
                $shoninStatus = 1;
                //「F_店舗別月度売上予算申請」のステータス更新処理
                $dao->updateStatus($inputFormData, $shoninStatus);
            }, $dao->getConnectionNo());
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $resultMessage = "承認解除が完了しました。";
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $resultMessage = "承認解除に失敗しました。";
            $this->logger->error('Tff160Controller->request：承認解除失敗', $e);
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/koguchi/Tff160/loadNengetsuLayer で呼ばれる。
     */
    public function loadNengetsuLayer()
    {
        $this->logger->operation('HTML読み込み処理');
        $this->logger->debug('Tff160Controller->loadNengetsuLayer：HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        //月度セレクト用の配列作成
        for ($num = 1; $num < 12; $num++) {
            $date = substr(date_create_immutable($requestData['nengetsu'] . '/01' . ' -' . $num . ' month')->format(DateTimeUtility::DATE), 0, 7);
            $requestData['selectNengetsu'][$date] = substr($date, 0, 4) . '年' . substr($date, 5, 2) . '月';
        }
        $resultCode = CODE_SUCCESSFUL;

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData'));
    }

    /**
     * 年月レイヤーの確定押下処理。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff160/updateBeforeResults。
     */
    public function updateBeforeResults()
    {
        $this->logger->operation('年月レイヤーの確定押下処理');
        $this->logger->debug('Tff160Controller->updateBeforeResultsで呼ばれる：年月レイヤーの確定押下処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestFormData = $this->request->getData();
        $dao = new Tff160Dao($this);
        $kigyoDao = new MKigyoDao($this);
        $tenpoCodeList = [];
        //・更新処理
        try {
            $itemKigyo = $kigyoDao->selectByKigyoCode($requestFormData['kigyoCode']);
            //年月(表示年月の1年前)
            $beforeGetsudoDate = $this->getGetsudoDate($requestFormData['selectNengetsu'], $itemKigyo['決算日'], $itemKigyo['月度ﾌﾗｸﾞ']);

            if ($requestFormData['selectTenpoCode'] === '0') {
                //地区計
                $tenpoCodeList = explode(' ', $requestFormData['tenpoCodeList']);
            } else {
                //店舗選択
                array_push($tenpoCodeList, $requestFormData['selectTenpoCode']);
            }
            //指定年月の実績取得
            $resultHeaderData = $dao->selectUriageResults($requestFormData['kigyoCode'], $tenpoCodeList, $requestFormData['selectNengetsu'], '')[0];
            if (count($resultHeaderData) === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {

                //取得データの整形
                $resultHeaderData['nengetsuLabel'] = substr($resultHeaderData['売上年月'], 0, 4) . '年' . substr($resultHeaderData['売上年月'], 5, 2) . '月';

                //取得対象は指定年度のみ
                $result = $dao->selectKeihiMeisai($requestFormData, $beforeGetsudoDate, ['from' => '', 'to' => ''], $tenpoCodeList);
                $resultMeisaiData = [];
                //過去経費実績金額だけ取得
                foreach ($result as $index => $data) {
                    $resultMeisaiData[] = [
                        'kamokuCode'   => $data['科目CD'],
                        'beforeResult' => $data['過去経費実績金額']
                    ];
                    $resultHeaderData['sumBeforeResult'] += $data['過去経費実績金額'];
                }
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitException $e) {
            $this->logger->error('Tff160Controller->updateBeforeResults：年月レイヤーの確定押下処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }
        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultHeaderData', 'resultMeisaiData'));
    }

    //region 画面の仕様に合わせて実装が必要な３メソッド

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see BaseAspitFoodController
     */
    public function getFCMode(): string
    {
        if ($this->fcMode === NULL) {
            $this->fcMode = $this->getFCModeByRequest();
        }
        return $this->fcMode;
    }

    /**
     * 抽出店舗区分の返却。
     *
     * @return string 抽出店舗区分。
     * @see BaseAspitFoodController
     */
    public function getTenpoKubun(): string
    {
        return TenpoKubun::ALL;
    }

    /**
     * 閉店基点日の返却。
     *
     * @return string 閉店基点日。
     * @see BaseAspitFoodController
     */
    public function getBaseDate(): string
    {
        if ($this->baseDate === NULL) {
            $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        }
        return $this->baseDate;
    }
    //endregion
}
