<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmfl31Dao;


/**
 * 「警告詳細設定」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmfl31/ と対応。
 *
 * @category Controller
 * @version  Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 * @version  Rev 20.1.24  No.19_017  警告機能追加(s-939、s-1006) by 川浪
 */
class Tmfl31Controller extends BaseAspitMasterController
{
    /** 画面Revision。 */
    const REVISION = '18.6.15';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    /** 労働時間設定登録方法：通常登録 */
    CONST WORK_TIME_REGISTER_NORMAL = "0";
    /** 労働時間設定登録方法：複写登録 */
    CONST WORK_TIME_REGISTER_COPY = "1";

    /** 労働時間設定登録設定：基本設定 */
    CONST WORK_TIME_SETTING_BASIC = "0";
    /** 労働時間設定登録設定：年度設定 */
    CONST WORK_TIME_SETTING_YEAR = "1";

    /**
     * 共通で呼び出される初期処理。
     */
    public function initialize()
    {
        //Aspit業務基盤コントローラーの初期処理を呼ぶ
        parent::initialize();
        //画面Revisionの設定
        $this->revision = self::REVISION;
        if ($this->isPopupRequest()) {
            //「popup=1」が指定された場合、ポップアップ画面として扱う
            $this->setIsPopup();
        }
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfl31/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('「警告詳細設定」画面初期表示');
        $this->logger->debug('Tmfl31Controller->index：検索画面');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(13066, 0);

        //・変数初期化処理
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $searchFormData = [
            'pageLimit' => self::PAGE_LIMIT_DEFAULT,
        ];

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_VIEW02', 'tmfl31', 'loadView02');
        $this->addJsUrlParameter('URL_LOAD_VIEW03', 'tmfl31', 'loadView03');
        $this->addJsUrlParameter('URL_LOAD_VIEW04', 'tmfl31', 'loadView04');
        $this->addJsUrlParameter('URL_LOAD_VIEW05', 'tmfl31', 'loadView05');
        $this->addJsUrlParameter('URL_UPDATE', 'tmfl31', 'update');
        $this->addJsUrlParameter('URL_UPDATE_TEMP_DATA', 'tmfl31', 'updateTempData');
        $this->addJsUrlParameter('URL_DELETE_TEMP_DATA', 'tmfl31', 'deleteTempSaveData');

        $this->addJsStringParameter('INSERT_PATTERN', '1');
        $this->addJsStringParameter('UPDATE_PATTERN', '2');
        $this->addJsStringParameter('DELETE_PATTERN', '9');
        $this->addJsStringParameter('WORK_TIME_REGISTER_NORMAL', '0');
        $this->addJsStringParameter('WORK_TIME_REGISTER_COPY', '1');
        $this->addJsStringParameter('WORK_TIME_SETTING_BASIC', '0');
        $this->addJsStringParameter('WORK_TIME_SETTING_YEAR', '1');
        $this->addJsStringParameter('FC_MODE', $this->getFCMode());
        $this->addJsBoolParameter('IS_POPUP', $this->isPopupRequest());
        $this->addJsBoolParameter('IS_FROM_TMFL31', true);

        //・画面固有View変数の初期化
        $this->set(compact('searchFormData'));
    }

    /**
     * 明細表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfl31/loadView02 で呼ばれる。
     */
    public function loadView02()
    {
        $this->logger->operation('明細表示処理');
        $this->logger->debug('Tmfl31Controller->loadView02：明細表示処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'createDateTime'    => '',
                'patternCodeFrom'   => '',
                'patternCodeTo'     => '',
                'patternCodeMethod' => '',
                'patternNameSearch' => '',
                'patternNameMethod' => '',
            ];

        $dao = new Tmfl31Dao($this);
        $pagingData = new PagingItem();
        $kigyoCode = $this->getAspitSession()->workComCode();

        try {
            if ($meisaiFormData['createDateTime'] === '') {
                $meisaiFormData['createDateTime'] = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                //初回は１ページ目を表示
                $pagingData->limit = (int)$meisaiFormData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //指定ページへのページネーション
                $pagingData->limit = (int)$meisaiFormData['limit'];
                $pagingData->page = (int)$meisaiFormData['page'];
            }
            $pagingData = $dao->selectPatternPagingData($meisaiFormData, $pagingData);

            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //View変数の初期化
        $this->set(compact('pagingData', 'resultCode', 'meisaiFormData', 'kigyoCode'));
    }

    /**
     * パターン情報レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfl31/loadView03 で呼ばれる。
     */
    public function loadView03()
    {
        $this->logger->operation('パターン情報レイヤ表示');
        $this->logger->debug('Tmfl31Controller->loadView03：パターン情報レイヤ表示処理');

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'createDateTime'           => date_create_immutable('now')->format(DateTimeUtility::DATE_TIME),
                'selectedPatternCode'      => '0',
                'selectedPatternName'      => '',
                'kigyoCode'                => '0',
                'execMode'                 => Tmfl31Dao::EXEC_MODE_INSERT,
                'moveFromPatternSelectFlg' => '0'
            ];

        $dao = new Tmfl31Dao($this);
        try {
            $patternData = $dao->selectChangeWorkSetting($meisaiFormData);
        } catch (AspitException $e) {
            // error
            $this->logger->error('Tmfl32Controller->loadView03：dao->selectChangeWorkSetting失敗：' . strval($e));
        }

        //View変数の初期化
        $this->set(compact('patternData', 'meisaiFormData'));
    }

