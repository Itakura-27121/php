<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety;

//インポート
use App\Common\Enum\Food\KigyoTenpoSelection;
use App\Common\Enum\Food\Safety\MasterKeyCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitSafetyController;
use App\Controller\Food\Safety\Dao\Fmf020Dao;
use App\Controller\Food\Safety\Item\Fmf020Define;
use App\Controller\Food\Safety\Item\Fmf020FdbData;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「商品情報登録」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/safety/fmf020/ と対応。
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
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 */
class Fmf020Controller extends BaseAspitSafetyController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '23.9.19';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    //endregion

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    /** 許可拡張子のリスト（G09、G10、G99) */
    const EXTENSION_LIST_OTHER = ['.jpg', '.png', '.gif', '.eps', '.txt', '.doc', '.xls', '.ppt', '.pdf', '.lzh', '.zip'];
    /** 許可拡張子のリスト */
    const EXTENSION_LIST = ['.jpg'];
    /** 画像扱い拡張子のリスト。 */
    const IMAGE_TYPE_LIST = ['jpg', 'png', 'gif']; //TODO 使うタイミングがあるか不明 -> Daoで利用？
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
        //本部・店舗は、商品データ照会、（業者／企業）食材マスタからのポップアップで遷移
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
            $dao = new Fmf020Dao($this);
            //遷移元画面からの引継情報を取得
            $requestData = $this->request->getData();
            $requestData += [
                'fromPage'         => Fmf020Define::FROM_PAGE_MENU,
                'makerCode'        => '',
                'makerPrivateCode' => '',
                'commonShohinCode' => '',
            ];

            //TODO テストデータ
            $requestData['makerCode'] = '1234567';
            $requestData['makerPrivateCode'] = '0000000000000';
            $requestData['commonShohinCode'] = '0000000000000';

            //メーカーログイン判定（なりすましを加味）
            $requestData['isMaker'] = $dao->selectExistMakerInfo($requestData);

            //・必須マスタ存在チェック
            //TODO: 店舗セレクトがある場合に店舗リストの存在チェックなど
