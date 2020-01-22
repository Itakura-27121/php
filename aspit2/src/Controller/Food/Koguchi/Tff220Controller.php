<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Koguchi;

//インポート
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitKoguchiController;
use App\Controller\Food\Koguchi\Dao\Tff220Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「売上予算シミュレータ」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/koguchi/tff220/ と対応。
 *
 * @category Controller
 * @version  Rev 20.1.7   No.19_016 売上予算シミュレーションの開発 新規作成 by 松尾
 */
class Tff220Controller extends BaseAspitKoguchiController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '20.1.7';
    //endregion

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
        $this->AspitAuth->disableTablet();
        $this->AspitAuth->disableSmartphone();
        if ($this->isPopupRequest()) {
            $this->setIsPopup();
        }
    }

    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff220/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tff220Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(6005, 0);

            //・変数初期化処理
            $dao = new Tff220Dao($this);
            $searchFormData = $this->request->getData();
            $searchFormData += [
                'requestFromTff160' => '0',
            ];
            $minYear = DateTimeUtility::modifySameDay('today', '-1 year')->format('Y');
            $maxYear = DateTimeUtility::modifySameDay('today', '+1 year')->format('Y');
            $defaultYM = DateTimeUtility::modifySameDay('today', '+1 month')->format('Y/m');

            //・店舗マスタの存在チェック
            if (!$this->isTenpo()) {
                $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
                if (!$dao->selectExistTenpoList($criteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                    return;
                }
            }
            //・損益基本マスタの存在チェック
            if (!$dao->selectExistMasterData()) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '損益基本'));
                return;
            }

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_GET_SEARCH_CRITERIA', 'tff220', 'getSearchCriteria');
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tff220', 'loadMeisai');
            $this->addJsUrlParameter('URL_UPDATE_SIMULATOR_DATA', 'tff220', 'updateSimulatorData');
            $this->addJsUrlParameter('URL_DELETE_SIMULATOR_WORK_DATA', 'tff220', 'deleteSimulatorWorkData');
            $this->addJsUrlParameter('URL_UPDATE_YOSAN', 'tff220', 'updateYosan');

            //・画面固有View変数の初期化
            $this->set(compact('searchFormData', 'minYear', 'maxYear', 'defaultYM'));
        } catch (AspitException $e) {
            $this->logger->error('Tff220Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 企業店舗ごとに保存された検索条件取得処理。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff220/getSearchCriteria で呼ばれる。
     */
    public function getSearchCriteria()
    {
        $this->logger->operation('検索条件取得処理');
        $this->logger->debug('Tff220Controller->getSearchCriteria：検索条件取得処理');

        try {
            //・変数初期化処理
            $dao = new Tff220Dao($this);
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
            $requestData = $this->request->getData();

            //・検索条件の取得
            $searchCriteria = $dao->selectSearchCriteria($requestData);
        } catch (AspitException $e) {
            $this->logger->error('Tff220Controller->getSearchCriteria：検索条件取得処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'resultMessage', 'searchCriteria'));
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff220/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tff220Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $searchDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
        $resultCode = CODE_SUCCESSFUL;
        $requestData = $this->request->getData();
        $requestData += [
            'tenpoPkey'                   => '0',
            'outputMonthYosanDirectInput' => '0',
            'outputByDayOfWeek'           => '0',
            'outputByWeekdayAndHoliday'   => '0',
            'outputByDate'                => '0',
        ];
        $dao = new Tff220Dao($this);
        if ($requestData['tenpoPkey'] === '0') {
            //店舗ログオン時
            $aspitSession = $this->getAspitSession();
            $requestData['tenpoPkey'] = str_pad($aspitSession->workComCode(), 8, '0', STR_PAD_LEFT);
            $requestData['tenpoPkey'] .= str_pad($aspitSession->workBrcCode(), 4, '0', STR_PAD_LEFT);
        }

        try {
            //企業マスタデータと引継値からの導出値（開始日・終了日・日数）を求める
            $requestData += $dao->selectAdditionalData($requestData);

            //・検索条件登録処理
            $dao->mergeSearchCriteria($requestData, $searchDateTime);

            //・月テーブル用のデータ取得処理
            $monthYosanData = $dao->selectMonthYosanData($requestData);

            //・詳細テーブル用のデータ取得処理（シミュレータ別）
            //月予算直接入力
            $monthYosanDirectInputData = [];
            if ($requestData['outputMonthYosanDirectInput'] === '1') {
                //過去実績平均（予算は画面側で計算）
                $monthYosanDirectInputData = $dao->selectDayOfWeekOldData($requestData);
            }
            //曜日別
            $dayOfWeekData = [];
            if ($requestData['outputByDayOfWeek'] === '1') {
                //過去実績平均（月予算直接入力と同等）
                if ($monthYosanDirectInputData) {
                    $dayOfWeekData = $monthYosanDirectInputData;
                } else {
                    $dayOfWeekData = $dao->selectDayOfWeekOldData($requestData);
                }
                //予算
                $dayOfWeekData = $dao->selectDayOfWeekYosanData($requestData, $dayOfWeekData);
            }
            //平日・週末
            $weekdayAndHolidayData = [];
            if ($requestData['outputByWeekdayAndHoliday'] === '1') {
                $weekdayAndHolidayData = $dao->selectWeekdayAndHolidayData($requestData);
            }
            //日別
            $dateData = [];
            if ($requestData['outputByDate'] === '1') {
                if (array_key_exists('日別割り振り区分', $monthYosanData['予算']['date'])) {
                    $calculateByDateKubun = $monthYosanData['予算']['dateData']['日別割り振り区分'];
                } else {
                    $calculateByDateKubun = '1';
                }
                $dateData = $dao->selectDateData($requestData, $calculateByDateKubun);
            }

            if ($requestData['viewPersonalCostTable'] === '1') {
                //・人件費概算入力表用のデータ取得処理
                if ($requestData['personalCostInputType'] === '1') {
                    //曜日別
                    $personalCostData = $dao->selectPersonalCostDataByDayOfWeek($requestData);
                } else {
                    //平日・週末別
                    $personalCostData = $dao->selectPersonalCostDataByWeekdayAndHoliday($requestData);
                }
            }

            //TODO：モック用ダミーデータ（あとで消す）
            $weekOfDay = ['日', '月', '火', '水', '木', '金', '土'];
            $DateType = ['平日', '祝前日', '祝日', '週末'];
            //月予算（シミュレータごとに要素を追加していく）
            $monthYosanData = [];
            //月予算直接入力
            $monthYosanDirectInputData = [];
            if ($requestData['outputMonthYosanDirectInput'] === '1') {
                //月予算
                $monthYosanData += [
                    'monthYosanDirectInput' => [
                        '月度'     => '2019/12',
                        '過去実績平均' => [
                            '売上'  => '350000',
                            '予算'  => '300000',
                            '客数'  => '270',
                            '席数'  => '30',
                            '回転率' => '9',
                            '客単価' => '1296',
                            '達成率' => '116.7',
                        ],
                        '予算'     => [
                            '客数'     => '297',
                            '客数伸び率'  => '10',
                            '回転率'    => '9.9',
                            '客単価'    => '1296',
                            '客単価加減値' => '0',
                            '予算伸び率'  => '10',
                            '売上予算'   => '385000',
                            '人件費率'   => '20.2',
                        ],
                    ]
                ];
                //曜日別
                for ($index = 0; $index < 7; $index++) {
                    $monthYosanDirectInputData += [
                        $index => [
                            '曜日'     => $weekOfDay[$index],
                            '日数'     => '5',
                            '過去実績平均' => [
                                '売上'  => '350000',
                                '予算'  => '300000',
                                '客数'  => '270',
                                '席数'  => '30',
                                '回転率' => '9',
                                '客単価' => '1296',
                                '達成率' => '116.7',
                            ],
                            '予算'     => [
                                '客数'     => '297',
                                '客数伸び率'  => '10',
                                '回転率'    => '9.9',
                                '客単価'    => '1296',
                                '客単価加減値' => '0',
                                '予算伸び率'  => '10',
                                '売上予算'   => '385000',
                                '構成比'    => '19.7',
                                '人件費率'   => '',
                            ],
                        ]
                    ];
                }
            }
            //曜日別
            $dayOfWeekData = [];
            if ($requestData['outputByDayOfWeek'] === '1') {
                //月予算
                $monthYosanData += [
                    'dayOfWeek' => [
                        '月度'     => '2019/12',
                        '過去実績平均' => [
                            '売上'  => '350000',
                            '予算'  => '300000',
                            '客数'  => '270',
                            '席数'  => '30',
                            '回転率' => '9',
                            '客単価' => '1296',
                            '達成率' => '116.7',
                        ],
                        '予算'     => [
                            '客数'     => '297',
                            '客数伸び率'  => '10',
                            '回転率'    => '9.9',
                            '客単価'    => '1296',
                            '客単価加減値' => '0',
                            '予算伸び率'  => '10',
                            '売上予算'   => '385000',
                            '人件費率'   => '20.2',
                        ],
                    ]
                ];
                //曜日別
                for ($index = 0; $index < 7; $index++) {
                    $dayOfWeekData += [
                        $index => [
                            '曜日'     => $weekOfDay[$index],
                            '日数'     => '5',
                            '過去実績平均' => [
                                '売上'  => '350000',
                                '予算'  => '300000',
                                '客数'  => '270',
                                '席数'  => '30',
                                '回転率' => '9',
                                '客単価' => '1296',
                                '達成率' => '116.7',
                            ],
                            '予算'     => [
                                '客数'     => '297',
                                '客数伸び率'  => '10',
                                '回転率'    => '9.9',
                                '客単価'    => '1296',
                                '客単価加減値' => '0',
                                '予算伸び率'  => '10',
                                '売上予算'   => '385000',
                                '構成比'    => '19.7',
                                '人件費率'   => '',
                            ],
                        ]
                    ];
                }
            }
            //平日・週末
            $weekdayAndHolidayData = [];
            if ($requestData['outputByWeekdayAndHoliday'] === '1') {
                //月予算
                $monthYosanData += [
                    'weekdayAndHoliday' => [
                        '月度'     => '2019/12',
                        '過去実績平均' => [
                            '売上'  => '350000',
                            '予算'  => '300000',
                            '客数'  => '270',
                            '席数'  => '30',
                            '回転率' => '9',
                            '客単価' => '1296',
                            '達成率' => '116.7',
                        ],
                        '予算'     => [
                            '客数'     => '297',
                            '客数伸び率'  => '10',
                            '回転率'    => '9.9',
                            '客単価'    => '1296',
                            '客単価加減値' => '0',
                            '予算伸び率'  => '10',
                            '売上予算'   => '385000',
                            '人件費率'   => '20.2',
                        ],
                    ]
                ];
                //平日・週末
                for ($index = 0; $index < 4; $index++) {
                    $weekdayAndHolidayData += [
                        $index => [
                            '平日週末区分' => $DateType[$index],
                            '日数'     => '5',
                            '過去実績平均' => [
                                '売上'  => '350000',
                                '予算'  => '300000',
                                '客数'  => '270',
                                '席数'  => '30',
                                '回転率' => '9',
                                '客単価' => '1296',
                                '達成率' => '116.7',
                            ],
                            '予算'     => [
                                '客数'     => '297',
                                '客数伸び率'  => '10',
                                '回転率'    => '9.9',
                                '客単価'    => '1296',
                                '客単価加減値' => '0',
                                '予算伸び率'  => '10',
                                '売上予算'   => '385000',
                                '構成比'    => '19.7',
                                '人件費率'   => '',
                            ],
                        ]
                    ];
                }
            }
            //日別
            $dateData = [];
            if ($requestData['outputByDate'] === '1') {
                //月予算
                $monthYosanData += [
                    'date' => [
                        '月度'     => '2019/12',
                        '過去実績平均' => [
                            '売上'  => '350000',
                            '予算'  => '300000',
                            '客数'  => '270',
                            '席数'  => '30',
                            '回転率' => '9',
                            '客単価' => '1296',
                            '達成率' => '116.7',
                        ],
                        '予算'     => [
                            '客数'     => '297',
                            '客数伸び率'  => '10',
                            '回転率'    => '9.9',
                            '客単価'    => '1296',
                            '客単価加減値' => '0',
                            '予算伸び率'  => '10',
                            '売上予算'   => '385000',
                            '人件費率'   => '20.2',
                        ],
                    ]
                ];
                //日別
                for ($index = 0; $index < 31; $index++) {
                    $dateData += [
                        $index => [
                            '売上年月日'  => '12/' . str_pad(strval($index + 1), 2, '0', STR_PAD_LEFT),
                            '曜日'     => $weekOfDay[$index % 7],
                            '過去実績平均' => [
                                '売上'  => '350000',
                                '予算'  => '300000',
                                '客数'  => '270',
                                '席数'  => '30',
                                '回転率' => '9',
                                '客単価' => '1296',
                                '達成率' => '116.7',
                            ],
                            '予算'     => [
                                '客数'     => '297',
                                '客数伸び率'  => '10',
                                '回転率'    => '9.9',
                                '客単価'    => '1296',
                                '客単価加減値' => '0',
                                '予算伸び率'  => '10',
                                '売上予算'   => '385000',
                                '構成比'    => '19.7',
                                '人件費率'   => '',
                            ],
                        ]
                    ];
                }
            }
            //人件費概算入力表
            $personalCostData = [];
            $personalCostTotalData = [];
            if ($requestData['viewPersonalCostTable'] === '1') {
                if ($requestData['personalCostInputType'] === '1') {
                    $personalCostData = [
                        '日' => [
                            '人数'       => '8',
                            '平均時給'     => '1000',
                            '日数'       => '21',
                            '平均時間'     => '8',
                            '1日あたりの金額' => '64000',
                            '概算金額'     => '1344000'
                        ],
                        '月' => [
                            '人数'       => '8',
                            '平均時給'     => '1000',
                            '日数'       => '21',
                            '平均時間'     => '8',
                            '1日あたりの金額' => '64000',
                            '概算金額'     => '1344000'
                        ],
                        '火' => [
                            '人数'       => '8',
                            '平均時給'     => '1000',
                            '日数'       => '21',
                            '平均時間'     => '8',
                            '1日あたりの金額' => '64000',
                            '概算金額'     => '1344000'
                        ],
                        '水' => [
                            '人数'       => '8',
                            '平均時給'     => '1000',
                            '日数'       => '21',
                            '平均時間'     => '8',
                            '1日あたりの金額' => '64000',
                            '概算金額'     => '1344000'
                        ],
                        '木' => [
                            '人数'       => '8',
                            '平均時給'     => '1000',
                            '日数'       => '21',
                            '平均時間'     => '8',
                            '1日あたりの金額' => '64000',
                            '概算金額'     => '1344000'
                        ],
                        '金' => [
                            '人数'       => '8',
                            '平均時給'     => '1000',
                            '日数'       => '21',
                            '平均時間'     => '8',
                            '1日あたりの金額' => '64000',
                            '概算金額'     => '1344000'
                        ],
                        '土' => [
                            '人数'       => '8',
                            '平均時給'     => '1000',
                            '日数'       => '21',
                            '平均時間'     => '8',
                            '1日あたりの金額' => '64000',
                            '概算金額'     => '1344000'
                        ],
                    ];
                } else {
                    $personalCostData = [
                        '平日'  => [
                            '人数'       => '8',
                            '平均時給'     => '1000',
                            '日数'       => '21',
                            '平均時間'     => '8',
                            '1日あたりの金額' => '64000',
                            '概算金額'     => '1344000'
                        ],
                        '祝前日' => [
                            '人数'       => '8',
                            '平均時給'     => '1000',
                            '日数'       => '21',
                            '平均時間'     => '8',
                            '1日あたりの金額' => '64000',
                            '概算金額'     => '1344000'
                        ],
                        '祝日'  => [
                            '人数'       => '8',
                            '平均時給'     => '1000',
                            '日数'       => '21',
                            '平均時間'     => '8',
                            '1日あたりの金額' => '64000',
                            '概算金額'     => '1344000'
                        ],
                        '週末'  => [
                            '人数'       => '8',
                            '平均時給'     => '1000',
                            '日数'       => '21',
                            '平均時間'     => '8',
                            '1日あたりの金額' => '64000',
                            '概算金額'     => '1344000'
                        ],
                    ];
                }
                $personalCostTotalData = [
                    '1日あたりの金額' => '999999',
                    '概算金額'     => '9999999',
                ];
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tff220Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('resultCode', 'requestData',
            'monthYosanData', 'monthYosanDirectInputData', 'dayOfWeekData', 'weekdayAndHolidayData', 'dateData', 'personalCostData', 'personalCostTotalData'));
    }

    /**
     * シミュレータ結果更新処理。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff220/updateSimulatorData で呼ばれる。
     */
    public function updateSimulatorData()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('シミュレータ結果更新処理');
        $this->logger->debug('Tff220Controller->updateSimulatorData：シミュレータ結果更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $requestData = $this->request->getData();
        $dao = new Tff220Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        //TODO: 業務要件に応じて実装してください。
        try {
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getResultMessage($requestData['usingSimulatorName'], false, $requestData['requestFromTff160'] === '1');
            /*
            //・ワークデータ更新
            $this->logger->debug('Tff220Controller->updateSimulatorData：[WZ_PHPプロトタイプ用]ワークデータ更新');
            $dao->updateWorkByRequestData($createDateTime, $requestData);

            //・トランザクションテーブルの更新
            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            $rowCount = $this->transaction(function () use ($dao, $createDateTime) {
                $updateDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                return $dao->updateRecords($createDateTime, $updateDateTime);
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Tff220Controller->updateSimulatorData：シミュレータ結果更新処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Tff220Controller->updateSimulatorData：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
            */
        } catch (AspitException $e) {
            $this->logger->error('Tff220Controller->updateSimulatorData：シミュレータ結果更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * シミュレータ結果ワーク削除処理。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff220/deleteSimulatorWorkData で呼ばれる。
     */
    public function deleteSimulatorWorkData()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('削除処理');
        $this->logger->debug('Tff220Controller->deleteSimulatorWorkData：削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: $this->request からの入力受け取りなど
        $dao = new Tff220Dao($this);

        //・削除処理
        //TODO: 業務要件に応じて実装してください。
        try {
            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            $this->transaction(function () use ($dao) {
                return $dao->delete();
            }, $dao->getConnectionNo());
            //削除成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_DELETE_SUCCESSFUL);
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tff220Controller->deleteSimulatorWorkData：削除処理', $e);
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 予算確定処理。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff220/updateYosan で呼ばれる。
     */
    public function updateYosan()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('予算確定処理');
        $this->logger->debug('Tff220Controller->updateYosan：予算確定処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $requestData = $this->request->getData();
        $dao = new Tff220Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        //TODO: 業務要件に応じて実装してください。
        try {
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getResultMessage($requestData['usingSimulatorName'], true, $requestData['requestFromTff160'] === '1');
            /*
            //・ワークデータ更新
            $this->logger->debug('Tff220Controller->updateYosan：[WZ_PHPプロトタイプ用]ワークデータ更新');
            $dao->updateWorkByRequestData($createDateTime, $requestData);

            //・トランザクションテーブルの更新
            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            $rowCount = $this->transaction(function () use ($dao, $createDateTime) {
                $updateDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                return $dao->updateRecords($createDateTime, $updateDateTime);
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Tff220Controller->updateYosan：予算確定処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Tff220Controller->updateYosan：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
            */
        } catch (AspitException $e) {
            $this->logger->error('Tff220Controller->updateYosan：予算確定処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 処理完了メッセージの生成（正常系のみ）。
     *
     * @param string $usingSimulatorName  採用シミュレータ名
     * @param bool   $isUpdateYosan       予算確定時True
     * @param bool   $isRequestFromTff160 遷移元がTff160(経費売上予算入力)である場合True
     * @return string 完了メッセージ
     */
    private function getResultMessage(string $usingSimulatorName, bool $isUpdateYosan, bool $isRequestFromTff160): string
    {
        //シミュレータ名
        switch ($usingSimulatorName) {
            case 'monthYosanDirectInput':
                $resultMessage = '【月予算から曜日別に割り振り】';
                break;
            case 'dayOfWeek':
                $resultMessage = '【曜日別予算を積み上げ】';
                break;
            case 'weekdayAndHoliday':
                $resultMessage = '【平日・週末別予算を積み上げ】';
                break;
            default:
                $resultMessage = '【日別予算を積み上げ】';
        }
        //完了メッセージ
        if ($isUpdateYosan) {
            //予算確定
            if ($isRequestFromTff160) {
                $resultMessage .= "で予算が反映されました。\n";
                $resultMessage .= '予算を確定する場合は、経費売上予算入力画面で申請してください。';
            } else {
                $resultMessage .= "で予算が適用されました。\n";
                $resultMessage .= '更新が完了しました。';
            }
        } else {
            //一時保存
            $resultMessage .= "で予算が一時保存されました。\n";
            if ($isRequestFromTff160) {
                $resultMessage .= '予算を確定する場合は、経費売上予算入力画面で反映を実施してください。';
            } else {
                $resultMessage .= '予算を確定する場合は、本画面で確定してください。';
            }
        }
        return $resultMessage;
    }

    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event)
    {
        return parent::beforeRender($event);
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
            //TODO: 企業ユーザログオンの場合、決算日を元に閉店基点日を求める以下のような実装も定番
            //$dao = new MKigyoDao($this);
            //try {
            //    $this->baseDate = $dao->selectBaseDateByKessanDay($this->getFCMode(), $this->getTenpoKubun());
            //} catch (AspitException $e) {
            //    $this->baseDate = '';
            //}
        }
        return $this->baseDate;
    }

    //endregion
}
