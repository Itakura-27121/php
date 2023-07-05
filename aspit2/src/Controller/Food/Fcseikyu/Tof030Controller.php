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
            $this->addJsUrlParameter('URL_UPDATE_FOR_CANCEL_OF_CONFIRMED', 'tof030', 'updateForCancelOfConfirmed');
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
            if (0 > 1) {
                //TODO: ダミーデータ
                $pagingData->total = 8;
                $data = [];
                for ($i = 0; $i < 8; $i++) {
                    $row = [
                        '請求年月'        => '2023/05',
                        '請求対象年月日F' => '2023/05/01',
                        '請求対象年月日T' => '2023/05/31',
                        '請求先企業CD'    => '44602222',
                        '請求先企業名称'  => '試行企業_yosi_k2_zee略',
                        '店舗件数'        => '1',
                        '請求額'          => '0',
                        '買掛締ﾌﾗｸﾞ'      => '0',
                        '処理ｽﾃｰﾀｽ'       => '0',
                        '処理対象ﾌﾗｸﾞ'    => '0',
                        '請求書番号'      => '0',
                        '請求書区分'      => '0',
                        '請求書区分名称'  => '',
                        '締区分'          => '0',
                        '請求書発行'      => '0',
                        '請求確定解除'    => '0',
                        '行番号'          => ($i + 1),
                        '分割'            => [],
                    ];
                    if ($i === 6) {
                        $row['請求書発行'] = '1';
                    }
                    if ($i > 1) {
                        $row['請求書番号'] = '123456789';
                        $row['請求書区分'] = '1';
                        $row['請求書区分名称'] = '一括';
                        $row['請求額'] = '1234567890';
                        switch ($i) {
                            case 3:
                            case 5:
                            case 7:
                                $row['請求書区分'] = '2';
                                $row['請求書区分名称'] = '仕入分';
                                $row['分割'] = [
                                    '請求書番号'     => '123456789',
                                    '請求書区分'     => '3',
                                    '請求書区分名称' => 'その他',
                                    '請求額'         => '1234567890',
                                    '行番号'         => ($i + 1),
                                ];
                                break;
                        }
                    }
                    if ($i > 0) {
                        $row['買掛締ﾌﾗｸﾞ'] = '1';
                    }
                    if ($i > 5) {
                        $row['締区分'] = '1';
                    }
                    if ($i === 1 || $i === 5) {
                        //備考はどういう条件で出力だ？？？
                    }
                    $data[] = $row;
                }
                $pagingData->data = $data;
                //TODO: ダミーデータ・ココマデ
            }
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
     * 明細画面追加HTML読み込み処理（スマートフォン用）。
     *
     * スマートフォンの場合にページ遷移の代わりに無限スクロール機能として利用。
     * TODO: スマートフォン画面の無限スクロール機能なしの場合は削除してください。
     *
     * URL:/ASPIT_BASE/food/fcseikyu/tof030/loadMeisaiForAppend で呼ばれる。
     */
    public function loadMeisaiForAppend()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('明細画面追加HTML読み込み処理');
        $this->logger->debug('Tof030Controller->loadMeisaiForAppend：明細画面追加HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'limit'          => '',
            'page'           => '',
        ];
        $dao = new Tof030Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            $pagingData->limit = (int)$requestData['limit'];
            $pagingData->page = (int)$requestData['page'];

            //・ワークデータのレコードを取得
            $this->logger->debug('Tof030Controller->loadMeisai：[WZ_PHPプロトタイプ用]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if (count($pagingData->data) === 0) {
                // 結果0件
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tof030Controller->loadMeisaiForAppend：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('requestData', 'resultCode', 'pagingData'));
    }

    /**
     * 請求処理バッチ起動。
     *
     * URL:/ASPIT_BASE/food/fcseikyu/tof030/kickExeTop030 で呼ばれる。
     */
    public function kickExeTop030()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('請求処理バッチ起動');
        $this->logger->debug('Tof030Controller->kickExeTop030：請求処理バッチ起動' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: $this->request からの入力受け取りなど
        $dao = new Tof030Dao($this);
        $shoriId = '';
        $batchId = '';

        //画面から検索値を取得
        $requestData = $this->request->getData();

        try {
            //TODO: 以下の部分はサンプルなので、実処理に合わせて修正すること

            //トランザクション処理
            list($batchSqlId, $shoriId) = $this->transaction(function () use ($dao, $requestData) {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

                //ワークデータの登録SQLを[Z_バッチ実行SQL]に登録
                $batchSqlId = $dao->insertBatchSql_ForInsertWork($createDateTime, $requestData);
                //ダウンロードログテーブルに保存
                $shoriId = $dao->insertDownloadLogTables($createDateTime, $requestData, $this->getProgramId());

                return [$batchSqlId, $shoriId];
            }, $dao->getConnectionNo());

            //・ダミーバッチを起動： Dummy/Dummy.exe 処理ID バッチSQLID
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'Dummy' . DS . 'Dummy.exe ' . $shoriId . ' ' . $batchSqlId;
            $this->logger->debug('Tof030Controller->kickExeTop030：バッチ起動：' . $command);
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];
            if ($batchId === '') {
                $resultCode = $result['resultCode'];
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
            if ($resultCode !== CODE_SUCCESSFUL) {
                //バッチエラー時、ログから削除
                $dao->deleteDownloadLogTables($shoriId);
            }

        } catch (AspitException $e) {
            $this->logger->error('Tof030Controller->kickExeTop030：Exe起動処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'batchId', 'shoriId', 'requestData'));
    }

    /**
     * 待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/fcseikyu/tof030/waitTop030 で呼ばれる。
     */
    public function waitTop030()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('待ち合わせ処理');
        $this->logger->debug('Tof030Controller->waitTop030：待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: $this->request からの入力受け取りや Tof030Dao からデータ取得など
        $result = [
            'resultCode'    => CODE_SUCCESSFUL,
            'resultMessage' => '',
        ];

        //・JSON形式で結果返却
        $this->set($result);
    }

    /**
     * 請求項目設定レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/fcseikyu/tof030/loadLayerSeikyuHeader で呼ばれる。
     */
    public function loadLayerSeikyuHeader()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('請求項目設定レイヤHTML読み込み処理');
        $this->logger->debug('Tof030Controller->loadLayerSeikyuHeader：請求項目設定レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $dao = new Tof030Dao($this);
        $headerData = [];
        $detailList = [];

        try {
            //TODO: 画面表示に必要な情報の取得
            $headerData = [
                '企業CD'               => '12345678',
                'FCｵｰﾅｰ企業CD'         => '12345678',
                '請求書番号'           => '999999999',
                '請求締日'             => '',
                '前回残高'             => '',
                '今回請求金額'         => '123456789',
                '今回請求消費税額'     => '456789',
                '今回請求額合計'       => '987654321',
                '締区分'               => '',
                '発行区分'             => '',
                '支払期日'             => '',
                '請求書区分'           => '1',
                '仕入分消費税計算単位' => '',
                '企業名称'             => '企業名企業名企業名',
                '請求書区分名称'       => '一括',
                '請求書名称'           => '請求書名称',
            ];

            $detailList = [
                ['行番号' => '1', '請求項目' => 'ＮＮＮＮＮＮＮＮ', '請求金額' => '999999', '日付' => '9999/99', '店舗名称' => '', '明細区分名称' => ' ', '税率区分名称' => '標準税率'],
                ['行番号' => '2', '請求項目' => 'ＮＮＮＮＮＮＮＮ', '請求金額' => '999999', '日付' => '9999/99', '店舗名称' => 'ＮＮＮＮＮＮＮＮ', '明細区分名称' => ' ', '税率区分名称' => '軽減税率'],
                ['行番号' => '3', '請求項目' => 'ＮＮＮＮＮＮＮＮ', '請求金額' => '999999', '日付' => '9999/99', '店舗名称' => '', '明細区分名称' => ' ', '税率区分名称' => '標準税率'],
            ];

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tof030Controller->loadLayerSeikyuHeader：請求項目設定レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('resultCode', 'headerData', 'detailList'));
    }

    /**
     * 請求項目詳細レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/fcseikyu/tof030/loadLayerSeikyuDetail で呼ばれる。
     */
    public function loadLayerSeikyuDetail()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('請求項目詳細レイヤHTML読み込み処理');
        $this->logger->debug('Tof030Controller->loadLayerSeikyuDetail：請求項目詳細レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $rowNumber = $this->request->getData('rowNumber');
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $dao = new Tof030Dao($this);
        $detailData = [];
        $targetDateList = [];
        $tenpoList = [];
        $taxCalcMethodName = '';

        try {
            //TODO: 画面表示に必要な情報の取得
            $detailData = [
                '行番号'         => '2',
                '日付'           => '2023/06/99',
                '対象店舗企業CD' => '12345678',
                '店舗CD'         => '99999',
                '請求項目'       => 'ＮＮＮＮＮＮＮＮ',
                '請求金額'       => '999999',
                '消費税'         => '9999',
                '明細区分'       => SeikyuMeisaiKubun::NORMAL,
                '税率区分'       => TaxRateKubun::STANDARD,
                '企業店舗'       => '',
                '店舗名称'       => '',
                '明細区分名称'   => '通常',
                '税率区分名称'   => '標準税率',
            ];

            $seikyuItemList = [
                ['行番号'   => '1',
                 '請求内容' => '請求項目Ａ',
                 '請求金額' => '123456',
                 '請求区分' => '0',
                 '発生区分' => '0',
                 '明細区分' => SeikyuMeisaiKubun::NORMAL,
                 '税率区分' => TaxRateKubun::STANDARD
                ]
            ];

            $targetDateList = [
                '2023/06/01' => '2023/06/01(木)',
                '2023/06/02' => '2023/06/02(金)',
                '2023/06/03' => '2023/06/03(土)',
                '2023/06/99' => '2023年06月',
            ];

            $tenpoList = [
                '1234567899999' => '',
                '123456780001'  => '店舗名称Ａ',
                '123456780002'  => '店舗名称Ｂ',
            ];

            $taxCalcMethodName = '税抜';


            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tof030Controller->loadLayerSeikyuDetail：請求項目詳細レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('resultCode', 'rowNumber', 'taxCalcMethodName', 'detailData', 'seikyuItemList', 'targetDateList', 'tenpoList'));
    }

    /**
     * 削除処理。
     *
     * URL:/ASPIT_BASE/food/fcseikyu/tof030/deleteSeikyuDetail で呼ばれる。
     */
    public function deleteSeikyuDetail()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('削除処理');
        $this->logger->debug('Tof030Controller->deleteSeikyuDetail：削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: $this->request からの入力受け取りなど
        $dao = new Tof030Dao($this);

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
            $this->logger->error('Tof030Controller->deleteSeikyuDetail：削除処理', $e);
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 請求明細更新処理。
     *
     * URL:/ASPIT_BASE/food/fcseikyu/tof030/updateSeikyuDetail で呼ばれる。
     */
    public function updateSeikyuDetail()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('請求明細更新処理');
        $this->logger->debug('Tof030Controller->updateSeikyuDetail：請求明細更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $requestData = $this->request->getData();
        $dao = new Tof030Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        //TODO: 業務要件に応じて実装してください。
        try {
            //・ワークデータ更新
            $this->logger->debug('Tof030Controller->updateSeikyuDetail：[WZ_PHPプロトタイプ用]ワークデータ更新');
            $dao->updateWorkByRequestData($createDateTime, $requestData);

            //・トランザクションテーブルの更新
            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            $rowCount = $this->transaction(function () use ($dao, $createDateTime) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                return $dao->updateRecords($createDateTime, $updateDateTime);
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Tof030Controller->updateSeikyuDetail：請求明細更新処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Tof030Controller->updateSeikyuDetail：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Tof030Controller->updateSeikyuDetail：請求明細更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 請求書更新処理。
     *
     * URL:/ASPIT_BASE/food/fcseikyu/tof030/updateSeikyuHeader で呼ばれる。
     */
    public function updateSeikyuHeader()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('請求書更新処理');
        $this->logger->debug('Tof030Controller->updateSeikyuHeader：請求書更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $requestData = $this->request->getData();
        $dao = new Tof030Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        //TODO: 業務要件に応じて実装してください。
        try {
            //・ワークデータ更新
            $this->logger->debug('Tof030Controller->updateSeikyuHeader：[WZ_PHPプロトタイプ用]ワークデータ更新');
            $dao->updateWorkByRequestData($createDateTime, $requestData);

            //・トランザクションテーブルの更新
            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            $rowCount = $this->transaction(function () use ($dao, $createDateTime) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                return $dao->updateRecords($createDateTime, $updateDateTime);
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Tof030Controller->updateSeikyuHeader：請求書更新処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Tof030Controller->updateSeikyuHeader：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Tof030Controller->updateSeikyuHeader：請求書更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 請求書データを確定。
     *
     * URL:/ASPIT_BASE/food/fcseikyu/tof030/updateToConfirmed で呼ばれる。
     */
    public function updateToConfirmed()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('請求書データを確定');
        $this->logger->debug('Tof030Controller->updateToConfirmed：請求書データを確定' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $requestData = $this->request->getData();
        $dao = new Tof030Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        //TODO: 業務要件に応じて実装してください。
        try {
            //・ワークデータ更新
            $this->logger->debug('Tof030Controller->updateToConfirmed：[WZ_PHPプロトタイプ用]ワークデータ更新');
            $dao->updateWorkByRequestData($createDateTime, $requestData);

            //・トランザクションテーブルの更新
            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            $rowCount = $this->transaction(function () use ($dao, $createDateTime) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                return $dao->updateRecords($createDateTime, $updateDateTime);
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Tof030Controller->updateToConfirmed：請求書データを確定成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Tof030Controller->updateToConfirmed：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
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
     * 請求書データを確定解除。
     *
     * URL:/ASPIT_BASE/food/fcseikyu/tof030/updateForCancelOfConfirmed で呼ばれる。
     */
    public function updateForCancelOfConfirmed()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('請求書データを確定解除');
        $this->logger->debug('Tof030Controller->updateForCancelOfConfirmed：請求書データを確定解除' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $requestData = $this->request->getData();
        $dao = new Tof030Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        //TODO: 業務要件に応じて実装してください。
        try {
            //・ワークデータ更新
            $this->logger->debug('Tof030Controller->updateForCancelOfConfirmed：[WZ_PHPプロトタイプ用]ワークデータ更新');
            $dao->updateWorkByRequestData($createDateTime, $requestData);

            //・トランザクションテーブルの更新
            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            $rowCount = $this->transaction(function () use ($dao, $createDateTime) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                return $dao->updateRecords($createDateTime, $updateDateTime);
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Tof030Controller->updateForCancelOfConfirmed：請求書データを確定解除成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Tof030Controller->updateForCancelOfConfirmed：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Tof030Controller->updateForCancelOfConfirmed：請求書データを確定解除エラー', $e);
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