//            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
//            if (!$this->isTenpo()) {
//                //-->店舗リストの存在チェック
//                if (!$dao->selectExistTenpoList($criteria)) {
//                    $this->viewBuilder()->setTemplate('error');
//                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
//                    return;
//                }
//            }

            //・設定リストの取得
            //TODO: 画面表示に必要な情報の取得など必要に応じて
            $settingList = $dao->selectSettingList();

            //・画面JavaScriptの変数初期化用配列への追加
            //TODO: URL以外に文字列や数値など必要に応じて
            $this->addJsUrlParameter('URL_LOAD_DATA_INITIALIZE', 'fmf020', 'loadDataInitialize');
            $this->addJsUrlParameter('URL_LOAD_DATA_STEP', 'fmf020', 'loadDataStep');
            $this->addJsUrlParameter('URL_UPDATE_RECORD', 'fmf020', 'updateRecord');
            $this->addJsUrlParameter('URL_LOAD_LAYER_IMAGE', 'fmf020', 'loadLayerImage');
            $this->addJsUrlParameter('URL_LOAD_LAYER_TABLE', 'fmf020', 'loadLayerTable');
            $this->addJsNumberParameter('MIN_YEAR', DateTimeUtility::MIN_YEAR);
            $this->addJsNumberParameter('MAX_YEAR', DateTimeUtility::MAX_YEAR);
            //Js側でも判定したい定数
            $this->addJsStringParameter('VIEW_TYPE_INPUT', Fmf020Define::VIEW_TYPE_INPUT);
            $this->addJsStringParameter('VIEW_TYPE_UPDATE', Fmf020Define::VIEW_TYPE_UPDATE);
            $this->addJsStringParameter('VIEW_TYPE_CONFIRM', Fmf020Define::VIEW_TYPE_CONFIRM);
            $this->addJsStringParameter('VIEW_TYPE_RECONFIRM', Fmf020Define::VIEW_TYPE_RECONFIRM);
            $this->addJsStringParameter('VIEW_TYPE_PUBLISH', Fmf020Define::VIEW_TYPE_PUBLISH);
            $this->addJsStringParameter('VIEW_TYPE_COMPLETE', Fmf020Define::VIEW_TYPE_COMPLETE);
            $this->addJsStringParameter('VIEW_TYPE_TEMP', Fmf020Define::VIEW_TYPE_TEMP);
            $this->addJsStringParameter('VIEW_TYPE_SHONIN', Fmf020Define::VIEW_TYPE_SHONIN);
            //Js側でも判定したい変数
            $this->addJsBoolParameter('isMaker', $requestData['isMaker']);

            //TODO: 注）以下の定数は共通側で準備されます
            //TODO: ・PROGRAMID、BASE_DATE、FC_MODE、KIGYO_TENPO、TENPO_KUBUN、isAspit、isTenpo、isDebug

            //・画面固有View変数の初期化
            //TODO: index.ctpに渡す値を指定
            $this->set(compact('requestData', 'settingList'));
        } catch (AspitException $e) {
            $this->logger->error('Fmf020Controller->index：サンプル画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 商品情報初回表示HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf020/loadDataInitialize で呼ばれる。
     */
    public function loadDataInitialize()
    {
        $this->logger->operation('商品情報初回表示HTML読み込み処理');
        $this->logger->debug('Fmf020Controller->loadDataInitialize：商品情報初回表示HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf020Dao($this);
        $requestData = $this->request->getData();
        $requestData += [
            'viewType'                 => '',
            'currentStep'              => 0,
            'checkFilter_gyomuBase'    => 1,
            'checkFilter_gyomuQuality' => 1,
        ];
        $prevViewType = $requestData['viewType'];

        //FDB情報アイテムクラス
        $fdbShohin = null;
        $fdbItf = null;
        $fdbUchiwake = null;
        $fdbImage = null;

        //一時保存、公開設定リスト
        $tempList = [];
        $workList = [];

        $settingList = [];

        // TODO: 遷移元が食材マスタの場合、関連付けチェック
        if (Fmf020Define::isFromTMF($requestData['fromPage'])) {
            //TODO: 関連付けチェック？
        }

        // TODO: 更新未完了データ存在チェック     WM_FDB商品情報_商品基本他
        // TODO: 参考）maisai.asp afGetWorkData()

        // TODO: 一時保存データ存在チェック      TMP_FDB商品情報_商品基本他
        // TODO: 参考）maisai.asp afGetTmpData()

        // TODO: -> どちらか存在すれば、一時保存データ読込画面を表示

        /* TODO
        * 以下の場合に呼ばれる。
        * - 初回（初期表示）
        * - 読込せず入力を始める（一時保存データ読込画面）
        * - 複写登録（確認画面）
        * - 内容を修正する（確認画面）
        * - 登録内容の確認（完了画面）
        **/
        // TODO 挙動テスト
        switch ($prevViewType) {
            case Fmf020Define::VIEW_TYPE_COMPLETE:
                $requestData['viewType'] = Fmf020Define::VIEW_TYPE_CONFIRM;
                $requestData['currentStep'] = 0;
                break;
            case Fmf020Define::VIEW_TYPE_CONFIRM:
                //TODO:複写、修正の場合があるのでどうやって分岐させるか
                $isCopy = false;
                if ($isCopy) {
                    $requestData['viewType'] = Fmf020Define::VIEW_TYPE_INPUT;
                } else {
                    $requestData['viewType'] = Fmf020Define::VIEW_TYPE_UPDATE;
                }
                $requestData['currentStep'] = 1;
                break;
            case Fmf020Define::VIEW_TYPE_TEMP:
                //TODO:表示判定
                //TODO:・入力画面（更新） > 入力画面
                $isUpdate = false;
                if ($isUpdate) {
                    $requestData['viewType'] = Fmf020Define::VIEW_TYPE_UPDATE;
                } else {
                    $requestData['viewType'] = Fmf020Define::VIEW_TYPE_INPUT;
                }
                $requestData['currentStep'] = 1;
                break;
            default:
                //初期表示
                //TODO:表示判定
                //TODO:・承認画面 > 確認画面 > 一時保存データ読込画面 > 入力画面
                $isShonin = false;
                $isConfirm = false;
                $isUpdate = false;
                $isTemp = true;
                if ($isShonin) {
                    $requestData['viewType'] = Fmf020Define::VIEW_TYPE_SHONIN;
                    $requestData['currentStep'] = 1;
                } elseif ($isConfirm) {
                    $requestData['viewType'] = Fmf020Define::VIEW_TYPE_CONFIRM;
                } elseif ($isUpdate) {
                    if ($isTemp) {
                        $requestData['viewType'] = Fmf020Define::VIEW_TYPE_TEMP;
                    } else {
                        $requestData['viewType'] = Fmf020Define::VIEW_TYPE_UPDATE;
                        $requestData['currentStep'] = 1;
                    }
                } else {
                    if ($isTemp) {
                        $requestData['viewType'] = Fmf020Define::VIEW_TYPE_TEMP;
                    } else {
                        $requestData['viewType'] = Fmf020Define::VIEW_TYPE_INPUT;
                        $requestData['currentStep'] = 1;
                    }
                }
                break;
        }

        try {
            // TODO: 一旦仮
            //・FDB項目の取得
            $haystack = [
                Fmf020Define::VIEW_TYPE_INPUT,
                Fmf020Define::VIEW_TYPE_UPDATE,
                Fmf020Define::VIEW_TYPE_RECONFIRM,
                Fmf020Define::VIEW_TYPE_CONFIRM,
                Fmf020Define::VIEW_TYPE_COMPLETE,
                Fmf020Define::VIEW_TYPE_SHONIN,
            ];
            if (in_array($requestData['viewType'], $haystack)) {
                $fdbShohin = $dao->selectFdbInfo($requestData, MasterKeyCode::SHOHIN);
                $fdbItf = $dao->selectFdbInfo($requestData, MasterKeyCode::ITF);
                $fdbUchiwake = $dao->selectFdbInfo($requestData, MasterKeyCode::UCHIWAKE);
                $fdbImage = $dao->selectFdbInfo($requestData, MasterKeyCode::IMAGE);
            }

            // TODO: 一時保存データ読込画面のダミー
            if ($requestData['viewType'] === Fmf020Define::VIEW_TYPE_TEMP) {
                for ($i = 0; $i < 5; $i++) {
                    $tempList[] = [
                        '保存日時'           => date_create_immutable()->format('Y/m/d H:i'),
                        'メーカーコード'            => str_pad(strval($i), 9, '0', STR_PAD_LEFT),
                        'メーカープライベートコード'      => str_pad(strval($i * 2), 13, '0', STR_PAD_LEFT),
                        '共通商品コード'        => str_pad(strval($i * 4), 13, '0', STR_PAD_LEFT),
                        'メーカー正式商品名(カナ)' => "壱弐参肆伍陸質捌玖拾壱弐参肆伍陸質捌玖廿壱弐参肆伍",
                        'ITF'                => ($i % 3 == 0 ? '有' : '－'),
                        '内訳'               => ($i % 4 == 0 ? '有' : '－'),
                        '画像'               => ($i % 5 == 0 ? '有' : '－'),
                    ];
                }
                for ($i = 100; $i < 105; $i++) {
                    $workList[] = [
                        '保存日時'           => date_create_immutable()->format('Y/m/d H:i'),
                        'メーカーコード'            => str_pad(strval($i), 9, '0', STR_PAD_LEFT),
                        'メーカープライベートコード'      => str_pad(strval($i * 2), 13, '0', STR_PAD_LEFT),
                        '共通商品コード'        => str_pad(strval($i * 4), 13, '0', STR_PAD_LEFT),
                        'メーカー正式商品名(カナ)' => "壱弐参肆伍陸質捌玖拾壱弐参肆伍陸質捌玖廿壱弐参肆伍",
                        'ITF'                => ($i % 3 == 0 ? '有' : '－'),
                        '内訳'               => ($i % 4 == 0 ? '有' : '－'),
                        '画像'               => ($i % 5 == 0 ? '有' : '－'),
                    ];
                }
            }

            //・設定リストの取得
            $settingList = $dao->selectSettingList();
            if ($settingList) {
                $resultCode = CODE_SUCCESSFUL;
            } else {
                $resultCode = CODE_NO_RECORD;
            }
        } catch (AspitDatabaseException $e) {
            //TODO:例外時の処理見直す
            $this->logger->error('Fmf020Controller->loadDataInitialize：HTML読み込みデータ取得処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        // TODO: メモ）初期表示時、処理モード毎に分岐
        // TODO: ●企業本部、企業店舗
        // TODO:   ・食材マスタ
        // TODO:     ・商品有り -> 確認
        // TODO:     ・商品無し -> 入力（一時保存）
        // TODO: ●企業本部、企業店舗、仕入先、メーカー
        // TODO:   ・商品データ照会
        // TODO:     ・更新 -> 確認
        // TODO:     ・登録 -> 入力（一時保存）
        // TODO:   ・商品データ承認照会
        // TODO:     ・リンク -> 確認（差異）

        //テンプレートの切替
        switch ($requestData['viewType']) {
            case Fmf020Define::VIEW_TYPE_INPUT:
            case Fmf020Define::VIEW_TYPE_UPDATE:
                $this->viewBuilder()->setTemplate('load_data_input');
                break;
            case Fmf020Define::VIEW_TYPE_TEMP:
                $this->viewBuilder()->setTemplate('load_data_temp');
                break;
            case Fmf020Define::VIEW_TYPE_PUBLISH:
                $this->viewBuilder()->setTemplate('load_data_publish');
                break;
            case Fmf020Define::VIEW_TYPE_CONFIRM:
            case Fmf020Define::VIEW_TYPE_RECONFIRM:
            case Fmf020Define::VIEW_TYPE_COMPLETE:
            case Fmf020Define::VIEW_TYPE_SHONIN:
                $this->viewBuilder()->setTemplate('load_data_confirm');
                break;
            default:
                $this->logger->error('Fmf020Controller->loadDataInitialize：テンプレート取得処理エラー');
                $resultCode = CODE_DB_ERROR;
                break;
        }
        //・画面固有View変数の初期化
        $this->set(compact(
            'resultCode',
            'requestData',
            'settingList',
            'fdbShohin',
            'fdbItf',
            'fdbUchiwake',
            'fdbImage',
            'tempList',
            'workList',
        ));
    }

    /**
     * 商品情報再表示HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf020/loadDataStep で呼ばれる。
     */
    public function loadDataStep()
    {
        $this->logger->operation('商品情報再表示HTML読み込み処理');
        $this->logger->debug('Fmf020Controller->loadDataStep：商品情報再表示HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf020Dao($this);

        $requestData = $this->request->getData();
        $requestData += [
            'viewType'                 => '',
            'currentStep'              => 0,
            'checkFilter_gyomuBase'    => 1,
            'checkFilter_gyomuQuality' => 1,
        ];
        $prevViewType = $requestData['viewType'];

        //FDB情報アイテムクラス
        $fdbShohin = null;
        $fdbItf = null;
        $fdbUchiwake = null;
        $fdbImage = null;

        //一時保存、公開設定リスト
        $tempList = [];
        $workList = [];
        $publishList = [];


        $settingList = [];

        // TODO: 遷移元が食材マスタの場合、関連付けチェック
        if (Fmf020Define::isFromTMF($requestData['fromPage'])) {
            //TODO: 関連付けチェック？
        }

        // TODO: 更新未完了データ存在チェック     WM_FDB商品情報_商品基本他
        // TODO: 参考）maisai.asp afGetWorkData()

        // TODO: 一時保存データ存在チェック      TMP_FDB商品情報_商品基本他
        // TODO: 参考）maisai.asp afGetTmpData()

        // TODO: -> どちらか存在すれば、一時保存データ読込画面を表示


        // TODO 挙動テスト
        switch ($prevViewType) {
            case Fmf020Define::VIEW_TYPE_INPUT:
            case Fmf020Define::VIEW_TYPE_UPDATE:
                $requestData['viewType'] = Fmf020Define::VIEW_TYPE_RECONFIRM;
                $requestData['currentStep'] = 2;
                break;
            case Fmf020Define::VIEW_TYPE_RECONFIRM:
                if ($requestData['isMaker']) {
                    $requestData['viewType'] = Fmf020Define::VIEW_TYPE_PUBLISH;
                } else {
                    $requestData['viewType'] = Fmf020Define::VIEW_TYPE_COMPLETE;
                }
                $requestData['currentStep'] = 3;
                break;
            case Fmf020Define::VIEW_TYPE_PUBLISH:
                $requestData['viewType'] = Fmf020Define::VIEW_TYPE_COMPLETE;
                $requestData['currentStep'] = 4;
                break;
            case Fmf020Define::VIEW_TYPE_COMPLETE:
                $requestData['viewType'] = Fmf020Define::VIEW_TYPE_CONFIRM;
                $requestData['currentStep'] = 0;
                break;
            case Fmf020Define::VIEW_TYPE_CONFIRM:
                //TODO:複写、修正の場合があるのでどうやって分岐させるか
                $isCopy = false;
                if ($isCopy) {
                    $requestData['viewType'] = Fmf020Define::VIEW_TYPE_INPUT;
                } else {
                    $requestData['viewType'] = Fmf020Define::VIEW_TYPE_UPDATE;
                }
                $requestData['currentStep'] = 1;
                break;
            case Fmf020Define::VIEW_TYPE_TEMP:
                //TODO:表示判定
                //TODO:・入力画面（更新） > 入力画面
                $isUpdate = false;
                if ($isUpdate) {
                    $requestData['viewType'] = Fmf020Define::VIEW_TYPE_UPDATE;
                } else {
                    $requestData['viewType'] = Fmf020Define::VIEW_TYPE_INPUT;
                }
                $requestData['currentStep'] = 1;
                break;
            case Fmf020Define::VIEW_TYPE_SHONIN:
                $requestData['viewType'] = Fmf020Define::VIEW_TYPE_COMPLETE;
                $requestData['currentStep'] = 2;
                break;
            default:
                //初期表示
                //TODO:表示判定
                //TODO:・承認画面 > 確認画面 > 一時保存データ読込画面 > 入力画面
                $isShonin = false;
                $isConfirm = false;
                $isUpdate = false;
                $isTemp = true;
                if ($isShonin) {
                    $requestData['viewType'] = Fmf020Define::VIEW_TYPE_SHONIN;
                    $requestData['currentStep'] = 1;
                } elseif ($isConfirm) {
                    $requestData['viewType'] = Fmf020Define::VIEW_TYPE_CONFIRM;
                } elseif ($isUpdate) {
                    if ($isTemp) {
                        $requestData['viewType'] = Fmf020Define::VIEW_TYPE_TEMP;
                    } else {
                        $requestData['viewType'] = Fmf020Define::VIEW_TYPE_UPDATE;
                        $requestData['currentStep'] = 1;
                    }
                } else {
                    if ($isTemp) {
                        $requestData['viewType'] = Fmf020Define::VIEW_TYPE_TEMP;
                    } else {
                        $requestData['viewType'] = Fmf020Define::VIEW_TYPE_INPUT;
                        $requestData['currentStep'] = 1;
                    }
                }
                break;
        }

        try {
            // TODO: 一旦仮
            //・FDB項目の取得
            $haystack = [
                Fmf020Define::VIEW_TYPE_INPUT,
                Fmf020Define::VIEW_TYPE_UPDATE,
                Fmf020Define::VIEW_TYPE_RECONFIRM,
                Fmf020Define::VIEW_TYPE_CONFIRM,
                Fmf020Define::VIEW_TYPE_COMPLETE,
                Fmf020Define::VIEW_TYPE_SHONIN,
            ];
            if (in_array($requestData['viewType'], $haystack)) {
                $fdbShohin = $dao->selectFdbInfo($requestData, MasterKeyCode::SHOHIN);
                $fdbItf = $dao->selectFdbInfo($requestData, MasterKeyCode::ITF);
                $fdbUchiwake = $dao->selectFdbInfo($requestData, MasterKeyCode::UCHIWAKE);
                $fdbImage = $dao->selectFdbInfo($requestData, MasterKeyCode::IMAGE);
            }
            // TODO: 一旦仮
            if ($requestData['viewType'] === Fmf020Define::VIEW_TYPE_PUBLISH) {
                $criteria = [
                    'tenpoKubun' => $this->getTenpoKubun(),
                    'baseDate'   => $this->getBaseDate(),
                    'kigyoTenpo' => $this->getKigyoTenpo(),
                ];
                $publishList = $dao->selectPublishList($criteria);
            }

            //・設定リストの取得
            $settingList = $dao->selectSettingList();
            if ($settingList) {
                $resultCode = CODE_SUCCESSFUL;
            } else {
                $resultCode = CODE_NO_RECORD;
            }
        } catch (AspitDatabaseException $e) {
            //TODO:例外時の処理見直す
            $this->logger->error('Fmf020Controller->loadDataStep：HTML読み込みデータ取得処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        // TODO: 一時保存データ読込画面のダミー
        if ($requestData['viewType'] === Fmf020Define::VIEW_TYPE_TEMP) {
            for ($i = 0; $i < 5; $i++) {
                $tempList[] = [
                    '保存日時'           => date_create_immutable()->format('Y/m/d H:i'),
                    'メーカーコード'            => str_pad(strval($i), 9, '0', STR_PAD_LEFT),
                    'メーカープライベートコード'      => str_pad(strval($i * 2), 13, '0', STR_PAD_LEFT),
                    '共通商品コード'        => str_pad(strval($i * 4), 13, '0', STR_PAD_LEFT),
                    'メーカー正式商品名(カナ)' => "壱弐参肆伍陸質捌玖拾壱弐参肆伍陸質捌玖廿壱弐参肆伍",
                    'ITF'                => ($i % 3 == 0 ? '有' : '－'),
                    '内訳'               => ($i % 4 == 0 ? '有' : '－'),
                    '画像'               => ($i % 5 == 0 ? '有' : '－'),
                ];
            }
            for ($i = 100; $i < 105; $i++) {
                $workList[] = [
                    '保存日時'           => date_create_immutable()->format('Y/m/d H:i'),
                    'メーカーコード'            => str_pad(strval($i), 9, '0', STR_PAD_LEFT),
                    'メーカープライベートコード'      => str_pad(strval($i * 2), 13, '0', STR_PAD_LEFT),
                    '共通商品コード'        => str_pad(strval($i * 4), 13, '0', STR_PAD_LEFT),
                    'メーカー正式商品名(カナ)' => "壱弐参肆伍陸質捌玖拾壱弐参肆伍陸質捌玖廿壱弐参肆伍",
                    'ITF'                => ($i % 3 == 0 ? '有' : '－'),
                    '内訳'               => ($i % 4 == 0 ? '有' : '－'),
                    '画像'               => ($i % 5 == 0 ? '有' : '－'),
                ];
            }
        }

        // TODO: メモ）初期表示時、処理モード毎に分岐
        // TODO: ●企業本部、企業店舗
        // TODO:   ・食材マスタ
        // TODO:     ・商品有り -> 確認
        // TODO:     ・商品無し -> 入力（一時保存）
        // TODO: ●企業本部、企業店舗、仕入先、メーカー
        // TODO:   ・商品データ照会
        // TODO:     ・更新 -> 確認
        // TODO:     ・登録 -> 入力（一時保存）
        // TODO:   ・商品データ承認照会
        // TODO:     ・リンク -> 確認（差異）

        //テンプレートの切替
        switch ($requestData['viewType']) {
            case Fmf020Define::VIEW_TYPE_INPUT:
            case Fmf020Define::VIEW_TYPE_UPDATE:
                $this->viewBuilder()->setTemplate('load_data_input');
                break;
            case Fmf020Define::VIEW_TYPE_TEMP:
                $this->viewBuilder()->setTemplate('load_data_temp');
                break;
            case Fmf020Define::VIEW_TYPE_PUBLISH:
                $this->viewBuilder()->setTemplate('load_data_publish');
                break;
            case Fmf020Define::VIEW_TYPE_CONFIRM:
            case Fmf020Define::VIEW_TYPE_RECONFIRM:
            case Fmf020Define::VIEW_TYPE_COMPLETE:
            case Fmf020Define::VIEW_TYPE_SHONIN:
                $this->viewBuilder()->setTemplate('load_data_confirm');
                break;
            default:
                $this->logger->error('Fmf020Controller->loadDataStep：テンプレート取得処理エラー');
                $resultCode = CODE_DB_ERROR;
                break;
        }
        //・画面固有View変数の初期化
        $this->set(compact(
            'resultCode',
            'requestData',
            'settingList',
            'fdbShohin',
            'fdbItf',
            'fdbUchiwake',
            'fdbImage',
            'tempList',
            'workList',
            'publishList'
        ));
    }

    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf020/updateRecord で呼ばれる。
     */
    public function updateRecord()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('更新処理');
        $this->logger->debug('Fmf020Controller->updateRecord：更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $dao = new Fmf020Dao($this);
        $requestData = $this->request->getData();

        //・更新処理
        //TODO: 業務要件に応じて実装してください。
        try {
            //・トランザクションテーブルの更新
            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
//            $rowCount = $this->transaction(function () use ($dao, $requestData) {
//                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
//                return $dao->updateRecord($requestData, $updateDateTime);
//            }, $dao->getConnectionNo());
//
//            if ($rowCount > 0) {
//                $this->logger->debug('Fmf020Controller->updateRecord：更新処理成功');
//                $resultCode = CODE_SUCCESSFUL;
//                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
//            } else {
//                $this->logger->debug('Fmf020Controller->updateRecord：更新対象データ無し');
//                $resultCode = CODE_UPDATE_NO_RECORD;
//                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
//            }
        } catch (AspitException $e) {
            $this->logger->error('Fmf020Controller->updateRecord：更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }
        //TODO:ダミー
        $resultCode = CODE_SUCCESSFUL;
        $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }


    /**
     * 表入力レイヤ初期表示処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf020/loadLayerTable で呼ばれる。
     */
    public function loadLayerTable()
    {
        $this->logger->operation('表入力レイヤHTML読み込み処理');
        $this->logger->debug('Fmf020Controller->loadLayerTable：表入力レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf020Dao($this);
        $requestData = $this->request->getData();
        $requestData += [
            'title'         => '',
            'name1'         => '',
            'name2'         => '',
            'name3'         => '',
            'masterKeyCode' => '',
            'number1'       => '',
            'number2'       => '',
            'number3'       => '',
            'numberKey1'    => '',
            'numberKey2'    => '',
            'numberKey3'    => '',
            'value1'        => '',
            'value2'        => '',
            'value3'        => '',
            'isSum'         => 0,
        ];
        $title = $requestData['title'];
        $isSum = $requestData['isSum'];
        $sum = 0;

        //・列と項目連番を紐づけ（hidden値に埋め込む）
        $numberKeyList = [];
        //・列の名称
        $nameList = [];
        //・列と行ごとの入力値
        $valueList = [];
        try {
            $masterKeyCode = $requestData['masterKeyCode'];
            $valueList1 = [];
            $codeList1 = [];
            $valueList2 = [];
            $codeList2 = [];
            $valueList3 = [];
            $codeList3 = [];
            //カラム１
            if ($requestData['number1'] > '') {
                $numberKeyList['name1'] = $requestData['numberKey1'];
                $nameList['name1'] = $requestData['name1'];
                $valueList1 = explode('$', $requestData['value1']);
                $codeList1 = $dao->selectFdbCodeListByNumber($masterKeyCode, $requestData['number1']);
            }
            //カラム２
            if ($requestData['number2'] > '') {
                $numberKeyList['name2'] = $requestData['numberKey2'];
                $nameList['name2'] = $requestData['name2'];
                $valueList2 = explode('$', $requestData['value2']);
                $codeList2 = $dao->selectFdbCodeListByNumber($masterKeyCode, $requestData['number2']);
            }
            //カラム３
            if ($requestData['number3'] > '') {
                $numberKeyList['name3'] = $requestData['numberKey3'];
                $nameList['name3'] = $requestData['name3'];
                $valueList3 = explode('$', $requestData['value3']);
                $codeList3 = $dao->selectFdbCodeListByNumber($masterKeyCode, $requestData['number3']);
            }

            //カラム１～３の最大値までリストを生成
            $count = max(count($valueList1), count($valueList2), count($valueList3));
            for ($i = 0; $i < $count; $i++) {
                $values = ['name1' => [], 'name2' => [], 'name3' => [],];
                if ($requestData['number1'] > '') {
                    $values['name1'] = [
                        'number'   => $requestData['number1'],
                        'value'    => $valueList1[$i] ?: '',
                        'codeList' => $codeList1,
                    ];
                }
                if ($requestData['number2'] > '') {
                    $values['name2'] = [
                        'number'   => $requestData['number2'],
                        'value'    => $valueList2[$i] ?: '',
                        'codeList' => $codeList2,
                    ];
                }
                if ($requestData['number3'] > '') {
                    $values['name3'] = [
                        'number'   => $requestData['number3'],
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
                if ($requestData['number3'] > '') {
                    $sum = array_sum($valueList3);
                } else if ($requestData['number2'] > '') {
                    $sum = array_sum($valueList2);
                } else {
                    $sum = array_sum($valueList1);
                }
            }

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage($resultCode);
        } catch (AspitException $e) {
            $this->logger->error('Fmf020Controller->loadLayerTable：表入力レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'title', 'numberKeyList', 'nameList', 'valueList', 'isSum', 'sum'));
    }

    /**
     * 画像登録レイヤ初期表示処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf020/loadLayerImage で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function loadLayerImage()
    {
        $this->logger->operation('画像登録レイヤHTML読み込み処理');
        $this->logger->debug('Fmf020Controller->loadLayerImage：画像登録レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'category' => '',
        ];
        $limitSizeMB = self::LIMIT_SIZE_MB;
        //・許可する拡張子を変更
        if (in_array($requestData['category'], Fmf020FdbData::getImageCategoryToOtherExtension())) {
            $accept = implode(',', self::EXTENSION_LIST_OTHER);
        } else {
            $accept = implode(',', self::EXTENSION_LIST);
        }

        //・添付ファイル情報の取得
        $dao = new Fmf020Dao($this);
        // TODO 画像情報の取得
        $fileInfo = $dao->selectImageFileInfo($requestData);
        if ($fileInfo['fileIdName']) {
            $requestData['file_Name'] = $fileInfo['fileIdName'];
        }

        //・View変数の初期化
        $this->set(compact('requestData', 'accept', 'limitSizeMB', 'fileInfo'));
    }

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
