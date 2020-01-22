<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Juchu;

//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\KigyoTenpoSelection;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitArgumentException;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitRecordLimitOverException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\PagingItem;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitJuchuController;
use App\Controller\Food\Juchu\Dao\Tjf210Dao;
use App\Controller\Food\Juchu\Item\Tjf210Define;
use Cake\Filesystem\File;
use Cake\Http\Response;
use Exception;


/**
 * 「食材別/店舗別出荷入力」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/juchu/tjf210/ と対応。
 *
 * ※当機能に置いて、注意を要する点
 * ・かなり機能が多い画面の為、改修時は注意。
 * ・マスタ単価反映や明細備考の反映で、サーバ処理を即時呼び出すのは「全ページ」の場合だけ。
 * ・明細追加ボタン押下時の処理フローがかなり複雑。
 * ・店舗選択レイヤ・店舗部門選択レイヤ・部門選択レイヤは共通を使わず、当画面独自実装。
 * ・明細追加ボタン押下後、レイヤを閉じた場合は必ず明細再表示する。この動きを前提とした実装が存在する。
 *
 * @category Controller
 * @version  Rev 19.4.12  No.18_044 食材別出荷入力の機能追加(s-858) 新規作成 by 吉村
 * @version  Rev 19.8.20  No.18_044 食材別出荷入力の機能追加(s-858) 「企業」セレクトボックス・検索レイヤの検索条件に「excludeSoftMerit」を追加 by 吉村
 * @version  Rev 19.9.4   No.18_044 食材別出荷入力の機能追加(s-858) 本部単価変更時、店舗単価を再設定するように修正 by 吉村
 * @version  Rev 19.9.18  No.18_044 食材別出荷入力の機能追加(s-858) 食材追加レイヤで追加配送パターンを参照しないように修正 by 吉村
 * @version  Rev 20.1.20  No.73 iOS12,iOS13,iPadOS,Android9対応のための改修（s-1031） by 川村
 */