    /**
     * パターン情報レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfl31/loadView04 で呼ばれる。
     */
    public function loadView04()
    {
        $this->logger->operation('パターン情報レイヤ表示');
        $this->logger->debug('Tmfl31Controller->loadView03：パターン情報レイヤ表示処理');

        //・変数初期化処理
        $formData = $this->request->getData()
            + [
                'createDateTime'           => date_create_immutable('now')->format(DateTimeUtility::DATE_TIME),
                'patternCode'              => '0',
                'changeWorkType'           => '0',
                'yearStartDate'            => '01/01',
                'moveFromPatternSelectFlg' => '0'
            ];
        if(trim((string)$formData['patternCode']) === "" ) {
            $formData['patternCode'] = "0";
        }

        // 年度取得
        $targetYear = (int)substr($formData['createDateTime'], 0, 4);
        if ((int)substr($formData['yearStartDate'], 0, 2) > (int)substr($formData['createDateTime'], 5, 2)) {
            $targetYear -= 1;
        }
        $minYear = (int)date_create("now")->modify("-1 year")->format("Y");
        $maxYear = (int)date_create("now")->modify("+2 year")->format("Y");

        $dao = new Tmfl31Dao($this);

        try {
            // 複写元年度リスト情報を取得
            $targetYearList = $dao->selectYearList($formData["patternCode"], (string)$targetYear);

        } catch (AspitException $e) {
            // error
            $this->logger->error('Tmfl32Controller->loadView04：dao->selectYearList：' . strval($e));
        }

        //View変数の初期化
        $this->set(compact('targetYearList', 'formData', 'targetYear', 'minYear', 'maxYear'));
    }

