<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Dao\Food\Master\ShokuzaiRuleMasterDao;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\KigyoTenpoSelection;
use App\Common\Enum\Food\Master\ShokuzaiMasterShoriMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\Food\Master\ShokuzaiRuleMaster;
use App\Common\Item\Food\Master\ShoriPhase;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmf212Dao;


/**
 * 「店舗毎単価設定（仕入先食材マスタ）」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmf212/ と対応。
 *
 * @category Controller
 * @version  Rev 23.6.20  V2A9-488 トーホー様買掛システム（1次フェーズ） 新規作成 by 川村
 * @version  Rev 24.2.6   V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） by 川村
 */
class Tmf212Controller extends BaseAspitMasterController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '24.2.6';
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
        //画面利用可否チェックは不要
        $this->AspitAuth->disableAuthorizeValidator();
        //ポップアップ画面
        $this->setIsPopup();
    }


    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/master/tmf212/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tmf212Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(13062, 3);
            //・変数初期化処理
            $dao = new Tmf212Dao($this);
            //検索初期値
            $pageLimit = self::PAGE_LIMIT_DEFAULT;

            $requestData = $this->request->getData();
            $requestData += [
                'minYear' => DateTimeUtility::MIN_YEAR,
                'maxYear' => DateTimeUtility::MAX_YEAR,
            ];
            //Tmf210からの引継ぎ
            $requestData += [
                'shoriMode'              => ShokuzaiMasterShoriMode::INSERT,
                'shoriPhase'             => ShoriPhase::INPUT_PHASE,
                'shokuzaiId'             => '0',
                'shiiresakiShokuzaiCode' => '',
                'shiiresakiShokuzaiName' => '',
                'kigyoCode'              => '0',
                'applyStartDate'         => date_create_immutable()->format(DateTimeUtility::DATE),
                'applyEndDate'           => '',
                'isChoai'                => $this->isChoai(),
            ];
            // Tmf210の処理フェーズを引き回す
            $isUpdateMode = $this->isUpdateMode($requestData);
            $isInputPhase = $this->isInputPhase($requestData);

            //・食材の仕入先CD取得
            $requestData['workShiiresakiCode'] = $dao->selectShiiresakiCode($requestData);

            //・設定リストの取得
            $settingList = $dao->selectSettingList($requestData);

            //・利用可能チェック
            if ($settingList['店舗毎単価使用区分'] !== '1') {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', 'ご指定の企業では店舗毎の単価設定はできません。');
                return;
            }

            //・登録対象食材情報の取得
            $shokuzaiInfo = $dao->selectShokuzaiInfo($requestData);

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tmf212', 'loadMeisai');
            $this->addJsUrlParameter('URL_UPDATE_RECORDS', 'tmf212', 'updateRecords');
            $this->addJsUrlParameter('URL_UPDATE_WORK_RECORDS', 'tmf212', 'updateWorkRecords');
            $this->addJsNumberParameter('MIN_YEAR', $requestData['minYear']);
            $this->addJsNumberParameter('MAX_YEAR', $requestData['maxYear']);
            $this->addJsBoolParameter('IS_INPUT_PHASE', $isInputPhase);
            $this->addJsBoolParameter('IS_AUTO_REFLECT_TENPO_TANKA', $settingList['店舗単価強制自動反映区分'] === '1');

            //・画面固有View変数の初期化
            $this->set(compact('requestData', 'isUpdateMode', 'isInputPhase', 'pageLimit', 'shokuzaiInfo'));
        } catch (AspitException $e) {
            $this->logger->error('Tmf212Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf212/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tmf212Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tmf212Dao($this);
        $pagingData = new PagingItem();
        $shokuzaiRule = new ShokuzaiRuleMaster([]);

        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'tenpoKubun'     => $this->getTenpoKubun(),
            'baseDate'       => $this->getBaseDate(),
            'kigyoTenpo'     => $this->getKigyoTenpo(),
        ];
        $createDateTime = $requestData['createDateTime'];
        // Tmf210の処理フェーズを引き回す
        $isUpdateMode = $this->isUpdateMode($requestData);
        $isInputPhase = $this->isInputPhase($requestData);

        try {
            //食材登録ﾙｰﾙの取得
            $ShokuzaiRuleMasterDao = new ShokuzaiRuleMasterDao($this);
            $shokuzaiRule = $ShokuzaiRuleMasterDao->selectShokuzaiRuleMaster($requestData['kigyoCode'], $requestData['workShiiresakiCode']);

            if ($createDateTime === '') {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME_MS);
                $requestData['createDateTime'] = $createDateTime;

                //・ワークデータを登録
                $this->logger->debug('Tmf212Controller->loadMeisai：[WM_業者企業食材_店舗毎_一時保存]ワークデータ登録');
                $dao->insertWorkTable($createDateTime, $requestData, $isInputPhase);

                //・初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //・ワークデータ更新
                if ($isInputPhase) {
                    $this->logger->debug('Tmf212Controller->loadMeisai：[WM_業者企業食材_店舗毎_一時保存]ワークデータ更新');
                    $dao->updateWorkByRequestData($createDateTime, $requestData);
                }

                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            //・ワークデータのレコードを取得
            $this->logger->debug('Tmf212Controller->loadMeisai：[WM_業者企業食材_店舗毎_一時保存]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData, $requestData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmf212Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        // 明細画面を切替える
        $this->viewBuilder()->setTemplate($isInputPhase ? 'load_meisai' : 'load_meisai_confirm');

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'shokuzaiRule', 'isUpdateMode', 'isInputPhase', 'pagingData'));
    }

    /**
     * 全明細一括反映処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf212/updateWorkRecords で呼ばれる。
     */
    public function updateWorkRecords()
    {
        $this->logger->operation('全明細一括反映処理');
        $this->logger->debug('Tmf212Controller->updateWorkRecords：全明細一括反映処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmf212Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        try {
            //・ワークデータ更新
            $this->logger->debug('Tmf212Controller->updateWorkRecords：[WM_業者企業食材_店舗毎_一時保存]ワークデータ全明細一括反映');
            $dao->updateWorkWhereAllByRequestData($createDateTime, $requestData);

            $this->logger->debug('Tmf212Controller->updateWorkRecords：更新処理成功');
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '全明細一括反映処理が完了しました。';
        } catch (AspitException $e) {
            $this->logger->error('Tmf212Controller->updateRecords：更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf212/updateRecords で呼ばれる。
     */
    public function updateRecords()
    {
        $this->logger->operation('更新処理');
        $this->logger->debug('Tmf212Controller->updateRecords：更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmf212Dao($this);

        //・更新処理
        try {
            //・[WM_業者企業食材_店舗毎_一時保存]ワークデータ更新
            $this->logger->debug('Tmf212Controller->updateRecords：[WM_業者企業食材_店舗毎_一時保存]ワークデータ更新');
            $dao->updateWorkByRequestData($requestData['createDateTime'], $requestData);

            if ($requestData['isChoai']) {
                $settingList = $dao->selectSettingList($requestData);
                // M_業者企業食材取得
                $masterData = $dao->selectGyoshaKigyoShokuzai((int)$requestData['shokuzaiId']);
                $approveStatus = $masterData['承認ステータス'];
                // 自動承認フラグ取得
                $isAutoApprove = $dao->isAutoApprove($approveStatus, $settingList['食材自動承認区分']);

                if ($isAutoApprove && $masterData['企業食材CD'] === '') {
                    $this->logger->debug('Tmf212Controller->updateRecords：更新処理エラー');
                    $resultCode = CODE_UPDATE_FAILED;
                    $resultMessage = '未承認のため更新できません。';
                } else {
                    //・[M_業者企業食材_店舗毎]データ登録
                    $this->logger->debug('Tmf212Controller->updateRecords：[M_業者企業食材_店舗毎]データ更新');
                    $result = $this->transaction(function () use ($dao, $requestData, $settingList, $approveStatus, $isAutoApprove) {
                        return $dao->updateRecordsByWork($requestData, $settingList, $approveStatus, $isAutoApprove);
                    });

                    $this->logger->debug('Tmf212Controller->updateRecords：更新処理成功');
                    $resultCode = CODE_SUCCESSFUL;
                    $resultMessage = $this->getMessage($result ? CODE_UPDATE_SUCCESSFUL : CODE_UPDATE_NO_RECORD);
                }
            } else {
                //・[WM_業者企業食材_店舗毎_対象店舗]ワークデータ登録
                $this->logger->debug('Tmf212Controller->updateRecords：[WM_業者企業食材_店舗毎_対象店舗]ワークデータ更新');
                $dao->insertTargetWorkTable($requestData);

                $this->logger->debug('Tmf212Controller->updateRecords：更新処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            }
        } catch (AspitException $e) {
            $this->logger->error('Tmf212Controller->updateRecords：更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    //region privateメソッド

    /**
     * 更新モード判定
     *
     * ・登録モード or 更新モード を判定する。
     *     - 登録モード：新規食材の登録
     *     - 更新モード：既存食材の更新
     * ・元画面の "モード" に合わせて、当画面も同じモードとして表示させる。
     * ・以下のパラメータよりモードを確定する。
     *     - shoriMode：TMF210より引継ぎ
     *
     * ・帳合仕入先ユーザの場合、更新モード固定。
     *
     * @param array $requestData 引継ぎ値
     * @return bool 更新系の処理モードの場合true
     */
    private function isUpdateMode(array $requestData): bool
    {
        if ($requestData['isChoai']) {
            return true;
        }
        switch ($requestData['shoriMode']) {
            case ShokuzaiMasterShoriMode::UPDATE_SHOKUZAI:
            case ShokuzaiMasterShoriMode::UPDATE_WITH_SOFT_MERIT:
            case ShokuzaiMasterShoriMode::COMPLETE:
                return true;
            default:
                return false;
        }
    }

    /**
     * 入力フェーズ判定
     *
     * ・入力フェーズ or 確認フェーズ を判定する。
     *     - 入力フェーズ：登録内容が変更可能
     *     - 確認フェーズ：登録内容の確認のみ
     * ・元画面の "フェーズ" に合わせて、当画面も同じフェーズとして表示させる。
     * ・以下のパラメータよりフェーズを確定する。
     *     - shoriPhase：TMF210より引継ぎ
     *
     * ・帳合仕入先ユーザの場合、入力フェーズ固定。
     *
     * @param array $requestData 引継ぎ値
     * @return bool 入力フェーズの場合true
     */
    private function isInputPhase(array $requestData): bool
    {
        if ($requestData['isChoai']) {
            return true;
        }
        switch ($requestData['shoriPhase']) {
            case ShoriPhase::INPUT_PHASE:
                return true;
            default:
                return false;
        }
    }
    //endregion


    //region 画面の仕様に合わせて実装が必要な４メソッド

    /**
     * 企業店舗選択の返却。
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
