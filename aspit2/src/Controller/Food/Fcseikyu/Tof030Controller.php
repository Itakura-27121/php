<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Fcseikyu;

//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\Fcseikyu\SeikyuMeisaiKubun;
use App\Common\Enum\Food\Fcseikyu\TaxRateKubun;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFcseikyuController;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\Fcseikyu\Dao\Tof030Dao;


/**
 * 「FC請求処理」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/fcseikyu/tof030/ と対応。
 *
 * TODO: 次にやるべきこと
 * TODO: １．メニュー定義へのプログラムの登録（不要な場合もあります。詳細設計を確認してください）
 * TODO: ２．Tof030Controller->initialize() の整備（詳細設計を確認してください）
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
 * @version  Rev 23.6.26  V2A9-72 FC請求の適格請求書対応（s-1017） 新規作成 by 吉村
 */
class Tof030Controller extends BaseAspitFcseikyuController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '23.6.26';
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
        //PCのみ
        $this->AspitAuth->disableTablet();
        $this->AspitAuth->disableSmartphone();
        if ($this->isPopupRequest()) {
            $this->setIsPopup();
        }
    }


    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/fcseikyu/tof030/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tof030Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(15002, 0);

            //・変数初期化処理
            $dao = new Tof030Dao($this);
            $today = date_create_immutable('today');
            $nengetsu = [
                'minYear' => $today->modify('-2 year')->format('Y'),
                'maxYear' => $today->format('Y'),
                'default' => $today->modify('-1 month')->format('Y/m'),
            ];
            $pageLimit = self::PAGE_LIMIT_DEFAULT;

            //・必須マスタ存在チェック（[M_店舗]のFCジー企業）
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate(), 'excludeSelf' => 1, 'includeOwner' => 1];
            if (!$dao->selectExistFcSeeKigyoList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, 'FCジー企業'));
                return;
            }

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tof030', 'loadMeisai');
            $this->addJsUrlParameter('URL_LOAD_MEISAI_FOR_APPEND', 'tof030', 'loadMeisaiForAppend');
            $this->addJsUrlParameter('URL_KICK_EXE_TOP_030', 'tof030', 'kickExeTop030');
            $this->addJsUrlParameter('URL_WAIT_TOP_030', 'tof030', 'waitTop030');
            $this->addJsUrlParameter('URL_LOAD_LAYER_SEIKYU_HEADER', 'tof030', 'loadLayerSeikyuHeader');
            $this->addJsUrlParameter('URL_LOAD_LAYER_SEIKYU_DETAIL', 'tof030', 'loadLayerSeikyuDetail');
            $this->addJsUrlParameter('URL_DELETE_SEIKYU_DETAIL', 'tof030', 'deleteSeikyuDetail');
            $this->addJsUrlParameter('URL_UPDATE_SEIKYU_DETAIL', 'tof030', 'updateSeikyuDetail');
            $this->addJsUrlParameter('URL_UPDATE_SEIKYU_HEADER', 'tof030', 'updateSeikyuHeader');
            $this->addJsUrlParameter('URL_UPDATE_TO_CONFIRMED', 'tof030', 'updateToConfirmed');
            $this->addJsNumberParameter('MIN_YEAR', $nengetsu['minYear']);
            $this->addJsNumberParameter('MAX_YEAR', $nengetsu['maxYear']);

            //・画面固有View変数の初期化
            $this->set(compact('nengetsu', 'pageLimit'));
        } catch (AspitException $e) {
            $this->logger->error('Tof030Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/fcseikyu/tof030/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tof030Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + [
                'createDateTime' => '',
                'never'          => '0',
                'notConfirmed'   => '0',
                'confirmed'      => '0',
                'allToggle'      => '',
                'rowNumberFrom'  => '',
                'rowNumberTo'    => '',
            ];
        $dao = new Tof030Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME_MS);
                $requestData['createDateTime'] = $createDateTime;

                //・ワークデータを登録
                $this->logger->debug('Tof030Controller->loadMeisai：[WO_FC請求処理2023]ワークデータ登録');
                $dao->insertWorkTable($createDateTime, $requestData);

                //・初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //・ワークデータ更新
                $this->logger->debug('Tof030Controller->loadMeisai：[WO_FC請求処理2023]ワークデータ更新');
                $dao->updateWorkByRequestData($createDateTime, $requestData);

                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            //・ワークデータのレコードを取得
            $this->logger->debug('Tof030Controller->loadMeisai：[WO_FC請求処理2023]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            $this->logger->debug('Tof030Controller->loadMeisai：$pagingData->data＝' . var_export($pagingData->data, true));

            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tof030Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData'));
    }

    /**
     * 請求処理バッチ起動。
     *
     * URL:/ASPIT_BASE/food/fcseikyu/tof030/kickExeTop030 で呼ばれる。
     */
    public function kickExeTop030()
    {
        $this->logger->operation('請求処理バッチ起動');
        $this->logger->debug('Tof030Controller->kickExeTop030：請求処理バッチ起動' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + [
                'createDateTime' => '',
                'rowNumberFrom'  => '',
                'rowNumberTo'    => '',
            ];
        $createDateTime = $requestData['createDateTime'];
        $dao = new Tof030Dao($this);
        $batchId = '';

        try {
            //・ワークデータ更新
            $this->logger->debug('Tof030Controller->loadMeisai：[WO_FC請求処理2023]ワークデータ更新');
            $dao->updateWorkByRequestData($createDateTime, $requestData);
            $dao->updateWork_ForKickExeTop030($createDateTime);

            //処理対象チェック
            if ($this->notEmpty($dao->selectTargetList($createDateTime))) {
                //トランザクション処理
                $this->transaction(function () use ($dao, $requestData) {
                    //今回処理する請求年月より前の未確定分を強制確定
                    $dao->updateOlderSeikyuShoToConfirmed($requestData['nengetsu']);
                }, $dao->getConnectionNo());

                // 操作監視開始
                $dao->insertWZOperationMonitorHistoryForBegin($createDateTime);

                //・FC請求処理バッチを起動： TOP030/TOP030.exe ワーク作成日時 AspitId
                $format = AspitPath::getPathOfBatchDotNet() . DS . 'TOP030' . DS . 'TOP030.exe "%1$s" "%2$s"';
                $command = sprintf($format, $requestData['createDateTime'], $this->getAspitSession()->aspitId());
                $this->logger->debug('Tof030Controller->kickExeTop030：バッチ起動：' . $command);
                $result = $this->requestBatchCommand($command);
                $batchId = $result['batchId'];
                if ($batchId === '') {
                    $resultCode = $result['resultCode'];
                } else {
                    $resultCode = CODE_SUCCESSFUL;
                }
            } else {
                //処理対象なし
                $resultCode = CODE_UPDATE_NO_RECORD;
            }
        } catch (AspitException $e) {
            $this->logger->error('Tof030Controller->kickExeTop030：Exe起動処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'batchId', 'createDateTime'));
    }

    /**
     * 請求処理バッチ待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/fcseikyu/tof030/waitTop030 で呼ばれる。
     */
    public function waitTop030()
    {
        $this->logger->operation('請求処理バッチ待ち合わせ処理');
        $this->logger->debug('Tof030Controller->waitTop030：請求処理バッチ待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + ['batchId' => '', 'createDateTime' => ''];
        $batchId = $requestData['batchId'];
        $createDateTime = $requestData['createDateTime'];
        $dao = new Tof030Dao($this);

        //・バッチ
        $batchStatus = $this->selectBatchStatus($batchId);
        $resultCode = $batchStatus['resultCode'];
        $resultMessage = $batchStatus['resultMessage'];
        $resultList = [];

        try {
            switch ($resultCode) {
                case CODE_SUCCESSFUL:
                case CODE_PROCESSING:
                    // 処理状況確認
                    $targetList = $dao->selectTargetList($createDateTime);
                    $waitingList = array_filter($targetList, function (array $row) {
                        switch ($row['処理ｽﾃｰﾀｽ']) {
                            case '0': //処理対象
                            case '1': //処理中
                                return true;
                            default:
                                return false;
                        }
                    });
                    if ($this->notEmpty($waitingList)) {
                        $resultCode = CODE_PROCESSING;
                        $totalCount = count($targetList);
                        $doneCount = $totalCount - count($waitingList);
                        $resultMessage = sprintf('処理中です。（%1$d/%2$d）※当画面を閉じても処理は継続されます。', $doneCount, $totalCount);
                    }
                    if ($resultCode == CODE_SUCCESSFUL) {
                        // 結果取得
                        $resultList = array_map(function ($row) {
                            return [
                                'number' => $row['請求書番号'],
                                'kubun'  => $row['請求書区分名称'],
                                'kigyo'  => $row['請求先企業名称'],
                            ];
                        }, $targetList);

                        // 操作監視終了
                        $dao->updateWZOperationMonitorHistoryForEnd($createDateTime);
                        $resultMessage = "請求処理が終了しました。";
                    }
                    break;
            }
        } catch (AspitException $e) {
            $this->logger->error('Tof030Controller->waitTop030：請求処理バッチ待ち合わせ処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'resultList', 'batchId', 'createDateTime'));
    }

    /**
     * 請求書データを確定/確定解除。
     *
     * URL:/ASPIT_BASE/food/fcseikyu/tof030/updateToConfirmed で呼ばれる。
     */
    public function updateToConfirmed()
    {
        $this->logger->operation('請求書データを確定/確定解除');
        $this->logger->debug('Tof030Controller->updateToConfirmed：請求書データを確定/確定解除' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + [
                'createDateTime' => '',
                'rowNumberFrom'  => '',
                'rowNumberTo'    => '',
                'shimeKubun'     => '0',
            ];
        $createDateTime = $requestData['createDateTime'];
        $opeName = $requestData['shimeKubun'] === '1' ? '確定' : '確定解除';
        $dao = new Tof030Dao($this);

        try {
            //・ワークデータ更新
            $this->logger->debug('Tof030Controller->updateToConfirmed：[WO_FC請求処理2023]ワークデータ更新');
            $dao->updateWorkByRequestData($createDateTime, $requestData);

            //処理対象チェック
            if ($dao->selectExistConfirmTarget($requestData)) {
                //トランザクション処理
                $this->transaction(function () use ($dao, $requestData) {
                    //[O_FC請求書2023]を確定/確定解除
                    $dao->updateToConfirmed($requestData);
                }, $dao->getConnectionNo());
                $this->logger->debug('Tof030Controller->updateToConfirmed：請求書データを確定/確定解除成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = sprintf('%s処理が終了しました。', $opeName);
            } else {
                //処理対象なし
                $this->logger->debug('Tof030Controller->updateToConfirmed：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = sprintf('%s処理対象が選択されていません。', $opeName);
            }
        } catch (AspitException $e) {
            $this->logger->error('Tof030Controller->updateToConfirmed：請求書データを確定エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 請求項目設定レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/fcseikyu/tof030/loadLayerSeikyuHeader で呼ばれる。
     */
    public function loadLayerSeikyuHeader()
    {
        $this->logger->operation('請求項目設定レイヤHTML読み込み処理');
        $this->logger->debug('Tof030Controller->loadLayerSeikyuHeader：請求項目設定レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + ['createDateTime' => '', 'rowNumber' => ''];
        $createDateTime = $requestData['createDateTime'];
        $dao = new Tof030Dao($this);
        $headerData = [];
        $detailList = [];

        try {
            //・ヘッダデータ取得
            $headerData = $dao->selectHeaderData($createDateTime, $requestData['rowNumber']);

            //・明細ワークデータを登録
            $this->logger->debug('Tof030Controller->loadMeisai：[WO_FC請求書明細2023]ワークデータ登録');
            $dao->insertMeisaiWork($createDateTime, $headerData);

            //・明細データリスト取得
            $detailList = $dao->selectMeisaiWorkList($createDateTime);

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tof030Controller->loadLayerSeikyuHeader：請求項目設定レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'headerData', 'detailList'));
    }

    /**
     * 請求項目詳細レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/fcseikyu/tof030/loadLayerSeikyuDetail で呼ばれる。
     */
    public function loadLayerSeikyuDetail()
    {
        $this->logger->operation('請求項目詳細レイヤHTML読み込み処理');
        $this->logger->debug('Tof030Controller->loadLayerSeikyuDetail：請求項目詳細レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + ['createDateTime' => '', 'headerRowNumber' => '', 'rowNumber' => ''];
        $createDateTime = $requestData['createDateTime'];
        $headerRowNumber = $requestData['headerRowNumber'];
        $rowNumber = $requestData['rowNumber'];
        $dao = new Tof030Dao($this);
        $detailData = [];
        $seikyuItemList = [];
        $targetDateList = [];
        $tenpoList = [];
        $taxCalcMethodName = '';

        try {
            //・ヘッダデータ取得
            $headerData = $dao->selectHeaderData($createDateTime, $headerRowNumber);
            //・明細データ取得
            if ($rowNumber > 0) {
                $detailData = $dao->selectMeisaiWork($createDateTime, $rowNumber);
            } else {
                $detailData = [
                    '行番号'         => '0',
                    '日付'           => $headerData['請求年月'] . '/99',
                    '対象店舗企業CD' => '0',
                    '店舗CD'         => '99999',
                    '店舗名称'       => '',
                    '請求項目'       => '',
                    '請求金額'       => '',
                    '消費税'         => '',
                    '明細区分'       => SeikyuMeisaiKubun::NORMAL,
                    '税率区分'       => TaxRateKubun::STANDARD,
                    '企業店舗'       => '99999',
                    '明細区分名称'   => '通常',
                    '税率区分名称'   => '標準税率',
                ];
            }
            //・FC管理マスタ情報取得
            $fcMaster = $dao->selectFcMaster($headerData['FCｵｰﾅｰ企業CD']);
            $taxCalcMethodName = $fcMaster['請求消費税計算方法'] === '2' ? '税込' : '税抜';
            //・請求設定リストの取得処理
            $seikyuItemList = $dao->selectSeikyuItemList($headerData['FCｵｰﾅｰ企業CD']);

            //・日付のリストの構築処理
            $tmpDateString = $headerData['請求対象年月日F'];
            $borderDateString = $headerData['請求対象年月日T'];
            while ($tmpDateString < $borderDateString) {
                $tmpDate = date_create_immutable($tmpDateString);
                $targetDateList[$tmpDateString] = $tmpDateString . sprintf('(%s)', DateTimeUtility::getWeekdayAbbr($tmpDate));
                $tmpDateString = $tmpDate->modify('+1 day')->format(DateTimeUtility::DATE);
            }
            $targetDateList[$headerData['請求年月'] . '/99'] = date_create_immutable($headerData['請求年月'] . '/01')->format('Y年m月');

            //・FC店舗リストの取得
            $tenpoList = [99999 => ''] + $dao->selectFcSeeTenpoList($headerData['FCｵｰﾅｰ企業CD']);

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tof030Controller->loadLayerSeikyuDetail：請求項目詳細レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'createDateTime', 'rowNumber', 'taxCalcMethodName', 'detailData', 'seikyuItemList', 'targetDateList', 'tenpoList'));
    }

    /**
     * 請求明細削除処理。
     *
     * URL:/ASPIT_BASE/food/fcseikyu/tof030/deleteSeikyuDetail で呼ばれる。
     */
    public function deleteSeikyuDetail()
    {
        $this->logger->operation('請求明細削除処理');
        $this->logger->debug('Tof030Controller->deleteSeikyuDetail：請求明細削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + ['createDateTime' => '', 'headerRowNumber' => '', 'rowNumber' => ''];
        $dao = new Tof030Dao($this);
        $createDateTime = $requestData['createDateTime'];
        $rowNumber = $requestData['rowNumber'];
        $resultData = [];

        try {
            //・明細ワーク[WO_FC請求書明細2023]削除
            $this->logger->debug('Tof030Controller->deleteSeikyuDetail：[WO_FC請求書明細2023]ワークデータ削除');
            //TODO: 実装する
            //削除成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_DELETE_SUCCESSFUL);
            $resultData = [
                'seikyuKingaku'           => '123456789',
                'seikyuTax'               => '100000',
                'seikyuKingakuIncludeTax' => 123456789 + 100000,
                'rowNumber'               => $rowNumber,
            ];
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tof030Controller->deleteSeikyuDetail：削除処理', $e);
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage') + $resultData);
    }

    /**
     * 請求明細更新処理。
     *
     * URL:/ASPIT_BASE/food/fcseikyu/tof030/updateSeikyuDetail で呼ばれる。
     */
    public function updateSeikyuDetail()
    {
        $this->logger->operation('請求明細更新処理');
        $this->logger->debug('Tof030Controller->updateSeikyuDetail：請求明細更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + ['createDateTime' => '', 'rowNumber' => '', 'seikyuItem' => '', 'targetDate' => '', 'tenpo' => '', 'seikyuKingaku' => '', 'meisaiKubun' => '', 'taxRateKubun' => ''];
        $dao = new Tof030Dao($this);
        $createDateTime = $requestData['createDateTime'];
        $resultData = [];

        try {
            //・明細ワーク[WO_FC請求書明細2023]更新
            $this->logger->debug('Tof030Controller->updateSeikyuDetail：[WO_FC請求書明細2023]ワークデータ更新');
            //TODO: 実装する
//            $dao->updateWorkByRequestData($createDateTime, $requestData);
//
//            //・トランザクションテーブルの更新
//            $rowCount = $this->transaction(function () use ($dao, $createDateTime) {
//                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
//                return $dao->updateRecords($createDateTime, $updateDateTime);
//            }, $dao->getConnectionNo());
//
//            if ($rowCount > 0) {
//                $this->logger->debug('Tof030Controller->updateSeikyuDetail：請求明細更新処理成功');
//                $resultCode = CODE_SUCCESSFUL;
//                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
//            } else {
//                $this->logger->debug('Tof030Controller->updateSeikyuDetail：更新対象データ無し');
//                $resultCode = CODE_UPDATE_NO_RECORD;
//                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
//            }
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = "設定に成功しました。";
            $resultData = [
                'seikyuKingaku'           => '123456789',
                'seikyuTax'               => '100000',
                'seikyuKingakuIncludeTax' => 123456789 + 100000,
                'rowNumber'               => '1',
                'item'                    => '請求編集',
                'kingaku'                 => '1000',
                'targetDate'              => '2023/06/20',
                'tenpoName'               => '配送店25',
                'meisaiKubunName'         => '控除',
                'taxRateKubunName'        => '非課税',
            ];
        } catch (AspitException $e) {
            $this->logger->error('Tof030Controller->updateSeikyuDetail：請求明細更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage') + $resultData);
    }

    /**
     * 請求書更新処理。
     *
     * URL:/ASPIT_BASE/food/fcseikyu/tof030/updateSeikyuHeader で呼ばれる。
     */
    public function updateSeikyuHeader()
    {
        $this->logger->operation('請求書更新処理');
        $this->logger->debug('Tof030Controller->updateSeikyuHeader：請求書更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tof030Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        //TODO: 業務要件に応じて実装してください。
        try {
//            //・ワークデータ更新
//            $this->logger->debug('Tof030Controller->updateSeikyuHeader：[WZ_PHPプロトタイプ用]ワークデータ更新');
//            $dao->updateWorkByRequestData($createDateTime, $requestData);
//
//            //・トランザクションテーブルの更新
//            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
//            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
//            $rowCount = $this->transaction(function () use ($dao, $createDateTime) {
//                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
//                return $dao->updateRecords($createDateTime, $updateDateTime);
//            }, $dao->getConnectionNo());
//
//            if ($rowCount > 0) {
//                $this->logger->debug('Tof030Controller->updateSeikyuHeader：請求書更新処理成功');
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
//            } else {
//                $this->logger->debug('Tof030Controller->updateSeikyuHeader：更新対象データ無し');
//                $resultCode = CODE_UPDATE_NO_RECORD;
//                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
//            }
        } catch (AspitException $e) {
            $this->logger->error('Tof030Controller->updateSeikyuHeader：請求書更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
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
        return FcMode::FC_SER;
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
