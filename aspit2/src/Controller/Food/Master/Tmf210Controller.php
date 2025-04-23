<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Dao\Food\MntSubtitleDao;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\KigyoTenpoSelection;
use App\Common\Enum\Food\Master\ShokuzaiMasterShoriMode;
use App\Common\Enum\Food\Master\ShoninStatus;
use App\Common\Enum\Food\Master\SoubahinKubun;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitArgumentException;
use App\Common\Exception\AspitDatabaseArgumentException;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\Food\Master\ShokuzaiRuleMaster;
use App\Common\Item\Food\Master\ShoriPhase;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxDaibunruiDao;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxUnitDao;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmf210Dao;
use App\Controller\Food\Master\Item\Tmf210ShokuzaiData;

define('CODE_TMF430_ERROR_CODE_KIGYO_SHOKUZAI_CODE_VALIDATION', 999);          //企業食材CDバリデーションエラー

/**
 * 「仕入先食材マスタ」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmf210/ と対応。
 *
 * 食材マスタの項目修正・追加時の参考メモ
 * ・データの保持・利用： Tmf210ShokuzaiData.php で定義されているアイテムクラスを用い、食材データの保持・利用を行う
 * ・データの取得：以下メソッドに項目追加で $shokuzaiData にデータが取得される
 *     業者企業食材データは selectShokuzaiData() に項目追加
 *     N価データは selectGyoshaShokuzaiData_TankaN() に項目追加
 * 　　selectShokuzaiData() で取得したデータは、getShokuzaiDataByRecordData() でアイテムクラスにセットする
 * ・データの初期値： getDefaultShokuzaiData() にデータ未取得時にセットする初期値を追加する
 * ・画面からデータを受け取るとき： createByRequestData() でDBで保持する値に合うように変換を行う
 * ・データを画面に表示するとき： Tmf210ShokuzaiData.php に適切な【get〇〇】のメソッドを追加、ctp側でそのメソッドを用いて値を表示する
 * ・画面の表示時：画面の呼び元に応じて以下の Tmf210ShokuzaiData.php で定義される以下のメソッドを仕様してデータを初期化する
 *     createInitializeMode() : 新規入力時
 *     createInitializeModeWithRecordData() : 参照、更新、確認、完了時
 *     createInitializeModeWithSoftMeritData() : 新規入力時（登録依頼一覧から起動）
 *     createInitializeModeWithRecordDataAndSoftMeritData() : 更新時（登録依頼一覧から起動）
 *     createByRequestData : 画面間のデータの引継ぎを行う
 * ・必要ならば src\Common\Enum\Food\Master 配下にEnumを追加
 *
 * @category Controller
 * @version  Rev 18.9.14  No.18_041  食材マスタ関連機能改修 新規作成（原案） by 吉村
 * @version  Rev 18.9.14  No.18_041  食材マスタ関連機能改修 新規作成 by 田原
 * @version  Rev 20.2.28  No.102  【保守】業者食材マスタにて、業者食材CDの更新チェックを数値比較で行っている部分を修正（help-5296） by 末永
 * @version  Rev 20.4.24  No.110  食材マスタの配送パターンの変更処理の改修（s-1027） by 松尾
 * @version  Rev 20.9.24  No.177 新規食材承認時の食材コード自動採番エラーチェック処理改修（s-1074） by 松尾
 * @version  Rev 20.10.26 No.202 【保守】食材マスタの複写登録について（help-5830） by 鈴木
 * @version  Rev 21.4.9   No.239 【保守対応】食材マスタで更新エラーとなる不具合（help-6614） by 松尾
 * @version  Rev 23.4.24  V2A9-98  食の安心情報サービスリニューアル（ｓ-1162） by 村山
 * @version  Rev 23.6.20  V2A9-488 トーホー様買掛システム（1次フェーズ） by 川村
 * @version  Rev 23.10.20 V2A9-450 レスポンス向上対応 第2フェーズ（s-1208） by 山下
 * @version  Rev 23.12.4  V2A9-98  食の安心情報サービスリニューアル（ｓ-1162）追加作業 by 村山
 * @version  Rev 24.2.6   V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） by 川村
 * @version  Rev 25.4.23  V2A9-1092 トーホー様買掛案件の追加対応（3次）（s-1353） by 堺
 */
class Tmf210Controller extends BaseAspitMasterController
{
    /** 画面Revision。 */
    const REVISION = '25.4.23';

