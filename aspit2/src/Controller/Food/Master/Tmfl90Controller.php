<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\KigyoTenpoSelection;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmfl90Dao;


/**
 * 「セキュリティ設定（画面使用権限管理）」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmfl90/ と対応。
 *
 * @category Controller
 * @version  Rev 19.3.20  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 吉村み
 */
class Tmfl90Controller extends BaseAspitMasterController
{
    /** 画面Revision。 */
    const REVISION = '19.3.20_';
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
        $this->AspitAuth->disableSmartphone();
        if ($this->isPopupRequest()) {
            //「popup=1」が指定された場合、ポップアップ画面として扱う
            $this->setIsPopup();
        }
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfl90/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->operation('「セキュリティ設定」画面初期表示');
        $this->logger->debug('Tmfl90Controller->index：検索画面');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(13072, 0);
        //・変数初期化処理
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $searchFormData = [
            'pageLimit' => self::PAGE_LIMIT_DEFAULT,
        ];

        //・必須マスタ存在チェック
        $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
        if ($this->getFCMode() === FcMode::FC_SEE || $this->getFCMode() === FcMode::FC_SER) {
            //企業リストの存在チェック
            $selectboxKigyoDao = new SelectboxKigyoDao($this);
            if (!$selectboxKigyoDao->selectExistList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
                return;
            }
        }
        //店舗リストの存在チェック
        $selectboxTenpoDao = new SelectboxTenpoDao($this);
        if (!$selectboxTenpoDao->selectExistList($criteria)) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
            return;
        }
        //[MNT_画面使用権限_画面一覧]の存在チェック
        $dao = new Tmfl90Dao($this);
        $existScreenListData = $dao->selectExistScreenListData();
        if (!$existScreenListData) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_DB_ERROR));
            return;
        }

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tmfl90', 'loadMeisai');
        $this->addJsUrlParameter('URL_LOAD_LAYER_PROGRAM_SETTING', 'tmfl90', 'loadLayerProgramSetting');
        $this->addJsUrlParameter('URL_UPDATE_PASSWORD', 'tmfl90', 'updatePassword');
        $this->addJsUrlParameter('URL_UPDATE_PROGRAM_SETTING', 'tmfl90', 'updateProgramSetting');

        //・画面固有View変数の初期化
        $this->set(compact('searchFormData'));
    }

    /**
     * 明細表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfl90/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細表示処理');
        $this->logger->debug('Tmfl90Controller->loadMeisai：明細表示処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'createDateTime' => '',
                'kigyo'          => 0,
                'tenpo'          => ['0'],
                'tenpoCodeFrom'  => 0,
                'tenpoCodeTo'    => 9999,
                'tenpoKubun'     => $this->getTenpoKubun(),
                'baseDate'       => $this->getBaseDate(),
                'kigyoTenpo'     => KigyoTenpoSelection::KIGYO_SELECTION,
            ];
        $dao = new Tmfl90Dao($this);
        $pagingData = new PagingItem();

        //SQL用に文字列を配列にする
        if (!is_array($meisaiFormData['tenpo'])) {
            $meisaiFormData['tenpo'] = explode(',', $meisaiFormData['tenpo']);
        }
        try {
            if ($meisaiFormData['createDateTime'] === '') {
                $meisaiFormData['createDateTime'] = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME_MS);
                //初回は１ページ目を表示
                $pagingData->limit = (int)$meisaiFormData['pageLimit'];
                $pagingData->page = 1;
                //[WM_画面使用権限_パスワード]削除処理
                $this->logger->debug('Tmfl90Controller->loadMeisai：[WM_画面使用権限_パスワード]削除処理');
                $dao->deleteWorkPasswordDataList($meisaiFormData['createDateTime']);
                //[WM_画面使用権限_パスワード]登録処理
                $this->logger->debug('Tmfl90Controller->loadMeisai：[WM_画面使用権限_パスワード]登録処理');
                $dao->insertWorkPasswordDataList($meisaiFormData);
                //[WM_画面使用権限_店舗画面管理]削除処理
                $this->logger->debug('Tmfl90Controller->loadMeisai：[WM_画面使用権限_店舗画面管理]削除処理');
                $dao->deleteWorkPasswordKanri_tenpo($meisaiFormData['createDateTime']);
                //[WM_画面使用権限_店舗画面管理]登録処理
                $this->logger->debug('Tmfl90Controller->loadMeisai：[WM_画面使用権限_店舗画面管理]登録処理');
                $dao->insertWorkPasswordKanri_tenpo($meisaiFormData);
            } else {
                //指定ページへのページネーション
                $pagingData->limit = (int)$meisaiFormData['limit'];
                $pagingData->page = (int)$meisaiFormData['page'];
                //[WM_画面使用権限_パスワード]更新処理
                $this->logger->debug('Tmfl90Controller->loadMeisai：[WM_画面使用権限_パスワード]更新処理');
                for ($i = 0; $i < (int)$meisaiFormData['detailCount']; $i++) {
                    $dao->updateWorkPasswordDataList($meisaiFormData['kigyoCode_' . $i], $meisaiFormData['tenpoCode_' . $i], $meisaiFormData['password_' . $i], $meisaiFormData['createDateTime']);
                }
            }
            //[WM_画面使用権限_パスワード]取得処理
            $this->logger->debug('Tmfl90Controller->loadMeisai：[WM_画面使用権限_パスワード]取得処理');
            $pagingData = $dao->selectWorkPasswordDataList($pagingData, $meisaiFormData['createDateTime']);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }
        //hidden値用に配列を文字列にする
        if (is_array($meisaiFormData['tenpo'])) {
            $meisaiFormData['tenpo'] = implode(',', $meisaiFormData['tenpo']);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'pagingData', 'meisaiFormData'));
    }

    /**
     * 機能設定レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm10/loadLayerProgramSetting で呼ばれる。
     */
    public function loadLayerProgramSetting()
    {
        $this->logger->operation('機能設定レイヤ表示処理');
        $this->logger->debug('Tmfl90Controller->loadLayerProgramSetting：機能設定レイヤ表示処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmfl90Dao($this);
        $resultCode = CODE_SUCCESSFUL;
        try {
            //機能設定データ取得処理
            $this->logger->debug('Tmfl90Controller->loadLayerProgramSetting：機能設定データ取得処理');
            $tempProgramSettingDataList = $dao->selectProgramSettingDataList($requestData);
            $programSettingDataList = [];
            $idx = 0;
            foreach ($tempProgramSettingDataList as $tempProgramSettingData) {
                if ($tempProgramSettingData['ヘッダーフラグ']) {
                    //機能グループ名
                    $programSettingDataList[$idx]['ヘッダーフラグ'] = $tempProgramSettingData['ヘッダーフラグ'];
                    $programSettingDataList[$idx]['設定_奇数'] = $tempProgramSettingData['設定'];
                    $programSettingDataList[$idx]['機能名_奇数'] = $tempProgramSettingData['機能名'];
                    $programSettingDataList[$idx]['ProgramId_奇数'] = $tempProgramSettingData['ProgramId'];
                    $programSettingDataList[$idx]['設定_偶数'] = $tempProgramSettingData['設定'];
                    $programSettingDataList[$idx]['機能名_偶数'] = $tempProgramSettingData['機能名'];
                    $programSettingDataList[$idx]['ProgramId_偶数'] = $tempProgramSettingData['ProgramId'];
                    $idx += 1;
                } else {
                    if ($programSettingDataList[$idx - 1]['機能名_偶数'] === '') {
                        //偶数番目のデータ格納
                        $programSettingDataList[$idx - 1]['設定_偶数'] = $tempProgramSettingData['設定'];
                        $programSettingDataList[$idx - 1]['機能名_偶数'] = $tempProgramSettingData['機能名'];
                        $programSettingDataList[$idx - 1]['ProgramId_偶数'] = $tempProgramSettingData['ProgramId'];
                    } else {
                        //奇数番目のデータ格納
                        $programSettingDataList[$idx]['ヘッダーフラグ'] = $tempProgramSettingData['ヘッダーフラグ'];
                        $programSettingDataList[$idx]['設定_奇数'] = $tempProgramSettingData['設定'];
                        $programSettingDataList[$idx]['機能名_奇数'] = $tempProgramSettingData['機能名'];
                        $programSettingDataList[$idx]['ProgramId_奇数'] = $tempProgramSettingData['ProgramId'];
                        $programSettingDataList[$idx]['設定_偶数'] = '';
                        $programSettingDataList[$idx]['機能名_偶数'] = '';
                        $programSettingDataList[$idx]['ProgramId_偶数'] = '';
                        $idx += 1;
                    }
                }
            }
            //店舗共通パスワード設定有無を取得
            $requestData['tenpoCommonSetting'] = current($tempProgramSettingDataList)['店舗共通設定'];
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'programSettingDataList'));
    }

    /**
     * パスワード設定更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfl90/updatePassword で呼ばれる。
     */
    public function updatePassword()
    {
        $this->logger->operation('パスワード設定更新処理');
        $this->logger->debug('Tmfl90Controller->updatePassword：パスワード設定更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmfl90Dao($this);

        //・更新処理
        try {
            //[WM_画面使用権限_パスワード]更新処理
            $this->logger->debug('Tmfl90Controller->loadMeisai：[WM_画面使用権限_パスワード]更新処理');
            for ($i = 0; $i < (int)$requestData['detailCount']; $i++) {
                $dao->updateWorkPasswordDataList($requestData['kigyoCode_' . $i], $requestData['tenpoCode_' . $i], $requestData['password_' . $i], $requestData['createDateTime']);
            }
            $this->transaction(function () use ($dao, $requestData) {
                $dao->updatePassword($requestData);
            }, $dao->getConnectionNo());
            //更新成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tmfl90Controller->updateProgramSetting：パスワード設定更新処理', $e);
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 機能設定更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfl90/updateProgramSetting で呼ばれる。
     */
    public function updateProgramSetting()
    {
        $this->logger->operation('機能設定更新処理');
        $this->logger->debug('Tmfl90Controller->updateProgramSetting：機能設定更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $key = $requestData['key'];
        if (isset($requestData['detailCount'])) {
            //機能設定有りの場合
            $status = '有';
        } else {
            $status = '';
        }
        $dao = new Tmfl90Dao($this);

        //・更新処理
        try {
            $this->transaction(function () use ($dao, $requestData) {
                $dao->updateProgramSetting($requestData);
            }, $dao->getConnectionNo());
            //更新成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL) . '<div class="notice-message-space"></div>機能設定の更新内容は、セキュリティ設定の更新時に本登録されます。';
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tmfl90Controller->updateProgramSetting：機能設定更新処理', $e);
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'key', 'status'));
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
        return TenpoKubun::TENPO_HAISOU;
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
