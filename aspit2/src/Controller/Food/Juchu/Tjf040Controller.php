<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Juchu;

//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\KigyoTenpoSelection;
use App\Common\Enum\Food\NameMethod;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitRecordLimitOverException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitJuchuController;
use App\Controller\Food\Juchu\Dao\Tjf040Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「未出荷一覧」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/juchu/tjf040/ と対応。
 *
 * @category Controller
 * @version  Rev 19.3.25  No.18_015 軽減税率対応 s-57 新規作成(ロジック未実装) by 白水
 * @version  Rev 19.3.25  No.18_015 軽減税率対応 s-57 コードレビュー修正 by 吉村
 * @version  Rev 19.3.25  No.18_015 軽減税率対応(s-57) ロジック実装　by 川村
 * @version  Rev 20.1.22  No.73 iOS12,iOS13,iPadOS,Android9対応のための改修（s-1031） by 川村
 * @version  Rev 22.3.10  No.318 レスポンス向上対応（s-1144） by 松尾
 * @version  Rev 23.5.12  V2A9-488トーホー様買掛システム（1次フェーズ）（s-1190） by 中間
 * @version  Rev 23.10.18  V2A9-450 レスポンス向上対応 第2フェーズ（s-1208）　by 阿部
 * @version  Rev 23.12.28 V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） by 松本
 * @version  Rev 24.4.5  V2A9-1037 Fullstar 、チャットBOT埋め込み対応の件(help-11339) by 阿部
 * @version  Rev 24.9.19  V2A9-1053 チャットボット、Fullstarの画面埋込共通化の改修（s-1332） by 白水
 * @version  Rev 24.10.7  V2A9-1071 未出荷一覧のタイムアウトエラー改善（s-1341） by 堺、村山
 * @version  Rev 25.3.4 V2A9-1092 トーホー様買掛案件の追加対応（3次）（s-1353）by メーダーヴィ
 */