    /** 備考の文字数の最大値 */
    const NOTE_MAX_LENGTH = '77';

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
        //対応不可端末の設定。
        $this->AspitAuth->disableSmartphone();
        //メニュー定義登録対象外
        $this->AspitAuth->disableAuthorizeValidator();
        //ポップアップ画面
        $this->setIsPopup();
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf210/index で呼ばれる。
     *
     * 他画面からの遷移時に受け取るパラメータは以下の通り。
     * ・shokuzaiId                ：食材ID
     * ・shoriMode                 ：処理モード
     * ・selectedKigyoCode         ：選択企業CD
     * ・defaultShokuzaiCode       ：初期表示仕入先食材CD
     * ・makerCode                 ：メーカーコード
     * ・makerPrivateCode          ：メーカープライベートコード
     * ・kyotuShohinCode           ：共通商品コード
     * ・defaultShokuzaiName       ：初期表示用食材名
     * ・shohinNameLong            ：商品名・長
     * ・shohinNameKana            ：メーカー正式商品名(カナ）
     * ・FDBFLG                    ：FDBFLG
     * ・sessionId                 ：SESSIONID
     * ・workCreateDate            ：作成日時
     * ・serverName                ：サーバー名
     * ・keyId                     ：ID
     * ・hideCommandConfirmSetting ：設定状況確認非表示フラグ
     * ※いくつかのパラメータはASPからの遷移を前提としている
     */
    public function index()
    {
        $this->logger->operation('「仕入先食材マスタ」画面初期表示');
        $this->logger->debug('Tmf210Controller->index：初期画面');

        try {

            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(13062, 0);
            //遷移元画面からの引継情報を取得
            $requestData = $this->request->getData();
            $requestData += [
                'shoriMode'                 => ShokuzaiMasterShoriMode::INSERT,
                'shokuzaiId'                => '0',
                'selectedKigyoCode'         => '0',
                'minYear'                   => DateTimeUtility::MIN_YEAR,
                'maxYear'                   => DateTimeUtility::MAX_YEAR,
                'baseDate'                  => $this->getBaseDate(),
                'hideCommandConfirmSetting' => '0',
                'defaultShokuzaiCode'       => '',
                'defaultShokuzaiName'       => '',
            ];
            $hideCommandConfirmSetting = $requestData['hideCommandConfirmSetting'];

            //遷移先画面への引継情報を設定
            $requestData += [
                'createDateTime' => date_create_immutable()->format(DateTimeUtility::DATE_TIME_MS),
            ];

            if ($requestData['shoriMode'] == ShokuzaiMasterShoriMode::INSERT_WITH_FDB) {
                //FDBパラメータ
                /** @noinspection SpellCheckingInspection ASPからのパラメータ名なので特例 */
                $requestData += [
                    'makerCode'           => '0',
                    'makerPrivateCode'    => '0',
                    'kyotuShohinCode'     => '0',
                    'defaultShokuzaiName' => '',
                    'shohinNameLong'      => '',
                    'shohinNameKana'      => '',
                    'FDBFLG'              => '0',
                ];
            }
            if ($requestData['shoriMode'] == ShokuzaiMasterShoriMode::INSERT_WITH_SOFT_MERIT ||
                $requestData['shoriMode'] == ShokuzaiMasterShoriMode::UPDATE_WITH_SOFT_MERIT) {
                //登録依頼一覧・見積依頼一覧からの場合のパラメータ
                $requestData += [
                    'sessionId'      => '',
                    'workCreateDate' => '',
                    'serverName'     => '',
                    'keyId'          => '0',
                ];
            }
            switch ($requestData['shoriMode']) {
                case ShokuzaiMasterShoriMode::UPDATE_SHOKUZAI:
                case ShokuzaiMasterShoriMode::UPDATE_WITH_SOFT_MERIT:
                    $titleSelect = 0;
                    break;
                case ShokuzaiMasterShoriMode::INSERT:
                case ShokuzaiMasterShoriMode::INSERT_WITH_FDB:
                case ShokuzaiMasterShoriMode::INSERT_WITH_SOFT_MERIT:
                    $titleSelect = 1;
                    break;
                default:
                    throw new AspitArgumentException($requestData['shoriMode']);
            }
            // タイトル・サブタイトルを見出しにより切り替えるため、別途取得する
            $MntSubtitleDao = new MntSubtitleDao($this);
            $mainTitleSelect = $subTitleSelect = [];
            $title0 = $MntSubtitleDao->selectTitle(13062, 0);
            $mainTitleSelect['Update'] = $title0['ﾌﾟﾛｸﾞﾗﾑ名'];
            $subTitleSelect['Update'] = $title0['ｻﾌﾞﾀｲﾄﾙ'];
            $title1 = $MntSubtitleDao->selectTitle(13062, 1);
            $mainTitleSelect['Insert'] = $title1['ﾌﾟﾛｸﾞﾗﾑ名'];
            $subTitleSelect['Insert'] = $title1['ｻﾌﾞﾀｲﾄﾙ'];

            //食材の仕入先CD取得
            $dao = new Tmf210Dao($this);
            $requestData['workShiiresakiCode'] = $dao->selectShiiresakiCodeByShokuzaiId($requestData);

            if (!$this->isChoai()) {
                //・必須マスタ存在チェック
                $criteria = [
                    'kigyoTenpo' => $this->getKigyoTenpo(),
                    'tenpoKubun' => $this->getTenpoKubun(),
                    'baseDate'   => $this->getBaseDate(),
                ];
                //-->企業リストの存在チェック
                switch ($requestData['shoriMode']) {
                    case ShokuzaiMasterShoriMode::UPDATE_SHOKUZAI:
                    case ShokuzaiMasterShoriMode::UPDATE_WITH_SOFT_MERIT:
                    case ShokuzaiMasterShoriMode::COMPLETE:
                        $resultMessage = $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業');
                        break;
                    default:
                        $criteria += [
                            'hasAuthorityInsertShokuzai' => '1'
                        ];
                        $resultMessage = "食材登録ルール設定により、食材の新規登録ができません。";
                }
                $selectboxKigyoDao = new SelectboxKigyoDao($this);
                if (!$selectboxKigyoDao->selectExistList($criteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $resultMessage);
                    //画面固有：Tmf210.js の afOnloadOnce() での判定用
                    $this->set('resultCode', CODE_DB_ERROR);
                    return;
                }
                //-->大分類リストの存在チェック
                $selectboxDaibunruiDao = new SelectboxDaibunruiDao($this);
                if (!$selectboxDaibunruiDao->selectExistList($criteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '大分類'));
                    //画面固有：Tmf210.js の afOnloadOnce() での判定用
                    $this->set('resultCode', CODE_DB_ERROR);
                    return;
                }
            }

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_SHOKUZAI', 'tmf210', 'loadShokuzai');
            $this->addJsUrlParameter('URL_GET_KIGYO_DATA', 'tmf210', 'getKigyoData');
            $this->addJsUrlParameter('URL_UPDATE_SHOKUZAI', 'tmf210', 'updateShokuzai');
            $this->addJsUrlParameter('URL_LOAD_LAYER_OPTIONAL_DELIVERY_PATTERN', 'tmf210', 'loadLayerOptionalDeliveryPattern');
            $this->addJsUrlParameter('URL_LOAD_LAYER_TANKA_SETTING', 'tmf210', 'loadLayerTankaSetting');

            $this->addJsNumberParameter('MIN_YEAR', $requestData['minYear']);
            $this->addJsNumberParameter('MAX_YEAR', $requestData['maxYear']);

            //・画面固有View変数の初期化
            $this->set(compact('requestData', 'mainTitleSelect', 'subTitleSelect', 'titleSelect', 'hideCommandConfirmSetting'));

        } catch (AspitException $e) {
            $this->logger->error('Tmf210Controller->index：検索画面エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
            //画面固有：Tmf210.js の afOnloadOnce() での判定用
            $this->set('resultCode', CODE_DB_ERROR);
        }
    }

    /**
     * 食材情報表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf210/loadShokuzai で呼ばれる。
     *
     * 画面の進捗フェーズと要求内容によって、いろいろ処理を分岐させる。
     * ・新規（食材一覧から起動）
     * ・更新（食材一覧から起動）
     * ・確認
     *
     */
    public function loadShokuzai()
    {
        $this->logger->operation('食材情報表示処理');
        $this->logger->debug('Tmf210Controller->loadShokuzai：食材情報表示処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'shoriMode'           => ShokuzaiMasterShoriMode::INSERT,
            'selectedKigyoCode'   => '0',
            'kigyoCode'           => '0',
            'commandId'           => '',
            'defaultShokuzaiCode' => '',
            'defaultShokuzaiName' => '',
        ];
        $shoriPhase = new ShoriPhase();
        $shokuzai = null;
        $unitData = [];
        $controlMaster = [];
        $shiiresakiMaster = [];
        $shokuzaiRuleMaster = new ShokuzaiRuleMaster([]);
        $otherMaster = [];
        $resultMessage = '';
        $validateError = false;
        $errorDeliveryPatternList = [];
        $isDeliveryPatternChangeControl = false;
        $requestData['isDuplicate'] = ($requestData['commandId'] === 'commandDuplicate' || $requestData['isDuplicate'] === '1') ? '1' : '0';
        $createDateTime = $requestData['createDateTime'];

        try {
            $dao = new Tmf210Dao($this);
            //・共通設定の取得（コントロールマスタ・仕入先マスタ）
            $controlMaster = $dao->selectControlMaster();
            $shiiresakiMaster = $dao->selectShiiresakiMaster($requestData['workShiiresakiCode']);

            //・企業CDの判断
            if ($requestData['commandId'] === '') {
                switch ($requestData['shoriMode']) {
                    case ShokuzaiMasterShoriMode::UPDATE_SHOKUZAI:
                    case ShokuzaiMasterShoriMode::UPDATE_WITH_SOFT_MERIT:
                    case ShokuzaiMasterShoriMode::COMPLETE:
                        //更新時 or 更新後の食材情報再取得時⇒該当食材の企業CDを取得
                        $kigyoCode = $dao->selectKigyoCodeFromShokuzaiId($requestData);
                        break;
                    default:
                        //新規登録時⇒引継企業CDがあれば取得
                        $kigyoCode = $requestData['selectedKigyoCode'];
                }

            } else {
                //画面内の遷移時は企業CD引継
                $kigyoCode = $requestData['kigyoCode'];
            }

            //・企業-仕入先単位のマスタ設定の取得（登録ルールマスタ、その他マスタ）
            $shokuzaiRuleMaster = $dao->selectShokuzaiRuleMaster($kigyoCode, $requestData['workShiiresakiCode']);
            $otherMaster = $dao->selectOtherMaster($kigyoCode, $requestData['workShiiresakiCode']);

            //・処理モードによる画面の進捗フェーズの判断
            switch ($requestData['shoriMode']) {
                case ShokuzaiMasterShoriMode::UPDATE_SHOKUZAI:
                    $shoriPhase->setShoriPhase(ShoriPhase::REFER_PHASE);
                    break;
                case ShokuzaiMasterShoriMode::COMPLETE:
                    $shoriPhase->setShoriPhase(ShoriPhase::COMPLETE_PHASE);
                    break;
                default:
                    $shoriPhase->setShoriPhase(ShoriPhase::INPUT_PHASE);
            }

            if ($requestData['commandId'] === '') {
                //初期表示の場合－＞情報を取得し、食材情報を初期化する。
                $shokuzaiData = [];
                $softMeritData = [];
                if ($requestData['shoriMode'] === ShokuzaiMasterShoriMode::UPDATE_SHOKUZAI ||
                    $requestData['shoriMode'] === ShokuzaiMasterShoriMode::UPDATE_WITH_SOFT_MERIT ||
                    $requestData['shoriMode'] === ShokuzaiMasterShoriMode::COMPLETE) {
                    //食材IDから食材情報を取得
                    $shokuzaiData = $dao->selectShokuzaiData($requestData, $shiiresakiMaster['FDB使用区分']);
                    $shokuzaiData['FDB使用区分'] = $shiiresakiMaster['FDB使用区分'];

                    // 新規未承認でない場合
                    if (!($shokuzaiData['承認ステータス'] === ShoninStatus::UNAPPROVED_INSERT ||
                        $shokuzaiData['承認ステータス'] === ShoninStatus::FIRST_APPROVED_INSERT ||
                        $shokuzaiData['承認ステータス'] === ShoninStatus::REMANDED_INSERT ||
                        $shokuzaiData['承認ステータス'] === ShoninStatus::REJECTED_INSERT)) {
                        //企業食材マスタの存在チェック（企業側が削除したかどうかを判断する用）
                        $shokuzaiData['企業食材削除ﾌﾗｸﾞ'] = !$dao->selectExistKigyoShokuzai($shokuzaiData['企業CD'], $shokuzaiData['企業食材CD']);
                    }
                    //追加配送パターン情報の取得
                    $optionalDeliveryPattern = $dao->selectOptionalDeliveryPatternData($requestData);
                    $optionalDeliveryPatternCode = [];
                    $optionalDeliveryPatternName = [];
                    foreach ($optionalDeliveryPattern as $item) {
                        $optionalDeliveryPatternCode[] = $item['配送ﾊﾟﾀｰﾝCD'];
                        $optionalDeliveryPatternName[] = $item['配送ﾊﾟﾀｰﾝ名称'];
                    }
                    $shokuzaiData['追加配送ﾊﾟﾀｰﾝCD一覧'] = implode(',', $optionalDeliveryPatternCode);
                    $shokuzaiData['追加配送ﾊﾟﾀｰﾝ名称一覧'] = implode(',', $optionalDeliveryPatternName);

                    //N価の取得
                    $shokuzaiData["2価存在ﾌﾗｸﾞ"] = $shokuzaiData["3価存在ﾌﾗｸﾞ"] = false;
                    if ($otherMaster['N価使用区分'] <> 0) {
                        for ($i = 2; $i <= 3; $i++) {
                            $tankaN = $dao->selectGyoshaShokuzaiData_TankaN($requestData, (string)$i);
                            if (!empty($tankaN)) {
                                $shokuzaiData[$i . "価存在ﾌﾗｸﾞ"] = true;
                                $GyoshaShokuzaiData_useTankaN_Tenpo = $dao->selectGyoshaShokuzaiData_useTankaN_Tenpo((int)$requestData['shokuzaiId'], (string)$i, $requestData['baseDate']);
                                $GyoshaShokuzaiData_useTankaN_Area = $dao->selectGyoshaShokuzaiData_useTankaN_Area((int)$requestData['shokuzaiId'], (string)$i, $requestData['baseDate']);
                                $shokuzaiData[$i . "価使用中ﾌﾗｸﾞ"] = (!empty($GyoshaShokuzaiData_useTankaN_Tenpo) || !empty($GyoshaShokuzaiData_useTankaN_Area));
                                $tankaN['業者発注単位名称'] = $dao->selectUnitName($tankaN['業者発注単位']);
                                $tankaN['発注単位名称'] = $dao->selectUnitName($tankaN['発注単位']);
                                $shokuzaiData[$i . '価単価'] = $tankaN;
                            } else {
                                $shokuzaiData[$i . "価存在ﾌﾗｸﾞ"] = false;
                                $shokuzaiData[$i . "価使用中ﾌﾗｸﾞ"] = false;
                            }
                        }
                    }

                    //企業食材マスタのデータを取得
                    if ($shokuzaiData['承認ステータス'] === ShoninStatus::APPROVED ||
                        ($shokuzaiData['承認ステータス'] === ShoninStatus::UNAPPROVED_UPDATE && $otherMaster['業者委任ﾌﾗｸﾞ'] === "0")) {
                        $kigyoShokuzaiMaster = $dao->selectKigyoShokuzaiMasterData($requestData, $shokuzaiData['企業CD']);
                        if (!empty($kigyoShokuzaiMaster)) {
                            $shokuzaiData = array_merge($shokuzaiData, $kigyoShokuzaiMaster);
                        }
                    }
                    // 各種名称の取得
                    $shokuzaiData['大分類名称'] = $dao->selectDaibunruiName($shokuzaiData['企業CD'], $shokuzaiData['大分類CD']);
                    if (empty($shokuzaiData['大分類名称'])) {
                        throw new AspitException($this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, "大分類"));
                    }
                    $shokuzaiData['中分類名称'] = $dao->selectChubunruiName($shokuzaiData['企業CD'], $shokuzaiData['大分類CD'], $shokuzaiData['中分類CD']);
                    $shokuzaiData['配送ﾊﾟﾀｰﾝ名称'] = $dao->selectDeliveryPatternName($shokuzaiData['企業CD'], $shokuzaiData['仕入先CD'], $shokuzaiData['配送ﾊﾟﾀｰﾝCD']);

                    $shokuzaiData['添付ﾌｧｲﾙ名称1'] = $dao->selectAttachmentFileName($shokuzaiData['添付ﾌｧｲﾙID1']);
                    $shokuzaiData['添付ﾌｧｲﾙ名称2'] = $dao->selectAttachmentFileName($shokuzaiData['添付ﾌｧｲﾙID2']);
                    $shokuzaiData['添付ﾌｧｲﾙ名称3'] = $dao->selectAttachmentFileName($shokuzaiData['添付ﾌｧｲﾙID3']);

                    $shokuzaiData['業者単価単位名称'] = $dao->selectUnitName($shokuzaiData['業者単価単位']);
                    $shokuzaiData['企業単価単位名称'] = $dao->selectUnitName($shokuzaiData['単価単位']);
                    $shokuzaiData['業者発注単位名称'] = $dao->selectUnitName($shokuzaiData['業者発注単位']);
                    $shokuzaiData['企業発注単位名称'] = $dao->selectUnitName($shokuzaiData['企業発注単位']);

                    //承認ルートのリストを取得
                    if ($shokuzaiData['食材承認ﾙｰﾄCD'] !== '0') {
                        $shokuzaiData['食材承認ﾙｰﾄ名称'] = $dao->selectShoninRouteName($shokuzaiData['企業CD'], $shokuzaiData['食材承認ﾙｰﾄCD']);
                    }

                    // 却下理由を取得
                    if ($shokuzaiData['承認ステータス'] === ShoninStatus::REJECTED_INSERT ||
                        $shokuzaiData['承認ステータス'] === ShoninStatus::REJECTED_UPDATE) {
                        $shokuzaiData['却下理由'] = $dao->selectRejectReasonData($requestData);
                    }
                }

                if ($requestData['shoriMode'] == ShokuzaiMasterShoriMode::INSERT_WITH_SOFT_MERIT ||
                    $requestData['shoriMode'] == ShokuzaiMasterShoriMode::UPDATE_WITH_SOFT_MERIT) {
                    if ($requestData['shoriMode'] === ShokuzaiMasterShoriMode::INSERT_WITH_SOFT_MERIT) {
                        //[WJ_食材登録依頼一覧]から遷移元画面の設定情報を取得
                        $softMeritData = $dao->selectFoodRegisterRequestData($requestData);
                    } else {
                        //[WJ_見積依頼一覧]から遷移元画面の設定情報を取得
                        $softMeritData = $dao->selectEstimateRequestData($requestData, self::NOTE_MAX_LENGTH);
                    }
                }

                switch ($requestData['shoriMode']) {
                    case ShokuzaiMasterShoriMode::UPDATE_SHOKUZAI:
                    case ShokuzaiMasterShoriMode::COMPLETE:
                        $shokuzai = Tmf210ShokuzaiData::createInitializeModeWithRecordData($requestData, $shokuzaiData);
                        break;
                    case ShokuzaiMasterShoriMode::INSERT_WITH_SOFT_MERIT:
                        $shokuzai = Tmf210ShokuzaiData::createInitializeModeWithSoftMeritData($requestData, $softMeritData);
                        break;
                    case ShokuzaiMasterShoriMode::UPDATE_WITH_SOFT_MERIT:
                        $shokuzai = Tmf210ShokuzaiData::createInitializeModeWithRecordDataAndSoftMeritData($requestData, $shokuzaiData, $softMeritData);
                        break;
                    default:
                        $shokuzai = Tmf210ShokuzaiData::createInitializeMode($requestData);
                }
            } else {
                // 前画面の入力内容を引き継ぐ
                $shokuzai = Tmf210ShokuzaiData::createByRequestData($requestData);
                // 押下ボタンを元に処理フェーズを再度判断
                switch ($requestData['commandId']) {
                    case 'commandNext':
                        //「次へ」－＞確認フェーズ
                        $shoriPhase->setShoriPhase(ShoriPhase::CONFIRM_PHASE);
                        break;
                    case 'actionEditData':
                    case 'commandCorrect':
                    case 'commandDuplicate':
                        //「内容を修正するボタン」
                        //「入力内容の修正」
                        //「複写登録」－＞入力フェーズ
                        $shoriPhase->setShoriPhase(ShoriPhase::INPUT_PHASE);
                        break;
                    case 'commandConfirmInput':
                        // 「入力内容の確認」－＞確認フェーズ
                        $shoriPhase->setShoriPhase(ShoriPhase::CONFIRM_PHASE);
                        break;
                    case 'commandConfirmCancelDelete':
                        // 「削除予定解除確認」－＞確認フェーズ
                        $shoriPhase->setShoriPhase(ShoriPhase::CONFIRM_PHASE);
                        break;
                    case 'commandConfirmDelete':
                        // 「削除確認」－＞確認フェーズ
                        $shoriPhase->setShoriPhase(ShoriPhase::CONFIRM_PHASE);
                        break;
                    case 'commandBack':
                        // 「戻る」－＞参照フェーズ（処理フェーズの書き換え不要）
                        break;
                }
            }

            if ($shoriPhase->isConfirm()) {
                $requestData += [
                    'daibunruiCode'       => '',
                    'chubunruiCode'       => '',
                    'deliveryPatternCode' => '',
                ];
                if (!$this->notEmpty($requestData['daibunruiCode'])) {
                    throw new AspitException($this->getMessage(CODE_VALIDATE_SELECTION_REQUIRED, '大分類'));
                }
                if ($otherMaster['中分類マスタ存在ﾌﾗｸﾞ']) {
                    if (!$this->notEmpty($requestData['chubunruiCode'])) {
                        throw new AspitException($this->getMessage(CODE_VALIDATE_SELECTION_REQUIRED, '中分類'));
                    }
                }
                if (!$this->notEmpty($requestData['deliveryPatternCode'])) {
                    throw new AspitException($this->getMessage(CODE_VALIDATE_SELECTION_REQUIRED, '配送パターン'));
                }

                //マスタ設定で引継情報の書き換えを判断
                if (!$shokuzai->isInsertShoninStatus() && $shokuzaiRuleMaster->isKigyoOnly_changeAuthorityUpdate_itemInfoKanri()) {
                    $shokuzai->setValue('itemInfoKanriKubun', $shokuzai->getValue('itemInfoKanriKubunOriginal'));
                    $shokuzai->setValue('relatedItemInfo', $shokuzai->getValue('relatedItemInfoOriginal'));
                }
                if (!$otherMaster['発注ｺﾝﾄﾛｰﾙ存在ﾌﾗｸﾞ']) {
                    $shokuzai->setValue('memo', $shokuzai->getValue('memoOriginal'));
                    $shokuzai->setValue('memo_2', $shokuzai->getValue('memoOriginal_2'));
                    $shokuzai->setValue('memo_3', $shokuzai->getValue('memoOriginal_3'));
                }

                // 押下ボタンを元に必要なチェック処理を判断
                switch ($requestData['commandId']) {
                    case 'commandNext':
                        //「次へ」－＞新規登録前のデータチェック処理を実施
                        $temp = $this->validateDataForInsert($shokuzai, $shokuzaiRuleMaster, $otherMaster);
                        $validateError = $temp['validateError'];
                        $resultMessage = $temp['errorMessage'];
                        if (!$validateError) {
                            $resultMessage = $resultMessage . "以下の内容で登録申請いたします。\n" .
                                "入力内容をご確認ください。\n" .
                                "問題が無ければ「申請」ボタンを押してください。\n" .
                                "修正を行う場合は、「入力内容の修正」ボタンを押してください。";
                        }
                        break;
                    case 'commandConfirmInput':
                        //「入力内容の確認」
                        $temp = $this->validateDataForUpdate($shokuzai, $shokuzaiRuleMaster, $shiiresakiMaster, $otherMaster, $createDateTime, false, $errorDeliveryPatternList);
                        $validateError = $temp['validateError'];
                        $resultMessage = $temp['errorMessage'];
                        $isDeliveryPatternChangeControl = $temp['currentIsDeliveryPatternChangeControl'];
                        if (!$validateError) {
                            $resultMessage = $resultMessage . "以下の内容で申請いたします。\n" .
                                "入力内容をご確認ください。\n" .
                                "問題が無ければ「申請」ボタンを押してください。\n" .
                                "修正を行う場合は、「入力内容の修正」ボタンを押してください。";
                        }
                        break;
                    case 'commandConfirmCancelDelete':
                        //「削除予定解除確認」－＞更新前のデータチェック処理を実施
                        $temp = $this->validateDataForUpdate($shokuzai, $shokuzaiRuleMaster, $shiiresakiMaster, $otherMaster, $createDateTime, true, $errorDeliveryPatternList);
                        $validateError = $temp['validateError'];
                        $resultMessage = $temp['errorMessage'];
                        if (!$validateError) {
                            $resultMessage = $resultMessage . "以下の食材の削除予定を解除いたします。\n" .
                                "食材の内容をご確認ください。\n" .
                                "誤りが無ければ「削除予定解除」ボタンを押してください。";
                        }
                        break;
                    case 'commandConfirmDelete':
                        //「削除確認」－＞削除処理前のデータチェック処理を実施
                        $resultMessage = $this->validateDataForDelete($shokuzai);
                        if ($resultMessage === '') {
                            $resultMessage = "以下の食材を削除いたします。\n" .
                                "食材の内容をご確認ください。\n" .
                                "誤りが無ければ「削除」ボタンを押してください。";
                        } else {
                            $validateError = true;
                        }
                        break;
                }
            }

            $resultCode = CODE_SUCCESSFUL;

            if ($shoriPhase->isInput()) {
                //単位データの取得
                $selectDao = new SelectboxUnitDao($this);
                foreach ($selectDao->selectList([]) as $data) {
                    $unitData[$data['code']] = $data['name'];
                }
                $unitData = ['-1' => '単位を選択してください'] + $unitData;
            }
            // $otherMasterをJSON用に変換
            $otherMaster = $dao->convertOtherMaster($otherMaster);

        } catch (AspitNoRecordException $e) {
            $resultCode = '9999';
            $resultMessage = "該当の食材は、他のユーザーによりデータが削除されています";
        } catch (AspitDatabaseException $e) {
            $resultCode = $e->getCode();
            $this->logger->error('食材情報取得エラー', $e);
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        } catch (AspitException $e) {
            $this->logger->error('Tmf210Controller->loadShokuzai：' . $e);
            if ($e->getCode() === 0) {
                $resultCode = '9999';
                $resultMessage = $e->getMessage();
            } else {
                //エラーコードがある場合、js側でメッセージを決定するのでここでは空をセットする
                $resultCode = $e->getCode();
                $resultMessage = '';
            }
        }

        // 処理成功で確認画面を表示する場合は、CTPを切替
        if ($resultCode === CODE_SUCCESSFUL) {
            switch ($shoriPhase->getShoriPhase()) {
                case ShoriPhase::REFER_PHASE:
                case ShoriPhase::CONFIRM_PHASE:
                case ShoriPhase::COMPLETE_PHASE:
                    $this->viewBuilder()->setTemplate('load_shokuzai_confirm');
                    break;
            }
        }

        //View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'shoriPhase', 'requestData', 'shokuzai', 'unitData',
            'controlMaster', 'shiiresakiMaster', 'shokuzaiRuleMaster', 'otherMaster', 'validateError', 'errorDeliveryPatternList', 'isDeliveryPatternChangeControl'));
    }

    /**
     * 企業CD依存の情報取得処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf210/getKigyoData で呼ばれる。
     */
    public function getKigyoData()
    {
        $this->logger->operation('企業CD依存の情報取得処理');
        $this->logger->debug('Tmf210Controller->getKigyoData：更新処理' . var_export($this->request->getData(), TRUE));

        $shokuzaiRuleMaster = new ShokuzaiRuleMaster([]);
        $otherMaster = [];
        try {
            $requestData = $this->request->getData();
            $dao = new Tmf210Dao($this);
            $shokuzaiRuleMaster = $dao->selectShokuzaiRuleMaster((string)$requestData['kigyoCode'], $this->getWorkComCode())->getJsArrayData();
            //その他マスタの取得
            $otherMaster_raw = $dao->selectOtherMaster((string)$requestData['kigyoCode'], $this->getWorkComCode());
            $otherMaster = $dao->convertOtherMaster($otherMaster_raw);
            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $resultCode = $e->getCode();
            $this->logger->error('企業CD依存の情報取得処理エラー', $e);
        }

        //返却形式をJSON指定
        $this->response->withType('application/json');
        //結果返却
        $this->set(compact('resultCode', 'shokuzaiRuleMaster', 'otherMaster'));
    }

    /**
     * データチェック処理：新規登録時
     *
     * @param Tmf210ShokuzaiData $shokuzaiData        食材データ
     * @param ShokuzaiRuleMaster $shokuzaiRuleMaster  登録ルールマスタ
     * @param array              $otherMaster         その他マスタ情報
     * @return array                                  [
     *                                                'validateError' => {bool} true：登録NG false：登録可
     *                                                'errorMessage'  => {string} エラーメッセージ
     *                                                ]
     *                                                ※企業食材CDの重複チェックNG時は警告メッセージを表示するがDB更新自体は可能
     * @throws AspitDatabaseException
     * @throws AspitException
     * @throws AspitDatabaseArgumentException
     */
    private function validateDataForInsert(Tmf210ShokuzaiData $shokuzaiData, ShokuzaiRuleMaster $shokuzaiRuleMaster, array $otherMaster): array
    {
        $dao = new Tmf210Dao($this);
        $shokuzaiId = $shokuzaiData->getShokuzaiId();
        $shoriMode = $shokuzaiData->getValue('shoriMode');

        $validateError = true;
        $errorMessage = '';

        // 企業食材CDのバリデーション
        if ($shokuzaiRuleMaster->isAutoNumber()) {
            //自動付番処理
            $temp = $dao->selectRuleAndAutoKigyoShokuzaiCode($shokuzaiData->getValue('kigyoCode'), $this->getAspitSession()->workComCode(), $shokuzaiData->getValue('shiiresakiShokuzaiCode'), $shokuzaiRuleMaster);
            if ($temp['autoKigyoShokuzaiCode'] === '') {
                //指定コード範囲で自動付番の場合 And 自動承認でない場合は企業側で承認時にルールの見直し等を行うため、仕入先側の登録のタイミングではチェックNGにしない
                if ($shokuzaiRuleMaster->isAutoNumberPrefix() || ($shokuzaiRuleMaster->isAutoNumberRange() && $shokuzaiData->isAutoShonin($otherMaster['食材自動承認区分']))) {
                    $errorMessage = $temp['errorMessage'];
                    return compact('validateError', 'errorMessage');
                }
            }
            $shokuzaiData->setValue('kigyoShokuzaiCodeForValidate', $temp['autoKigyoShokuzaiCode']);
        } else {
            $shokuzaiData->setValue('kigyoShokuzaiCode', $shokuzaiRuleMaster->getShokuzaiCodePrefix() . $shokuzaiData->getKigyoShokuzaiCodeSuffix($shokuzaiRuleMaster));
            $shokuzaiData->setValue('kigyoShokuzaiCodeForValidate', $shokuzaiData->getValue('kigyoShokuzaiCode'));
        }

        //相場品使用チェック
        if ($shokuzaiData->getValue('soubahinKubun') === SoubahinKubun::SOUBAHIN) {
            if ($otherMaster['相場品使用区分'] === SoubahinKubun::NORMAL) {
                $errorMessage = '相場品使用区分が「使用不可」のため「相場品の登録」はできません。';
                return compact('validateError', 'errorMessage');
            }
        }

        //食材コード重複チェック
        //業者食材ｺｰﾄﾞの重複チェック
        if ($dao->selectExistGyoshaShokuzai($this->getWorkComCode(), $shokuzaiData->getValue('shiiresakiShokuzaiCode'), $shokuzaiData->getValue('kigyoCode'))) {
            $errorMessage = "仕入先コード「{$this->getWorkComCode()}」・仕入先食材コード「{$shokuzaiData->getValue('shiiresakiShokuzaiCode')}」・企業コード「{$shokuzaiData->getValue('kigyoCode')}」は、\n" .
                "すでに登録済みです。コードが重複しないように登録をお願いします。";
            return compact('validateError', 'errorMessage');
        }
        if ($shokuzaiData->getValue('kigyoShokuzaiCodeForValidate') <> '' && !$shokuzaiRuleMaster->isAutoNumberRange()) {
            //企業食材ｺｰﾄﾞの重複チェック（メッセージは表示するが更新は可能）
            if ($dao->selectExistKigyoShokuzaiCode_Gyosha($shokuzaiId, $this->getWorkComCode(), $shokuzaiData->getValue('kigyoShokuzaiCodeForValidate'), $shokuzaiData->getValue('kigyoCode'))) {
                $errorMessage = "仕入先コード「{$this->getWorkComCode()}」・企業食材コード「{$shokuzaiData->getValue('kigyoShokuzaiCodeForValidate')}」・企業コード「{$shokuzaiData->getValue('kigyoCode')}」はすでに登録があります。\n";
            }
        }

        //関連商品情報チェック
        if ($shoriMode === ShokuzaiMasterShoriMode::INSERT_WITH_FDB) {
            if (!$dao->selectValidateExistKigyoReleaseItem($shokuzaiData, $this->getWorkComCode())) {
                //チェックOK
            } else {
                if ($shokuzaiData->getValue('relatedItemInfo') === '1') {
                    $errorMessage = "関連商品情報で全企業と関連付けできない商品が選択されています。\n" .
                        "「企業毎」に変更するか、関連削除ボタンを押してください。";
                    return compact('validateError', 'errorMessage');
                }
                if (!$dao->selectValidateExistKigyoReleaseItemConfig($shokuzaiData, $shokuzaiData->getValue('kigyoCode'))) {
                    $errorMessage = "関連商品情報で関連付けできない商品が選択されています。\n" .
                        "関連削除ボタンを押してください。";
                    return compact('validateError', 'errorMessage');
                }
            }
        }

        $validateError = false;
        $shokuzaiData->setValue('differenceType', '1');

        return compact('validateError', 'errorMessage');
    }

    /**
     * データチェック処理：削除処理時
     *
     * @param Tmf210ShokuzaiData $shokuzaiData 食材データ
     * @return string $errorMessage エラーメッセージ（正常終了は空文字）
     * @throws AspitDatabaseException
     */
    private function validateDataForDelete(Tmf210ShokuzaiData $shokuzaiData): string
    {
        $dao = new Tmf210Dao($this);
        $shokuzaiId = $shokuzaiData->getShokuzaiId();
        if ($dao->selectValidateDeleteKigyoShokuzai($shokuzaiId) ||
            $dao->selectValidateDeleteShokuzaiTenpoTanka($shokuzaiId) ||
            $dao->selectValidateDeleteShokuzaiChikuTanka($shokuzaiId) ||
            $dao->selectValidateDeleteTMPShiiresakiShokuzaiMasterFirstApproved($shokuzaiId)) {
            return "企業食材で使用中のため削除できません。";
        }
        return '';
    }

    /**
     * データチェック処理：更新時
     *
     * @param Tmf210ShokuzaiData $shokuzaiData                   食材データ
     * @param ShokuzaiRuleMaster $shokuzaiRuleMaster             登録ルールマスタ
     * @param array              $shiiresakiMaster               仕入先マスタデータ取得処理。
     * @param array              $otherMaster                    その他マスタ情報
     * @param string             $createDateTime                 ワークテーブル作成日時
     * @param bool               $cancelDeleteFlag               削除予定解除時はtrueを渡す
     * @param array              $errorDeliveryPatternList       エラーとなる配送パターン（参照渡し）
     * @param bool               $isDeliveryPatternChangeControl エラー配送パターンの警告表示を無視して遷移してきた場合True（規定値：False）
     * @return array                                  [
     *                                                           'validateError' => {bool} true：登録NG false：登録可
     *                                                           'errorMessage'  => {string} エラーメッセージ
     *                                                           ]
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     * @throws AspitDatabaseArgumentException
     */
    private function validateDataForUpdate(Tmf210ShokuzaiData $shokuzaiData, ShokuzaiRuleMaster $shokuzaiRuleMaster, array $shiiresakiMaster, array $otherMaster, string $createDateTime,
                                           bool               $cancelDeleteFlag, array &$errorDeliveryPatternList, bool $isDeliveryPatternChangeControl = false): array
    {
        $dao = new Tmf210Dao($this);
        $shokuzaiId = $shokuzaiData->getShokuzaiId();
        $gyoshaShokuzaiByShokuzaiId = $dao->selectExistGyoshaShokuzaiByShokuzaiId($shokuzaiId);

        $validateError = true;
        $errorMessage = '';
        $currentIsDeliveryPatternChangeControl = false;

        if (empty($gyoshaShokuzaiByShokuzaiId)) {
            $errorMessage = "仕入先コード「{$this->getWorkComCode()}」・仕入先食材コード「{$shokuzaiData->getValue('shiiresakiShokuzaiCode')}」・企業コード「{$shokuzaiData->getValue('kigyoCode')}」は、\n" .
                "他のユーザによりすでにデータが削除されています。";
            return compact('validateError', 'errorMessage');
        }

        // 削除予定チェック（削除予定解除の場合はこのチェックのみ）
        if ($cancelDeleteFlag) {
            if ($gyoshaShokuzaiByShokuzaiId['削除予定日付'] === '9999/99/99') {
                $errorMessage = "仕入先コード「{$this->getWorkComCode()}」・仕入先食材コード「{$shokuzaiData->getValue('shiiresakiShokuzaiCode')}」・企業コード「{$shokuzaiData->getValue('kigyoCode')}」は、\n" .
                    "他のユーザによりすでに削除予定が解除されています。";
            } else {
                // チェックOK
                $validateError = false;
            }
            return compact('validateError', 'errorMessage');
        }
        // 削除予定チェック
        if ($gyoshaShokuzaiByShokuzaiId['削除予定日付'] !== '9999/99/99') {
            $errorMessage = "仕入先コード「{$this->getWorkComCode()}」・仕入先食材コード「{$shokuzaiData->getValue('shiiresakiShokuzaiCode')}」・企業コード「{$shokuzaiData->getValue('kigyoCode')}」は、\n" .
                "削除予定になっている為、更新できません。";
            return compact('validateError', 'errorMessage');
        }

        // 企業食材CDのバリデーション
        if ($shokuzaiData->isUnapprovedInsert()) {
            if ($shokuzaiRuleMaster->isAutoNumber()) {
                //自動付番処理
                $temp = $dao->selectRuleAndAutoKigyoShokuzaiCode($shokuzaiData->getValue('kigyoCode'), $this->getAspitSession()->workComCode(), $shokuzaiData->getValue('shiiresakiShokuzaiCode'), $shokuzaiRuleMaster);
                if ($temp['autoKigyoShokuzaiCode'] === '') {
                    //指定コード範囲で自動付番の場合 And 自動承認でない場合は企業側で承認時にルールの見直し等を行うため、仕入先側の登録のタイミングではチェックNGにしない
                    if ($shokuzaiRuleMaster->isAutoNumberPrefix() || ($shokuzaiRuleMaster->isAutoNumberRange() && $shokuzaiData->isAutoShonin($otherMaster['食材自動承認区分']))) {
                        $errorMessage = $temp['errorMessage'];
                        return compact('validateError', 'errorMessage');
                    }
                }
                $shokuzaiData->setValue('kigyoShokuzaiCodeForValidate', $temp['autoKigyoShokuzaiCode']);
            } else {
                $shokuzaiData->setValue('kigyoShokuzaiCode', $shokuzaiRuleMaster->getShokuzaiCodePrefix() . $shokuzaiData->getKigyoShokuzaiCodeSuffix($shokuzaiRuleMaster));
                $shokuzaiData->setValue('kigyoShokuzaiCodeForValidate', $shokuzaiData->getValue('kigyoShokuzaiCode'));
            }
        }

        //相場品使用チェック
        if ($shokuzaiData->getValue('soubahinKubun') === SoubahinKubun::SOUBAHIN) {
            if ($otherMaster['相場品使用区分'] === SoubahinKubun::NORMAL) {
                $errorMessage = '相場品使用区分が「使用不可」のため「相場品の登録」はできません。';
                return compact('validateError', 'errorMessage');
            }
        }

        //食材コード重複チェック
        if ($shokuzaiData->getValue('shiiresakiShokuzaiCode') !== $gyoshaShokuzaiByShokuzaiId['業者食材CD']) {

            //業者食材ｺｰﾄﾞの重複チェック
            if ($dao->selectExistGyoshaShokuzai($this->getWorkComCode(), $shokuzaiData->getValue('shiiresakiShokuzaiCode'), $shokuzaiData->getValue('kigyoCode'))) {
                $errorMessage = "仕入先コード「{$this->getWorkComCode()}」・仕入先食材コード「{$shokuzaiData->getValue('shiiresakiShokuzaiCode')}」・企業コード「{$shokuzaiData->getValue('kigyoCode')}」は、\n" .
                    "すでに登録済みです。コードが重複しないように登録をお願いします。";
                return compact('validateError', 'errorMessage');
            }
        }
        if ($shokuzaiData->isUnapprovedInsert()) {
            if ($shokuzaiData->getValue('kigyoShokuzaiCodeForValidate') <> '' && !$shokuzaiRuleMaster->isAutoNumberRange()) {
                //企業食材ｺｰﾄﾞの重複チェック（メッセージは表示するが更新は可能）
                if ($dao->selectExistKigyoShokuzaiCode_Gyosha($shokuzaiId, $this->getWorkComCode(), $shokuzaiData->getValue('kigyoShokuzaiCodeForValidate'), $shokuzaiData->getValue('kigyoCode'))) {
                    $errorMessage = "仕入先コード「{$this->getWorkComCode()}」・企業食材コード「{$shokuzaiData->getValue('kigyoShokuzaiCodeForValidate')}」・企業コード「{$shokuzaiData->getValue('kigyoCode')}」はすでに登録があります。\n";
                }
            }
        }

        // 企業更新チェック
        if ($shokuzaiData->isUnapprovedInsert()) {
            if ($dao->selectValidateKigyoUpdate($this->getWorkComCode(), $shokuzaiData->getValue('kigyoCode'), $shokuzaiData->getValue('shiiresakiShokuzaiCode'))) {
                $errorMessage = "他のユーザからの更新があった為、更新できません。";
                return compact('validateError', 'errorMessage');
            }
        }
        // 配送ﾊﾟﾀｰﾝ実績チェック
        if (!$shokuzaiData->isUnapprovedInsert() && $otherMaster['発注ｺﾝﾄﾛｰﾙ存在ﾌﾗｸﾞ']) {
            $deliveryPatternCodeArray = [];            //登録予定の配送ﾊﾟﾀｰﾝ設定
            $originalDeliveryPatternCodeArray = [];    //現在登録されている配送ﾊﾟﾀｰﾝ設定
            $deleteTargetDeliveryPatternCode = [];  //削除されることになる配送ﾊﾟﾀｰﾝCD

            $deliveryPatternCodeArray += $shokuzaiData->getOptionalDeliveryPatternCodeArray();
            $deliveryPatternCodeArray[] = $shokuzaiData->getValue('deliveryPatternCode');

            $originalDeliveryPatternCodeArray += $shokuzaiData->getOptionalDeliveryPatternCodeArrayOriginal();
            $originalDeliveryPatternCodeArray[] = $shokuzaiData->getValue('deliveryPatternCodeOriginal');

            foreach ($originalDeliveryPatternCodeArray as $value) {
                if (!in_array($value, $deliveryPatternCodeArray, true)) {
                    $deleteTargetDeliveryPatternCode[] = $value;
                }
            }
            $errorDeliveryPatternList = $dao->selectValidateRemovedDeliveryPatternNoUsed($shokuzaiData->getValue('kigyoCode'), $this->getWorkComCode(),
                $shokuzaiData->getValue('kigyoShokuzaiCode'), $deleteTargetDeliveryPatternCode);
            if (!empty($errorDeliveryPatternList)) {
                if ($dao->selectExistsDeliveryPatternChangeControl($shokuzaiData->getValue('kigyoCode'), $this->getWorkComCode())) {
                    //配送パターン変更制御設定あり（更新可能）
                    $errorMessage = "変更前の配送パターンで、発注締前のデータが存在します。\n" .
                        "配送パターンを変更すると、外食企業様の発注入力画面で該当データの表示・修正ができなくなります。\n" .
                        "（発注締前のデータは、変更前の配送パターン情報で締められます）\n" .
                        "以下対象の配送パターン表および入力内容をご確認いただき、問題無ければ「申請」ボタンを押してください。\n" .
                        "修正を行う場合は、「入力内容の修正」ボタンを押してください。\n";
                    if (!$isDeliveryPatternChangeControl) {
                        //警告画面から遷移してきた場合を除いて、エラー扱いとする。
                        //ただし、あくまで警告なので以降のチェックも実施し、異常があればそちらを優先する。
                        $currentIsDeliveryPatternChangeControl = true;
                    }
                } else {
                    //配送パターン変更制御設定なし（更新不可）
                    $errorMessage = "発注締前のデータが存在するため、配送パターンは変更できません。\n" .
                        "「入力内容の修正」で前の画面に戻り、配送パターンを現在の設定値に戻してください。\n" .
                        "＜対象の配送パターン＞ \n";
                    return compact('validateError', 'errorMessage');
                }
            }
        }
        // ○価削除チェック
        if ($shokuzaiData->getValue('tankaExistFlagOriginal_2') === "1" && $shokuzaiData->getValue('tankaExistFlag_2') === "0") {
            if ($dao->selectGyoshaShokuzaiData_useTankaN_Tenpo($shokuzaiData->getShokuzaiId(), "2", $this->getBaseDate())) {
                $errorMessage = '店舗で使用中のため単価２の削除はできません';
                return compact('validateError', 'errorMessage');
            }
            if ($dao->selectGyoshaShokuzaiData_useTankaN_Area($shokuzaiData->getShokuzaiId(), "2", $this->getBaseDate())) {
                $errorMessage = '地区で使用中のため単価２の削除はできません';
                return compact('validateError', 'errorMessage');
            }
        }
        if ($shokuzaiData->getValue('tankaExistFlagOriginal_3') === "1" && $shokuzaiData->getValue('tankaExistFlag_3') === "0") {
            if ($dao->selectGyoshaShokuzaiData_useTankaN_Tenpo($shokuzaiData->getShokuzaiId(), "3", $this->getBaseDate())) {
                $errorMessage = '店舗で使用中のため単価３の削除はできません';
                return compact('validateError', 'errorMessage');
            }
            if ($dao->selectGyoshaShokuzaiData_useTankaN_Area($shokuzaiData->getShokuzaiId(), "3", $this->getBaseDate())) {
                $errorMessage = '地区で使用中のため単価３の削除はできません';
                return compact('validateError', 'errorMessage');
            }
        }
        //企業データ更新区分の判断
        $kigyoDataUpdateKubun = $dao->getKigyoDataUpdateKubun($shokuzaiData, $otherMaster, $shokuzaiRuleMaster);
        $shokuzaiData->setValue('kigyoDataUpdateKubun', $kigyoDataUpdateKubun);
        //更新項目があるかどうかの取得

        if ($dao->selectExistChangedColumn($shokuzaiData, $otherMaster, $shiiresakiMaster['FDB使用区分'], $createDateTime, $kigyoDataUpdateKubun)) {
            //更新項目が承認が必要な項目かどうかを判断する
            if ($dao->selectExistUpdateShoninRequiredItem($shokuzaiData, $otherMaster, $shokuzaiRuleMaster, $kigyoDataUpdateKubun, $shiiresakiMaster['FDB使用区分'])) {
                $shokuzaiData->setValue('differenceType', '1'); //NEED_APPROVAL
            } else {
                $shokuzaiData->setValue('differenceType', '2'); //NOT_NEED_APPROVAL
            }
        } else {
            //商品情報の登録にも変更がないかを確認
            if ($shiiresakiMaster['FDB使用区分'] === '1' && $shokuzaiData->IsChangedShohinInfoSetting()) {
                $shokuzaiData->setValue('differenceType', '2'); //NOT_NEED_APPROVAL
            } else {
                //更新対象項目区分=NONE
                $shokuzaiData->setValue('differenceType', '9'); //NONE
            }
        }

        if (!$currentIsDeliveryPatternChangeControl || $isDeliveryPatternChangeControl) {
            $validateError = false;
        }
        return compact('validateError', 'errorMessage', 'currentIsDeliveryPatternChangeControl');
    }

    /**
     * 食材の登録・更新・削除処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf210/updateShokuzai で呼ばれる。
     */
    public
    function updateShokuzai()
    {
        $this->logger->operation('食材の登録・更新・削除処理');
        $this->logger->debug('Tmf210Controller->updateShokuzai：食材の登録・更新・削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tmf210Dao($this);
        $shokuzaiId = 0;
        $kigyoShokuzaiCode = '';
        $isDeliveryPatternChangeControl = false;
        $validateError = false;
        $requestData = $this->request->getData() + [
                'isDeliveryPatternChangeControl' => '0',
                'createDateTime'                 => '',
            ];
        $errorDeliveryPatternList = [];
        $createDateTime = $requestData['createDateTime'];

        try {
            // 前画面の入力内容を引き継ぐ
            $shokuzai = Tmf210ShokuzaiData::createByRequestData($requestData);
            $shiiresakiMaster = $dao->selectShiiresakiMaster($this->getWorkComCode());
            $shokuzaiRuleMaster = $dao->selectShokuzaiRuleMaster($shokuzai->getValue('kigyoCode'), $this->getWorkComCode());
            $otherMaster = $dao->selectOtherMaster($shokuzai->getValue('kigyoCode'), $this->getWorkComCode());

            if ($requestData['daibunruiCode'] === "") {
                $this->set('resultCode', CODE_UNEXPECTED_ERROR);
                $this->set('resultMessage', $this->getMessage(CODE_VALIDATE_SELECTION_REQUIRED, '大分類'));
                return;
            }
            if ($requestData['chubunruiCode'] === "") {
                $this->set('resultCode', CODE_UNEXPECTED_ERROR);
                $this->set('resultMessage', $this->getMessage(CODE_VALIDATE_SELECTION_REQUIRED, '中分類'));
                return;
            }
            if ($requestData['deliveryPatternCode'] === "") {
                $this->set('resultCode', CODE_UNEXPECTED_ERROR);
                $this->set('resultMessage', $this->getMessage(CODE_VALIDATE_SELECTION_REQUIRED, '配送パターン'));
                return;
            }

            $resultMessage = '';
            switch ($requestData['commandId']) {
                case 'commandRequest':
                    if ($shokuzai->isUpdateMode()) {
                        //更新
                        //更新前のデータチェック処理
                        $temp = $this->validateDataForUpdate($shokuzai, $shokuzaiRuleMaster, $shiiresakiMaster, $otherMaster, $createDateTime, false, $errorDeliveryPatternList, $requestData['isDeliveryPatternChangeControl'] === '1');
                        $resultMessage = $temp['errorMessage'];
                        $validateError = $temp['validateError'];
                        $isDeliveryPatternChangeControl = $temp['currentIsDeliveryPatternChangeControl'];
                        if (!$validateError) {
                            if ($shokuzai->isUnapprovedInsert() && $shokuzai->isAutoShonin($otherMaster['食材自動承認区分']) && $shokuzaiRuleMaster->isAutoNumber()) {
                                //自動承認あり AND 自動付番設定ありの場合は自動付番した企業食材CDでデータを登録する
                                $shokuzai->setValue('kigyoShokuzaiCode', $shokuzai->getValue('kigyoShokuzaiCodeForValidate'));
                            }
                        }
                    } else {
                        //登録
                        //登録前のデータチェック処理（業者食材マスタの企業食材CDの重複がこのタイミングで起こっても確認画面には戻らずDB更新する）
                        $temp = $this->validateDataForInsert($shokuzai, $shokuzaiRuleMaster, $otherMaster);
                        $validateError = $temp['validateError'];
                        $resultMessage = $temp['errorMessage'];
                        if (!$validateError) {
                            if ($shokuzai->isAutoShonin($otherMaster['食材自動承認区分']) && $shokuzaiRuleMaster->isAutoNumber()) {
                                //自動承認あり AND 自動付番設定ありの場合は自動付番した企業食材CDでデータを登録する
                                $shokuzai->setValue('kigyoShokuzaiCode', $shokuzai->getValue('kigyoShokuzaiCodeForValidate'));
                            }
                        }
                    }

                    if (!$validateError) {
                        //食材自動切替処理も含めた自動承認・自動切替の判断
                        if ($shokuzai->isAutoShonin($otherMaster['食材自動承認区分'])) {
                            $kigyoShokuzai = $dao->selectValidateShoninData($shokuzai->getValue('kigyoCode'), $shokuzai->getValue('kigyoShokuzaiCode'));
                            //企業食材自動切替DB処理区分を判断する
                            if (!empty($kigyoShokuzai)) {
                                if ($kigyoShokuzai['新仕入先開始日'] === '9999/99/99' || $kigyoShokuzai['新仕入先開始日'] > date_create_immutable('today')->format(DateTimeUtility::DATE)) {
                                    $shokuzaiId = $kigyoShokuzai['旧食材ID'];
                                } else {
                                    $shokuzaiId = $kigyoShokuzai['新食材ID'];
                                }
                                if (!$shokuzai->isUpdateMode()) {
                                    if ($otherMaster['食材自動切換区分'] === '1') {
                                        if ($dao->selectExistGyoshaShokuzai_autoSwitch($kigyoShokuzai, $this->getWorkComCode(), $shokuzai->getValue('handlingDateStart'))) {
                                            $shokuzai->setValue('kigyoDataAutoSwitchDBKubun', '3'); // UPDATE_AUTO_SWITCHED
                                        } else {
                                            $shokuzai->setValue('kigyoDataAutoSwitchDBKubun', '0'); // NOT_UPDATE
                                        }
                                    } else {
                                        $shokuzai->setValue('kigyoDataAutoSwitchDBKubun', '0'); // NOT_UPDATE
                                    }
                                } else {
                                    if ($shokuzai->getShokuzaiId() <> $shokuzaiId) {
                                        if ($otherMaster['食材自動切換区分'] === '1') {
                                            if ($dao->selectExistGyoshaShokuzai_autoSwitch($kigyoShokuzai, $this->getWorkComCode(), $shokuzai->getValue('handlingDateStart'))) {
                                                $shokuzai->setValue('kigyoDataAutoSwitchDBKubun', '3'); // UPDATE_AUTO_SWITCHED
                                            } else {
                                                $shokuzai->setValue('kigyoDataAutoSwitchDBKubun', '0'); // NOT_UPDATE
                                            }
                                        } else {
                                            $shokuzai->setValue('kigyoDataAutoSwitchDBKubun', '0'); // NOT_UPDATE
                                        }
                                    } else {
                                        $shokuzai->setValue('kigyoDataAutoSwitchDBKubun', '2'); // UPDATE_AUTO_APPROVED
                                    }
                                }
                            } else {
                                $shokuzai->setValue('kigyoDataAutoSwitchDBKubun', '1'); // INSERT_AUTO_APPROVED
                            }
                        } else {
                            $shokuzai->setValue('kigyoDataAutoSwitchDBKubun', '0'); // NOT_UPDATE
                        }
                        //承認通知ﾌﾗｸﾞの判断
                        $shoninAlertFlag = $shokuzai->isShoninAlert($otherMaster['食材自動承認区分'], $shokuzai->getValue('differenceType'), $requestData['commandId']);
                        //トランザクション処理
                        if ($shokuzai->isUpdateMode()) {
                            $this->transaction(function () use ($dao, $shokuzai, $shiiresakiMaster, $otherMaster, $createDateTime, $shoninAlertFlag) {
                                return $dao->transactionForUpdate($shokuzai, $shiiresakiMaster, $otherMaster, $createDateTime, $shoninAlertFlag);
                            }, $dao->getConnectionNo());
                        } else {
                            $this->transaction(function () use ($dao, $shokuzai, $shiiresakiMaster, $otherMaster, $createDateTime, $shoninAlertFlag) {
                                return $dao->transactionForInsert($shokuzai, $shiiresakiMaster, $otherMaster, $createDateTime, $shoninAlertFlag);
                            }, $dao->getConnectionNo());
                        }
                    }

                    break;
                case 'commandDelete':
                    //削除
                    //更新前のデータチェック処理
                    $resultMessage = $this->validateDataForDelete($shokuzai);
                    if ($resultMessage === '') {
                        $this->transaction(function () use ($dao, $shokuzai) {
                            return $dao->transactionForDelete($shokuzai);
                        }, $dao->getConnectionNo());
                    } else {
                        $validateError = true;
                    }
                    break;
                case 'commandCancelDelete':
                    //削除予定解除
                    //「削除予定解除確認」－＞更新前のデータチェック処理を実施
                    $temp = $this->validateDataForUpdate($shokuzai, $shokuzaiRuleMaster, $shiiresakiMaster, $otherMaster, $createDateTime, true, $errorDeliveryPatternList);
                    $validateError = $temp['validateError'];
                    $resultMessage = $temp['errorMessage'];
                    if (!$validateError) {
                        $this->transaction(function () use ($dao, $shokuzai) {
                            return $dao->transactionForCancelDelete($shokuzai);
                        }, $dao->getConnectionNo());
                    }
                    break;
                case 'commandUpdateKigyoInfo':
                    //企業情報上書き更新
                    $this->transaction(function () use ($dao, $shokuzai) {
                        return $dao->transactionForUpdateKigyo($shokuzai);
                    }, $dao->getConnectionNo());
                    break;
            }

            //DB更新結果による処理制御
            if (!$validateError) {
                switch ($requestData['commandId']) {
                    case 'commandRequest':
                        //申請（登録・更新）
                        if ($shokuzai->isUpdateMode()) {
                            switch ($shokuzai->getValue('differenceType')) {
                                case '1': //NEED_APPROVAL
                                    $resultMessage = "申請が完了しました。\n" .
                                        "外食企業本部にて承認後、利用可能となります。\n" .
                                        "お急ぎの場合は外食企業本部にご連絡ください。";
                                    break;
                                case '2': //NOT_NEED_APPROVAL
                                    $resultMessage = '更新が完了しました。';
                                    break;
                                case '9': //NONE
                                    $resultMessage = "食材の内容に変更がないため、申請は行いませんでした。\n" .
                                        "変更、申請が必要な場合は再度食材の内容を見直してください。";
                                    break;
                            }
                        } else {
                            $resultMessage = "登録申請が完了しました。\n" .
                                "外食企業本部にて承認後、利用可能となります。\n" .
                                "お急ぎの場合は外食企業本部にご連絡ください。";
                        }
                        break;
                    case 'commandDelete':
                        //削除
                        $resultMessage = '食材の削除が完了しました。';
                        break;
                    case 'commandCancelDelete':
                        //削除予定解除
                        $resultMessage = '削除予定を解除しました。';
                        break;
                    case 'commandUpdateKigyoInfo':
                        //企業情報上書き更新
                        $resultMessage = '企業情報の内容で上書き更新しました。';
                        break;
                }
            }
            $resultCode = CODE_SUCCESSFUL;
            $shokuzaiId = $shokuzai->getShokuzaiId();
            $kigyoShokuzaiCode = $shokuzai->getValue('kigyoShokuzaiCode');
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tmf210Controller->updateShiiresakiShokuzai：更新失敗', $e);
        }

        //返却形式をJSON指定
        $this->response->withType('application/json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'validateError', 'errorDeliveryPatternList', 'shokuzaiId', 'kigyoShokuzaiCode', 'isDeliveryPatternChangeControl'));

    }

    /**
     * 追加配送パターン設定レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf210/loadLayerOptionalDeliveryPattern で呼ばれる。
     */
    public
    function loadLayerOptionalDeliveryPattern()
    {
        $this->logger->operation('追加配送パターン設定レイヤHTML読み込み処理');
        $this->logger->debug('Tmf210Controller->loadLayerOptionalDeliveryPattern：追加配送パターン設定レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tmf210Dao($this);
        $requestData = $this->request->getData();
        try {
            $deliveryPatternList = $dao->selectShiiresakiDeliveryPatternData($this->getWorkComCode(), $requestData['kigyoCode']);
            $optionalDeliveryPatternCodeArray = explode(',', $requestData['optionalDeliveryPatternCodeList']);
            foreach ($deliveryPatternList as &$value) {
                // 選択済 ... 0:未選択 1:追加配送パターンで選択済 2:配送パターンで選択済
                if ($value['配送ﾊﾟﾀｰﾝCD'] === $requestData['deliveryPatternCode']) {
                    $value['選択済'] = 2;
                } else if (in_array($value['配送ﾊﾟﾀｰﾝCD'], $optionalDeliveryPatternCodeArray, true)) {
                    $value['選択済'] = 1;
                } else {
                    $value['選択済'] = 0;
                }
            }
            unset($value);

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage($resultCode);
            //・画面固有View変数の初期化
            $this->set(compact('resultCode', 'resultMessage', 'deliveryPatternList'));
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tmf210Controller->loadLayerOptionalDeliveryPattern：レイヤーの取得に失敗しました。', $e);
        }
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 単価設定レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf210/loadLayerTankaSetting で呼ばれる。
     * @throws AspitException
     */
    public
    function loadLayerTankaSetting()
    {
        $this->logger->operation('単価設定レイヤHTML読み込み処理');
        $this->logger->debug('Tmf210Controller->loadLayerTankaSetting：単価設定レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        // 前画面の入力内容を引き継ぐ
        $shokuzai = Tmf210ShokuzaiData::createByRequestData($requestData);

        if ($shokuzai->hasNewTankaSettingShiiresaki()) {
            //新単価開始日設定ありの場合は新単価情報を旧単価情報部に表示
            $shokuzai->setValue('honbuTanka', $shokuzai->getValue('newHonbuTanka'));
            $shokuzai->setValue('tenpoTanka', $shokuzai->getValue('newTenpoTanka'));
            $shokuzai->setValue('tenpoTankaKubun', $shokuzai->getValue('newTenpoTankaKubun'));
            $shokuzai->setValue('honbuTanka_2', $shokuzai->getValue('newHonbuTanka_2'));
            $shokuzai->setValue('tenpoTanka_2', $shokuzai->getValue('newTenpoTanka_2'));
            $shokuzai->setValue('tenpoTankaKubun_2', $shokuzai->getValue('newTenpoTankaKubun_2'));
            $shokuzai->setValue('honbuTanka_3', $shokuzai->getValue('newHonbuTanka_3'));
            $shokuzai->setValue('tenpoTanka_3', $shokuzai->getValue('newTenpoTanka_3'));
            $shokuzai->setValue('tenpoTankaKubun_3', $shokuzai->getValue('newTenpoTankaKubun_3'));

        }

        //新単価情報をクリアして初期表示
        $shokuzai->setValue('newTankaBeginDate', $shokuzai->getValue('layerNewTankaBeginDate'));
        $shokuzai->setValue('newHonbuTanka', '');
        $shokuzai->setValue('newTenpoTanka', '');
        $shokuzai->setValue('newTenpoTankaKubun', '2');
        $shokuzai->setValue('newHonbuTanka_2', '');
        $shokuzai->setValue('newTenpoTanka_2', '');
        $shokuzai->setValue('newTenpoTankaKubun_2', '2');
        $shokuzai->setValue('newHonbuTanka_3', '');
        $shokuzai->setValue('newTenpoTanka_3', '');
        $shokuzai->setValue('newTenpoTankaKubun_3', '2');

        $resultCode = CODE_SUCCESSFUL;
        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'shokuzai'));
    }


//region 画面の仕様に合わせて実装が必要な４メソッド

    /**
     * 企業店舗選択の返却。
     *
     * @return string 企業店舗選択。
     * @see BaseAspitFoodController
     */
    public
    function getKigyoTenpo(): string
    {
        return KigyoTenpoSelection::KIGYO_SELECTION;
    }

    /**
     * FCModeの返却（仕入先用画面なのでNORMAL固定）。
     *
     * @return string FCMode。
     * @see BaseAspitFoodController
     */
    public
    function getFCMode(): string
    {
        return FcMode::NORMAL;
    }

    /**
     * 抽出店舗区分の返却。
     *
     * @return string 抽出店舗区分。
     * @see BaseAspitFoodController
     */
    public
    function getTenpoKubun(): string
    {
        return TenpoKubun::ALL;
    }

    /**
     * 閉店基点日の返却。
     *
     * @return string 閉店基点日。
     * @see BaseAspitFoodController
     */
    public
    function getBaseDate(): string
    {
        if ($this->baseDate === NULL) {
            $this->baseDate = date_create_immutable('today')->modify('-1 month')->format(DateTimeUtility::DATE);
        }
        return $this->baseDate;
    }
//endregion
}
