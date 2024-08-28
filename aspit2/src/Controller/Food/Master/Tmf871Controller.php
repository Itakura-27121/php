<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Enum\Food\EnableFilter;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\KigyoTenpoSelection;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmf871Dao;
use App\Controller\Food\Master\Item\Tmf870Define;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「配送・締時間設定(複写登録)」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmf871/ と対応。
 *
 * TODO: コード生成後最初にやるべきこと
 * TODO: １．masterブランチでないことの確認
 * TODO: ２．画面Revision定数の修正（'YY.M.D'を@versionと同じ値に）
 * TODO: ３．masterブランチへのマージ
 * TODO:     （１以外の修正なしに作業ブランチにコミット→プッシュ→backlogにてプルリクエストを作成した後、担当者にマージしてもらう）
 *
 * TODO: 次にやるべきこと
 * TODO: １．メニュー定義へのプログラムの登録（不要な場合もあります。詳細設計を確認してください）
 * TODO: ２．Tmf871Controller->initialize() の整備（詳細設計を確認してください）
 * TODO: ３．ＵＲＬアクセスによる画面表示確認（レイアウトはまだ修正しないでください）
 *
 * TODO: 以降は、以下の手順での作業を「推奨」します
 * TODO: ・「CTPファイル＆CSSファイル」だけを修正し、CTPファイルに書いたダミー値で見た目だけ作成 → コミット
 * TODO: ・「CTPファイル＆CSSファイル＆JSファイル」だけを修正し、見た目の動きを作成＆修正 → コミット
 * TODO: ・「CTPファイル＆Controller」だけを修正し、CTPファイルに書いたダミー値をController側へ引っ越し＆簡単なController処理を実装 → コミット
 * TODO: ・「JSファイル＆Controller」だけを修正し、JSファイルとControllerの入出力を定義 → コミット
 * TODO: ・「Controller＆Dao」だけを修正し、ＤＢ呼び出しの入出力を作成（※ＳＱＬはまだ書かずダミー処理とする） → コミット
 * TODO: ・「Dao」だけを修正し、ＳＱＬを実装 → コミット
 * TODO: ・何かしら実装漏れやミスがあるはずなので修正 → コミット
 * TODO: ※プログラム内の画面数が多い場合は、一度に実装せずに上記の流れを複数回繰り返すこと
 * TODO: ※PHPエラーや警告が無い状態であれば、画面が完成していなくてもマージしても良い。
 * TODO: ※コミットが重なると差分が大きくなるため、適切な頻度でプッシュ～マージを心がける。
 *
 * TODO: 製造に取り掛かる前に…
 * TODO: ・以下のURLから、ソースコードやコメントなどのルールを確認しておくこと
 * TODO:   https://cosmicb-2s.backlog.com/alias/wiki/239299 - コーディング規約/PHP
 * TODO:   https://cosmicb-2s.backlog.com/alias/wiki/242436 - サンプルコード/PHP
 *
 * @category Controller
 * @version  Rev 24.7.4   V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 伊藤
 */