    /**
     * 労働時間設定明細表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfl31/loadView05 で呼ばれる。
     */
    public function loadView05()
    {
        $this->logger->operation('労働時間設定明細表示処理');
        $this->logger->debug('Tmfl31Controller->loadView05：労働時間設定明細表示処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'createDateTime'           => '',
                'patternCode'              => '0',
                'copyBaseYear'             => '0',
                'workTimeRegisterType'     => self::WORK_TIME_REGISTER_NORMAL,
                'workTimeSettingType'      => self::WORK_TIME_SETTING_BASIC,
                'selectSettingYear'        => '0',
                'settingTypeNormal'        => '0',
                'settingTypeInternational' => '0',
            ];
        if(trim((string)$meisaiFormData['patternCode']) === "" ) {
            $meisaiFormData['patternCode'] = "0";
        }

        $dao = new Tmfl31Dao($this);
        $resultMessage = "";
        try {
            // 一般の一時保存データを取得
            $normalTempSaveDataList = [];
            if ($meisaiFormData["settingTypeNormal"] === "1") {
                $normalTempSaveDataList = $dao->selectTempSaveDataList($meisaiFormData, 0);
                if (count($normalTempSaveDataList) <= 0) {
                    // 一時保存データがない場合はワーク作成
                    $dao->insertDefaultTempSaveData($meisaiFormData, "0");

                    // 再度取得
                    $normalTempSaveDataList = $dao->selectTempSaveDataList($meisaiFormData, 0);
                } else {
                    if ($normalTempSaveDataList[0]["削除ﾌﾗｸﾞ"] === "1") {
                        $normalTempSaveDataList = [];
                        if ($meisaiFormData["workTimeRegisterType"] === self::WORK_TIME_REGISTER_COPY) {
                            // 複写の場合はエラー
                            $resultMessage = "複写元情報が一時削除されています。";
                        }
                    }
                }
            }

            // 留学生の一時保存データを取得
            $internationalTempSaveDataList = [];
            if ($meisaiFormData["settingTypeInternational"] === "1") {
                $internationalTempSaveDataList = $dao->selectTempSaveDataList($meisaiFormData, 1);
                if (count($internationalTempSaveDataList) <= 0) {
                    // 一時保存データがない場合はワーク作成
                    $dao->insertDefaultTempSaveData($meisaiFormData, "1");

                    // 再度取得
                    $internationalTempSaveDataList = $dao->selectTempSaveDataList($meisaiFormData, 1);
                } else {
                    if ($internationalTempSaveDataList[0]["削除ﾌﾗｸﾞ"] === "1") {
                        $internationalTempSaveDataList = [];
                        if ($meisaiFormData["workTimeRegisterType"] === self::WORK_TIME_REGISTER_COPY) {
                            // 複写の場合はエラー
                            $resultMessage = "複写元情報が一時削除されています。";
                        }
                    }
                }
            }

            if (($meisaiFormData["settingTypeNormal"] !== "1" || $meisaiFormData["settingTypeInternational"] !== "1")
                && $meisaiFormData["workTimeRegisterType"] === "1"
                && (count($normalTempSaveDataList) === 0 || count($internationalTempSaveDataList) === 0)) {
                // 一般設定と留学生設定両方同時に表示しない & 複写 & 初期値設定
                if (count($normalTempSaveDataList) === 0) {
                    $resultMessage = "一般設定の複写元データがありません。";
                } else {
                    $resultMessage = "留学設定の複写元データがありません。";
                }
            }

            if ($resultMessage !== "") {
                $resultCode = CODE_DB_ERROR;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //View変数の初期化
        $this->set(compact('normalTempSaveDataList', 'internationalTempSaveDataList', 'meisaiFormData', 'resultMessage', 'resultCode'));
    }

    /**
     * 労働時間設定一時保存処理
     */
    public function updateTempData()
    {
        $this->logger->operation('労働時間設定一時保存処理');
        $this->logger->debug('Tmfl31Controller->updateTempData：労働時間設定一時保存処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData()
        + [
            'createDateTime'           => date_create_immutable('now')->format(DateTimeUtility::DATE_TIME),
            'patternCode'              => '0',
        ];
        if(trim((string)$requestData['patternCode']) === "" ) {
            $requestData['patternCode'] = "0";
        }
        $dao = new Tmfl31Dao($this);

        try {
            if ($requestData["tempSaveType"] === "1") {
                // 一時保存の場合
                if ($requestData["settingTypeNormal"] === "1") {
                    // 一般の場合
                    // 一時データの削除
                    $dao->deleteTempSaveData(true, $requestData, "0");
                    // 一時データの登録
                    $dao->insertTempSaveData($requestData, "0");
                }

                if ($requestData["settingTypeInternational"] === "1") {
                    // 留学生の場合
                    // 一時データの削除
                    $dao->deleteTempSaveData(true, $requestData, "1");
                    // 一時データの登録
                    $dao->insertTempSaveData($requestData, "1");
                }

                $resultMessage = "更新が終了しました。\n\n月/労働時間 の一時保存内容は、\n勤怠管理環境設定(警告詳細設定) 登録時に本登録されます。";
            } else {
                // 一時削除の場合（$requestData["tempSaveType"] === "9"）
                if ($requestData["settingTypeNormal"] === "1") {
                    // 一般の場合
                    // 一時データの削除（削除ﾌﾗｸﾞの更新）
                    $dao->updateTempSaveDataDeleteFlg($requestData, "0");
                }

                if ($requestData["settingTypeInternational"] === "1") {
                    // 留学生の場合
                    // 一時データの削除（削除ﾌﾗｸﾞの更新）
                    $dao->updateTempSaveDataDeleteFlg($requestData, "1");
                }

                $resultMessage = "削除が終了しました。\n\n月/労働時間 の一時保存内容は、\n勤怠管理環境設定(警告詳細設定) 登録時に本登録されます。";
            }

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        $this->set(compact('requestData', 'resultCode', 'resultMessage'));
    }

    /**
     * 一時保存済み労働時間設定を破棄
     */
    public function deleteTempSaveData()
    {
        $this->logger->operation('一時保存済み労働時間設定を破棄');
        $this->logger->debug('Tmfl31Controller->deleteTempSavedData：一時保存済み労働時間設定を破棄：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmfl31Dao($this);

        try {
            $dao->deleteTempSaveData(false, $requestData, "0");

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = "パターンCD：{$requestData['patternCode']}の月労働時間設定（一時保存データ）を破棄しました";
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        $this->set(compact('requestData', 'resultCode', 'resultMessage'));
    }

    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfl31/update で呼ばれる。
     *
     */
    public function update()
    {
        $this->logger->operation('更新処理');
        $this->logger->debug('Tmfl31Controller->update：更新処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmfl31Dao($this);

        try {
            //[M_企業変形詳細ﾊﾟﾀｰﾝ]の更新トランザクション処理
            $resultCode = $this->transaction(function () use ($dao, $requestData) {
                return $dao->registerChangeWorkPatternData($requestData, $this->getLogonUserId(), $requestData["createDateTime"]);
            }, $dao->getConnectionNo());
            if ($resultCode === 0) {
                //更新成功
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else if ($resultCode === -1) {
                // データ重複エラー
                $resultCode = CODE_DB_ERROR;
                $resultMessage = "入力されたパターンコードは既に登録されています。";
            } else {
                $resultCode = CODE_UNEXPECTED_ERROR;
                $resultMessage = $this->getMessage(CODE_UNEXPECTED_ERROR);
            }
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tmfl31Controller->update：dao->updateByWork失敗：' . strval($e));
        }


        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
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
