<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety;

//インポート
use App\Common\Enum\ConnectionNo;
use App\Common\Enum\Food\KigyoTenpoSelection;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\Safety\MasterKeyCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitSafetyController;
use App\Controller\Food\Safety\Dao\Fmf020Dao;
use App\Controller\Food\Safety\Item\Fmf020Define;
use Cake\Event\Event;
use Cake\Filesystem\File;
use Cake\Http\Response;
use Cake\Network\Exception\NotFoundException;


/**
 * 「商品情報登録」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/safety/fmf020/ と対応。
 *
 * @category Controller
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 * @version  Rev 24.5.20  V2A9-1037 Fullstar 、チャットBOT埋め込み対応の件(help-11479) by 阿部
 * @version  Rev 24.6.21  V2A9-1075 食の安心　商品情報登録【ケース（外装）】の反映に関して（help-11831） by 川村
 * @version  Rev 24.9.19  V2A9-1053 チャットボット、Fullstarの画面埋込共通化の改修（s-1332） by 白水
 * @version  Rev 24.10.23 V2A9-1133 食の安心　商品情報登録時の自動変換処理について by 川村
 * @version  Rev 25.1.20  V2A9-1156 食の安心情報サービス機能拡張の件（s-1371） by 川村
 * @version  Rev 25.2.27  V2A9-1156 食の安心情報サービス機能拡張の件（s-1371） by 伊藤
 * @version  Rev 25.6.18  V2A9-1208 FDB連携項目の追加（s-1392） by 川村
 * @version  Rev 25.11.6  V2A9-1265 食の安心PBメーカーの機能強化（s-1442） by 中間
 * @version  Rev 25.11.19  V2A9-1265 食の安心PBメーカーの機能強化（s-1442） by 高柳
 */