class Tmf871Controller extends BaseAspitMasterController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '24.7.4';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    //endregion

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
        $this->AspitAuth->disableSmartphone();
    }


    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/master/tmf871/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tmf871Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(13085, 0);

            //・変数初期化処理
            /*--------------------------------------------------------------------------------
             * ■ 引継値の取得
             *--------------------------------------------------------------------------------*/
            $requestData = $this->request->getData();

            //・変数初期化処理
            $dao = new Tmf871Dao($this);
            $copyFromList = [];
            $leadTimeList = [];
            $pickingList = [];

            //・必須マスタ存在チェック
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
            //-->企業リストの存在チェック
            if (!$dao->selectExistKigyoList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
                return;
            }
            if (!$this->isTenpo()) {
                //-->店舗リストの存在チェック
                if (!$dao->selectExistTenpoList($criteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                    return;
                }
            }

            //リードタイムリスト、ピッキング日リスト（曜日ごと）
            for ($i = 1; $i <= 7; $i++) {
                $leadTimeList[$i] = $dao->selectPreviousDaysList(14, $i);
                $pickingList[$i] = $dao->selectPreviousDaysList(7, $i);
            }
            //締時間リスト
            $shimeTimeList = ['' => ''] + $dao->selectSwitchTime();

            if ($requestData['eigyoshoCode']) {
                $rowType = Tmf870Define::ROW_TYPE_EIGYOSHO;
                $code = $requestData['eigyoshoCode'];
                $tenpoKbn = Tmf870Define::ROW_TYPE_EIGYOSHO;
            } else if ($requestData['tenpoCode']) {
                $rowType = Tmf870Define::ROW_TYPE_TENPO;
                $code = $requestData['tenpoCode'];
                $tenpoKbn = Tmf870Define::ROW_TYPE_TENPO;
            } else {
                $rowType = Tmf870Define::ROW_TYPE_KIGYO;
                $code = $requestData['kigyoCode'];
                $tenpoKbn = Tmf870Define::ROW_TYPE_KIGYO;
            }

            if ($requestData['searchType'] === Tmf870Define::SEARCH_TYPE_HAISOU) {
                //・複写元受注データ取得
                $copyFromJuchuList = $dao->selectTargetJuchuInfo($requestData);
                //・複写元休日設定データ取得
                $copyFromHolidayList = $dao->selectTargetHolidayInfo($requestData);

                $copyFromList += [
                    'juchu'            => $copyFromJuchuList,
                    'holiday'          => $copyFromHolidayList,
                    'rowType'          => $rowType,
                    'code'             => $code,
                    'targetName'       => $requestData['targetName'],
                    'copyFromTenpoKbn' => $tenpoKbn,
                ];

            } else {
                //・複写元締時間データ取得
                $copyFromShimeTimeList = $dao->selectTargetShimeTimeInfo($requestData);

                $copyFromList += [
                    'shimeTime'        => $copyFromShimeTimeList,
                    'rowType'          => $rowType,
                    'code'             => $code,
                    'targetName'       => $requestData['targetName'],
                    'copyFromTenpoKbn' => $tenpoKbn,
                ];
            }


            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tmf871', 'loadMeisai');
            $this->addJsUrlParameter('URL_LOAD_MEISAI_FOR_APPEND', 'tmf871', 'loadMeisaiForAppend');
            $this->addJsUrlParameter('URL_INSERT_HAISOU_COPY', 'tmf871', 'insertHaisouCopy');
            $this->addJsUrlParameter('URL_INSERT_SHIME_TIME_COPY', 'tmf871', 'insertShimeTimeCopy');
            $this->addJsUrlParameter('URL_GET_VALIDATION_CONFIRM_HAISOU', 'tmf871', 'getValidationConfirmHaisou');
            $this->addJsUrlParameter('URL_GET_VALIDATION_CONFIRM_SHIME_TIME', 'tmf871', 'getValidationConfirmShimeTime');
            $this->addJsUrlParameter('URL_LOAD_CONFIRM', 'tmf871', 'loadConfirm');

            //・画面固有View変数の初期化
            $this->set(compact('requestData', 'copyFromList', 'leadTimeList', 'pickingList', 'shimeTimeList'));
        } catch (AspitException $e) {
            $this->logger->error('Tmf871Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf871/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tmf871Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $resultData = [];
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime'      => '',
            'customOnly'          => ExistsFilter::ALL,
            'overwriteWithParent' => EnableFilter::DISABLE,
            'activeTenpoOnly'     => ExistsFilter::ALL,
            'searchType'          => Tmf870Define::SEARCH_TYPE_HAISOU,
            'juchuType'           => Tmf870Define::JUCHU_TYPE_NORMAL,
        ];
        $dao = new Tmf871Dao($this);
        $createDateTime = $requestData['createDateTime'];
        $leadTimeList = [];
        $pickingList = [];
        $shimeTimeList = [];

        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;
                $requestData['systemDate'] = date_create_immutable('today')->format(DateTimeUtility::DATE);

                //・ワークデータを登録
                $this->logger->debug('Tmf871Controller->loadMeisai：[WM_配送締時間基本設定_複写]ワークデータ登録');
                $dao->insertWorkTable($createDateTime, $requestData + [
                        'kigyoTenpo' => $this->getKigyoTenpo(),
                        'tenpoKubun' => $this->getTenpoKubun(),
                        'baseDate'   => $this->getBaseDate()
                    ]);
            } else {
                //・ワークデータ更新
                $this->logger->debug('Tmf871Controller->loadMeisai：[WM_配送締時間基本設定_複写]ワークデータ更新');
                $dao->updateWorkByRequestData($createDateTime, $requestData);
            }

            //リードタイムリスト、ピッキング日リスト（曜日ごと）
            for ($i = 1; $i <= 7; $i++) {
                $leadTimeList[$i] = $dao->selectPreviousDaysList(14, $i);
                $pickingList[$i] = $dao->selectPreviousDaysList(7, $i);
            }
            //締時間リスト
            $shimeTimeList = ['' => ''] + $dao->selectSwitchTime();

            //・ワークデータのレコードを取得
            $this->logger->debug('Tmf871Controller->loadMeisai：[WM_配送締時間基本設定_複写]ワークデータのレコードを取得');
            $resultData = $dao->selectSearchMeisai($createDateTime);
            if (count($resultData) === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmf871Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'resultData', 'leadTimeList', 'pickingList', 'shimeTimeList'));
    }

    /**
     * 確認画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf871/loadConfirm で呼ばれる。
     */
    public function loadConfirm()
    {
        $this->logger->operation('確認画面HTML読み込み処理');
        $this->logger->debug('Tmf871Controller->loadConfirm：確認画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $requestData = $this->request->getData();
        $resultData = [];
        $dao = new Tmf871Dao($this);
        $createDateTime = $requestData['createDateTime'];
        $leadTimeList = [];
        $pickingList = [];
        $shimeTimeList = [];
        try {
            //リードタイムリスト、ピッキング日リスト（曜日ごと）
            for ($i = 1; $i <= 7; $i++) {
                $leadTimeList[$i] = $dao->selectPreviousDaysList(14, $i);
                $pickingList[$i] = $dao->selectPreviousDaysList(7, $i);
            }

            //締時間リスト
            $shimeTimeList = ['' => ''] + $dao->selectSwitchTime();

            //・ワークデータのレコードを取得
            $this->logger->debug('Tmf871Controller->loadMeisai：[WM_配送締時間基本設定_複写]ワークデータのレコードを取得');
            //複写先の情報取得
            $resultData = $dao->selectCopyTarget($createDateTime);

            if (count($resultData) === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmf871Controller->loadConfirm：HTML読み込みデータ取得処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }
        $this->set(compact('resultCode', 'requestData', 'resultData', 'createDateTime', 'leadTimeList', 'pickingList', 'shimeTimeList'));
    }

    /**
     * 配送チェック結果取得。
     *
     * URL:/ASPIT_BASE/food/master/tmf871/getValidationConfirmHaisou で呼ばれる。
     */
    public function getValidationConfirmHaisou()
    {
        $this->logger->operation('配送更新前チェック結果取得');
        $this->logger->debug('Tmf871Controller->getValidationConfirmHaisou：配送更新前チェック結果取得' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'juchuType'      => Tmf870Define::JUCHU_TYPE_NORMAL,
        ];
        $dao = new Tmf871Dao($this);
        $resultType = '';
        $isAdditional = $requestData['juchuType'] === Tmf870Define::JUCHU_TYPE_ADDITIONAL;

        try {
            //・ワークデータ更新
            $this->logger->debug('Tmf871Controller->getValidationConfirmHaisou：[WM_配送締時間基本設定_複写]ワークデータ更新');
            $dao->updateWorkByRequestData($requestData['createDateTime'], $requestData);
            //・明細で選択した複写先レコードを取得
            $copyToList = $dao->selectCopyTarget($requestData['createDateTime']);

            //・複写元を取得
            $copyFromData = $dao->selectHaisouData($requestData['copyFromShiiresakiCode'], $requestData['copyFromKigyoCode'],
                $requestData['copyFromEigyoshoCode'], $requestData['copyFromTenpoCode'], $requestData['copyFromHaisouPatternCode'], $isAdditional);

            //納品日に対する締時間が設定しているかチェック(上位情報含む)
            [$resultType, $resultMessage] = $dao->getMessageOfValidateShimeTime($copyFromData, $copyToList, $isAdditional);

            if ($resultType === Tmf870Define::RESULT_TYPE_VALID) {
                //OK
                //・ピッキング日の相関チェック
                [$resultType, $resultMessage] = $dao->getMessageOfValidatePicking($copyFromData, $copyToList, $isAdditional);

                if ($resultType === Tmf870Define::RESULT_TYPE_VALID) {
                    //OK
                    foreach ($copyToList as $copyToData) {
                        //・チェック結果の取得
                        if ($requestData['juchuType'] === Tmf870Define::JUCHU_TYPE_NORMAL) {
                            //通常受注用のチェック処理
                            [$resultType, $resultMessage] = $dao->selectValidationUpdateHaisou_Normal($copyFromData, $copyToData);
                        } else {
                            //追加受注用のチェック処理
                            [$resultType, $resultMessage] = $dao->selectValidationUpdateHaisou_Additional($copyFromData, $copyToData);
                        }
                        if ($resultType === Tmf870Define::RESULT_TYPE_ERROR) {
                            break;
                        }
                    }
                }
            }
        } catch (AspitException $e) {
            $this->logger->error('Tmf871Controller->getValidationConfirmHaisou：配送更新前チェック結果取得エラー', $e);
            $resultMessage = $this->getMessage($e->getCode());
        }

        //・JSON形式で結果返却
        $this->set(compact('resultType', 'resultMessage'));
    }

    /**
     * 締時間チェック結果取得。
     *
     * URL:/ASPIT_BASE/food/master/tmf871/getValidationConfirmShimeTime で呼ばれる。
     */
    public function getValidationConfirmShimeTime()
    {
        $this->logger->operation('締時間更新前チェック結果取得');
        $this->logger->debug('Tmf871Controller->getValidationConfirmShimeTime：締時間更新前チェック結果取得' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'juchuType'      => Tmf870Define::JUCHU_TYPE_NORMAL,
        ];
        $dao = new Tmf871Dao($this);
        $resultType = '';
        $resultMessage = '';
        $isAdditional = $requestData['juchuType'] === Tmf870Define::JUCHU_TYPE_ADDITIONAL;

        try {
            //・ワークデータ更新
            $this->logger->debug('Tmf871Controller->getValidationConfirmShimeTime：[WM_配送締時間基本設定_複写]ワークデータ更新');
            $dao->updateWorkByRequestData($requestData['createDateTime'], $requestData);
            //・明細で選択した複写先レコードを取得
            $copyToList = $dao->selectCopyTarget($requestData['createDateTime']);

            //複写元を取得
            $copyFromData = $dao->selectShimeTimeData($requestData['copyFromShiiresakiCode'], $requestData['copyFromKigyoCode'],
                $requestData['copyFromEigyoshoCode'], $requestData['copyFromTenpoCode'], $requestData['copyFromHaisouPatternCode'], $isAdditional);

            foreach ($copyToList as $copyToData) {
                //・チェック結果の取得
                if ($requestData['juchuType'] === Tmf870Define::JUCHU_TYPE_NORMAL) {
                    //通常受注用のチェック処理
                    [$resultType, $resultMessage] = $dao->selectValidationConfirmShimeTime_normal($copyFromData, $copyToData);
                } else {
                    //追加受注用のチェック処理
                    [$resultType, $resultMessage] = $dao->selectValidationConfirmShimeTime_additional($copyFromData, $copyToData);
                }
                if ($resultType === Tmf870Define::RESULT_TYPE_ERROR) {
                    break;
                }
            }
        } catch (AspitException $e) {
            $this->logger->error('Tmf871Controller->getValidationConfirmShimeTime：締時間更新前チェック結果取得エラー', $e);
            $resultMessage = $this->getMessage($e->getCode());
        }

        //・JSON形式で結果返却
        $this->set(compact('resultType', 'resultMessage'));
    }

    /**
     * 配送複写登録処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf871/insertHaisouCopy で呼ばれる。
     */
    public function insertHaisouCopy()
    {
        $this->logger->operation('配送複写登録処理');
        $this->logger->debug('Tmf871Controller->insertHaisouCopy：配送複写登録処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmf871Dao($this);
        $requestData += [
            'createDateTime' => '',
        ];

        //・更新処理
        try {
            //・トランザクションテーブルの更新
            $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $dao->insertHaisouRecordCopy($requestData, $updateDateTime);
            }, $dao->getConnectionNo());

            $this->logger->debug('Tmf871Controller->insertHaisouCopy：配送複写登録処理成功');
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_INSERT_SUCCESSFUL);
        } catch (AspitException $e) {
            $this->logger->error('Tmf871Controller->insertHaisouCopy：配送複写登録更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 締時間複写登録処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf871/insertShimeTimeCopy で呼ばれる。
     */
    public function insertShimeTimeCopy()
    {
        $this->logger->operation('締時間複写登録処理');
        $this->logger->debug('Tmf871Controller->insertShimeTimeCopy：締時間複写登録処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmf871Dao($this);
        $requestData += [
            'createDateTime' => '',
        ];

        //・更新処理
        try {
            //・トランザクションテーブルの更新
            $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $dao->insertShimeTimeRecordCopy($requestData, $updateDateTime);
            }, $dao->getConnectionNo());

            $this->logger->debug('Tmf871Controller->insertShimeTimeCopy：締時間複写登録処理成功');
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_INSERT_SUCCESSFUL);
        } catch (AspitException $e) {
            $this->logger->error('Tmf871Controller->insertShimeTimeCopy：締時間複写登録処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }


    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event): ?Response
    {
        return parent::beforeRender($event);
    }

    //region 画面の仕様に合わせて実装が必要な３～４メソッド

    /**
     * 企業店舗選択の返却。
     *
     * ※M_店舗仕入先選択とM_仕入先営業所設定を参照。
     *
     * @return string 企業店舗選択。
     * @see BaseAspitFoodController
     */
    public function getKigyoTenpo(): string
    {
        return KigyoTenpoSelection::KIGYO_SELECTION;
    }

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see BaseAspitFoodController
     */
    public function getFCMode(): string
    {
        return FcMode::NORMAL;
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
            $this->baseDate = date_create_immutable()->format(DateTimeUtility::DATE);
        }
        return $this->baseDate;
    }

    //endregion
}