class Tjf210Controller extends BaseAspitJuchuController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '20.1.20';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** 明細レコード件数最大値。 */
    const RECORD_LIMIT_COUNT = 1000;
    /** 実行履歴表示件数　直近30件 */
    const EXECUTE_HISTORY_LIMIT_COUNT = 30;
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
        $this->AspitAuth->disableTablet();
        $this->AspitAuth->disableSmartphone();
        if ($this->isPopupRequest()) {
            $this->setIsPopup();
        }
    }


    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/juchu/tjf210/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tjf210Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(10013, 0);

            //・変数初期化処理
            $dao = new Tjf210Dao($this);
            $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
            $searchFormData = [
                'pageLimit'          => self::PAGE_LIMIT_DEFAULT,
                'criteriaKubun'      => Tjf210Define::CRITERIA_KUBUN_SHOKUZAI,
                'dateKubun'          => Tjf210Define::DATE_KUBUN_NOUHIN,
                'dateMethod'         => CodeMethod::VALUE,
                'minYear'            => date_create_immutable('today -1 year')->format('Y'),
                'maxYear'            => date_create_immutable('today +1 year')->format('Y'),
                'targetDate'         => date_create_immutable('today')->format(DateTimeUtility::DATE),
                'shokuzaiCodeMethod' => CodeMethod::VALUE,
                'denpyoNoKubun'      => UserType::HONBU,
                'denpyoNoMethod'     => CodeMethod::VALUE,
                'shukkaFixedFilter'  => Tjf210Define::SHUKKA_FIXED_FILTER_ALL,
            ];

            //・必須マスタ存在チェック
            $criteria = ['kigyoTenpo' => $this->getKigyoTenpo(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate(), 'excludeSoftMerit' => 1];
            if ($this->getWorkBrcCode() === '0') {
                //-->[M_店舗仕入先選択]の存在チェック
                if (!$dao->selectExistTenpoShiiresakiList()) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗仕入先選択'));
                    return;
                }
            } else {
                //-->企業リストの存在チェック
                if (!$dao->selectExistKigyoList($criteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
                    return;
                }
                //-->店舗リストの存在チェック
                if (!$dao->selectExistTenpoList($criteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                    return;
                }
            }

            //・設定リストの取得
            $settingList = $dao->selectSettingList($criteria);

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tjf210', 'loadMeisai');
            $this->addJsUrlParameter('URL_GET_SHOKUZAI_INFO_FOR_ADD_MEISAI', 'tjf210', 'getShokuzaiInfoForAddMeisai');
            $this->addJsUrlParameter('URL_UPDATE_TO_DEFAULT_TANKA', 'tjf210', 'updateToDefaultTanka');
            $this->addJsUrlParameter('URL_UPDATE_TO_MASTER_TANKA', 'tjf210', 'updateToMasterTanka');
            $this->addJsUrlParameter('URL_UPDATE_REMARKS', 'tjf210', 'updateRemarks');
            $this->addJsUrlParameter('URL_KICK_EXE_UPDATE', 'tjf210', 'kickExeUpdate');
            $this->addJsUrlParameter('URL_WAIT_UPDATE', 'tjf210', 'waitUpdate');
            $this->addJsUrlParameter('URL_LOAD_HISTORY_LAYER', 'tjf210', 'loadHistoryLayer');
            $this->addJsUrlParameter('URL_LOAD_LAYER_CHOICE_TENPO_BUMON', 'tjf210', 'loadLayerChoiceTenpoBumon');
            $this->addJsUrlParameter('URL_LOAD_CHOICE_TENPO_BUMON_MEISAI', 'tjf210', 'loadChoiceTenpoBumonMeisai');

            $this->addJsNumberParameter('MIN_YEAR', $searchFormData['minYear']);
            $this->addJsNumberParameter('MAX_YEAR', $searchFormData['maxYear']);
            $this->addJsNumberParameter('RECORD_LIMIT_COUNT', Tjf210Controller::RECORD_LIMIT_COUNT);

            //・画面固有View変数の初期化
            $this->set(compact('searchFormData', 'settingList'));
        } catch (AspitException $e) {
            $this->logger->error('Tjf210Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/juchu/tjf210/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tjf210Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + self::getCriteriaDefault();
        $dao = new Tjf210Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];
        $meisaiHeaderData = [];

        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;
                $eigyoshoCode = $this->getWorkBrcCode();
                if ($eigyoshoCode > 0) {
                    $requestData['eigyosho'] = $eigyoshoCode;
                }
                if ($requestData['criteriaKubun'] === Tjf210Define::CRITERIA_KUBUN_SHOKUZAI) {
                    $requestData['daibunrui'] = '0';
                    $requestData['chubunrui'] = '0';
                    $requestData['shokuzaiCodeFrom'] = '';
                    $requestData['shokuzaiCodeTo'] = '';
                    $requestData['shokuzaiCodeList'] = '';
                    $requestData['shokuzaiCodeMethod'] = CodeMethod::VALUE;
                    $requestData['shokuzaiName'] = '';
                    $requestData['kikaku'] = '';
                    $requestData['futeikan'] = '';
                    $requestData['denpyoMeisaiInputTargetRequired'] = '';
                    $requestData['denpyoMeisaiInputTargetOptional'] = '';
                }
                if ($requestData['criteriaKubun'] === Tjf210Define::CRITERIA_KUBUN_TENPO_PER_SHOKUZAI ||
                    $requestData['criteriaKubun'] === Tjf210Define::CRITERIA_KUBUN_SHOKUZAI_PER_TENPO) {
                    $requestData['shiiresakiShokuzai'] = '';
                }

                //・ワークデータを登録
                $this->logger->debug('Tjf210Controller->loadMeisai：[WJ_食材別店舗別出荷入力]ワークデータ登録');
                $dao->insertWorkTable($createDateTime, $requestData);

                //・初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //・ワークデータ更新
                $this->logger->debug('Tjf210Controller->loadMeisai：[WJ_食材別店舗別出荷入力]ワークデータ更新');
                $dao->updateWorkByRequestData($createDateTime, $requestData);

                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            //・ワークデータのレコードを取得
            $this->logger->debug('Tjf210Controller->loadMeisai：[WJ_食材別店舗別出荷入力]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $requestData, $pagingData);
            $enableAddMeisai = Tjf210Define::enableAddMeisai($requestData);
            if ($pagingData->total > 0 || $enableAddMeisai) {
                //・明細ヘッダー用の情報を取得
                $requestData += ['kigyoTenpo' => $this->getKigyoTenpo(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
                $meisaiHeaderData = $dao->selectMeisaiHeaderData($createDateTime, $requestData, $enableAddMeisai);
                if ($pagingData->total > 0 || $meisaiHeaderData['明細追加可否']) {
                    if ($requestData['criteriaKubun'] === Tjf210Define::CRITERIA_KUBUN_SHOKUZAI && $pagingData->total === 0) {
                        $meisaiHeaderData += $dao->selectShokuzaiNameForGroupHeader($requestData);
                    }
                    $resultCode = CODE_SUCCESSFUL;
                } else {
                    $resultCode = CODE_NO_RECORD;
                }
            } else {
                $resultCode = CODE_NO_RECORD;
            }
        } catch (AspitRecordLimitOverException $e) {
            $this->logger->error('Tjf210Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = CODE_SEARCHED_RECORD_LIMIT_OVER;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tjf210Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData', 'meisaiHeaderData'));

        $this->logger->debug('Tjf210Controller->loadMeisai：明細画面HTML読み込み処理：END：' . $resultCode);
    }

    /**
     * 抽出条件デフォルト値配列
     *
     * @return array 抽出条件デフォルト値配列
     */
    private static function getCriteriaDefault(): array
    {
        return [
            'createDateTime'                  => '',
            'criteriaKubun'                   => Tjf210Define::CRITERIA_KUBUN_SHOKUZAI,
            'perShiwakeGroup'                 => '',
            'perLocation'                     => '',
            'perDaibunrui'                    => '',
            'perDenpyoNo'                     => '',
            'perDate'                         => '',
            'dateKubun'                       => Tjf210Define::DATE_KUBUN_NOUHIN,
            'dateMethod'                      => CodeMethod::VALUE,
            'targetDateFrom'                  => '',
            'targetDateTo'                    => '',
            'eigyosho'                        => '',
            'deliveryRouteGroup'              => '',
            'deliveryRoute'                   => '',
            'shiwakeGroup'                    => '',
            'location'                        => '',
            'kigyo'                           => '0',
            'daibunrui'                       => '0',
            'chubunrui'                       => '0',
            'shiiresakiShokuzai'              => '',
            'shokuzaiCodeFrom'                => '',
            'shokuzaiCodeTo'                  => '',
            'shokuzaiCodeList'                => '',
            'shokuzaiCodeMethod'              => CodeMethod::VALUE,
            'shokuzaiName'                    => '',
            'kikaku'                          => '',
            'futeikan'                        => '',
            'denpyoMeisaiInputTargetRequired' => '',
            'denpyoMeisaiInputTargetOptional' => '',
            'tenpo'                           => '0',
            'bumon'                           => '0',
            'kamoku'                          => '0',
            'shiiresakiDeliveryPattern'       => '',
            'denpyoNoKubun'                   => UserType::HONBU,
            'denpyoNoFrom'                    => '',
            'denpyoNoTo'                      => '',
            'denpyoNoList'                    => '',
            'denpyoNoMethod'                  => CodeMethod::VALUE,
            'shukkaFixedFilter'               => Tjf210Define::SHUKKA_FIXED_FILTER_ALL,
            'remarks'                         => '',
            'toggleModifyTanka'               => 0,
            'addCount'                        => 0,
        ];
    }

    /**
     * 明細追加用の食材情報取得処理。
     *
     * URL:/ASPIT_BASE/food/juchu/tjf210/getShokuzaiInfoForAddMeisai で呼ばれる。
     */
    public function getShokuzaiInfoForAddMeisai()
    {
        $this->logger->operation('明細追加用の食材情報取得処理');
        $this->logger->debug('Tjf210Controller->getShokuzaiInfoForAddMeisai：明細追加用の食材情報取得処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + ['kigyoCode' => '0', 'tenpoCode' => '0', 'shokuzaiCode' => '', 'targetDate' => ''];
        $dao = new Tjf210Dao($this);
        $shokuzaiInfo = [];

        try {
            //・明細追加用の食材情報取得
            $shokuzaiInfo = $dao->selectShokuzaiInfoForAddMeisai($requestData);
            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitException $e) {
            $this->logger->error('Tjf210Controller->getShokuzaiInfoForAddMeisai：明細追加用の食材情報取得処理エラー', $e);
            $resultCode = $e->getCode();
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'shokuzaiInfo'));
    }

    /**
     * 元の単価に戻す。
     *
     * URL:/ASPIT_BASE/food/juchu/tjf210/updateToDefaultTanka で呼ばれる。
     */
    public function updateToDefaultTanka()
    {
        $this->logger->operation('元の単価に戻す');
        $this->logger->debug('Tjf210Controller->updateToDefaultTanka：元の単価に戻す' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tjf210Dao($this);
        $createDateTime = $this->request->getData('createDateTime');

        //・更新処理
        try {
            //・ワークデータ更新
            $this->logger->debug('Tjf210Controller->updateToDefaultTanka：[WJ_食材別店舗別出荷入力]元の単価に戻す更新');
            $dao->updateToDefaultTanka($createDateTime);

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
        } catch (AspitException $e) {
            $this->logger->error('Tjf210Controller->updateToDefaultTanka：元の単価に戻すエラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * マスタ単価反映（全ページ）。
     *
     * URL:/ASPIT_BASE/food/juchu/tjf210/updateToMasterTanka で呼ばれる。
     */
    public function updateToMasterTanka()
    {
        $this->logger->operation('マスタ単価反映（全ページ）');
        $this->logger->debug('Tjf210Controller->updateToMasterTanka：マスタ単価反映（全ページ）' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tjf210Dao($this);
        $createDateTime = $this->request->getData('createDateTime');

        //・更新処理
        try {
            //・ワークデータ更新
            $this->logger->debug('Tjf210Controller->updateToMasterTanka：[WJ_食材別店舗別出荷入力]マスタ単価反映更新');
            $dao->updateToMasterTanka($createDateTime);

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
        } catch (AspitException $e) {
            $this->logger->error('Tjf210Controller->updateToMasterTanka：マスタ単価反映（全ページ）エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 明細備考更新（全ページ）。
     *
     * URL:/ASPIT_BASE/food/juchu/tjf210/updateRemarks で呼ばれる。
     */
    public function updateRemarks()
    {
        $this->logger->operation('明細備考更新（全ページ）');
        $this->logger->debug('Tjf210Controller->updateRemarks：明細備考更新（全ページ）' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tjf210Dao($this);
        $createDateTime = $this->request->getData('createDateTime');
        $meisaiRemarks = $this->request->getData('meisaiRemarks');

        //・更新処理
        try {
            //・ワークデータ更新
            $this->logger->debug('Tjf210Controller->updateRemarks：[WJ_食材別店舗別出荷入力]明細備考更新');
            $dao->updateRemarks($createDateTime, $meisaiRemarks);

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
        } catch (AspitException $e) {
            $this->logger->error('Tjf210Controller->updateRemarks：明細備考更新（全ページ）エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/juchu/tjf210/kickExeUpdate で呼ばれる。
     */
    public function kickExeUpdate()
    {
        $this->logger->operation('更新処理');
        $this->logger->debug('Tjf210Controller->kickExeUpdate：更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + self::getCriteriaDefault();
        $createDateTime = $requestData['createDateTime'];
        $kigyoCode = $requestData['kigyo'];
        $dao = new Tjf210Dao($this);
        $shoriId = '';
        $batchId = '';

        try {
            //・ワークデータ更新
            $this->logger->debug('Tjf210Controller->loadMeisai：[WJ_食材別店舗別出荷入力]ワークデータ更新');
            $dao->updateWorkByRequestData($createDateTime, $requestData);

            //トランザクション処理
            $shoriId = $this->transaction(function () use ($dao, $createDateTime) {
                //バッチ実行経過ログテーブルに保存
                $shoriId = $dao->insertBatchProgressLog($createDateTime, $this->getProgramId());
                return $shoriId;
            }, $dao->getConnectionNo());

            //・食材別出荷入力バッチを起動： TJP420/TJP420.exe "処理ID" "処理対象企業CD"
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'TJP420' . DS . "TJP420.exe {$shoriId} {$kigyoCode}";
            $this->logger->debug('Tjf210Controller->kickExeUpdate：食材別出荷入力バッチ起動：' . $command);
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];
            if ($batchId === '') {
                $resultCode = $result['resultCode'];
                $resultMessage = $result['resultMessage'];
            } else {
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = '';
            }
            if ($resultCode !== CODE_SUCCESSFUL) {
                //バッチエラー時、ログから削除
                $dao->deleteBatchProgressLog($shoriId);
            }

        } catch (AspitException $e) {
            $this->logger->error('Tjf210Controller->kickExeUpdate：Exe起動処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId'));
    }

    /**
     * 更新待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/juchu/tjf210/waitUpdate で呼ばれる。
     */
    public function waitUpdate()
    {
        $this->logger->operation('更新待ち合わせ処理');
        $this->logger->debug('Tjf210Controller->waitUpdate：更新待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'batchId' => '',
            'shoriId' => '',
        ];
        $batchId = $requestData['batchId'];
        $shoriId = $requestData['shoriId'];
        $dao = new Tjf210Dao($this);

        //・バッチ
        $batchStatus = $this->selectBatchStatus($batchId);
        $resultCode = $batchStatus['resultCode'];
        $resultMessage = $batchStatus['resultMessage'];

        try {
            switch ($resultCode) {
                case CODE_SUCCESSFUL:
                case CODE_PROCESSING:
                    $resultCode = CODE_SUCCESSFUL;
                    //・処理IDをもとに処理ステータスを取得
                    $status = $dao->selectBatchProgressStatus($shoriId);
                    break;
                default:
                    //・バッチ起動時に異常終了
                    $status = LStatusCode::NG;
                    //・バッチ実行経過ログテーブルの[処理ｽﾃｰﾀｽ]を999(異常終了)に更新
                    $dao->updateBatchProgressLogStatus_ProcessingToFailed($shoriId);
                    break;
            }

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tjf210Controller->waitUpdate：更新待ち合わせ処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = LStatusCode::NG;
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'status'));
    }

    /**
     * 実行履歴レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/juchu/tjf210/loadHistoryLayer で呼ばれる。
     */
    public function loadHistoryLayer()
    {
        $this->logger->operation('実行履歴レイヤHTML読み込み処理');
        $this->logger->debug('Tjf210Controller->loadHistoryLayer：実行履歴レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tjf210Dao($this);
        $limitCount = Tjf210Controller::EXECUTE_HISTORY_LIMIT_COUNT;
        $openTimestamp = date_create_immutable('now')->getTimestamp();
        $existsProcessing = false;

        try {
            //・バッチ実行経過ログテーブルのレコード取得
            $this->logger->debug('Tjf210Controller->loadHistoryLayer：バッチ実行経過ログテーブルのレコード取得');
            $executeLogList = $dao->selectBatchProgressHistory($this->getFCMode(), $limitCount);

            //・現在日時から１時間以内に開始された処理中レコードの有無を判定する
            $borderTimestamp = date_create_immutable('now -1 hour')->getTimestamp();
            foreach ($executeLogList as $executeLog) {
                if ($executeLog['処理ｽﾃｰﾀｽ'] < LStatusCode::SUCCESSFUL && $borderTimestamp < strtotime($executeLog['実行日時'])) {
                    $existsProcessing = true;
                    break;
                }
            }

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tjf210Controller->loadHistoryLayer：実行履歴レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'executeLogList', 'existsProcessing', 'openTimestamp', 'limitCount'));
    }

    /**
     * 指定ファイルのダウンロード。
     *
     * URL:/ASPIT_BASE/food/xxx01sample/spl020/downloadFile で呼ばれる。
     *
     * @return Response|null ダウンロードレスポンス
     */
    public function downloadFile()
    {
        $this->logger->operation('指定ファイルのダウンロード');
        $this->logger->debug('Tjf210Controller->downloadFile：指定ファイルのダウンロード' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'sourceType' => '',
            'shoriId'    => '',
        ];
        $sourceType = $requestData['sourceType'];
        $shoriId = $requestData['shoriId'];
        $dao = new Tjf210Dao($this);

        try {
            //・処理IDをもとにファイル名・保存先ファイルパスを取得
            switch ($sourceType) {
                case 'execute':
                    list($fileName, $filePath) = $dao->selectBatchProgressErrorFileInfo($shoriId, $this->getFCMode());
                    break;
                default:
                    throw new AspitUnexpectedException();
            }

            $file = new File($filePath);
            if (!$file->exists()) {
                $this->logger->error('Tjf210Controller->downloadFile：ダウンロード失敗：ファイルが見つからないかアクセスできません：' . $filePath);
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            }

            //・ダウンロード処理（※ファイル名はRFC 3986 に基づき URL エンコード）
            $response = $this->response->withFile($filePath, ['download' => true, 'name' => rawurlencode($fileName)]);
            // レスポンスオブジェクトを返すとコントローラーがビューの描画を中止します
            return $response;
        } catch (AspitException $e) {
            $this->logger->error('Tjf210Controller->downloadFile：ダウンロード失敗：', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        } catch (Exception $e) {
            $this->logger->error('Tjf210Controller->downloadFile：ダウンロード失敗：' . strval($e));
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        }
    }

    /**
     * 店舗部門選択レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/juchu/tjf210/loadLayerChoiceTenpoBumon で呼ばれる。
     */
    public function loadLayerChoiceTenpoBumon()
    {
        $this->logger->operation('店舗部門選択レイヤHTML読み込み処理');
        $this->logger->debug('Tjf210Controller->loadLayerChoiceTenpoBumon：店舗部門選択レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tjf210Dao($this);
        $requestData = $this->request->getData();
        $requestData += [
            'kigyoCode'      => '0',
            'tenpoCode'      => '0',
            'bumonCode'      => '0',
            'shokuzaiCode'   => '',
            'targetDateFrom' => '',
        ];

        try {
            //・部門の有無取得
            $existsBumon = $dao->selectExistBumon($requestData['kigyoCode'], $requestData['tenpoCode'], $requestData['targetDateFrom']);

            if ($requestData['tenpoCode']) {
                if ($existsBumon) {
                    $template = 'load_layer_choice_bumon';
                } else {
                    $template = '';
                }
            } else {
                if ($existsBumon) {
                    $template = 'load_layer_choice_tenpo_bumon';
                } else {
                    $template = 'load_layer_choice_tenpo';
                }
            }
            if ($template) {
                //・ctpファイルを指定
                $this->viewBuilder()->setTemplate($template);
                $resultCode = CODE_SUCCESSFUL;
            } else {
                $resultCode = CODE_NO_RECORD;
            }

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tjf210Controller->loadLayerChoiceTenpoBumon：店舗部門選択レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData'));
    }

    /**
     * 店舗部門選択レイヤ明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/juchu/tjf210/loadChoiceTenpoBumonMeisai で呼ばれる。
     */
    public function loadChoiceTenpoBumonMeisai()
    {
        $this->logger->operation('店舗部門選択レイヤ明細画面HTML読み込み処理');
        $this->logger->debug('Tjf210Controller->loadChoiceTenpoBumonMeisai：店舗部門選択レイヤ明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + ['limit' => '', 'page' => '1', 'pageLimit' => '10', 'choice' => '', 'fixOnly' => 'false', 'addedTenpoBumonList' => ''];
        $dao = new Tjf210Dao($this);
        $pagingData = new PagingItem();

        try {
            if (!($requestData['limit'])) {
                //初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            switch ($requestData['choice']) {
                case 'bumon':
                    $pagingData = $dao->selectPageData_Bumon($requestData, $pagingData);
                    break;
                case 'tenpo':
                    $pagingData = $dao->selectPageData_Tenpo($requestData, $pagingData);
                    break;
                case 'tenpo_bumon':
                    $pagingData = $dao->selectPageData_TenpoBumon($requestData, $pagingData);
                    break;
                default:
                    throw new AspitArgumentException($requestData['choice']);
            }
            $this->logger->debug('Tjf210Controller->loadChoiceTenpoBumonMeisai：pagingData：' . $pagingData->total);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitException $e) {
            $this->logger->error('Tjf210Controller->loadChoiceTenpoBumonMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        if ($resultCode === CODE_SUCCESSFUL) {
            //・ctpファイルを指定
            $this->viewBuilder()->setTemplate('load_choice_' . $requestData['choice'] . '_meisai');
            //・画面固有View変数の初期化
            $this->set(compact('resultCode', 'requestData', 'pagingData'));
        } else {
            $resultMessage = $this->getMessage($resultCode);
            //・ctpファイルを指定
            $this->viewBuilder()->setTemplate('load_choice_error');
            //・画面固有View変数の初期化
            $this->set(compact('resultCode', 'resultMessage'));
        }
    }

    //region 画面の仕様に合わせて実装が必要な４メソッド

    /**
     * 企業店舗選択の返却。
     *
     * ※M_店舗仕入先選択とM_仕入先営業所設定を参照([M_企業仕入先]必須)。
     *
     * @return string 企業店舗選択。
     * @see BaseAspitFoodController
     */
    public function getKigyoTenpo(): string
    {
        return KigyoTenpoSelection::TENPO_SHIIRE_SELECTION_SHIIRE_EIGYOSHO_WITH_KIGYO_SHIIRESAKI;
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
