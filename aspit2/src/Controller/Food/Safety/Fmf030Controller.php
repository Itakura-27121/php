<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety;

//インポート
use App\Common\Dao\Food\WZOperationMonitorHistoryDao;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitSafetyController;
use App\Controller\Food\Safety\Dao\Fmf030Dao;
use Cake\Event\Event;
use Cake\Http\Response;
use Exception;


/**
 * 「商品関連付けマスタ」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/safety/fmf030/ と対応。
 *
 * TODO: コード生成後最初にやるべきこと
 * TODO: １．masterブランチでないことの確認
 * TODO: ２．画面Revision定数の修正（'YY.M.D'を@versionと同じ値に）
 * TODO: ３．masterブランチへのマージ
 * TODO:     （１以外の修正なしに作業ブランチにコミット→プッシュ→backlogにてプルリクエストを作成した後、担当者にマージしてもらう）
 *
 * TODO: 次にやるべきこと
 * TODO: １．メニュー定義へのプログラムの登録（不要な場合もあります。詳細設計を確認してください）
 * TODO: ２．Fmf030Controller->initialize() の整備（詳細設計を確認してください）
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
 * @version  Rev 23.9.26  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 中間
 */
class Fmf030Controller extends BaseAspitSafetyController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '23.9.26';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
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
        $this->AspitAuth->disableSmartphone();
        if ($this->isPopupRequest()) {
            $this->setIsPopup();
        }
    }


    /**
     * FDB商品業者食材情報 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/safety/fmf030/index で呼ばれる。
     */
    public function index()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Fmf030Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(22013, 0);

            //・変数初期化処理
            $dao = new Fmf030Dao($this);
            $pageLimit = self::PAGE_LIMIT_DEFAULT;
            $requestData = $this->request->getData();

            //・必須マスタ存在チェック
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
            if (!($dao->selectFDBKubun() === '1')) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '食の安心機能を使用しない設定となっています。本画面は利用できません。');
                return;
            }
            if ($this->getAspitSession()->workUserType() === UserType::HONBU && !$dao->selectExistShiiresakiList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '仕入先マスタが登録されていません');
                return;
            } else if ($this->getAspitSession()->workUserType() === UserType::SHIIRE && !$dao->selectExistKigyoList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '企業マスタが登録されていません');
                return;
            }

            //・設定リストの取得
            //TODO: 画面表示に必要な情報の取得など必要に応じて
            $settingList = ['fromTransName' => $requestData['fromTransName'] ?? '0'];

            //・画面JavaScriptの変数初期化用配列への追加
            //TODO: URL以外に文字列や数値など必要に応じて
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'fmf030', 'loadMeisai');
            $this->addJsUrlParameter('URL_LOAD_MEISAI_FOR_APPEND', 'fmf030', 'loadMeisaiForAppend');
            $this->addJsUrlParameter('URL_UPDATE_RECORDS', 'fmf030', 'updateRecords');
            $this->addJsUrlParameter('URL_DELETE_RECORDS', 'fmf030', 'deleteRecords');
            $this->addJsUrlParameter('URL_LOAD_LAYER_SHOHIN_INFO_SELECT', 'fmf030', 'loadLayerShohinInfoSelect');
            $this->addJsUrlParameter('URL_LOAD_LAYER_SHOHIN_INFO_MEISAI', 'fmf030', 'loadLayerShohinInfoMeisai');
            $this->addJsUrlParameter('URL_LOAD_LAYER_SHOHIN_REQUEST', 'fmf030', 'loadLayerShohinRequest');
            $this->addJsUrlParameter('URL_KICK_EXE_FMP_080', 'fmf030', 'kickExeFmp080');
            $this->addJsUrlParameter('URL_WAIT_FMP_080', 'fmf030', 'waitFmp080');
            $this->addJsUrlParameter('URL_LOAD_LAYER_SHOHIN_INFO_MEISAI', 'fmf030', 'loadLayerShohinInfoMeisai');
            $this->addJsUrlParameter('URL_LOAD_LAYER_ITF_CODE_SELECT', 'fmf030', 'loadLayerItfCodeSelect');
            $this->addJsUrlParameter('URL_UPDATE_RELATION_REQUEST', 'fmf030', 'updateRelationRequest');
            $this->addJsUrlParameter('URL_LOAD_AUTO_RELATION_RESULT', 'fmf030', 'loadAutoRelationResult');
            $this->addJsUrlParameter('URL_DOWNLOAD_PDF', 'fmf030', 'downloadPDF');
            $this->addJsUrlParameter('URL_WAIT_PDF', 'fmf030', 'waitPdf');
            $this->addJsUrlParameter('URL_DOWNLOAD_FILE_CSV', 'fmf030', 'downloadFileCSV');

            //・画面固有View変数の初期化
            $this->set(compact('settingList', 'pageLimit'));
        } catch (AspitException $e) {
            $this->logger->error('Fmf030Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * FDB商品業者食材情報 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf030/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Fmf030Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $requestData = $this->request->getData();
        $requestData += [
            'kigyoCode'             => ['0'],
            'shokuzaiCodeFrom'      => '',
            'shokuzaiCodeMethod'    => '1',
            'shokuzaiName'          => '',
            'shokuzaiNameCondition' => '',
            'updateDate'            => '',
            'shohinUmu'             => '0',
            'shohinRequest'         => '0',
            'createDateTime'        => '',
            'shokuzaiKbn'           => '0',
        ];
        $dao = new Fmf030Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];
        $shokuzaiKbn = $requestData['shokuzaiKbn'];
        $reSearchList = [];
        foreach ($requestData as $key => $value) {
            if (strpos($key, 'resultArray') === 0) {
                $valueArray = explode(',', $value);
                $xArray = [
                    'kigyoCode'    => $valueArray[0],
                    'shokuzaiCode' => $valueArray[1],
                    'shokuzaiName' => $valueArray[2]
                ];
                $reSearchList[] = $xArray;
            }
        }

        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;

                //・ワークデータを登録
                if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
                    $this->logger->debug('Fmf030Controller->loadMeisai：[WM_FDB商品業者食材情報]ワークデータ登録');
                    $dao->insertWorkTable($createDateTime, $requestData, $reSearchList);
                } else {
                    $this->logger->debug('Fmf030Controller->loadMeisai：[WM_FDB商品企業食材情報]ワークデータ登録');
                    $dao->insertKigyoWorkTable($createDateTime, $requestData, $reSearchList);
                }

                //・初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            //・ワークデータのレコードを取得
            if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
                $this->logger->debug('Fmf030Controller->loadMeisai：[WM_FDB商品業者食材情報]ワークデータのレコードを取得');
                $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            } else {
                $this->logger->debug('Fmf030Controller->loadMeisai：[WM_FDB商品企業食材情報]ワークデータのレコードを取得');
                $pagingData = $dao->selectSearchKigyoMeisai($createDateTime, $pagingData);
            }

            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf030Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('resultCode', 'requestData', 'pagingData', 'shokuzaiKbn'));
    }

    /**
     * 関連付け依頼確認。
     *
     * URL:/ASPIT_BASE/food/safety/fmf030/updateRelationRequest で呼ばれる。
     */
    public function updateRelationRequest()
    {
        $this->logger->operation('関連付け依頼確認');
        $this->logger->debug('Fmf030Controller->updateRelationRequest：関連付け依頼確認' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Fmf030Dao($this);

        //・更新処理
        try {
            //・トランザクションテーブルの更新
            $rowCount = $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $kigyoCode = explode(',', $requestData['kigyoCode']);
                $shokuzaiCode = explode(',', $requestData['shokuzaiCode']);
                $shokuzaiName = explode(',', $requestData['shokuzaiName']);
                $count = 0;
                for ($i = 0; $i < count($kigyoCode); $i++) {
                    $count += $dao->updateMailList($kigyoCode[$i], $shokuzaiCode[$i], $shokuzaiName[$i], $updateDateTime);
                }
                return $count;
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Fmf030Controller->updateRecords：関連付け依頼確認成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Fmf030Controller->updateRecords：対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Fmf030Controller->updateRecords：関連付け依頼確認エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 自動関連付け。
     *
     * URL:/ASPIT_BASE/food/safety/fmf030/loadAutoRelationResult で呼ばれる。
     */
    public function loadAutoRelationResult()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('自動関連付け');
        $this->logger->debug('Fmf030Controller->updateRecords：自動関連付け' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $requestData = $this->request->getData();
        $createDateTime = $requestData['createDateTime'];
        $resultArrayData = array_slice($requestData, 3);
        $dao = new Fmf030Dao($this);

        //・更新処理
        //TODO: 業務要件に応じて実装してください。
        try {
            //・トランザクションテーブルの更新
            $noJanCodeData = [];
            $noShohinData = [];
            $multipleShohinData = [];
            $multipleItfCodeData = [];
            $shokuzaiKbn = "";

            $rowCount = 0;
            foreach ($resultArrayData as $value) {
                $resultArray = array();
                $names = array('shokuzaiKbn', 'kigyoCode', 'kigyoName', 'shokuzaiCode', 'shokuzaiName', 'janCode');
                $result = explode(",", $value);
                for ($i = 0; $i < count($result); $i++) {
                    $resultArray[$names[$i]] = $result[$i];
                }
                if ($shokuzaiKbn === "") {
                    $shokuzaiKbn = $resultArray['shokuzaiKbn'];
                }
                if ($resultArray['janCode'] === "") {
                    $noJanCodeData[] = $resultArray;
                } else {
                    $shohinInfo = $dao->getShohinInfoAutoRelation($createDateTime, $resultArray['janCode']);
                    if (count($shohinInfo) === 0) {
                        $noShohinData[] = $resultArray;
                        continue;
                    } elseif (count($shohinInfo) > 1) {
                        $multipleShohinData[] = $resultArray;
                        continue;
                    } elseif (count(explode(',', $shohinInfo[0]['ITFコード'])) > 1) {
                        $multipleItfCodeData[] = $resultArray;
                        continue;
                    }

                    $resultArray += [
                        'makerCode'        => $shohinInfo[0]['メーカーコード'],
                        'makerPrivateCode' => $shohinInfo[0]['メーカープライベートコード'],
                        'janCode'          => $shohinInfo[0]['共通商品コード'],
                        'itfCode'          => $shohinInfo[0]['ITFコード'],
                        'fdbFlg'           => $shohinInfo[0]['FDBFLG'],
                    ];

                    $rowCount += $this->transaction(function () use ($dao, $resultArray) {
                        //TODO:自動関連付けのとき、
                        //既に関連付けのある食材を選択していたら自動関連付けで上書きするか仕様確認が必要
                        $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                        $dao->deleteShohinRelation($resultArray, $resultArray['kigyoCode']);
                        if ($resultArray['kigyoCode'] === '0'
                            or !$dao->selectExistShohinRelation($resultArray)
                            or $this->getAspitSession()->workUserType() === UserType::HONBU) {
                            return $dao->insertShohinRelation($resultArray, $resultArray['kigyoCode'], $updateDateTime);
                        }
                    }, $dao->getConnectionNo());
                }
            }

            if ($rowCount > 0) {
                $this->logger->debug('Fmf030Controller->updateRecords：関連付け更新成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Fmf030Controller->updateRecords：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Fmf030Controller->updateRecords：関連付け更新エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode',
            'resultMessage', 'noJanCodeData', 'noShohinData', 'multipleShohinData', 'multipleItfCodeData', 'shokuzaiKbn'));
    }

    /**
     * 関連付け削除処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf030/deleteRecords で呼ばれる。
     */
    public function deleteRecords()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('削除処理');
        $this->logger->debug('Fmf030Controller->deleteRecords：削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: $this->request からの入力受け取りなど
        $requestData = $this->request->getData();
        $dao = new Fmf030Dao($this);

        //・削除処理
        //TODO: 業務要件に応じて実装してください。
        try {
            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            $this->transaction(function () use ($dao, $requestData) {
                $dao->delete($requestData);
            }, $dao->getConnectionNo());
            //削除成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_DELETE_SUCCESSFUL);
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Fmf030Controller->deleteRecords：削除処理', $e);
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 商品情報選択HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf030/loadLayerShohinInfoSelect で呼ばれる。
     */
    public function loadLayerShohinInfoSelect()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('商品情報選択HTML読み込み処理');
        $this->logger->debug('Fmf030Controller->loadLayerShohinInfoSelect：商品情報選択HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $dao = new Fmf030Dao($this);
        $requestData = $this->request->getData();
        $settingList = [];

        try {
            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf030Controller->loadLayerShohinInfoSelect：商品情報選択HTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('resultCode', 'settingList', 'requestData'));
    }

    /**
     * FMP080起動。
     *
     * URL:/ASPIT_BASE/food/safety/fmf030/kickExeFmp080 で呼ばれる。
     */
    public function kickExeFmp080()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('FMP080起動');
        $this->logger->debug('Fmf030Controller->kickExeFmp080：FMP080起動' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf030Dao($this);
        $shoriId = '';
        $batchId = '';
        $createDateTime = '';
        $aspitId = $this->getAspitSession()->aspitId();

        //画面から検索値を取得
        $requestData = $this->request->getData();
        $requestData += [
            'makerName'                            => '',
            'makerCode'                            => '',
            'makerPrivateCode'                     => '',
            'janCode'                              => '',
            'shohinName'                           => '',
            'updateDate_loadLayerShohinInfoSelect' => '',
        ];
        $pageLimit = $requestData['pageLimit_loadLayerShohinInfoSelect'];

        try {
            //・トランザクション処理
            $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
            $shoriId = $this->transaction(function () use ($dao, $requestData, $createDateTime) {
                //・ワークデータを登録
                $this->logger->debug('Fmf030Controller->kickExeFmp080：ワークデータ登録');
                $dao->insertFmp080WorkTable($createDateTime, $requestData);
                //ログテーブルへ登録
                $dao->insertSearchLog($createDateTime);
            }, $dao->getConnectionNo());

            //・商品情報抽出用用バッチを起動： FMP080/FMP080.exe AspitID 作成日時
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'FMP080' . DS . 'FMP080.exe ' . $aspitId . ' ' . '"' . $createDateTime . '"';
            $this->logger->debug('Fmf030Controller->kickExeFmp080：バッチ起動：' . $command);
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];
            if ($batchId === '') {
                $resultCode = $result['resultCode'];
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }

        } catch (AspitException $e) {
            $this->logger->error('Fmf030Controller->kickExeFmp080：Exe起動処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・結果返却
        $this->set(compact('resultCode', 'batchId', 'shoriId', 'requestData', 'createDateTime', 'pageLimit'));
    }

    /**
     * 待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf030/waitFmp080 で呼ばれる。
     */
    public function waitFmp080()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('待ち合わせ処理');
        $this->logger->debug('Fmf030Controller->waitFmp080：待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        $requestData = $this->request->getData();
        $batchId = $requestData['batchId'];

        $requestData += [
            'createDateTime' => '',
        ];

        $createDateTime = $requestData['createDateTime'];
        $dao = new Fmf030Dao($this);

        // バッチ
        $batchStatus = $this->selectBatchStatus($batchId);
        $resultCode = $batchStatus['resultCode'];
        $resultMessage = $batchStatus['resultMessage'];
        $pagingData = new PagingItem();

        try {
            switch ($resultCode) {
                case CODE_SUCCESSFUL:
                    //・ワークデータの行番号更新
                    $status = $dao->selectSearchStatus($createDateTime);
                    if ($status === LStatusCode::SUCCESSFUL) {
                        $dao->updateFmp080WorkRowNumber($createDateTime);
                    } elseif ($status === LStatusCode::NG) {
                        throw new AspitDatabaseException();
                    }
                    break;
                case CODE_PROCESSING:
                    //・処理IDをもとに処理ステータスを取得
                    $status = $dao->selectSearchStatus($createDateTime);
                    break;
                default:
                    //・バッチ起動時に異常終了
                    $status = LStatusCode::NG;
                    //・ダウンロードログテーブルの[処理ｽﾃｰﾀｽ]を999(異常終了)に更新
                    $dao->updateSearchLogStatus_ProcessingToFailed($createDateTime);
                    break;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf050Controller->waitFmp080：待ち合わせ処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = LStatusCode::NG;
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'createDateTime', 'status', 'requestData', 'pagingData'));
    }

    /**
     * 商品情報取得。
     *
     * URL:/ASPIT_BASE/food/safety/fmf030/loadLayerShohinInfoMeisai で呼ばれる。
     */
    public function loadLayerShohinInfoMeisai()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('商品情報取得');
        $this->logger->debug('Fmf030Controller->loadLayerShohinInfoMeisai：商品情報取得' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $dao = new Fmf030Dao($this);
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
        ];

        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            //・指定ページへのページネーション
            if ((int)$requestData['limit']) {
                $pagingData->limit = (int)$requestData['limit'];
            } else {
                $pagingData->limit = (int)$requestData['pageLimit'];
            }
            if ((int)$requestData['page']) {
                $pagingData->page = (int)$requestData['page'];
            } else {
                $pagingData->page = 1;
            }

            //・ワークデータのレコードを取得
            $this->logger->debug('Fmf030Controller->loadLayerShohinInfoMeisai：[WM_FDB商品情報]ワークデータのレコードを取得');
            $pagingData = $dao->getShohinInfo($createDateTime, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf030Controller->loadLayerShohinInfoMeisai：明細表示エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('resultCode', 'requestData', 'pagingData'));
    }

    /**
     * ITFコード選択HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf030/loadLayerItfCodeSelect で呼ばれる。
     */
    public function loadLayerItfCodeSelect()
    {
        $this->logger->operation('ITFコード選択HTML読み込み処理');
        $this->logger->debug('Fmf030Controller->loadLayerShohinInfoSelect：ITFコード選択HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $itfCode = explode(',', $requestData['itfCode']);
        $itfName = explode(',', $requestData['itfName']);
        $key = $requestData['key'];
        $resultCode = CODE_SUCCESSFUL;
        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'itfCode', 'itfName', 'key'));
    }


    /**
     * 関連付け更新。
     *
     * URL:/ASPIT_BASE/food/safety/fmf030/updateRecords で呼ばれる。
     */
    public function updateRecords()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('関連付け更新');
        $this->logger->debug('Fmf030Controller->updateRecords：関連付け更新' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $requestData = $this->request->getData();
        $dao = new Fmf030Dao($this);

        //・更新処理
        //TODO: 業務要件に応じて実装してください。
        try {
            //・トランザクションテーブルの更新
            $rowCount = $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $kigyoCode = explode(',', $requestData['kigyoCode']);
                $count = 0;
                for ($i = 0; $i < count($kigyoCode); $i++) {
                    $dao->deleteShohinRelation($requestData, $kigyoCode[$i]);
                    if ($kigyoCode[$i] === '0'
                        or !$dao->selectExistShohinRelation($requestData)
                        or $this->getAspitSession()->workUserType() === UserType::HONBU) {
                        $count += $dao->insertShohinRelation($requestData, $kigyoCode[$i], $updateDateTime);
                    }
                }
                return $count;
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Fmf030Controller->updateRecords：関連付け更新成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Fmf030Controller->updateRecords：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Fmf030Controller->updateRecords：関連付け更新エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 商品情報登録依頼表HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf030/loadLayerShohinRequest で呼ばれる。
     */
    public function loadLayerShohinRequest()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('商品情報登録依頼表HTML読み込み処理');
        $this->logger->debug('Fmf030Controller->loadLayerShohinRequest：商品情報登録依頼表HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $dao = new Fmf030Dao($this);
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime_shohinRequest' => '',
        ];
        $createDateTime = $requestData['createDateTime_shohinRequest'];
        $resultData = [];
        try {
            if ($createDateTime === "") {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $dao->insertRegisterShohinRequestInfo($createDateTime);
            }
            $resultData = $dao->selectRegisterShohinRequestInfo($createDateTime);

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf030Controller->loadLayerShohinRequest：商品情報登録依頼表HTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'resultData', 'createDateTime'));
    }

    /**
     * 商品情報登録依頼表PDF出力。
     *
     * TODO: このサンプルでは、共通関数requestPdf() により帳票生成をバッチ処理にリクエストします。
     *
     * URL:/ASPIT_BASE/food/safety/fmf030/downloadPDF で呼ばれる。
     */
    public function downloadPDF()
    {
        $this->logger->operation('商品情報登録依頼');
        $this->logger->debug('Fmf030Controller->downloadPDF：商品情報登録依頼' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf030Dao($this);
        $requestData = $this->request->getData();
        $createDateTimePDF = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
        $createDateTimeShohinRequest = $requestData['createDateTimeShohinRequest'];
        $createDateTime = $requestData['createDateTime'];
        $resultArrayData = array_slice($requestData, 5);

        try {
            $this->transaction(function () use ($dao, $requestData, $resultArrayData, $createDateTimePDF, $createDateTimeShohinRequest, $createDateTime) {
                //商品登録依頼情報更新
                $dao->updateRegisterShohinRequestInfo($requestData);
                //・ワークデータを登録
                foreach ($resultArrayData as $value) {
                    $resultArray = array();
                    $names = array('kigyoCode', 'shokuzaiCode');
                    $result = explode(",", $value);
                    for ($i = 0; $i < count($result); $i++) {
                        $resultArray[$names[$i]] = $result[$i];
                    }
                    $dao->insertWorkForPdf($resultArray["kigyoCode"], $resultArray["shokuzaiCode"], $createDateTimePDF, $createDateTimeShohinRequest, $createDateTime);
                }
            }, $dao->getConnectionNo());
            //・ワーク抽出ＳＱＬ構築と存在チェック
            $pdfSql = $dao->selectExistWorkAndGetPdfSql($createDateTimePDF);

            //・帳票出力要求の送信－＞待ち合わせ用の処理IDの取得
            $result = $this->requestPdf('fmf030.xml', $pdfSql);

            //L_プレビューログFの登録（帳票表示用）
            $result['shoriId'] = $dao->insertPreviewLogF($createDateTime, $result['fileName']);
        } catch (AspitException $e) {
            $this->logger->error('Fmf030Controller->downloadPDF：商品情報登録依頼エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $batchId = '';
            $fileName = '';

            //・JSON形式で結果返却
            $this->set(compact('resultCode', 'resultMessage', 'batchId', 'fileName'));
            return;
        }

        //・JSON形式で結果返却
        $this->set($result);
    }

    /**
     * 帳票待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/juchu/tjf060/wait-pdf で呼ばれる。
     *
     * ※当画面では履歴レイヤ無しで即時帳票出力
     */
    public function waitPdf()
    {
        $this->logger->operation('帳票待ち合わせ処理');
        $this->logger->debug('FMF030Controller->waitPdf：帳票待ち合わせ処理：' . var_export($this->request->getData(), TRUE));

        //終了判定処理
        $requestData = $this->request->getData();
        $result = $this->selectBatchStatusAndCheckPdf($requestData['batchId'], $requestData['fileName']);

        if ($result['resultCode'] === CODE_SUCCESSFUL) {
            try {
                //[L_プレビューログF].[処理ID]のセット
                $result['shoriId'] = $requestData['shoriId'];
                //操作監視履歴（終了）
                $dao = new WZOperationMonitorHistoryDao($this);
                $dao->updateForEnd($requestData['createDateTime']);
            } catch (AspitException $ignore) {
                //操作監視履歴の更新エラーは無視する
            }
        }

        //返却形式をJSON指定
        $this->response->withType('json');
        //結果返却
        $this->set($result);
    }


    /**
     * 登録依頼CSV。
     *
     * URL:/ASPIT_BASE/food/safety/fmf030/downloadFileCSV で呼ばれる。
     *
     * @return Response|null ダウンロードレスポンス
     */
    public function downloadFileCSV(): ?Response
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('登録依頼CSV');
        $this->logger->debug('Fmf030Controller->downloadFileCSV：登録依頼CSV' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $requestData = $this->request->getData();

        $dao = new Fmf030Dao($this);

        $createDateTime = $requestData['createDateTime'];
        $resultArrayData = array_slice($requestData, 1);

        try {
            $header = ['"メーカーコード"', '"メーカープライベートコード"', '"共通商品コード"', '"商品名称"', '"業者食材コード"', '"業者食材名称"', '"規格"'];

            $csvData = implode(",", $header) . "\n";
            $dataRowCount = 0;
            foreach ($resultArrayData as $value) {
                $resultArray = array();
                $names = array('kigyoCode', 'shokuzaiCode');
                $result = explode(",", $value);
                for ($i = 0; $i < count($result); $i++) {
                    $resultArray[$names[$i]] = $result[$i];
                }
                $record = $dao->selectDownloadFileInfo($resultArray["kigyoCode"], $resultArray["shokuzaiCode"], $createDateTime);
                $csvRow = [
                    '"' . $record['メーカーコード'] . '"',
                    '"' . $record['メーカープライベートコード'] . '"',
                    '"' . $record['共通商品コード'] . '"',
                    '"' . $record['FDB商品名称'] . '"',
                    '"' . $record['業者食材CD'] . '"',
                    '"' . $record['業者食材名称'] . '"',
                    '"' . $record['規格'] . '"'
                ];
                // CSVデータに追加
                $csvData .= implode(",", $csvRow) . "\n";
                $dataRowCount++;
            }

            if ($dataRowCount === 0) {
                $this->logger->error('Fmf030Controller->downloadFileCSV：ダウンロード失敗：ファイルが見つからないかアクセスできません');
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            }

            return $this->response->withType('json')->withStringBody(json_encode(['csvData' => $csvData]));
        } catch (AspitException $e) {
            $this->logger->error('Fmf030Controller->downloadFileCSV：ダウンロード失敗：', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        } catch (Exception $e) {
            $this->logger->error('Fmf030Controller->downloadFileCSV：ダウンロード失敗：' . $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        }
    }


    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event): ?Response
    {
        //・テーマを指定 TODO: 不要な場合は削除してください
        //if ($this->isSmartphone()) {
        //    $this->viewTheme = 'Smartphone';
        //}
        //if ($this->isTablet()) {
        //    $this->viewTheme = 'Tablet';
        //}
        //・BaseAspitFoodController.phpの処理を呼ぶ
        return parent::beforeRender($event);
    }

//region 画面の仕様に合わせて実装が必要な３～４メソッド

//TODO: 仕入先ログオンの場合に必要。そうでない場合は削除してください。
//    /**
//     * 企業店舗選択の返却。
//     *
//     * ※M_店舗仕入先選択とM_仕入先営業所設定を参照。
//     *
//     * @return string 企業店舗選択。
//     * @see BaseAspitFoodController
//     */
//    public function getKigyoTenpo(): string
//    {
//        return KigyoTenpoSelection::TENPO_SHIIRE_SELECTION_SHIIRE_EIGYOSHO;
//    }

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see BaseAspitFoodController
     */
    public function getFCMode(): string
    {
        //TODO: 詳細設計書に合わせて実装してください（詳細設計に記載がない場合、設計担当者に質問してください）
        if ($this->fcMode === NULL) {
            //TODO: 引数依存の場合
            $this->fcMode = $this->getFCModeByRequest();
        }
        return $this->fcMode;
        //TODO: FCModeの指定がない場合（仕入先用画面の場合など）は以下のような固定記述で良い
        //TODO: return FcMode::NORMAL;
    }

    /**
     * 抽出店舗区分の返却。
     *
     * @return string 抽出店舗区分。
     * @see BaseAspitFoodController
     */
    public function getTenpoKubun(): string
    {
        //TODO: 詳細設計書に合わせて実装してください（詳細設計に記載がない場合、設計担当者に質問してください）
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
            //TODO: 詳細設計書に合わせて実装してください（詳細設計に記載がない場合、設計担当者に質問してください）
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