class Tjf040Controller extends BaseAspitJuchuController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '25.3.4';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 15;
    /** 検索結果表示件数上限値 */
    const MEISAI_MAX_COUNT = 1000;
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
    }

    /**
     * 未出荷一覧初期表示。
     *
     * URL:/ASPIT_BASE/food/juchu/tjf040/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('未出荷一覧初期表示');
        $this->logger->debug('Tjf040Controller->index：未出荷一覧初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(10002, 0);

            //・変数初期化処理
            $today = date_create()->format(DateTimeUtility::DATE);
            if ($this->isAspit()) {
                $minYear = DateTimeUtility::MIN_YEAR;
                $maxYear = DateTimeUtility::MAX_YEAR;
            } else {
                $minYear = date_create('-1 year')->format('Y');
                $maxYear = date_create('+1 year')->format('Y');
            }
            $dao = new Tjf040Dao($this);
            $searchFormData = [
                'pageLimit'               => self::PAGE_LIMIT_DEFAULT,
                'searchDateMethod'        => ExistsFilter::NOT_EXISTS,
                'dateBaseDate'            => $today,
                'denpyoNoMethod'          => CodeMethod::VALUE,
                'hacchuNoMethod'          => CodeMethod::VALUE,
                'hacchuNouhinNoMethod'    => CodeMethod::VALUE,
                'denpyoShubetsu'          => ExistsFilter::ALL,
                'masterTankaDifference'   => ExistsFilter::ALL,
                'existsSummary'           => ExistsFilter::ALL,
                'existsRemarks'           => ExistsFilter::ALL,
                'remarksMethod'           => NameMethod::FUZZY_SEARCH,
                'targetHacchuKubun'       => ExistsFilter::ALL,
                'displayShimeDenpyo'      => ExistsFilter::NOT_EXISTS,
                'display_taxIncluded'     => '0',
                'display_uchizeiIncluded' => '1',
                'display_taxExcluded'     => '0',
            ];

            //・必須マスタ存在チェック
            $criteria = [
                'fcmode'             => $this->getFCMode(),
                'kigyoTenpo'         => $this->getKigyoTenpo(),
                'tenpoKubun'         => $this->getTenpoKubun(),
                'baseDate'           => $this->getBaseDate(),
                'summary'            => '0',      //集計区分 0:集計科目以外
                'displayGyomuKubun'  => '0',      //表示業務区分 0:全てで使用
                'hasShokuzaiZaiko'   => '1',      //[M_食材在庫情報_卸]あり仕入先に絞り込む
                'isChoai'            => $this->isChoai(),
                'excludeUnavailable' => '1',      //参照不可の店舗を除外
            ];
            $name = $dao->selectExistMasterList($criteria);
            if ($name !== '') {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, $name));
                return;
            };

            //画面表示に必要な情報の取得
            $settingList = $dao->selectSettingList($this->isChoai());

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tjf040', 'loadMeisai');
            $this->addJsUrlParameter('URL_LOAD_MEISAI_FOR_APPEND', 'tjf040', 'loadMeisaiForAppend');
            $this->addJsUrlParameter('URL_UPDATE_SHUKKA_FIXED', 'tjf040', 'updateShukkaFixed');
            $this->addJsUrlParameter('URL_UPDATE_TANKA', 'tjf040', 'updateTanka');
            $this->addJsUrlParameter('URL_GET_EXIST_DENPYO', 'tjf040', 'getExistDenpyo');
            $this->addJsNumberParameter('MEISAI_MAX_COUNT', self::MEISAI_MAX_COUNT);
            $this->addJsNumberParameter('MIN_YEAR', $minYear);
            $this->addJsNumberParameter('MAX_YEAR', $maxYear);
            $this->addJsBoolParameter('isKigyo', $settingList['isKigyo']);
            $this->addJsUrlParameter('URL_GET_JUCHU_SHIIRESAKI_JUCHU_EIGYOSHO', 'tjf040', 'getJuchuShiiresakiJuchuEigyosho');
            $this->addJsStringParameter('userEigyosho', $settingList['existHacchuGroup'] ? $this->getAspitSession()->logonBrcCode() : '');

            //・画面固有View変数の初期化
            $this->set(compact('searchFormData', 'settingList', 'minYear', 'maxYear'));
        } catch (AspitException $e) {
            $this->logger->error('Tjf040Controller->index：初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/juchu/tjf040/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tjf040Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime'            => '',
            'page'                      => '1',
            'limit'                     => '',
            'searchDateMethod'          => ExistsFilter::NOT_EXISTS,
            'dateBaseDate'              => '',
            'shiiresaki'                => '0',
            'kigyo'                     => '0',
            'tenpo'                     => '0',
            'kamoku'                    => '0',
            'shiiresakiDeliveryPattern' => '-999',
            'denpyoNoFrom'              => '',
            'denpyoNoTo'                => '',
            'denpyoNoList'              => '',
            'denpyoNoMethod'            => CodeMethod::VALUE,
            'hacchuNoFrom'              => '',
            'hacchuNoTo'                => '',
            'hacchuNoList'              => '',
            'hacchuNoMethod'            => CodeMethod::VALUE,
            'hacchuNouhinNoMethod'      => '',
            'masterTankaDifference'     => ExistsFilter::ALL,
            'existsSummary'             => ExistsFilter::ALL,
            'existsRemarks'             => ExistsFilter::ALL,
            'remarksText'               => '',
            'remarksMethod'             => NameMethod::FUZZY_SEARCH,
            'targetHacchuKubun'         => ExistsFilter::ALL,
            'displayShimeDenpyo'        => ExistsFilter::NOT_EXISTS,
            'display_taxIncluded'       => '',
            'display_uchizeiIncluded'   => '',
            'display_taxExcluded'       => '',
            'existIsanData'             => '',
            'isChoai'                   => '0',
        ];
        $dao = new Tjf040Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            $requestData['isKigyo'] = ($this->getAspitSession()->workUserType() === UserType::HONBU);

            if ($createDateTime === '') {
                $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;

                //・ワークデータを登録
                $this->logger->debug('Tjf040Controller->loadMeisai：[WTJ_未出荷一覧]ワークデータ登録');
                $dao->insertWorkTable($requestData);

                if ($requestData['isKigyo']) {
                    $requestData['existExpectEigyosho'] = true;
                } else {
                    //ログオン営業所以外の営業所存在チェック
                    $this->logger->debug('Tjf040Controller->loadMeisai：[WTJ_未出荷一覧]他営業所存在チェック');
                    $requestData['existExpectEigyosho'] = $dao->selectExistExpectEigyosho($createDateTime);
                }

                //出荷明細備考必須チェック：メッセージの表示切替で利用
                $requestData['existRequired'] = $dao->selectExistWorkTableDenpyoMeisaiInput($createDateTime);

                //・初回は１ページ目を表示（売上伝票からの確定処理の場合、ページを維持）
                $pagingData->limit = $requestData['limit'] ? (int)$requestData['limit'] : (int)$requestData['pageLimit'];
                $pagingData->page = (int)$requestData['page'];
            } else {
                //・ワークデータ更新
                $this->logger->debug('Tjf040Controller->loadMeisai：[WTJ_未出荷一覧]ワークデータ更新');
                $dao->updateWorkByRequestData($requestData);

                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            //・ワークデータのレコードを取得
            $this->logger->debug('Tjf040Controller->loadMeisai：[WTJ_未出荷一覧]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);

            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {

                //表示対象が無い場合、1ページ目に移動し再取得（売上伝票からの確定処理時に発生）
                if (count($pagingData->data) === 0) {
                    $pagingData->page = 1;
                    $this->logger->debug('Tjf040Controller->loadMeisai：[WTJ_未出荷一覧]ワークデータのレコードを再取得');
                    $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
                }

                //出荷確定対象存在チェック
                $this->logger->debug('Tjf040Controller->loadMeisai：[WTJ_未出荷一覧]出荷確定対象存在チェック');
                $requestData['existShukkaFixed'] = $dao->selectExistWorkTableShukkaFixedFlag($createDateTime, $pagingData);

                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitRecordLimitOverException $e) {
            $this->logger->error('Tjf050Controller->loadMeisai：検索結果最大件数超過エラー', $e);
            $resultCode = CODE_SEARCHED_RECORD_LIMIT_OVER;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tjf040Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData'));
    }

    /**
     * 出荷確定。
     *
     * URL:/ASPIT_BASE/food/juchu/tjf040/updateShukkaFixed で呼ばれる。
     */
    public function updateShukkaFixed()
    {
        $this->logger->operation('出荷確定');
        $this->logger->debug('Tjf040Controller->updateShukkaFixed：出荷確定' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tjf040Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        try {
            //・ワークデータ更新
            $this->logger->debug('Tjf040Controller->updateShukkaFixed：[WTJ_未出荷一覧]ワークデータ更新');
            $dao->updateWorkByRequestData($requestData);

            //・W_違算チェック_対象伝票への登録
            $this->logger->debug('Tjf040Controller->updateShukkaFixed：W_違算チェック_対象伝票への登録');
            $dao->insertWIsanCheckTargetDenpyo($createDateTime);

            //・トランザクションテーブルの更新
            $rowCount = $this->transaction(function () use ($dao, $createDateTime) {
                $updateDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME_MS);
                return $dao->updateDenpyoByShukkaFixed($createDateTime, $updateDateTime);
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Tjf040Controller->updateShukkaFixed：出荷確定成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Tjf040Controller->updateShukkaFixed：更新対象データ無し');
                $resultCode = CODE_NO_RECORD;
                $resultMessage = '出荷確定対象が選択されていません。';
            }
        } catch (AspitException $e) {
            $this->logger->error('Tjf040Controller->updateShukkaFixed：出荷確定エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * マスタ単価反映。
     *
     * URL:/ASPIT_BASE/food/juchu/tjf040/updateTanka で呼ばれる。
     */
    public function updateTanka()
    {
        $this->logger->operation('マスタ単価反映');
        $this->logger->debug('Tjf040Controller->updateTanka：マスタ単価反映' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tjf040Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        try {
            //・ワークデータ更新
            $this->logger->debug('Tjf040Controller->updateTanka：[WTJ_未出荷一覧]ワークデータ更新');
            $dao->updateWorkByRequestData($requestData);

            //・W_消費税計算_伝票単位HF・W_消費税計算_伝票単位MFの準備
            $insertDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME_MS);
            $dao->prepareWTaxCalculate($requestData, $createDateTime, $insertDateTime);

            //・違算チェック（違算発生NGの伝票の出荷確定ﾌﾗｸﾞを0にする）
            $this->logger->debug('Tjf040Controller->updateTanka：[WTJ_未出荷一覧]ワークデータ更新（違算チェックによる）');
            $existIsanData = $dao->selectExistIsanDataByTargetDenpyo($requestData, $insertDateTime);

            //・W_違算チェック_対象伝票への登録
            $this->logger->debug('Tjf040Controller->updateTanka：W_違算チェック_対象伝票への登録');
            $dao->insertWIsanCheckTargetDenpyo($createDateTime);

            //・トランザクションテーブルの更新
            $rowCount = $this->transaction(function () use ($dao, $requestData, $insertDateTime, $createDateTime) {
                $updateDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME_MS);
                return $dao->updateDenpyoByMasterTankaReflect($updateDateTime, $insertDateTime, $createDateTime);
            }, $dao->getConnectionNo());

            //違算NGの伝票のみ更新した際、明細を再表示するため
            if ($rowCount > 0 || $existIsanData) {
                $this->logger->debug('Tjf040Controller->updateTanka：マスタ単価反映成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Tjf040Controller->updateTanka：更新対象データ無し');
                $resultCode = CODE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Tjf040Controller->updateTanka：マスタ単価反映エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'resultMessage', 'existIsanData'));
    }

    /**
     * 伝票存在チェック処理。
     *
     * URL:/ASPIT_BASE/food/juchu/tjf040/getExistDenpyo で呼ばれる。
     */
    public function getExistDenpyo()
    {
        $this->logger->operation('伝票存在チェック処理');
        $this->logger->debug('Tjf040Controller->getExistDenpyo：伝票存在チェック処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tjf040Dao($this);
        //・更新処理
        try {
            //・ワークデータ更新
            $this->logger->debug('Tjf040Controller->getExistDenpyo：伝票データ取得');
            if ($dao->selectExistDenpyoNumberForOneDenpyo($requestData)) {
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_SUCCESSFUL);
            } else {
                $this->logger->debug('Tjf040Controller->getExistDenpyo：対象データ無し');
                $resultCode = CODE_NO_RECORD;
                $resultMessage = '対象伝票がありません。再度検索してください。';
            }
        } catch (AspitException $e) {
            $this->logger->error('Tjf040Controller->getExistDenpyo：伝票存在チェック処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 受注仕入先受注営業所取得処理
     *
     * URL:/ASPIT_BASE/food/juchu/tjf040/getJuchuShiiresakiJuchuEigyosho で呼ばれる。
     */
    public function getJuchuShiiresakiJuchuEigyosho()
    {
        $this->logger->operation('受注仕入先受注営業所取得処理');
        $this->logger->debug('Tjf040Controller->getJuchuShiiresakiJuchuEigyosho：受注仕入先受注営業所取得処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tjf040Dao($this);
        //・取得処理
        try {
            $this->logger->debug('Tjf040Controller->getJuchuShiiresakiJuchuEigyosho：受注仕入先受注営業所取得処理');
            $juchuShiiresakiJuchuEigyosho = $dao->selectJuchuShiiresakiJuchuEigyosho($requestData);
            $juchuShiiresaki = $juchuShiiresakiJuchuEigyosho['仕入先CD'];
            $juchuEigyosho = $juchuShiiresakiJuchuEigyosho['仕入先営業所CD'];
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_SUCCESSFUL);
        } catch (AspitException $e) {
            $this->logger->error('Tjf040Controller->getJuchuShiiresakiJuchuEigyosho：受注仕入先受注営業所取得処理エラー', $e);
            $juchuShiiresaki = '';
            $juchuEigyosho = '';
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('juchuShiiresaki', 'juchuEigyosho', 'resultCode', 'resultMessage'));
    }

    /**
     * 明細画面追加HTML読み込み処理（スマートフォン用）。
     *
     * URL:/ASPIT_BASE/food/juchu/tjf040/loadMeisaiForAppend で呼ばれる。
     */
    public function loadMeisaiForAppend()
    {
        $this->logger->operation('明細画面追加HTML読み込み処理');
        $this->logger->debug('Tjf040Controller->loadMeisaiForAppend：明細画面追加HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'limit'          => '',
            'page'           => '',
        ];
        $dao = new Tjf040Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            $pagingData->limit = (int)$requestData['limit'];
            $pagingData->page = (int)$requestData['page'];

            //・ワークデータのレコードを取得
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            $this->logger->debug('Tjf040Controller->loadMeisaiForAppend：ワークデータのレコードを取得');
            if (count($pagingData->data) === 0) {
                // 結果0件
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tjf040Controller->loadMeisaiForAppend：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }
        //結果返却
        $this->set(compact('requestData', 'resultCode', 'pagingData'));
    }

    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event)
    {
        //・テーマを指定
        if ($this->isSmartphone()) {
            $this->viewTheme = 'Smartphone';
        }
        //・BaseAspitFoodController.phpの処理を呼ぶ
        return parent::beforeRender($event);
    }

    //region 画面の仕様に合わせて実装が必要な４メソッド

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
        return KigyoTenpoSelection::TENPO_SHIIRE_SELECTION_SHIIRE_EIGYOSHO;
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
            $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        }
        return $this->baseDate;
    }

    //endregion
}