class Fmf020Controller extends BaseAspitSafetyController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '25.11.19';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    //endregion

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    /** 表入力レイヤ：区切り文字 */
    const TABLE_INPUT_DELIMITER = '$';
    /** 許可拡張子のリスト（G09、G10、G14、G99) */
    const EXTENSION_LIST_OTHER = ['.jpg', '.png', '.gif', '.eps', '.txt', '.doc', '.xls', '.xlsx', '.ppt', '.pdf', '.lzh', '.zip'];
    /** 許可拡張子のリスト */
    const EXTENSION_LIST = ['.jpg'];
    /** 画像扱い拡張子のリスト。 */
    const IMAGE_TYPE_LIST = ['jpg', 'png', 'gif'];
    /** アップロードファイル上限サイズ(MByte)。 */
    const LIMIT_SIZE_MB = 3;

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
        //本部・店舗はポップアップでのみ遷移可（商品データ照会／企業食材マスタ）
        $workUserType = $this->getAspitSession()->workUserType();
        if ($workUserType === UserType::HONBU || $workUserType === UserType::TENPO) {
            $this->AspitAuth->disableAuthorizeValidator();
        }
        if ($this->isPopupRequest()) {
            $this->setIsPopup();
        }
    }

    /**
     * 初期表示。
     *
     * 引継ぎパラメータについて。
     * ・mode                    : 閲覧機能は更新処理が不可。承認機能は承認処理と却下処理が可能。
     * ・gyoshaCode              : 商品情報に紐づく業者CD
     * ・kigyoCode               : 商品情報に紐づく企業CD（_企業テーブルから参照時）
     * ・makerCode               : 商品情報に紐づくメーカーコード
     * ・makerPrivateCode        : 商品情報に紐づくメーカープライベートコード
     * ・commonShohinCode        : 商品情報に紐づく共通商品コード
     * ・shiiresakiCode          : 食材マスタに紐づく仕入先CD（業者CD）、企業食材マスタ・商品データ照会より引継ぎ
     * ・shiiresakiShokuzaiCode  : 食材マスタに紐づく仕入先食材CD（業者食材CD）、企業食材マスタより引継ぎ
     * ・itfCode                 : ITFコード、企業食材マスタより引継ぎ
     * ・hideQualityFlg          : 品質非公開ﾌﾗｸﾞ、企業用の機能から引き継ぎ
     * ・hidePriceFlg            : 価格非公開ﾌﾗｸﾞ、企業用の機能から引き継ぎ
     * ・approvedRequestId       : 承認依頼ID、承認一覧から引継ぎ
     *
     * URL:/ASPIT_BASE/food/safety/fmf020/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('初期表示');
        $this->logger->debug('Fmf020Controller->index：初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(22010, 0);

            //・変数初期化処理
            $aspitSession = $this->getAspitSession();
            $dao = new Fmf020Dao($this);
            //遷移元画面からの引継情報を取得
            $requestData = $this->request->getData();
            $requestData += [
                'mode'                   => Fmf020Define::MODE_NORMAL,
                'gyoshaCode'             => '0',
                'kigyoCode'              => '0',
                'makerCode'              => '',
                'makerPrivateCode'       => '',
                'commonShohinCode'       => '',
                'shiiresakiCode'         => '0',
                'shiiresakiShokuzaiCode' => '',
                'itfCode'                => '',
                'hideQualityFlg'         => '0',
                'hidePriceFlg'           => '0',
                'approvedRequestId'      => '0',
            ];

            //・食の安心機能の使用区分チェック
            if (!$dao->selectExistFdbUseKubun()) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '食の安心機能を使用しない設定となっています。本画面は利用できません。');
                //画面固有：Fmf020.js の afOnloadOnce() での判定用
                $this->set('resultCode', CODE_DB_ERROR);
                return;
            }

            //・モード毎の事前チェックを実施
            switch ($requestData['mode']) {
                case Fmf020Define::MODE_REFER:
                    //存在チェック
                    if (!$dao->selectExistFdbInfo($requestData)) {
                        $this->viewBuilder()->setTemplate('error');
                        $this->set('resultMessage', 'ご指定の商品は存在しません。');
                        //画面固有：Fmf020.js の afOnloadOnce() での判定用
                        $this->set('resultCode', CODE_DB_ERROR);
                        return;
                    }
                    break;
                case Fmf020Define::MODE_SHONIN:
                    //存在チェック
                    if (!$dao->selectExistFdbDataUnapproved($requestData)) {
                        $this->viewBuilder()->setTemplate('error');
                        $this->set('resultMessage', 'ご指定の商品は存在しません。');
                        //画面固有：Fmf020.js の afOnloadOnce() での判定用
                        $this->set('resultCode', CODE_DB_ERROR);
                        return;
                    }
                    //却下チェック
                    if ($dao->selectExistRejected($requestData)) {
                        $this->viewBuilder()->setTemplate('error');
                        $this->set('resultMessage', 'ご指定の商品は却下済みです。');
                        //画面固有：Fmf020.js の afOnloadOnce() での判定用
                        $this->set('resultCode', CODE_DB_ERROR);
                        return;
                    }
                    //未承認チェック
                    if (!$dao->selectExistUnapproved($requestData)) {
                        $this->viewBuilder()->setTemplate('error');
                        $this->set('resultMessage', 'ご指定の商品は承認済みです。');
                        //画面固有：Fmf020.js の afOnloadOnce() での判定用
                        $this->set('resultCode', CODE_DB_ERROR);
                        return;
                    }
                    break;
                default:
                    break;
            }

            //・モード毎に取得値を変更
            switch ($requestData['mode']) {
                case Fmf020Define::MODE_SHONIN:
                    //・承認機能利用可能チェック
                    $requestData['enableApprove'] = $dao->selectExistApprovedRequestByUser($requestData);
                    //・最新の承認依頼IDの取得
                    $requestData['latestApprovedRequestId'] = $requestData['approvedRequestId'];
                    //・商品情報の存在チェック
                    $requestData['isUpdate'] = $dao->selectExistFdbInfo($requestData);
                    break;
                case Fmf020Define::MODE_REFER:
                    //参照時は、更新モードしかありえない。
                    $requestData['isUpdate'] = true;
                    break;
                default:
                    if ($this->notEmpty($requestData['shiiresakiShokuzaiCode'])) {
                        //・業者食材CDが指定有りの場合、企業食材マスタからの遷移と見なす
                        //業者食材CDを元に、関連付けされている商品情報を取得
                        $relationData = $dao->selectFdbInfoByShokuzaiCode($requestData);
                        $isInsert = (!$this->notEmpty($relationData) || $relationData['kigyoCode'] === '0');
                        $requestData = array_merge($requestData, $relationData);
                    } else {
                        //通常の商品情報登録処理に通す
                        $isInsert = false;
                    }

                    if ($isInsert) {
                        //・関連付けされていない または メーカー仕入先登録商品が関連付けされている場合、新規登録
                        $requestData['isUpdate'] = false;
                    } else {
                        //・最新の承認依頼IDの取得
                        $requestData['latestApprovedRequestId'] = $dao->selectLatestApprovedRequestId($requestData);
                        //・商品情報の存在チェック
                        $requestData['isUpdate'] = $dao->selectExistFdbInfo($requestData);
                    }

                    //・企業ログオンの新規登録である場合、FDB商品情報_企業を登録対象にする。
                    if (!$requestData['isUpdate']) {
                        if ($aspitSession->workUserType() === UserType::HONBU || $aspitSession->workUserType() === UserType::TENPO) {
                            $requestData['kigyoCode'] = $aspitSession->workComCode();
                        }
                    }
                    break;
            }

            //・メーカーログイン判定（なりすましを加味）
            $requestData['isMaker'] = ($dao->selectMakerInfo($requestData['makerCode'])['ﾒｰｶｰﾛｸﾞｵﾝﾌﾗｸﾞ'] === '1');

            //・承認機能利用フラグ
            $requestData['existShoninUseFlg'] = $dao->selectExistShoninUseFlg();

            //・モジュール区分
            $requestData['moduleKubun'] = $dao->selectModuleKubun();

            //・設定リストの取得
            $settingList = $dao->selectSettingList();

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_DATA', 'fmf020', 'loadData');
            $this->addJsUrlParameter('URL_GET_FDB_INFO', 'fmf020', 'getFdbInfo');
            $this->addJsUrlParameter('URL_GET_SHONIN_ROUTE_INFO', 'fmf020', 'getShoninRouteInfo');
            $this->addJsUrlParameter('URL_DELETE_TEMP_RECORD', 'fmf020', 'deleteTempRecord');
            $this->addJsUrlParameter('URL_UPDATE_WORK_RECORD', 'fmf020', 'updateWorkRecord');
            $this->addJsUrlParameter('URL_UPDATE_WORK_RECORDS', 'fmf020', 'updateWorkRecords');
            $this->addJsUrlParameter('URL_WAIT_VALIDATE', 'fmf020', 'waitValidate');
            $this->addJsUrlParameter('URL_DELETE_WORK_RECORD', 'fmf020', 'deleteWorkRecord');
            $this->addJsUrlParameter('URL_UPDATE_WORK_PUBLISH', 'fmf020', 'updateWorkPublish');
            $this->addJsUrlParameter('URL_UPDATE_RECORD', 'fmf020', 'updateRecord');
            $this->addJsUrlParameter('URL_UPDATE_CONFIRM', 'fmf020', 'updateConfirm');
            $this->addJsUrlParameter('URL_UPDATE_TEMPORARY', 'fmf020', 'updateTemporary');
            $this->addJsUrlParameter('URL_DELETE_RECORDS', 'fmf020', 'deleteRecords');
            $this->addJsUrlParameter('URL_UPDATE_PUBLISH', 'fmf020', 'updatePublish');
            $this->addJsUrlParameter('URL_UPDATE_SHONIN', 'fmf020', 'updateShonin');
            $this->addJsUrlParameter('URL_UPDATE_REJECT', 'fmf020', 'updateReject');
            $this->addJsUrlParameter('URL_LOAD_LAYER_IMAGE', 'fmf020', 'loadLayerImage');
            $this->addJsUrlParameter('URL_LOAD_LAYER_TABLE', 'fmf020', 'loadLayerTable');
            $this->addJsUrlParameter('URL_LOAD_LAYER_CHOICE_ITF', 'fmf020', 'loadLayerChoiceItf');
            $this->addJsUrlParameter('URL_LOAD_LAYER_REJECT', 'fmf020', 'loadLayerReject');
            $this->addJsUrlParameter('URL_LOAD_LAYER_OUTPUT', 'fmf020', 'loadLayerOutput');
            $this->addJsUrlParameter('URL_KICK_EXE_DOWNLOAD', 'fmf020', 'kickExeDownload');
            $this->addJsUrlParameter('URL_WAIT_DOWNLOAD', 'fmf020', 'waitDownload');
            //Js側でも判定したい定数
            $this->addJsNumberParameter('MIN_YEAR', DateTimeUtility::MIN_YEAR);
            $this->addJsNumberParameter('MAX_YEAR', DateTimeUtility::MAX_YEAR);
            $this->addJsStringParameter('MODE_NORMAL', Fmf020Define::MODE_NORMAL);
            $this->addJsStringParameter('MODE_SHONIN', Fmf020Define::MODE_SHONIN);
            $this->addJsStringParameter('VIEW_TYPE_REFER', Fmf020Define::VIEW_TYPE_REFER);
            $this->addJsStringParameter('VIEW_TYPE_INPUT', Fmf020Define::VIEW_TYPE_INPUT);
            $this->addJsStringParameter('VIEW_TYPE_CONFIRM', Fmf020Define::VIEW_TYPE_CONFIRM);
            $this->addJsStringParameter('VIEW_TYPE_PUBLISH', Fmf020Define::VIEW_TYPE_PUBLISH);
            $this->addJsStringParameter('MASTER_KEY_CODE_SHOHIN', MasterKeyCode::SHOHIN);
            $this->addJsStringParameter('MASTER_KEY_CODE_ITF', MasterKeyCode::ITF);
            $this->addJsStringParameter('MASTER_KEY_CODE_UCHIWAKE', MasterKeyCode::UCHIWAKE);
            $this->addJsStringParameter('MASTER_KEY_CODE_IMAGE', MasterKeyCode::IMAGE);

            //・画面固有View変数の初期化
            $this->set(compact('requestData', 'settingList'));
        } catch (AspitException $e) {
            $this->logger->error('Fmf020Controller->index：初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
            //画面固有：Fmf020.js の afOnloadOnce() での判定用
            $this->set('resultCode', CODE_DB_ERROR);
        }
    }

    //region FDB情報取得メソッド

    /**
     * FDB情報再表示HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf020/load-data で呼ばれる。
     */
    public function loadData()
    {
        $this->logger->operation('FDB情報再表示HTML読み込み処理');
        $this->logger->debug('Fmf020Controller->loadData：FDB情報再表示HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf020Dao($this);

        $requestData = $this->request->getData();
        $requestData += [
            'viewType'           => '',
            'currentStep'        => 0,
            'command'            => '',
            'createDateTime'     => '',
            'shoninRouteCode'    => '',
            'tableTypeOfRight'   => '',
            'showItfChoiceLayer' => '',
        ];

        //FDB情報アイテムクラス
        $fdbShohin = null;
        $fdbItf = null;
        $fdbUchiwake = null;
        $fdbImage = null;

        //ITFコードリスト、内訳商品のメーカープライベートコードリスト
        $itfCodeList = [];
        $uchiwakeCodeList = [];

        //承認ルート
        $shoninRouteCodeList = [];
        $latestRejectReason = '';

        //承認前、一時保存、公開設定リスト
        $approveList = [];
        $tempList = [];
        $workList = [];
        $publishList = [];

        //TRUEの場合、完了画面でalertの表示と商品情報承認一覧へのリンクを表示
        $shouldShowPbCompleteAlert = false;

        try {
            //・エラー時に結果コードを上書きする
            $resultCode = CODE_SUCCESSFUL;

            //・メーカー情報取得
            $makerInfo = $dao->selectMakerInfo($requestData['makerCode']);

            //・次のVIEWタイプとステップを取得する
            [$nextViewType, $nextStep] = $this->getNextViewType($requestData, $makerInfo);

            //・登録ボタン押下 かつ 遷移先の画面が完了画面 かつ メーカーログオン かつ PBモジュール かつ 承認機能を使用するの場合にTRUE
            $shouldShowPbCompleteAlert = ($nextViewType === Fmf020Define::VIEW_TYPE_COMPLETE
                && $requestData['command'] === 'complete'
                && $this->getAspitSession()->workUserType() === UserType::MAKER
                && $requestData['moduleKubun'] === '2'
                && $dao->selectExistShoninUseFlg());

            //・画面右側：FDB情報の参照元テーブルを特定する。
            //-- 承認モードかつ確認画面 or 更新時かつ入力画面
            if ($requestData['mode'] === Fmf020Define::MODE_SHONIN && $nextViewType === Fmf020Define::VIEW_TYPE_CONFIRM
                || $requestData['isUpdate'] && $nextViewType === Fmf020Define::VIEW_TYPE_INPUT) {
                $requestData['tableTypeOfRight'] = $dao->getFdbTableTypeOfRight($requestData);
            } else {
                //参照無し
                $requestData['tableTypeOfRight'] = '';
            }

            //・一時保存データ読込画面の表示
            if ($nextViewType === Fmf020Define::VIEW_TYPE_TEMP) {
                //-- 承認前データの取得
                $approveList = $dao->selectUnapprovedFdbInfo($requestData, $makerInfo);
                //-- 一時保存データの取得
                $tempList = $dao->selectTMPFdbInfo($requestData, $makerInfo);
                //-- 未更新データの取得
                $workList = $dao->selectWMFdbInfo($requestData, $makerInfo);
            }

            //・入力画面表示時にワークの登録
            if ($nextViewType === Fmf020Define::VIEW_TYPE_INPUT) {
                $createDateTime = $requestData['createDateTime'];
                if ($createDateTime === '') {
                    $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

                    //・トランザクションテーブルの更新
                    $this->transaction(function () use ($dao, $requestData, $makerInfo, $createDateTime) {
                        $dao->insertWorkRecords($requestData, $makerInfo, $createDateTime);
                    }, $dao->getConnectionNo());

                    //・以降はこの作成日時でWMを参照する
                    $requestData['createDateTime'] = $createDateTime;

                    //・[WM_FDB商品情報登録]を取得し、初期値にする
                    $data = $dao->selectWMShohinInfoEntry($requestData);
                    $requestData['shoninRouteCode'] = $data['承認ルートCD'];
                }
            }

            //・参照画面／入力画面／確認画面／完了画面の表示
            if ($nextViewType === Fmf020Define::VIEW_TYPE_REFER
                || $nextViewType === Fmf020Define::VIEW_TYPE_INPUT
                || $nextViewType === Fmf020Define::VIEW_TYPE_CONFIRM
                || $nextViewType === Fmf020Define::VIEW_TYPE_COMPLETE) {

                //・表示項目絞り込み
                $checkList = array_filter(array_keys($requestData), function ($key) {
                    return strpos($key, 'checkFilter_') === 0;
                });
                if (!$this->notEmpty($checkList)) {
                    //初回チェック状態
                    $data = $dao->selectFdbShoninBase();
                    $requestData += [
                        'checkFilter_gyomuBase'    => $data['初期表示_業務用商品_基本'],
                        'checkFilter_gyomuQuality' => $data['初期表示_業務用商品_品質'],
                        'checkFilter_homeBase'     => $data['初期表示_家庭用商品_基本'],
                        'checkFilter_homeQuality'  => $data['初期表示_家庭用商品_品質'],
                        'checkFilter_liquorBase'   => $data['初期表示_酒類_基本'],
                        'checkFilter_required'     => $data['初期表示_必須項目'],
                        'checkFilter_none'         => $data['初期表示_カテゴリーなし'],
                        'checkFilter_pits'         => $data['初期表示_PITS項目'],
                    ];
                }

                //・商品情報用アイテムクラスを取得
                $fdbShohin = $dao->selectFdbInfoItem(MasterKeyCode::SHOHIN, $requestData, $makerInfo);
                //・ITF情報用アイテムクラスを取得
                $fdbItf = $dao->selectFdbInfoItem(MasterKeyCode::ITF, $requestData, $makerInfo);
                //・内訳情報用アイテムクラスを取得
                $fdbUchiwake = $dao->selectFdbInfoItem(MasterKeyCode::UCHIWAKE, $requestData, $makerInfo);
                //・画像情報用アイテムクラスを取得
                $fdbImage = $dao->selectFdbInfoItem(MasterKeyCode::IMAGE, $requestData, $makerInfo);

                //・ITFコードリスト、内訳商品のメーカープライベートコードリスト
                $itfCodeList = $dao->selectItfCodeList($requestData);
                $uchiwakeCodeList = $dao->selectUchiwakeCodeList($requestData);

                //・承認ルートを取得
                if (Fmf020Define::isShowShoninRoute($nextViewType, $requestData['existShoninUseFlg'])) {
                    if ($requestData['mode'] === Fmf020Define::MODE_SHONIN && $nextViewType === Fmf020Define::VIEW_TYPE_CONFIRM) {
                        //・承認モード時は、承認履歴を元に取得
                        $shoninRouteCodeList = $dao->selectShoninRouteList($requestData);
                    } else if ($nextViewType === Fmf020Define::VIEW_TYPE_INPUT) {
                        //・更新時は、M_FDB承認ルートを元に取得
                        $shoninRouteCodeList = $dao->selectShoninRouteListAsNew($requestData);
                    } else {
                        //・承認ルート名称の取得（確認画面などのラベル表示用）
                        $shoninRouteCodeList = $dao->selectShoninRoute($requestData);
                    }
                }

                //・ITFコード選択画面表示判定：業者食材CD有り（食材マスタからの遷移時）
                if ($this->notEmpty($requestData['shiiresakiShokuzaiCode'])) {
                    $requestData['showItfChoiceLayer'] = count($itfCodeList) > 1;
                }
            }

            //・レシピマスタ遷移用の企業食材CD
            if ($nextViewType === Fmf020Define::VIEW_TYPE_REFER && !$this->isTablet()) {
                $requestData['shokuzaiCodeAsRecipe'] = $dao->selectShokuzaiCodeAsRecipe($requestData);
            }

            //・最終承認却下理由の取得
            if ($nextViewType === Fmf020Define::VIEW_TYPE_INPUT || $nextViewType === Fmf020Define::VIEW_TYPE_CONFIRM) {
                $latestRejectReason = $dao->selectLatestRejectReason($requestData);
            }

            //・公開設定画面の表示
            if ($nextViewType === Fmf020Define::VIEW_TYPE_PUBLISH) {
                //・M_企業の抽出条件
                $criteria = [
                    'tenpoKubun' => $this->getTenpoKubun(),
                    'baseDate'   => $this->getBaseDate(),
                    'kigyoTenpo' => $this->getKigyoTenpo(),
                ];
                if (!$requestData['isMaker']) {
                    //メーカー判定でない場合（コマンドボタンからの遷移）、企業選択のみ可能
                    $publishList = $dao->selectFdbPublishListForShiiresaki($requestData, $criteria);
                } else {
                    $publishList = $dao->selectFdbPublishList($requestData, $criteria, $makerInfo);
                }
            }

            //・表示するレイアウトを確定
            $requestData['viewType'] = $nextViewType;
            $requestData['currentStep'] = $nextStep;
            //・固定文言を取得
            $resultMessage = $this->getResultMessage($requestData);
        } catch (AspitException $e) {
            $this->logger->error('Fmf020Controller->loadData：HTML読み込みデータ取得処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $nextViewType = '';
        }

        //・テンプレートの切替
        switch ($nextViewType) {
            case Fmf020Define::VIEW_TYPE_INPUT:
                $this->viewBuilder()->setTemplate('load_data_input');
                break;
            case Fmf020Define::VIEW_TYPE_PUBLISH:
                $this->viewBuilder()->setTemplate('load_data_publish');
                break;
            case Fmf020Define::VIEW_TYPE_TEMP:
                $this->viewBuilder()->setTemplate('load_data_temp');
                break;
            default:
                $this->viewBuilder()->setTemplate('load_data_confirm');
        }

        //・画面固有View変数の初期化
        $this->set(compact(
            'resultCode',
            'resultMessage',
            'requestData',
            'fdbShohin',
            'fdbItf',
            'fdbUchiwake',
            'fdbImage',
            'approveList',
            'tempList',
            'workList',
            'publishList',
            'itfCodeList',
            'uchiwakeCodeList',
            'shoninRouteCodeList',
            'latestRejectReason',
            'shouldShowPbCompleteAlert'
        ));
    }

    /**
     * 次のVIEWタイプ取得処理。
     *
     * ・ステップ：未指定の場合、画面のステップ領域が非表示になります。
     *
     * @param array $requestData 画面からの引継ぎパラメータ
     * @param array $makerInfo   メーカー情報
     * @return array [VIEWタイプ定数, ステップ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function getNextViewType(array $requestData, array $makerInfo): array
    {
        $dao = new Fmf020Dao($this);
        //・引継ぎ値
        $mode = $requestData['mode'];
        $isMaker = $requestData['isMaker'];
        $isUpdate = $requestData['isUpdate'];
        $enableApprove = $requestData['enableApprove'];
        $command = $requestData['command'];

        /**
         * 一時保存読込画面か入力画面を判定し返却する。
         * @return array [VIEWタイプ定数, ステップ]
         * @throws AspitDatabaseException
         * @private
         */
        $_getTempOrInput = function () use ($dao, $requestData, $makerInfo) {
            if ($dao->selectExistWorkFdbInfo($requestData, $makerInfo)) {
                return [Fmf020Define::VIEW_TYPE_TEMP];
            } else {
                return [Fmf020Define::VIEW_TYPE_INPUT, 1];
            }
        };

        //・前画面とコマンドから次の画面を取得
        switch ($requestData['viewType']) {
            case Fmf020Define::VIEW_TYPE_REFER:
                switch ($command) {
                    case 'copy':
                        //-- 複写登録
                        return [Fmf020Define::VIEW_TYPE_INPUT, 1];
                    case 'edit':
                        //-- 内容を修正する
                        return $_getTempOrInput();
                    case 'publish':
                        //-- 公開設定
                        return [Fmf020Define::VIEW_TYPE_PUBLISH];
                    case 'confirm':
                        //-- 確認
                        return [Fmf020Define::VIEW_TYPE_COMPLETE];
                    default:
                        break;
                }
                break;
            case Fmf020Define::VIEW_TYPE_TEMP:
                switch ($command) {
                    case 'load':
                        //-- 読込
                        return [Fmf020Define::VIEW_TYPE_INPUT, 1];
                    case 'delete':
                        //-- 削除
                        return $_getTempOrInput();
                    default:
                        break;
                }
                break;
            case Fmf020Define::VIEW_TYPE_INPUT:
                switch ($command) {
                    case 'next':
                        //-- 次へ
                        return [Fmf020Define::VIEW_TYPE_CONFIRM, 2];
                    case 'temporary':
                        //-- 一時保存
                        return [Fmf020Define::VIEW_TYPE_COMPLETE, ($isMaker ? 4 : 3)];
                    default:
                        break;
                }
                break;
            case Fmf020Define::VIEW_TYPE_CONFIRM:
                switch ($command) {
                    case 'retry':
                        //-- 入力内容を修正
                        return [Fmf020Define::VIEW_TYPE_INPUT, 1];
                    case 'next':
                        //-- 次へ
                        return [Fmf020Define::VIEW_TYPE_PUBLISH, 3];
                    case 'complete':
                        //-- 登録
                        return [Fmf020Define::VIEW_TYPE_COMPLETE, 3];
                    case 'shonin':
                        //-- 承認
                        return [Fmf020Define::VIEW_TYPE_COMPLETE, 2];
                    default:
                        break;
                }
                break;
            case Fmf020Define::VIEW_TYPE_PUBLISH:
                switch ($command) {
                    case 'retry':
                        //-- 入力内容を修正
                        return [Fmf020Define::VIEW_TYPE_INPUT, 1];
                    case 'complete':
                        //-- 登録
                        return [Fmf020Define::VIEW_TYPE_COMPLETE, 4];
                    default:
                        break;
                }
                break;
            case Fmf020Define::VIEW_TYPE_COMPLETE:
                switch ($command) {
                    case 'refer':
                        //-- 登録内容の確認
                        return [Fmf020Define::VIEW_TYPE_REFER];
                    case 'temporary':
                        //-- 一時保存情報を確認
                        return [Fmf020Define::VIEW_TYPE_TEMP];
                    default:
                        break;
                }
                break;
            default:
                //-- 初回表示
                switch ($mode) {
                    case Fmf020Define::MODE_REFER:
                        return [Fmf020Define::VIEW_TYPE_REFER];
                    case Fmf020Define::MODE_SHONIN:
                        return [Fmf020Define::VIEW_TYPE_CONFIRM, ($enableApprove ? 1 : null)];
                    default:
                        if ($isUpdate) {
                            return [Fmf020Define::VIEW_TYPE_REFER];
                        } else {
                            return $_getTempOrInput();
                        }
                }
        }

        //あり得ない
        throw new AspitDatabaseUnexpectedException();
    }

    /**
     * 結果メッセージ取得処理。
     *
     * @param array $requestData 画面からの引継ぎパラメータ
     * @return string 結果メッセージ
     */
    private function getResultMessage(array $requestData): string
    {
        //・引継ぎ値
        $mode = $requestData['mode'];
        $enableApprove = $requestData['enableApprove'];
        $viewType = $requestData['viewType'];
        $command = $requestData['command'];
        $isMaker = $requestData['isMaker'];

        //・画面とコマンドからメッセージを取得
        switch ($viewType) {
            case Fmf020Define::VIEW_TYPE_REFER:
                //・変数初期化処理
                $dao = new Fmf020Dao($this);
                if ($mode === Fmf020Define::MODE_NORMAL) {
                    $message = "修正を行う場合は、以下の「内容を修正する」ボタンを押してください。";
                    if ($requestData['isUpdate']) {
                        try {
                            $messageLastConfirmDate = $dao->getValidationLastConfirmDate($requestData);
                        } catch (AspitDatabaseException $e) {
                            $messageLastConfirmDate = "";
                        }
                        if ($messageLastConfirmDate <> "") {
                            $message = $messageLastConfirmDate . $message;
                        }
                    }
                    return <<<HTML
$message
HTML;
                }
                break;
            case Fmf020Define::VIEW_TYPE_INPUT:
                return <<<HTML
各タブの入力が完了したら「次へ」ボタンを押してください。
HTML;
            case Fmf020Define::VIEW_TYPE_CONFIRM:
                if ($mode === Fmf020Define::MODE_SHONIN) {
                    if ($enableApprove) {
                        return <<<HTML
各タブの内容を確認してください。
すべて確認が完了したら、「承認」ボタンを押してください。
承認不可の場合は「却下」ボタンを押してください。
HTML;
                    } else {
                        return <<<HTML
現在のログインユーザでは承認が出来ません。
HTML;
                    }
                } else {
                    return <<<HTML
以下の内容で登録します。
入力内容をご確認ください。
入力に誤りが無ければ「登録」ボタンを押してください。
修正を行う場合は、「入力内容の修正」ボタンを押してください。
HTML;
                }
            case Fmf020Define::VIEW_TYPE_PUBLISH:
                if ($isMaker) {
                    return <<<HTML
"全企業"を選択すると、『食の安心情報サービス』に加入している全ての外食企業様、
"全業者"を選択すると、『食の安心情報サービス』に加入している全ての卸企業様に商品情報を公開できます。
ＰＢ商品、留め型商品など、特定の相手先以外に情報を公開したくない商品は、
"全企業"にチェックを付けず情報公開する卸企業様だけにチェックを付けてください。
HTML;
                } else {
                    return <<<HTML
”全企業”を選択すると、『食の安心情報サービス』に加入していて貴社と取引設定のある全ての外食企業様に情報を公開できます。
ＰＢ商品、留め型商品など、特定の相手先以外に情報を公開したくない商品は、
”全企業”にチェックを付けず情報公開する外食企業様だけにチェックを付けてください。
HTML;
                }
            case Fmf020Define::VIEW_TYPE_COMPLETE:
                switch ($command) {
                    case 'confirm':
                        return <<<HTML
確認が完了しました。
HTML;
                    case 'temporary':
                        return <<<HTML
一時保存が完了しました。
HTML;
                    case 'shonin':
                        return <<<HTML
承認が完了しました。
HTML;
                    default:
                        return <<<HTML
登録が完了しました。
HTML;
                }
        }
        return '';
    }

    /**
     * FDB情報取得処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf020/get-fdb-info で呼ばれる。
     */
    public function getFdbInfo()
    {
        $this->logger->operation('FDB情報取得処理');
        $this->logger->debug('Fmf020Controller->getFdbInfo：FDB情報取得処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf020Dao($this);

        $requestData = $this->request->getData();

        $dataList = [];
        $errorList = [];
        try {
            //・メーカ―情報取得
            $makerInfo = $dao->selectMakerInfo($requestData['makerCode']);

            //・FDB情報を取得
            $fdbData = $dao->selectFdbInfoItem($requestData['masterKeyCode'], $requestData, $makerInfo);

            //・Jsに渡す登録値リスト
            $dataList = $fdbData->getFdbDataKeyValueList();

            //・エラー項目リスト
            $errorKubun = $dao->selectErrorKubun($requestData['createDateTime']);
            $errorList = $dao->selectErrorDataList($requestData['createDateTime'], $requestData['masterKeyCode'], $errorKubun);

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage($resultCode);
        } catch (AspitDatabaseException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'dataList', 'errorList'));
    }

    //endregion

    //region データ取得メソッド

    /**
     * 承認ルート関連情報の取得処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf020/get-shonin-route-info で呼ばれる。
     */
    public function getShoninRouteInfo()
    {
        $this->logger->operation('承認ルート関連情報処理。');
        $this->logger->debug('Fmf020Controller->getShoninRouteInfo：承認ルート関連情報処理。' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf020Dao($this);

        $requestData = $this->request->getData();
        $requestData += [
            'shoninRouteCode' => '',
        ];

        $dataList = [];
        try {
            //・承認ルート関連情報取得
            $dataList = $dao->selectShoninRouteInfo($requestData);

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage($resultCode);
        } catch (AspitDatabaseException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'dataList'));
    }
    //endregion

    //region ワークテーブル操作メソッド

    /**
     * FDB情報ワーク更新処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf020/update-work-record で呼ばれる。
     */
    public function updateWorkRecord()
    {
        $this->logger->operation('FDB情報ワーク更新処理');
        $this->logger->debug('Fmf020Controller->updateWorkRecord：FDB情報ワーク更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf020Dao($this);
        $requestData = $this->request->getData();

        //ITFコード、内訳商品のメーカープライベートコードの新しいリストを返す
        $itfCodeList = [];
        $uchiwakeCodeList = [];

        $createDateTime = $requestData['createDateTime'];

        //・ワーク更新処理
        try {
            //・トランザクションテーブルの更新
            $this->transaction(function () use ($dao, $requestData, $createDateTime) {
                //・メーカー情報取得
                $makerInfo = $dao->selectMakerInfo($requestData['makerCode']);
                //・ワーク更新
                $dao->updateWorkRecord($requestData, $makerInfo, $createDateTime);
            }, $dao->getConnectionNo());

            //・セレクトボックスのリストを取得しなおす
            switch ($requestData['masterKeyCode']) {
                case MasterKeyCode::ITF:
                    $itfCodeList = $dao->selectItfCodeList($requestData);
                    break;
                case MasterKeyCode::UCHIWAKE:
                    $uchiwakeCodeList = $dao->selectUchiwakeCodeList($requestData);
                    break;
            }

            $this->logger->debug('Fmf020Controller->updateWorkRecord：FDB情報ワーク更新処理成功');
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
        } catch (AspitException $e) {
            $this->logger->error('Fmf020Controller->updateWorkRecord：FDB情報ワーク更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }
        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'itfCodeList', 'uchiwakeCodeList'));
    }

    /**
     * FDB情報ワーク削除処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf020/delete-work-record で呼ばれる。
     */
    public function deleteWorkRecord()
    {
        $this->logger->operation('FDB情報ワーク削除処理');
        $this->logger->debug('Fmf020Controller->deleteWorkRecord：FDB情報ワーク削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf020Dao($this);
        $requestData = $this->request->getData();

        //ITFコード、内訳商品のメーカープライベートコードの新しいリストを返す
        $itfCodeList = [];
        $uchiwakeCodeList = [];

        //・更新処理
        try {
            //・トランザクションテーブルの更新
            $this->transaction(function () use ($dao, $requestData) {
                //・ワーク削除
                $dao->deleteWorkRecord($requestData);
            }, $dao->getConnectionNo());

            //・セレクトボックスのリストを取得しなおす
            switch ($requestData['masterKeyCode']) {
                case MasterKeyCode::ITF:
                    $itfCodeList = $dao->selectItfCodeList($requestData);
                    break;
                case MasterKeyCode::UCHIWAKE:
                    $uchiwakeCodeList = $dao->selectUchiwakeCodeList($requestData);
                    break;
                default:
                    break;
            }

            $this->logger->debug('Fmf020Controller->deleteWorkRecord：FDB情報ワーク削除処理成功');
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_DELETE_SUCCESSFUL);
        } catch (AspitException $e) {
            $this->logger->error('Fmf020Controller->deleteWorkRecord：FDB情報ワーク削除処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }
        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'itfCodeList', 'uchiwakeCodeList'));
    }

    /**
     * FDB情報ワーク一括更新処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf020/update-work-records で呼ばれる。
     */
    public function updateWorkRecords()
    {
        $this->logger->operation('FDB情報ワーク一括更新処理');
        $this->logger->debug('Fmf020Controller->updateWorkRecords：FDB情報ワーク一括更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf020Dao($this);
        $requestData = $this->request->getData();
        $requestData += [
            'shoninRouteCode' => '',
        ];

        $batchId = '';

        //・ワーク更新処理
        try {
            //・トランザクションテーブルの更新
            $this->transaction(function () use ($dao, $requestData) {

                //・メーカー情報取得
                $makerInfo = $dao->selectMakerInfo($requestData['makerCode']);

                //・ワーク一括更新
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $dao->updateWorkRecords($requestData, $makerInfo, $updateDateTime);

                //・バッチ実行テーブルに登録
                $dao->insertBatchProgressAndCriteria($requestData);

            }, $dao->getConnectionNo());

            //・入力チェックバッチを起動： FMP260/FMP260.exe 作成日時 AspitId
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'FMP260' . DS . 'FMP260.exe ' . "\"{$requestData['createDateTime']}\" \"{$this->getAspitSession()->aspitId()}\"";
            $this->logger->debug('Fmf020Controller->updateWorkRecords：バッチ起動：' . $command);
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];
            if ($batchId === '') {
                $resultCode = $result['resultCode'];
            } else {
                $this->logger->debug('Fmf020Controller->updateWorkRecords：FDB情報ワーク一括更新処理成功');
                $resultCode = CODE_SUCCESSFUL;
            }
            $resultMessage = $this->getMessage($resultCode);
        } catch (AspitException $e) {
            $this->logger->error('Fmf020Controller->updateWorkRecords：FDB情報ワーク一括更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }
        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId'));
    }

    /**
     * 入力チェック待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf020/wait-validate で呼ばれる。
     */
    public function waitValidate()
    {
        $this->logger->operation('入力チェック待ち合わせ処理');
        $this->logger->debug('Fmf020Controller->waitValidate：入力チェック待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf020Dao($this);
        $requestData = $this->request->getData();

        $createDateTime = $requestData['createDateTime'] ?: '';
        $errorKubun = 2;
        $errorList = [];

        //・バッチ処理の問い合わせ結果を取得
        $batchStatus = $this->selectBatchStatus($requestData['batchId']);
        $resultCode = $batchStatus['resultCode'];
        $resultMessage = $batchStatus['resultMessage'];

        try {
            switch ($resultCode) {
                case CODE_SUCCESSFUL:
                case CODE_PROCESSING:
                    //・処理IDをもとに処理ステータスを取得
                    $status = $dao->selectWBatchProgressStatus($createDateTime);
                    //・正常終了時、WM_FDB商品情報登録ｴﾗｰを存在チェック
                    if ($status === LStatusCode::SUCCESSFUL) {
                        //エラー警告区分取得
                        $errorKubun = $dao->selectErrorKubun($createDateTime);
                        //エラー項目を取得
                        $errorList = $dao->selectErrorDataList($createDateTime, '', $errorKubun);
                    }
                    break;
                default:
                    //・バッチ起動時に異常終了
                    $status = LStatusCode::NG;
                    //・[処理ステータス]を999(異常終了)に更新
                    $dao->updateWBatchProgressStatus_ProcessingToFailed($createDateTime);
                    break;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf020Controller->waitValidate：入力チェック待ち合わせ処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = LStatusCode::NG;
        }
        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'status', 'errorKubun', 'errorList'));
    }

    /**
     * 公開設定ワーク更新処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf020/update-work-publish で呼ばれる。
     */
    public function updateWorkPublish()
    {
        $this->logger->operation('公開設定ワーク更新処理');
        $this->logger->debug('Fmf020Controller->updateWorkPublish：公開設定ワーク更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf020Dao($this);
        $requestData = $this->request->getData();
        $requestData += [
            'checkKigyo'  => [],
            'checkGyosha' => [],
        ];

        //・更新処理
        try {
            //・トランザクションテーブルの更新
            $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                //・メーカー情報取得
                $makerInfo = $dao->selectMakerInfo($requestData['makerCode']);
                //公開設定ワーク更新
                $dao->updatePublish($requestData, $makerInfo, $updateDateTime);
            }, $dao->getConnectionNo());

            $this->logger->debug('Fmf020Controller->updateWorkPublish：公開設定ワーク更新処理成功');
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
        } catch (AspitException $e) {
            $this->logger->error('Fmf020Controller->updateWorkPublish：公開設定ワーク更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }
        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 一時保存処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf020/update-temporary で呼ばれる。
     */
    public function updateTemporary()
    {
        $this->logger->operation('一時保存処理');
        $this->logger->debug('Fmf020Controller->updateTemporary：一時保存処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf020Dao($this);
        $requestData = $this->request->getData();
        $requestData += [
            'shoninRouteCode' => '',
        ];

        $primaryKeys = [];

        //・作成日時
        $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

        //・更新処理
        try {

            //・トランザクションテーブルの更新
            [$rowCount, $primaryKeys] = $this->transaction(function () use ($dao, $requestData, $createDateTime) {
                $makerInfo = $dao->selectMakerInfo($requestData['makerCode']);

                //・入力画面からの一時保存はワークを更新
                if ($requestData['viewType'] === Fmf020Define::VIEW_TYPE_INPUT) {
                    $dao->updateWorkRecords($requestData, $makerInfo, $createDateTime);
                }

                //・登録予定の主キーをTMPテーブル用に持ち替える。
                $aspitSession = $this->getAspitSession();
                $primaryKeys = $dao->selectWMPrimaryKey($requestData['createDateTime']);
                switch ($aspitSession->workUserType()) {
                    case UserType::HONBU:
                    case UserType::TENPO:
                        $primaryKeys['gyoshaCode'] = '0';
                        $primaryKeys['kigyoCode'] = $aspitSession->workComCode();
                        break;
                    case UserType::SHIIRE:
                        $primaryKeys['gyoshaCode'] = $aspitSession->workComCode();
                        $primaryKeys['kigyoCode'] = '0';
                        break;
                    default:
                        $primaryKeys['gyoshaCode'] = '0';
                        $primaryKeys['kigyoCode'] = '0';
                }

                //・テンポラリ一括更新
                $count = $dao->updateRecordsByTemporary($requestData, $primaryKeys, $makerInfo, $createDateTime);
                return [$count, $primaryKeys];
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Fmf020Controller->updateTemporary：更新処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Fmf020Controller->updateTemporary：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Fmf020Controller->updateTemporary：一時保存処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'createDateTime', 'primaryKeys'));
    }

    /**
     * 一時保存データ削除処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf020/delete-temp-record で呼ばれる。
     */
    public function deleteTempRecord()
    {
        $this->logger->operation('一時保存データ削除処理');
        $this->logger->debug('Fmf020Controller->deleteTempRecord：一時保存データ削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf020Dao($this);
        $requestData = $this->request->getData();

        //・更新処理
        try {
            //・トランザクションテーブルの更新
            $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                //・一時保存データ読込画面：削除
                $dao->deleteRecordsByTemp($requestData, $updateDateTime);
            }, $dao->getConnectionNo());

            $this->logger->debug('Fmf020Controller->deleteTempRecord：一時保存データ削除処理成功');
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_DELETE_SUCCESSFUL);
        } catch (AspitException $e) {
            $this->logger->error('Fmf020Controller->deleteTempRecord：一時保存データ削除処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }
        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    //endregion

    //region マスタテーブル操作メソッド

    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf020/update-record で呼ばれる。
     */
    public function updateRecord()
    {
        $this->logger->operation('更新処理');
        $this->logger->debug('Fmf020Controller->updateRecord：更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf020Dao($this);
        $requestData = $this->request->getData();
        $requestData += [
            'checkKigyo'      => [],
            'checkGyosha'     => [],
            'shoninRouteCode' => '0',
            'choiceItfCode'   => '',
        ];

        $primaryKeys = [];
        $approvedRequestId = 0;

        //・更新処理
        try {
            //・登録予定の主キー
            $primaryKeys = $dao->selectWMPrimaryKey($requestData['createDateTime']);

            //・トランザクションテーブルの更新
            [$rowCount, $approvedRequestId] = $this->transaction(function () use ($dao, $requestData, $primaryKeys) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $makerInfo = $dao->selectMakerInfo($requestData['makerCode']);

                //・新規登録時、存在チェック
                if (!$requestData['isUpdate']) {
                    $tempData = $primaryKeys + ['kigyoCode' => $requestData['kigyoCode']];
                    if ($dao->selectExistFdbInfo($tempData)) {
                        if ($requestData['moduleKubun'] === '2') {
                            //PBモジュール利用時メッセージを変更
                            throw new AspitDatabaseException('入力されたキー項目は既に登録先メーカーで使用されています。', CODE_COMMAND_ERROR);
                        } else {
                            throw new AspitDatabaseException('入力されたキー項目は既に存在するため登録ができません。</br>登録を行う場合はキー項目を変更してください。', CODE_COMMAND_ERROR);
                        }
                    }
                }

                //・公開設定ワークの更新
                if ($requestData['viewType'] === Fmf020Define::VIEW_TYPE_PUBLISH) {
                    $dao->updatePublish($requestData, $makerInfo, $updateDateTime);
                }

                if ($this->notEmpty($requestData['shiiresakiShokuzaiCode'])) {
                    //指定無し（ITFコードが1件以下）の場合、ITFコードを取得
                    if (!$this->notEmpty($requestData['choiceItfCode'])) {
                        $itfCodeList = $dao->selectItfCodeList($requestData);
                        if ($this->notEmpty($itfCodeList)) {
                            $requestData['choiceItfCode'] = array_values($itfCodeList)[0];
                        }
                    }
                }

                //・マスタ反映前のワーク更新
                $dao->updateWorkRecordsToPostUpdateRecords($requestData, $primaryKeys, $makerInfo, $updateDateTime);

                //・ワークからマスタに登録
                return $dao->updateRecordsByWork($requestData, $primaryKeys, $makerInfo, $updateDateTime);
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Fmf020Controller->updateRecord：更新処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Fmf020Controller->updateRecord：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Fmf020Controller->updateRecord：更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }
        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'primaryKeys', 'approvedRequestId'));
    }

    /**
     * 削除処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf020/delete-records で呼ばれる。
     */
    public function deleteRecords()
    {
        $this->logger->operation('削除処理');
        $this->logger->debug('Fmf020Controller->deleteRecords：削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf020Dao($this);
        $requestData = $this->request->getData();

        //・更新処理
        try {
            //・トランザクションテーブルの更新
            $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                //・一括削除
                $dao->deleteRecords($requestData, $updateDateTime);
            }, $dao->getConnectionNo());
            $resultCode = CODE_DELETE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_DELETE_SUCCESSFUL);
        } catch (AspitException $e) {
            $this->logger->error('Fmf020Controller->deleteRecords：削除処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }
        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 確認処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf020/update-confirm で呼ばれる。
     */
    public function updateConfirm()
    {
        $this->logger->operation('確認処理');
        $this->logger->debug('Fmf020Controller->updateConfirm：確認処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf020Dao($this);
        $requestData = $this->request->getData();

        //・更新処理
        try {
            //・トランザクションテーブルの更新
            $rowCount = $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                return $dao->updateRecordsByConfirm($requestData, $updateDateTime);
            }, $dao->getConnectionNo());
            if ($rowCount > 0) {
                $this->logger->debug('Fmf020Controller->updateConfirm：更新処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Fmf020Controller->updateConfirm：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Fmf020Controller->updateConfirm：確認処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }
        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 承認処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf020/update-shonin で呼ばれる。
     */
    public function updateShonin()
    {
        $this->logger->operation('承認処理');
        $this->logger->debug('Fmf020Controller->updateShonin：承認処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf020Dao($this);
        $requestData = $this->request->getData();

        $isLastApprove = false;
        $isKigyoShohin = false;

        //・更新処理
        try {
            //・トランザクションテーブルの更新
            [$isLastApprove, $isKigyoShohin] = $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $makerInfo = $dao->selectMakerInfo($requestData['makerCode']);
                //・承認処理
                return $dao->updateRecordsByShonin($requestData, $makerInfo, $updateDateTime);
            }, $dao->getConnectionNo());

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
        } catch (AspitException $e) {
            $this->logger->error('Fmf020Controller->updateShonin：承認処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }
        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'isLastApprove', 'isKigyoShohin'));
    }

    /**
     * 却下処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf020/update-reject で呼ばれる。
     */
    public function updateReject()
    {
        $this->logger->operation('却下処理');
        $this->logger->debug('Fmf020Controller->updateReject：却下処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf020Dao($this);
        $requestData = $this->request->getData();
        $requestData += [
            'rejectReason' => '',
        ];

        //・更新処理
        try {
            //・トランザクションテーブルの更新
            $rowCount = $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                //・却下処理
                return $dao->updateRecordsByReject($requestData, $updateDateTime);
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = '承認依頼を却下しました。';
            } else {
                $resultCode = CODE_UPDATE_FAILED;
                $resultMessage = '却下処理に失敗しました。';
                $this->logger->error('Fmf020Controller->updateReject：却下処理エラー：' . $this->getMessage(CODE_UPDATE_FAILED));
            }
        } catch (AspitException $e) {
            $this->logger->error('Fmf020Controller->updateReject：却下処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }
        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 公開設定更新処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf020/update-publish で呼ばれる。
     */
    public function updatePublish()
    {
        $this->logger->operation('公開設定更新処理');
        $this->logger->debug('Fmf020Controller->updatePublish：公開設定更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf020Dao($this);
        $requestData = $this->request->getData();
        $requestData += [
            'checkKigyo'  => [],
            'checkGyosha' => [],
        ];

        //・更新処理
        try {
            //・トランザクションテーブルの更新
            $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $makerInfo = $dao->selectMakerInfo($requestData['makerCode']);

                //・公開設定更新処理
                $dao->updatePublish($requestData, $makerInfo, $updateDateTime);
            }, $dao->getConnectionNo());

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
        } catch (AspitException $e) {
            $this->logger->error('Fmf020Controller->updatePublish：公開設定更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }
        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    //endregion

    //region レイヤ処理メソッド

    /**
     * 表入力レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf020/load-layer-table で呼ばれる。
     */
    public function loadLayerTable()
    {
        $this->logger->operation('表入力レイヤHTML読み込み処理');
        $this->logger->debug('Fmf020Controller->loadLayerTable：表入力レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf020Dao($this);
        $requestData = $this->request->getData();
        $requestData += [
            'title'  => '',
            'key1'   => '',
            'key2'   => '',
            'key3'   => '',
            'name1'  => '',
            'name2'  => '',
            'name3'  => '',
            'value1' => '',
            'value2' => '',
            'value3' => '',
            'isSum'  => 0,
        ];
        $title = $requestData['title'];
        $isSum = $requestData['isSum'];
        $sum = 0;
        $delimiter = self::TABLE_INPUT_DELIMITER;

        //・列と項目連番を紐づけ（hidden値に埋め込む）
        $numberKeyList = [];
        //・列の名称
        $nameList = [];
        //・列と行ごとの入力値
        $valueList = [];
        try {
            $valueList1 = [];
            $codeList1 = [];
            $valueList2 = [];
            $codeList2 = [];
            $valueList3 = [];
            $codeList3 = [];
            //カラム１
            if ($requestData['key1'] > '') {
                $numberKeyList['name1'] = $requestData['key1'];
                $nameList['name1'] = $requestData['name1'];
                $keys = explode('_', $requestData['key1']);
                $codeList1 = $dao->selectFdbCodeListByNumber($keys[0], $keys[2]);
                $valueList1 = explode(self::TABLE_INPUT_DELIMITER, $requestData['value1']);
            }
            //カラム２
            if ($requestData['key2'] > '') {
                $numberKeyList['name2'] = $requestData['key2'];
                $nameList['name2'] = $requestData['name2'];
                $keys = explode('_', $requestData['key2']);
                $codeList2 = $dao->selectFdbCodeListByNumber($keys[0], $keys[2]);
                $valueList2 = explode(self::TABLE_INPUT_DELIMITER, $requestData['value2']);
            }
            //カラム３
            if ($requestData['key3'] > '') {
                $numberKeyList['name3'] = $requestData['key3'];
                $nameList['name3'] = $requestData['name3'];
                $keys = explode('_', $requestData['key3']);
                $codeList3 = $dao->selectFdbCodeListByNumber($keys[0], $keys[2]);
                $valueList3 = explode(self::TABLE_INPUT_DELIMITER, $requestData['value3']);
            }

            //カラム１～３の最大値までリストを生成
            $count = max(count($valueList1), count($valueList2), count($valueList3));
            for ($i = 0; $i < $count; $i++) {
                $values = ['name1' => [], 'name2' => [], 'name3' => [],];
                if ($requestData['key1'] > '') {
                    $values['name1'] = [
                        'key'      => $requestData['key1'],
                        'value'    => $valueList1[$i] ?: '',
                        'codeList' => $codeList1,
                    ];
                }
                if ($requestData['key2'] > '') {
                    $values['name2'] = [
                        'key'      => $requestData['key2'],
                        'value'    => $valueList2[$i] ?: '',
                        'codeList' => $codeList2,
                    ];
                }
                if ($requestData['key3'] > '') {
                    $values['name3'] = [
                        'key'      => $requestData['key3'],
                        'value'    => $valueList3[$i] ?: '',
                        'codeList' => $codeList3,
                    ];
                }
                //１行目 または いずれかが入力有りの場合表示対象にする
                if ($i === 0 || $values['name1']['value'] > '' || $values['name2']['value'] > '' || $values['name3']['value'] > '') {
                    $valueList[] = $values;
                }
            }

            //末尾カラムを合算
            if ($isSum) {
                if ($requestData['key3'] > '') {
                    $sum = array_sum(array_map(function ($value) {
                        return mb_convert_kana($value, 'a');
                    }, $valueList3));
                } else if ($requestData['key2'] > '') {
                    $sum = array_sum(array_map(function ($value) {
                        return mb_convert_kana($value, 'a');
                    }, $valueList2));
                } else {
                    $sum = array_sum(array_map(function ($value) {
                        return mb_convert_kana($value, 'a');
                    }, $valueList1));
                }
            }

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            $this->logger->error('Fmf020Controller->loadLayerTable：表入力レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'title', 'numberKeyList', 'nameList', 'valueList', 'isSum', 'sum', 'delimiter'));
    }

    /**
     * ITFコード選択HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf020/load-layer-choice-itf で呼ばれる。
     */
    public function loadLayerChoiceItf()
    {
        $this->logger->operation('ITFコード選択HTML読み込み処理');
        $this->logger->debug('Fmf020Controller->loadLayerChoiceItf：ITFコード選択HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf020Dao($this);
        $requestData = $this->request->getData();
        $requestData += [
            'itfCode' => '',
        ];

        $itfCode = $requestData['itfCode'];
        $itfCodeList = [];

        try {
            //・ITFコードリストの取得処理
            $itfCodeList = $dao->selectItfCodeList($requestData);

            //・先頭選択
            if (!in_array($itfCode, array_values($itfCodeList))) {
                $itfCode = array_values($itfCodeList)[0];
            }

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf020Controller->loadLayerChoiceItf：ITFコード選択HTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'itfCode', 'itfCodeList'));
    }

    /**
     * 却下レイヤHTML読み込み処理。
     *
     * 無条件にHTML返すだけなので特に処理なし。
     *
     * URL:/ASPIT_BASE/food/safety/fmf020/load-layer-reject で呼ばれる。
     */
    public function loadLayerReject()
    {
        $this->logger->operation('却下レイヤHTML読み込み処理');
    }

    /**
     * 画像登録レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf020/load-layer-image で呼ばれる。
     */
    public function loadLayerImage()
    {
        $this->logger->operation('画像登録レイヤHTML読み込み処理');
        $this->logger->debug('Fmf020Controller->loadLayerImage：画像登録レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf020Dao($this);
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'numberKey'      => '',
            'imageKubun'     => '',
            'fileCode'       => '',
        ];

        $limitSizeMB = self::LIMIT_SIZE_MB;
        //・許可する拡張子を変更
        if (in_array($requestData['imageKubun'], ['G09', 'G10', 'G14', 'G99'])) {
            $accept = implode(',', self::EXTENSION_LIST_OTHER);
        } else {
            $accept = implode(',', self::EXTENSION_LIST);
        }

        $fileInfo = [];
        try {
            //・画像ファイル情報の取得
            $fileInfo = $dao->selectFdbFileInfo($requestData);

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf020Controller->loadLayerImage：画像登録レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'requestData', 'accept', 'limitSizeMB', 'fileInfo'));
    }

    /**
     * アップロード処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf020/upload-files で呼ばれる。
     */
    public function uploadFiles()
    {
        $this->logger->operation('アップロード処理');
        $this->logger->debug('Fmf020Controller->uploadFiles：アップロード処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf020Dao($this);
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'numberKey'      => '',
            'imageKubun'     => '',
            'fileCode'       => '',
        ];

        $primaryKeys = [];
        //画像登録更新日
        $registerDate = date_create_immutable()->format(DateTimeUtility::DATE);

        try {
            //・サーバ接続情報を取得
            [$serverName, $connectionInfo] = $this->getServerConnectionInfo();

            //・主キーを取得
            $primaryKeys = $dao->selectWMPrimaryKey($requestData['createDateTime']);

            //・ワーク更新
            $dao->updateFdbFile($serverName, $connectionInfo, $requestData, $primaryKeys, $registerDate);

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $this->logger->error('Fmf020Controller->uploadFiles：ファイルアップロード失敗：' . $e);
        }

        //返却形式をJSON指定
        $this->response->withType('json');
        //結果返却
        $this->set(compact('resultCode', 'primaryKeys', 'registerDate'));
    }

    /**
     * サーバ接続情報を返却する。
     *
     * ※PDOでは取得できないため、SQLSrvドライバーを使用する
     *
     * @return array サーバ接続情報
     * @throws AspitUnexpectedException
     */
    private function getServerConnectionInfo(): array
    {
        $connectionInformation = ConnectionNo::getConnectionInformation(ConnectionNo::STANDARD);
        $dsnInfo = array_reduce(explode(';', $connectionInformation['dsn']),
            function (array $carry, string $item) {
                $array = explode('=', $item);
                if (count($array) >= 2) {
                    if (strContains($array[0], 'server')) {
                        $carry['server'] = $array[1];
                    } else if (strContains($array[0], 'database')) {
                        $carry['database'] = $array[1];
                    }
                }
                return $carry;
            }, []);
        $serverName = $dsnInfo['server'];
        $connectionInfo = [
            'Database' => $dsnInfo['database'],
            'UID'      => $connectionInformation['user'],
            'PWD'      => $connectionInformation['pass'],
        ];
        return [$serverName, $connectionInfo];
    }

    /**
     * 規格書出力レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf020/load-layer-output で呼ばれる。
     */
    public function loadLayerOutput()
    {
        $this->logger->operation('規格書出力レイヤHTML読み込み処理');
        $this->logger->debug('Fmf020Controller->loadLayerOutput：規格書出力レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf020Dao($this);

        $templateList = [];
        try {
            //・テンプレート一覧の取得
            $templateList = $dao->selectFdbFileTemplate();

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            $this->logger->error('Fmf020Controller->loadLayerOutput：規格書出力レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'templateList'));
    }

    /**
     * 規格書出力バッチ実行処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf020/kick-exe-download で呼ばれる。
     */
    public function kickExeDownload()
    {
        $this->logger->operation('規格書出力バッチ実行処理');
        $this->logger->debug('Fmf020Controller->kickExeDownload：規格書出力バッチ実行処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf020Dao($this);
        $requestData = $this->request->getData();
        $requestData += [
            'gyoshaCode'       => '0',
            'kigyoCode'        => '0',
            'makerCode'        => '',
            'makerPrivateCode' => '',
            'commonShohinCode' => '',
            'hideQualityFlg'   => '0',
            'hidePriceFlg'     => '0',
            'templateId'       => '',
            'fileName'         => '',
        ];

        $aspitSession = $this->getAspitSession();
        $date = date_create_immutable();

        //・作成日時とファイル名はダウンロード処理でも使う。
        $createDateTime = $date->format(DateTimeUtility::DATE_TIME_MS);
        $fileName = $requestData['fileName'];
        $tempFileName = 'result'
            . str_pad($aspitSession->workComCode(), 8, '0', STR_PAD_LEFT)
            . str_pad($aspitSession->workBrcCode(), 4, '0', STR_PAD_LEFT)
            . $date->format(DateTimeUtility::TIME_STRING_FORMAT) . '.xls';

        $batchId = '';

        try {
            //・ITFコードの取得。"*****"で区切る
            $itfCodeList = $dao->selectItfCodeList($requestData);
            $itfCode = implode('*****', array_keys($itfCodeList));

            //  '-----------------------------------------------
            //	' Javaプログラムの起動コマンドラインを作成
            //	'-----------------------------------------------
            /** @noinspection SpellCheckingInspection 既存ファイル名のため */
            $command = AspitPath::getPathOfBatchFdb() . DS . 'batchfdbkikaku.bat';
            $command .= ' ' . $aspitSession->aspitId();
            $command .= ' ' . str_replace(' ', '-', $createDateTime);
            $command .= ' ' . AspitPath::getPathOfPdf() . DS . $tempFileName;
            $command .= ' ' . ($requestData['kigyoCode'] > '0' ? $requestData['kigyoCode'] : $requestData['gyoshaCode']);
            $command .= ' ' . $requestData['makerCode'];
            $command .= ' ' . $requestData['makerPrivateCode'];
            $command .= ' ' . $requestData['commonShohinCode'];
            $command .= ' ' . ($this->notEmpty($itfCode) ? $itfCode : '0');
            $command .= ' ' . ($requestData['kigyoCode'] > '0' ? '1' : '0');
            $command .= ' ' . ($aspitSession->workUserType() === UserType::TENPO ? '1' : '0');
            $command .= ' ' . ($requestData['hideQualityFlg'] ? '1' : '0');
            $command .= ' ' . ($requestData['hidePriceFlg'] ? '1' : '0');
            $command .= ' ' . $aspitSession->workComCode();
            $command .= ' ' . $aspitSession->workBrcCode();
            $command .= ' ' . $requestData['templateId'];
            $command .= ' ' . $aspitSession->workUserType();

            //[Z_バッチ起動サービス管理]にレコード登録＆処理ID取得
            $result = $this->requestBatchCommand($command);
            $this->logger->debug('Fmf020Controller->kickExeDownload：規格書出力バッチ起動：' . $command);

            $resultCode = $result['resultCode'];
            $batchId = $result['batchId'];
            if ($resultCode === CODE_SUCCESSFUL) {
                $this->logger->debug('Fmf020Controller->kickExeDownload：BatchFdb実行：' . $command);
                //[W_処理状況]の登録
                $dao->insertProgress($createDateTime);
            } else {
                $this->logger->error('Fmf020Controller->kickExeDownload：BatchFdb実行エラー：' . $command);
            }
        } catch (AspitException $e) {
            $this->logger->error('Fmf020Controller->kickExeDownload：規格書出力バッチ実行処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }
        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'batchId', 'createDateTime', 'tempFileName', 'fileName'));
    }

    /**
     * 規格書ダウンロード待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf020/wait-download で呼ばれる。
     */
    public function waitDownload()
    {
        $this->logger->operation('ダウンロード待ち合わせ処理');
        $this->logger->debug('Fmf020Controller->waitDownload：ダウンロード待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf020Dao($this);
        $requestData = $this->request->getData();

        //・バッチ処理の問い合わせ結果を取得
        $batchStatus = $this->selectBatchStatus($requestData['batchId']);

        try {
            switch ($batchStatus['resultCode']) {
                case CODE_SUCCESSFUL:
                case CODE_PROCESSING:
                    //作成日時をもとに処理ステータスを取得
                    $status = $dao->selectBatchFdbProgress($requestData['createDateTime']);
                    break;
                default:
                    //バッチ起動時に異常終了
                    $status = LStatusCode::NG;
                    //[W_処理状況].[処理率]を999(異常終了)に更新
                    $dao->updateProcessingStatus_ProcessingToFailed($requestData['createDateTime']);
                    break;
            }
        } catch (AspitException $e) {
            $this->logger->error('Fmf020Controller->waitDownload：ダウンロード待ち合わせ処理要求失敗', $e);
            $status = LStatusCode::NG;
        }
        //返却形式をJSON指定
        $this->response->withType('json');
        //結果返却
        $this->set(compact('status'));
    }

    //endregion

    //region ダウンロード処理メソッド

    /**
     * 画像ファイルのダウンロード。
     *
     * URL:/ASPIT_BASE/food/safety/fmf020/download-file で呼ばれる。
     *
     * @return Response|null ダウンロードレスポンス
     */
    public function downloadFile(): ?Response
    {
        $this->logger->operation('画像ファイルのダウンロード');
        $this->logger->debug('Fmf020Controller->downloadFile：画像ファイルのダウンロード' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf020Dao($this);
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime'    => '',
            'approvedRequestId' => '0',
            'gyoshaCode'        => '0',
            'kigyoCode'         => '0',
            'makerCode'         => '',
            'makerPrivateCode'  => '',
            'commonShohinCode'  => '',
            'imageKubun'        => '',
            'fileCode'          => '0',
            'tableType'         => '',
        ];

        try {
            [$imageString, $filename] = $dao->selectFdbFileInfoForDownload($requestData);
            // レスポンスオブジェクトを返すとコントローラーがビューの描画を中止します
            return $this->response->withStringBody($imageString)->withDownload($filename);
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf020Controller->downloadFile：画像ファイルのダウンロードエラー', new AspitException($e->getMessage()));
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        }
    }

    /**
     * 規格書のダウンロード。
     *
     * URL:/ASPIT_BASE/food/safety/fmf020/download-pdf で呼ばれる。
     *
     * @return Response|null ダウンロードレスポンス
     */
    public function downloadPdf(): ?Response
    {
        $this->logger->operation('規格書のダウンロード');
        $this->logger->debug('Fmf020Controller->downloadPdf：規格書のダウンロード' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'tempFileName' => '',
            'fileName'     => '',
        ];
        //・batchfdbkikaku.bat 側でobsファイルが作成される場合がある。「.obs」か「.xls」のどちらかが必ず存在する。
        $tmpXlsFileName = substr($requestData['tempFileName'], 0, strrpos($requestData['tempFileName'], '.')) . '.xls';
        $tmpOdsFileName = substr($requestData['tempFileName'], 0, strrpos($requestData['tempFileName'], '.')) . '.ods';
        $xlsFileName = $requestData['fileName'] . '.xls';
        $odsFileName = $requestData['fileName'] . '.ods';

        try {
            //・保存先ファイルパスを取得
            $xlsFilePath = AspitPath::getPathOfPdf() . DS . $tmpXlsFileName;
            $odsFilePath = AspitPath::getPathOfPdf() . DS . $tmpOdsFileName;

            //・どちらかのファイルの存在チェック（odsファイルを優先）
            $xlsFile = new File($xlsFilePath);
            $obsFile = new File($odsFilePath);
            if ($obsFile->exists()) {
                $file = $obsFile;
                $fileName = $odsFileName;
            } else if ($xlsFile->exists()) {
                $file = $xlsFile;
                $fileName = $xlsFileName;
            } else {
                $this->logger->error('Fmf020Controller->waitDownload：ダウンロード失敗：ファイルが見つからないかアクセスできません：' . $xlsFilePath);
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
                return null;
            }
            if (!$file->readable()) {
                $this->logger->error('Fmf020Controller->waitDownload：ダウンロード失敗：ファイルの読み込みができません：' . $file->path);
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
                return null;
            }
            // レスポンスオブジェクトを返すとコントローラーがビューの描画を中止します
            return $this->response->withFile($file->path, ['download' => true, 'name' => rawurlencode($fileName)]);
        } catch (NotFoundException $e) {
            $this->logger->error('Fmf020Controller->waitDownload：ダウンロード待ち合わせ処理エラー', new AspitException($e->getMessage()));
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        }
    }
    //endregion

    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event): ?Response
    {
        //・BaseAspitFoodController.phpの処理を呼ぶ
        return parent::beforeRender($event);
    }

    //region 画面の仕様に合わせて実装が必要な３～４メソッド

    /**
     * 企業店舗選択の返却。
     *
     * ※[M_企業選択]を参照。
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
            $this->baseDate = date_create_immutable()->format(DateTimeUtility::DATE);
        }
        return $this->baseDate;
    }

    //endregion
}
