<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Dao\Food\Master\ShokuzaiRuleMasterDao;
use App\Common\Dao\Food\MControlDao;
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\Master\BrandKubun;
use App\Common\Enum\Food\Master\ButsuryuKubun;
use App\Common\Enum\Food\Master\DecimalHacchu;
use App\Common\Enum\Food\Master\DenpyoMeisaiInputTargetKubun;
use App\Common\Enum\Food\Master\ExpensesKubun;
use App\Common\Enum\Food\Master\FuteikanTargetKubun;
use App\Common\Enum\Food\Master\HacchuKubun;
use App\Common\Enum\Food\Master\HanseihinKubun;
use App\Common\Enum\Food\Master\InfoKanriKubun;
use App\Common\Enum\Food\Master\KowakeTargetFlag;
use App\Common\Enum\Food\Master\LossKanriTargetKubun;
use App\Common\Enum\Food\Master\ShiireKubun;
use App\Common\Enum\Food\Master\ShokuchiKubun;
use App\Common\Enum\Food\Master\ShokuzaiMasterShoriMode as ShoriMode;
use App\Common\Enum\Food\Master\ShoninStatus;
use App\Common\Enum\Food\Master\SoubahinKubun;
use App\Common\Enum\Food\Master\TankaKubun;
use App\Common\Enum\Food\Master\TaxKubun;
use App\Common\Enum\Food\Master\TaxRateKubun;
use App\Common\Enum\Food\Master\TemperatureZone;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\Food\Master\ShokuzaiRuleMaster;
use App\Common\Item\Food\Master\ShoriPhase;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxChubunruiDao;
use App\Controller\Food\Api\Dao\SelectboxDaibunruiDao;
use App\Controller\Food\Api\Dao\SelectboxShiiresakiDao;
use App\Controller\Food\Api\Dao\SelectboxShiiresakiDeliveryPatternDao;
use App\Controller\Food\Api\Dao\SelectboxShokuzaiShoninRouteDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\Api\Dao\SelectboxUnitDao;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmf430Dao;
use App\Controller\Food\Master\Item\Tmf430DataMode as DataMode;
use Cake\Event\Event;
use Cake\Http\Response;

//定数
define('TRANSITION_NEXT_PHASE', '1');       //次のフェーズへ
define('TRANSITION_PREV_PHASE', '2');       //前のフェーズへ
define('TRANSITION_REFER_PHASE', '3');      //参照フェーズへ
define('CODE_TMF430_ERROR_DELETED', 11);                    //削除済みエラー
define('CODE_TMF430_ERROR_APPROVED', 12);                   //承認済みエラー
define('CODE_TMF430_ERROR_REGISTERED_KIGYO_SHOKUZAI', 13);  //企業食材登録済みエラー
define('CODE_TMF430_ERROR_DELETED_SHIIRE_SHOKUZAI', 14);    //仕入先食材削除エラー
define('CODE_TMF430_ERROR_DELETED_SHIIRESAKI', 15);         //仕入先割込み削除エラー
define('CODE_TMF430_ERROR_DISABLED_SOUBAHIN', 16);          //相場品使用不可エラー
define('CODE_TMF430_ERROR_REGISTERED_SHIIRE_SHOKUZAI', 17); //仕入先食材登録済みエラー
define('CODE_TMF430_ERROR_SET_PRICE', 18);                  //設定有りエラー
define('CODE_TMF430_ERROR_SET_N_PRICE', 19);                //N価設定有りエラー
define('CODE_TMF430_ERROR_REJECTED', 20);                   //却下済みエラー
define('CODE_TMF430_ERROR_USED', 21);                       //使用実績有りエラー
define('CODE_TMF430_ERROR_DELIVERY_PATTERN', 22);           //設定から外した配送パターンに発注締前の配送パターンが存在（更新不可）
define('CODE_TMF430_ERROR_REMANDED', 23);                   //差し戻し済みエラー
define('CODE_TMF430_ERROR_FIRST_APPROVED', 24);             //一次承認済みエラー
define('CODE_TMF430_ERROR_NEW_SHONIN_HISTORY', 25);         //承認履歴の更新日付チェックエラー
define('CODE_TMF430_WARNING_DELIVERY_PATTERN', 26);         //設定から外した配送パターンに発注締前の配送パターンが存在（更新可能）

/**
 * 「企業食材マスタ」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmf430/ と対応。
 *
 * 食材マスタの項目修正・追加時の参考メモ
 * ・データの取得：以下メソッドに項目追加で $shokuzaiData['企業食材'] または $shokuzaiData['業者企業食材'] にデータが取得される
 *     企業食材データは selectKigyoShokuzaiData(), selectHanseihinData() のいずれか、または両方に項目追加
 *     業者企業食材データは selectInsertGyoshaShokuzaiData(), selectUpdateGyoshaShokuzaiData の両方に項目追加
 * ・データの初期値：initializeShokuzaiData()にデータ未取得時にセットする初期値を追加する
 * ・データの正規化：DB値と画面表示値に差異がある場合、normalizeShokuzaiData()で値の変換を行う
 * ・必要ならば src\Common\Enum\Food\Master 配下にEnumを追加
 * ※[業者＊＊＊]の項目を持つ場合、以下の考慮が必要※
 *   更新時は企業側の設定値が左側（入力側）、仕入先側の設定値が右側に表示されるが、
 *   承認時は仕入先側の申請した設定値が入力側となるため、項目によっては値の左右入替が必要
 *   一度でも1次承認された食材は [TMP_M_業者企業食材_1次承認] のデータが入力側となることにも注意
 *   （上記処理は基本的にはDaoにて食材データの取得時、SQLの置換によって実装しています）
 *
 * @category Controller
 * @version  Rev 18.9.12  No.18_041  食材マスタ関連機能改修 新規作成 by 松尾
 * @version  Rev 20.4.24  No.110  食材マスタの配送パターンの変更処理の改修（s-1027） by 松尾
 * @version  Rev 20.9.24  No.177 新規食材承認時の食材コード自動採番エラーチェック処理改修（s-1074） by 松尾
 * @version  Rev 21.4.9   No.239 【保守対応】食材マスタで更新エラーとなる不具合（help-6614） by 松尾
 * @version  Rev 21.8.19  No.273 【保守対応】,が入っている食材がエラーにならない（help-6575） by 松尾
 * @version  Rev 23.4.24  V2A9-98  食の安心情報サービスリニューアル（ｓ-1162） by 村山
 * @version  Rev 24.6.04  V2A9-846 大分類削除における食材マスタの内部エラー解消について（ｓ-1260） by メーダーヴィ
 * @version  Rev 24.7.9   V2A9-856 iOS17・Android13対応（s-1248）by 高栁
 * @version  Rev 24.10.31  V2A9-856 iOS17・Android13対応（s-1248）by メーダーヴィ
 * @version  Rev 25.11.5  V2A9-1040 SVRの食材マスタ編集権限付与対応（s-1324） by 藤原
 */
class Tmf430Controller extends BaseAspitMasterController
{
    /** 画面Revision。 */
    const REVISION = '25.11.5';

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
        //画面利用可否チェックは不要
        $this->AspitAuth->disableAuthorizeValidator();
        //対応不可端末の設定
        $this->AspitAuth->disableSmartphone();
        //ポップアップ画面
        $this->setIsPopup();
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf430/index で呼ばれる。
     *
     * 他画面からの遷移時に受け取るパラメータは以下の通り。
     * ・hidShoriMode                         ：処理モード
     * ・hidKigyoCd                           ：企業CD
     * ・hidKigyoShokuzaiCd                   ：企業食材CD
     * ・hidShiiresakiCd                      ：仕入先CD
     * ・hidGyoshaShokuzaiCd                  ：業者食材CD
     * ・hidShokuzaiId                        ：食材ID
     * ・hidShokuzaiStatus                    ：食材ステータス
     * ・hidDataMode                          ：データモード
     * ・kigyoShokuzaiCode_ShiiresakiShokuzai ：企業食材CD（仕入先企業食材画面用）
     * ・hidShokuzaiId_ShiiresakiShokuzai     ：食材ID
     * ・hideCommandConfirmSetting            ：設定状況確認非表示フラグ
     * ・makerCode                            ：メーカーコード
     * ・makerPrivateCode                     ：メーカープライベートコード
     * ・kyotuShohinCode                      ：共通商品コード
     * ・defaultShokuzaiName                  ：初期表示用食材名
     * ・shohinNameLong                       ：商品名・長
     * ・shohinNameKana                       ：メーカー正式商品名(カナ）
     * ・FDBFLG                               ：FDBFLG
     * ・TBLFLG                               ：TBLFLG
     * ※いくつかのパラメータはASPからの遷移を前提としている
     */
    public function index()
    {
        $this->logger->operation('「企業食材マスタ」画面初期表示');
        $this->logger->debug('Tmf430Controller->index：初期画面表示');

        $aspitSession = $this->getAspitSession();

        /*--------------------------------------------------------------------------------
         * ■ 引継値の取得
         *--------------------------------------------------------------------------------*/
        $requestData = $this->request->getData();
        $requestData += [
            'hidShoriMode'                         => ShoriMode::INSERT,
            'hidKigyoCd'                           => $aspitSession->workComCode(),
            'hidKigyoShokuzaiCd'                   => '',
            'hidShiiresakiCd'                      => '0',
            'hidGyoshaShokuzaiCd'                  => '',
            'hidShokuzaiId'                        => '0',
            'hidShokuzaiStatus'                    => '0',
            'hidDataMode'                          => '',
            'kigyoShokuzaiCode_ShiiresakiShokuzai' => '',
            'hidShokuzaiId_ShiiresakiShokuzai'     => '',
            'hideCommandConfirmSetting'            => '0',
        ];
        //fmf020からの遷移に対応
        if (key_exists('shoriMode', $requestData)) {
            $requestData['hidShoriMode'] = $requestData['shoriMode'];
        }
        if ($requestData['hidShoriMode'] === ShoriMode::INSERT_WITH_FDB) {
            $requestData += [
                'makerCode'           => '0',
                'makerPrivateCode'    => '0',
                'kyotuShohinCode'     => '0',
                'defaultShokuzaiName' => '',
                'shohinNameLong'      => '',
                'shohinNameKana'      => '',
                'FDBFLG'              => '0',
                'TBLFLG'              => '0',
            ];
        }
        $isSVR = $this->getFCMode() === FcMode::SVR;
        //仕入先企業食材画面用のパラメータが渡ってきていた場合は処理モードをセットし、データを上書きする
        if ($requestData['kigyoShokuzaiCode_ShiiresakiShokuzai'] !== '') {
            if ($isSVR) {
                $requestData['hidKigyoCd'] = $requestData['hidKigyoCode_ShiiresakiShokuzai'];
                $requestData['kigyoName'] = $requestData['kigyoName_ShiiresakiShokuzai'];
            }
            $requestData['hidShoriMode'] = ShoriMode::SHIIRESAKI_KIGYO_SHOKUZAI;
            $requestData['hidShiiresakiCd'] = $requestData['hidShiiresakiCode_ShiiresakiShokuzai'];
            $requestData['hidKigyoShokuzaiCd'] = $requestData['kigyoShokuzaiCode_ShiiresakiShokuzai'];
            $requestData['hidShokuzaiId'] = $requestData['hidShokuzaiId_ShiiresakiShokuzai'];
            $requestData['gyoshaShokuzaiName'] = $requestData['gyoshaShokuzaiName_ShiiresakiShokuzai'];
            $requestData['gyoshaShokuzaiKana'] = $requestData['gyoshaShokuzaiKana_ShiiresakiShokuzai'];
        }
        //originalShoriMode を保持しておく（引継値がある場合はそちら優先）
        $requestData += ['originalShoriMode' => $requestData['hidShoriMode']];

        if ($isSVR) {
            $kigyoCode = $requestData['hidKigyoCd'];
        } else {
            $kigyoCode = $aspitSession->workComCode();
        }

        //抽出条件のセット
        $criteria = [
            'fcmode'                     => $this->getFCMode(),
            'tenpoKubun'                 => $this->getTenpoKubun(),
            'baseDate'                   => $this->getBaseDate(),
            'hasAuthorityInsertShokuzai' => '1',
        ];

        $tmf430Dao = new Tmf430Dao($this);

        if ($isSVR && ShoriMode::isInsert($requestData['hidShoriMode'])) {
            //企業リスト取得
            $kigyoList = $tmf430Dao->selectKigyoListForSvruser($criteria);
            if (empty($kigyoList)) {
                throw new AspitException($this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '大分類'));
            }
        } else {
            $kigyoList = [];
            /*--------------------------------------------------------------------------------
            * ■ マスタ存在チェック
            *--------------------------------------------------------------------------------*/
            //各マスタ存在チェック
            try {
                //企業マスタ
                $selectDao = new MKigyoDao($this);
                $selectDao->selectByKigyoCode($kigyoCode);
            } catch (AspitNoRecordException $e) {
                throw new AspitException($this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
            }
            //企業仕入先マスタ
            $hanseihinOnlyFlag = false;
            $selectDao = new SelectboxShiiresakiDao($this);
            if (!$selectDao->selectExistList($criteria)) {
                //M_企業仕入先にデータが無い場合、この画面では半製品しか扱えない
                $hanseihinOnlyFlag = true;
            }
            //大分類マスタ
            $selectDao = new SelectboxDaibunruiDao($this);
            if (!$selectDao->selectExistList($criteria)) {
                throw new AspitException($this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '大分類'));
            }
            /*--------------------------------------------------------------------------------
             * ■ マスタ値の取得
             *--------------------------------------------------------------------------------*/
            $this->deleteSessionCache('');
            //企業マスタ（食材毎の考慮で値が書き換わるため、常に再取得）
            $temp = $tmf430Dao->selectKigyoMasterData($kigyoCode);
            if ($temp['食材承認ルート設定使用段階'] === '2' && $requestData['hidShoriMode'] === ShoriMode::SHONIN) {
                //二段階承認を使用する かつ 承認モードである場合、承認ルートの設定を考慮して使用段階を再取得する
                $temp['食材承認ルート設定使用段階'] = $tmf430Dao->selectShoninRouteData($requestData['hidShokuzaiId']);
            }
            $this->saveSessionCache('企業修正', $temp);
            if (!$this->loadSessionCache('発注基本')) {
                //発注基本
                $this->saveSessionCache('発注基本', $tmf430Dao->selectDefaultHacchuData($kigyoCode));
            }
            if (!$this->loadSessionCache('発注ｺﾝﾄﾛｰﾙ')) {
                //発注コントロール
                $this->saveSessionCache('発注ｺﾝﾄﾛｰﾙ', $tmf430Dao->selectHacchuControlData($kigyoCode));
            }
            if (!$this->loadSessionCache('M_ｺﾝﾄﾛｰﾙ')) {
                //M_ｺﾝﾄﾛｰﾙ
                $MControlDao = new MControlDao($this);
                $this->saveSessionCache('M_ｺﾝﾄﾛｰﾙ', $MControlDao->selectData());
            }
            //[M_企業食材] の存在チェック
            $existsMKigyoShokuzai = $tmf430Dao->selectExistsKigyoShokuzai($requestData['hidKigyoShokuzaiCd'], $requestData['hidShokuzaiId'], false, $kigyoCode);
        }
        //N価の使用実績チェック
        $isUsed2Price = $tmf430Dao->selectExistsNPriceData($requestData['hidShokuzaiId'], '2');
        $isUsed3Price = $tmf430Dao->selectExistsNPriceData($requestData['hidShokuzaiId'], '3');

        /*--------------------------------------------------------------------------------
         * ■ 処理フェーズのセット
         *--------------------------------------------------------------------------------*/
        $shoriPhase = new ShoriPhase();
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);

        switch ($requestData['hidShoriMode']) {
            case ShoriMode::CONFIRM:
                $shoriPhase->setShoriPhase(ShoriPhase::CONFIRM_PHASE);
                break;
            case ShoriMode::COMPLETE:
                $shoriPhase->setShoriPhase(ShoriPhase::COMPLETE_PHASE);
                break;
            case ShoriMode::UPDATE_SHOKUZAI:
            case ShoriMode::UPDATE_HANSEIHIN:
            case ShoriMode::CHECK:
                $shoriPhase->setShoriPhase(ShoriPhase::REFER_PHASE);
                break;
            default:
                $shoriPhase->setShoriPhase(ShoriPhase::INPUT_PHASE);
        }
        //食材画面に引き継ぐためにセット
        $requestData += ['shoriPhase' => $shoriPhase->getShoriPhase()];;
        $requestData += ['originalShoriPhase' => $shoriPhase->getShoriPhase()];
        try {
            /*--------------------------------------------------------------------------------
             * ■ 業務基盤コントローラーの初期表示用処理を呼ぶ（処理モードにより分岐）
             *    （業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
             *--------------------------------------------------------------------------------*/
            switch ($requestData['originalShoriMode']) {
                case ShoriMode::SHONIN:
                    parent::initializeForIndexPage(13061, 0);
                    break;
                case ShoriMode::INSERT:
                case ShoriMode::INSERT_WITH_FDB:
                    parent::initializeForIndexPage(13061, 2);
                    break;
                case ShoriMode::SHIIRESAKI_KIGYO_SHOKUZAI:
                    parent::initializeForIndexPage(13061, 3);
                    break;
                default:
                    parent::initializeForIndexPage(13061, 1);
            }

            /*--------------------------------------------------------------------------------
             * ■ 各種HTML要素出力用の値、配列生成
             *--------------------------------------------------------------------------------*/
            $minYear = '1900';
            $maxYear = '2999';
            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_SHOKUZAI', 'tmf430', 'loadShokuzai');
            $this->addJsUrlParameter('URL_INSERT_KIGYO_SHOKUZAI', 'tmf430', 'insertKigyoShokuzai');
            $this->addJsUrlParameter('URL_UPDATE_KIGYO_SHOKUZAI', 'tmf430', 'updateKigyoShokuzai');
            $this->addJsUrlParameter('URL_DELETE_KIGYO_SHOKUZAI', 'tmf430', 'deleteKigyoShokuzai');
            $this->addJsUrlParameter('URL_UPDATE_SHOKUZAI_SHONIN', 'tmf430', 'updateShokuzaiShonin');
            $this->addJsUrlParameter('URL_LOAD_LAYER_TANKA_SETTING_LAYER', 'tmf430', 'loadLayerTankaSettingLayer');
            $this->addJsUrlParameter('URL_LOAD_LAYER_ADD_HAISOU_PATTERN', 'tmf430', 'loadLayerAddDeliveryPattern');
            $this->addJsUrlParameter('URL_LOAD_LAYER_FILE_UPLOAD', 'FileUpload', 'index');
            $this->addJsUrlParameter('URL_GET_RULE_AND_AUTO_KIGYO_SHOKUZAI_CODE', 'tmf430', 'getRuleAndAutoKigyoShokuzaiCode');
            if ($isSVR && ShoriMode::isInsert($requestData['hidShoriMode'])) {
                $existsMKigyoShokuzai = false;
                $masterFdbUseKubun = '';
                $masterShoninRouteUseKubun = '';
                $masterOverwriteShoninUseKubun = '';
            } else {
                $masterFdbUseKubun = $this->loadSessionCache('企業修正')['食の安心情報ｻｰﾋﾞｽ使用区分'];
                $masterShoninRouteUseKubun = $this->loadSessionCache('企業修正')['食材承認ルート設定使用段階'];
                $masterOverwriteShoninUseKubun = $this->loadSessionCache('企業修正')['引上げ承認使用有無'];
            }
            $this->addJsBoolParameter('EXISTS_M_KIGYO_SHOKUZAI', $existsMKigyoShokuzai);
            $this->addJsStringParameter('MASTER_FDB_USE_KUBUN', $masterFdbUseKubun);
            $this->addJsStringParameter('MASTER_SHONIN_ROUTE_USE_KUBUN', $masterShoninRouteUseKubun);
            $this->addJsStringParameter('MASTER_OVERWRITE_SHONIN_USE_KUBUN', $masterOverwriteShoninUseKubun);
            $this->addJsStringParameter('HIDE_COMMAND_CONFIRM_SETTING', $requestData['hideCommandConfirmSetting']);
            $this->addJsStringParameter('MIN_YEAR', $minYear);
            $this->addJsStringParameter('MAX_YEAR', $maxYear);
            $this->addJsBoolParameter('IS_INSERT_MODE', ShoriMode::isInsert($requestData['hidShoriMode']));
            $this->addJsBoolParameter('IS_ASPIT', $aspitSession->logonUserType() === UserType::ASPIT);
            $this->addJsBoolParameter('PARAMETER_SHORTNESS_FLAG', count($this->request->getData()) === 0);
            $this->addJsBoolParameter('IS_SVR', $isSVR);
            //定数
            $this->addJsStringParameter('TRANSITION_PHASE_NEXT', TRANSITION_NEXT_PHASE);
            $this->addJsStringParameter('TRANSITION_PHASE_PREV', TRANSITION_PREV_PHASE);
            $this->addJsStringParameter('TRANSITION_REFER_PHASE', TRANSITION_REFER_PHASE);
            $this->addJsNumberParameter('CODE_TMF430_ERROR_DELETED', CODE_TMF430_ERROR_DELETED);
            $this->addJsNumberParameter('CODE_TMF430_ERROR_APPROVED', CODE_TMF430_ERROR_APPROVED);
            $this->addJsNumberParameter('CODE_TMF430_ERROR_REGISTERED_KIGYO_SHOKUZAI', CODE_TMF430_ERROR_REGISTERED_KIGYO_SHOKUZAI);
            $this->addJsNumberParameter('CODE_TMF430_ERROR_DELETED_SHIIRE_SHOKUZAI', CODE_TMF430_ERROR_DELETED_SHIIRE_SHOKUZAI);
            $this->addJsNumberParameter('CODE_TMF430_ERROR_DELETED_SHIIRESAKI', CODE_TMF430_ERROR_DELETED_SHIIRESAKI);
            $this->addJsNumberParameter('CODE_TMF430_ERROR_DISABLED_SOUBAHIN', CODE_TMF430_ERROR_DISABLED_SOUBAHIN);
            $this->addJsNumberParameter('CODE_TMF430_ERROR_REGISTERED_SHIIRE_SHOKUZAI', CODE_TMF430_ERROR_REGISTERED_SHIIRE_SHOKUZAI);
            $this->addJsNumberParameter('CODE_TMF430_ERROR_SET_PRICE', CODE_TMF430_ERROR_SET_PRICE);
            $this->addJsNumberParameter('CODE_TMF430_ERROR_SET_N_PRICE', CODE_TMF430_ERROR_SET_N_PRICE);
            $this->addJsNumberParameter('CODE_TMF430_ERROR_REJECTED', CODE_TMF430_ERROR_REJECTED);
            $this->addJsNumberParameter('CODE_TMF430_ERROR_USED', CODE_TMF430_ERROR_USED);
            $this->addJsNumberParameter('CODE_TMF430_ERROR_DELIVERY_PATTERN', CODE_TMF430_ERROR_DELIVERY_PATTERN);
            $this->addJsNumberParameter('CODE_TMF430_ERROR_REMANDED', CODE_TMF430_ERROR_REMANDED);
            $this->addJsNumberParameter('CODE_TMF430_ERROR_FIRST_APPROVED', CODE_TMF430_ERROR_FIRST_APPROVED);
            $this->addJsNumberParameter('CODE_TMF430_ERROR_NEW_SHONIN_HISTORY', CODE_TMF430_ERROR_NEW_SHONIN_HISTORY);
            $this->addJsNumberParameter('CODE_TMF430_WARNING_DELIVERY_PATTERN', CODE_TMF430_WARNING_DELIVERY_PATTERN);

            //ASP画面の遷移先URL
            $tmfa20Url = AspitPath::getBaseUrlOfAsp() . '/food/tm_order/tmfa20/default.asp';
            $tmf910Url = AspitPath::getBaseUrlOfAsp() . '/food/tm_order/tmf910/default.asp';
            $tmfk00Url = AspitPath::getBaseUrlOfAsp() . '/food/tm_order/tmfk00/default.asp';
            $tmfk20Url = AspitPath::getBaseUrlOfAsp() . '/food/tm_order/tmfk20/default.asp';
            $fmf020Url = AspitPath::getBaseUrlOfAsp() . '/safetyfood/fm/fmf020/default.asp';
            $fmf025Url = AspitPath::getBaseUrlOfAsp() . '/safetyfood/fm/fmf025/default.asp';

            //・画面固有View変数の初期化
            $this->set(compact('requestData', 'shoriPhase',
                'tmfa20Url', 'tmf910Url', 'tmfk00Url', 'tmfk20Url', 'fmf020Url', 'fmf025Url',
                'isUsed2Price', 'isUsed3Price', 'hanseihinOnlyFlag', 'isSVR', 'kigyoList'));
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmf430Controller->index：' . strval($e));
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR));
        } catch (AspitException $e) {
            $this->logger->error('Tmf430Controller->index：' . strval($e));
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $e->getMessage());
            return;
        }
    }

    /**
     * 食材画面の表示（フェーズを判断して各ctpファイルを選択する）
     *
     * URL:/ASPIT_BASE/food/master/tmf430/load_shokuzai で呼ばれる。
     */
    public function loadShokuzai()
    {
        $this->logger->debug('Tmf430Controller->loadShokuzai：食材画面表示');
        $resultCode = CODE_SUCCESSFUL;
        $resultMessage = '';
        $errorDeliveryPatternList = [];
        $multiGyoshaKigyoShokuzaiData = [];

        $aspitSession = $this->getAspitSession();

        /*--------------------------------------------------------------------------------
         * ■ 引継値の取得
         *--------------------------------------------------------------------------------*/
        $requestData = $this->request->getData();
        $requestData += [
            'hidShoriMode'                    => ShoriMode::INSERT,
            'originalShoriMode'               => '',
            'hidKigyoCd'                      => $aspitSession->workComCode(),
            'hidKigyoShokuzaiCd'              => '',
            'hidShiiresakiCd'                 => '0',
            'hidGyoshaShokuzaiCd'             => '',
            'hidShokuzaiId'                   => '0',
            'hidShokuzaiStatus'               => '0',
            'hidDataMode'                     => '',
            'originalDataMode'                => '',
            'daibunruiCode'                   => '',
            'selfSubmitFlag'                  => '0',
            'addDeliveryPatternCodeList'      => '',
            'addDeliveryPatternNameList'      => '',
            'addHonbuDeliveryPatternCodeList' => '',
            'addHonbuDeliveryPatternNameList' => '',
            'shoriPhase'                      => '',
            'executeButtonId'                 => '',
            'modifiedFlag'                    => '0',
            'modifiedFlagGyosha'              => '0',
            'transitionPhaseKubun'            => '',
            'shiiresakiKigyoShokuzaiFlag'     => '0',
            'selectedKigyoCode'               => $requestData['kigyoCode'],
            'selectedKigyoName'               => $requestData['kigyoName'],
            'shiiresakiCode'                  => $requestData['hidShiiresakiCd'],
            'shiiresakiName'                  => $requestData['shiiresakiNameLabel']
        ];


        //fmf020からの遷移に対応
        if (key_exists('shoriMode', $requestData)) {
            $requestData['hidShoriMode'] = $requestData['shoriMode'];
        }
        if ($requestData['hidShoriMode'] === ShoriMode::INSERT_WITH_FDB) {
            $requestData += [
                'makerCode'        => '0',
                'makerPrivateCode' => '0',
                'kyotuShohinCode'  => '0',
                'shohinNameLong'   => '',
                'shohinNameKana'   => '',
                'FDBFLG'           => '0',
                'TBLFLG'           => '0',
            ];
        }
        //承認権限は 権限あり で初期化しておく
        $firstShoninAuthority = '1';
        $finalShoninAuthority = '1';

        $isSVR = $this->getFCMode() === FcMode::SVR;

        if ($isSVR) {
            $kigyoCode = $requestData['selectedKigyoCode'];
            $kigyoName = $requestData['selectedKigyoName'];
            if (ShoriMode::isInsert($requestData['hidShoriMode'])) {
                /*--------------------------------------------------------------------------------
                * ■ マスタ存在チェック
                *--------------------------------------------------------------------------------*/
                //抽出条件のセット
                $criteria = [
                    'fcmode'                     => $this->getFCMode(),
                    'tenpoKubun'                 => $this->getTenpoKubun(),
                    'baseDate'                   => $this->getBaseDate(),
                    'hasAuthorityInsertShokuzai' => '1',
                    'kigyoCode'                  => $kigyoCode
                ];
                //各マスタ存在チェック
                try {
                    //企業マスタ
                    $selectDao = new MKigyoDao($this);
                    $selectDao->selectByKigyoCode($kigyoCode);
                } catch (AspitNoRecordException $e) {
                    throw new AspitException($this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
                }
                //企業仕入先マスタ
                $hanseihinOnlyFlag = false;
                $selectDao = new SelectboxShiiresakiDao($this);
                if (!$selectDao->selectExistList($criteria)) {
                    //M_企業仕入先にデータが無い場合、この画面では半製品しか扱えない
                    $hanseihinOnlyFlag = true;
                }
                $hanseihinOnlyFlag ? $requestData['hanseihinOnlyFlag'] === '1' : $requestData['hanseihinOnlyFlag'] === '0';
                /*--------------------------------------------------------------------------------
                * ■ マスタ値の取得
                *--------------------------------------------------------------------------------*/
                $tmf430Dao = new Tmf430Dao($this);
                $temp = $tmf430Dao->selectKigyoMasterData($kigyoCode);
                $this->saveSessionCache('企業修正', $temp);
                $this->saveSessionCache('発注基本', $tmf430Dao->selectDefaultHacchuData($kigyoCode));
                $this->saveSessionCache('発注ｺﾝﾄﾛｰﾙ', $tmf430Dao->selectHacchuControlData($kigyoCode));
                $MControlDao = new MControlDao($this);
                $this->saveSessionCache('M_ｺﾝﾄﾛｰﾙ', $MControlDao->selectData());
            }
        } else {
            $kigyoCode = $aspitSession->workComCode();
            $kigyoName = $aspitSession->workComName();
        }

        /*--------------------------------------------------------------------------------
         * ■ 処理フェーズのセット
         *--------------------------------------------------------------------------------*/
        $shoriPhase = new ShoriPhase();
        $shoriPhase->setShoriPhase($requestData['shoriPhase']);
        //transitionPhaseKubun をもとに次のフェーズを取得
        switch ($requestData['transitionPhaseKubun']) {
            case TRANSITION_NEXT_PHASE:
                //次のフェーズに進む
                $requestData['originalShoriPhase'] = $shoriPhase->getShoriPhase();
                if ($shoriPhase->isRefer()) {
                    if (strpos($requestData['executeButtonId'], 'Delete') === false) {
                        //削除関連以外では、参照フェーズ → 入力フェーズ
                        $shoriPhase->setShoriPhase(ShoriPhase::INPUT_PHASE);
                    } else {
                        //削除関連では、参照フェーズ → 確認フェーズ
                        $shoriPhase->setShoriPhase(ShoriPhase::CONFIRM_PHASE);
                    }
                } elseif ($shoriPhase->isInput()) {
                    //入力フェーズ → 確認フェーズ
                    $shoriPhase->setShoriPhase(ShoriPhase::CONFIRM_PHASE);
                } elseif ($shoriPhase->isConfirm()) {
                    //確認フェーズ → 完了フェーズ
                    $shoriPhase->setShoriPhase(ShoriPhase::COMPLETE_PHASE);
                }
                break;
            case TRANSITION_PREV_PHASE:
                //前のフェーズに戻る
                $shoriPhase->setShoriPhase($requestData['originalShoriPhase']);
                break;
            case TRANSITION_REFER_PHASE:
                //強制参照フェーズ
                $shoriPhase->setShoriPhase(ShoriPhase::REFER_PHASE);
                break;
            default:
                //何もしない
        }
        try {
            /*--------------------------------------------------------------------------------
             * ■ マスタ存在チェック
             *--------------------------------------------------------------------------------*/
            //抽出条件のセット
            $criteria = [
                'fcmode'     => $this->getFCMode(),
                'tenpoKubun' => $this->getTenpoKubun(),
                'baseDate'   => $this->getBaseDate(),
                'kigyoCode'  => $kigyoCode
            ];
            //各マスタ存在チェック
            $chubunruiExistsFlag = true;
            $deliveryPatternExistsFlag = true;
            if ($requestData['hidShoriMode'] !== ShoriMode::SHIIRESAKI_KIGYO_SHOKUZAI) {
                //中分類マスタ（仕入先企業食材の場合はチェック不要）
                $selectDao = new SelectboxChubunruiDao($this);
                if (!$selectDao->selectExistList($criteria)) {
                    $chubunruiExistsFlag = false;
                }
            }
            if ($requestData['hidShoriMode'] !== ShoriMode::UPDATE_HANSEIHIN) {
                //仕入先配送パターン（半製品の場合はチェック不要）
                $selectDao = new SelectboxShiiresakiDeliveryPatternDao($this);
                if (!$selectDao->selectExistList($criteria)) {
                    $deliveryPatternExistsFlag = false;
                }
            }
            if ($shoriPhase->isConfirm()) {
                //大分類セレクトが未生成だった場合を想定
                if (!$this->notEmpty($requestData['daibunruiCode'])) {
                    throw new AspitException($this->getMessage(CODE_VALIDATE_SELECTION_REQUIRED, '大分類'));
                }
            }
            //仕入先ごとのマスタデータ取得
            $tmf430Dao = new Tmf430Dao($this);
            $shiiresakiCode = key_exists('shiiresakiCode', $requestData) ? $requestData['shiiresakiCode'] : $requestData['shiiresakiCodeLabel'];
            $masterData = $this->getMasterDataByShiiresakiCode($requestData['hidShokuzaiId'], $shiiresakiCode, $kigyoCode, $isSVR);
            /* @var ShokuzaiRuleMaster $registerRule */
            $registerRule = $masterData['registerRule'];
            $tradeSetting = $masterData['tradeSetting'];
            $kigyoShiiresaki = $masterData['kigyoShiiresaki'];
            $kikakuTrustFlag = $masterData['kikakuTrustFlag'];
            $addDeliveryDisplayFlag = $masterData['addDeliveryDisplayFlag'];
            /*--------------------------------------------------------------------------------
             * ■ 食材データの取得
             *--------------------------------------------------------------------------------*/
            $dataMode = new DataMode($requestData['originalDataMode']);
            $dataMode->setDataMode($requestData['hidDataMode']);    //originalDataMode は空なら一緒にセットされ、そうでなければ保持される
            $shokuzaiData = [
                '承認ステータス'           => '',
                '企業食材'            => [],
                '業者企業食材'        => [],
                'FDB関連'             => [],
                '追加配送パターンリスト'     => [],
                '本部追加配送パターンリスト' => [],
            ];
            if ($requestData['selfSubmitFlag'] === '1' && !$shoriPhase->isComplete()) {
                //自身からの遷移の場合、食材データは取得済みなのでhidden値から取得できる（完了フェーズ表示時は常にDB値取得）
                if ($requestData['hidShokuzaiId'] !== '0') {
                    //M_業者企業食材の存在チェック
                    if (!$tmf430Dao->selectExistsGyoshaShokuzaiData($requestData['hidShokuzaiId'])) {
                        throw new AspitException('該当の食材は、他のユーザーによりデータが削除されています。');
                    }
                }
                $this->setShokuzaiDataFromRequest($requestData, $shokuzaiData);
            } else {
                //上記以外の場合、DBから食材データを取得
                if ($requestData['hidShoriMode'] === ShoriMode::SHIIRESAKI_KIGYO_SHOKUZAI) {
                    //仕入先企業食材登録の場合、企業食材名称、ｶﾅ名称を前画面から引継
                    $shokuzaiData['業者企業食材']['gyoshaShokuzaiName'] = $requestData['gyoshaShokuzaiName'];
                    $shokuzaiData['業者企業食材']['gyoshaShokuzaiKana'] = $requestData['gyoshaShokuzaiKana'];
                }
                if ($requestData['hidShoriMode'] === ShoriMode::SHONIN && !$shoriPhase->isComplete()) {
                    //承認のとき、承認ステータスの取得
                    $kigyoShokuzaiCode = $tmf430Dao->getKigyoShokuzaiCodeByShokuzaiId($requestData['hidShokuzaiId']);
                    $tempShoninData = $tmf430Dao->selectShoninStatus($requestData['hidShokuzaiId']);
                    $shokuzaiData['承認ステータス'] = $tempShoninData['ステータス'];
                    $requestData['差し戻しID'] = $tempShoninData['差し戻しID'];
                    $requestData['差し戻し理由'] = $tempShoninData['差し戻し理由'];
                    if (!key_exists('updateDateTime', $requestData)) {
                        //初回のステータス取得時点の更新日時を保持しておく
                        $requestData['updateDateTime'] = $tempShoninData['更新日時'];
                    }
                    switch ($shokuzaiData['承認ステータス']) {
                        case ShoninStatus::REJECTED_INSERT:
                        case ShoninStatus::REJECTED_UPDATE:
                            throw new AspitException("企業食材コード「 $kigyoShokuzaiCode 」は却下済みです。");
                            break;
                        case ShoninStatus::APPROVED:
                        case ShoninStatus::CONFIRMED:
                            throw new AspitException("企業食材コード「 $kigyoShokuzaiCode 」は承認済みです。");
                            break;
                    }
                }

                $firstShoninFlag =
                    ($shokuzaiData['承認ステータス'] === ShoninStatus::FIRST_APPROVED_INSERT ||
                        $shokuzaiData['承認ステータス'] === ShoninStatus::FIRST_APPROVED_UPDATE ||
                        $shokuzaiData['承認ステータス'] === ShoninStatus::REMANDED_INSERT ||
                        $shokuzaiData['承認ステータス'] === ShoninStatus::REMANDED_UPDATE) && !$shoriPhase->isComplete();

                if (ShoriMode::isShoninOrUpdateShokuzai($requestData['hidShoriMode']) ||
                    $requestData['hidShoriMode'] === ShoriMode::SHIIRESAKI_KIGYO_SHOKUZAI ||
                    $requestData['hidShoriMode'] === ShoriMode::CHECK || $shoriPhase->isComplete()) {
                    if ($requestData['hanseihinOnlyFlag'] === '1') {
                        //M_企業仕入先が無い場合、半製品以外は扱えない
                        throw new AspitException($this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業仕入先'));
                    }
                    //承認、更新（食材）、または仕入先企業食材の場合、企業食材（食材）の取得
                    $shokuzaiData['企業食材'] = $tmf430Dao->selectKigyoShokuzaiData($requestData['hidShokuzaiId'], $firstShoninFlag);
                }
                if ($requestData['hidShoriMode'] === ShoriMode::UPDATE_HANSEIHIN) {
                    //更新（半製品）の場合、企業食材（半製品）の取得
                    $shokuzaiData['企業食材'] = $tmf430Dao->selectHanseihinData($requestData['hidKigyoShokuzaiCd'], $kigyoCode);
                }
                if (key_exists('hidShokuzaiId_ShiiresakiShokuzai', $requestData) && $requestData['hidShokuzaiId_ShiiresakiShokuzai'] !== '') {
                    //仕入先企業食材モードの場合、M_企業食材が削除されていればエラー
                    if ($shokuzaiData['企業食材']['企業食材存在フラグ'] === '0') {
                        throw new AspitException('該当の食材は、他のユーザーによりデータが削除されています。');
                    }
                    //業者企業食材は新規登録となるので食材IDを初期化する
                    $requestData['hidShokuzaiId'] = '0';
                    //取扱開始日は現在日付とする
                    $shokuzaiData['企業食材']['handlingDateStart'] = date_create_immutable('today')->format(DateTimeUtility::DATE);
                    //以下項目は仕入先企業食材モードでは引き継がない
                    $shokuzaiData['企業食材']['kikakuName'] = '';
                    $shokuzaiData['企業食材']['kikakuKana'] = '';
                    $shokuzaiData['企業食材']['taxRateKubun'] = '';
                    $shokuzaiData['企業食材']['newTaxKubunBeginDate'] = '';
                    $shokuzaiData['企業食材']['newTaxKubun'] = '';
                    $shokuzaiData['企業食材']['futeikanTargetKubun'] = '';
                    $shokuzaiData['企業食材']['denpyoMeisaiInputTargetKubun'] = '';
                    $shokuzaiData['企業食材']['fileId1'] = '';
                    $shokuzaiData['企業食材']['fileId2'] = '';
                    $shokuzaiData['企業食材']['fileId3'] = '';
                }

                /**********ここまでの取得データを基に、データモードの設定**********/
                switch ($requestData['hidShoriMode']) {
                    case ShoriMode::SHONIN:
                        if (key_exists('企業食材存在フラグ', $shokuzaiData['企業食材']) && $shokuzaiData['企業食材']['企業食材存在フラグ'] === '1') {
                            if ($shokuzaiData['企業食材']['useKubun'] === '0') {
                                //新規（企業食材が存在する）
                                $dataMode->setDataMode(DataMode::INSERT_EXISTS);
                            } else {
                                //更新（旧仕入先）
                                $dataMode->setDataMode(DataMode::UPDATE);
                            }
                        } else {
                            //新規（企業食材が存在しない）
                            $dataMode->setDataMode(DataMode::INSERT_NOT_EXISTS);
                        }
                        break;
                    case ShoriMode::UPDATE_SHOKUZAI:
                        switch ($requestData['hidShokuzaiStatus']) {
                            case '4':
                                if ($shokuzaiData['企業食材']['企業食材存在フラグ'] === '1') {
                                    //一覧遷移時新規（企業食材が存在する）
                                    $dataMode->setDataMode(DataMode::INSERT_EXISTS_FROM_TMF480);
                                } else {
                                    //一覧遷移時新規（企業食材が存在しない）
                                    $dataMode->setDataMode(DataMode::INSERT_NOT_EXISTS_FROM_TMF480);
                                }
                                break;
                            case '5':
                                if ($shokuzaiData['企業食材']['useKubun'] === '0') {
                                    //一覧遷移時更新（地区単価設定）
                                    $dataMode->setDataMode(DataMode::UPDATE_CHIKU_TANKA_FROM_TMF480);
                                } else {
                                    //一覧遷移時更新（旧仕入先）
                                    $dataMode->setDataMode(DataMode::UPDATE_FROM_TMF480);
                                }
                                break;
                            default:
                                //想定外エラー
                                throw new AspitUnexpectedException();
                        }
                }
                /******************************************************************/
                if ($firstShoninFlag) {
                    //一次承認済み、または差し戻し済みの場合、TMP_M_業者企業食材_1次承認から大・中分類データを再取得する
                    $tempData = $tmf430Dao->selectBunruiDataByFirstShoninData($requestData['hidShokuzaiId']);
                    $shokuzaiData['企業食材']['daibunruiCode'] = $tempData['daibunruiCode'];
                    $shokuzaiData['企業食材']['daibunruiName'] = $tempData['daibunruiName'];
                    $shokuzaiData['企業食材']['chubunruiCode'] = $tempData['chubunruiCode'];
                    $shokuzaiData['企業食材']['chubunruiName'] = $tempData['chubunruiName'];
                }
                if (ShoriMode::isShoninOrUpdateShokuzai($requestData['hidShoriMode']) || $requestData['hidShoriMode'] === ShoriMode::CHECK || $shoriPhase->isComplete()) {
                    //承認、更新（食材）の場合、業者食材の取得
                    if (in_array($dataMode->getOriginalDataMode(), [DataMode::INSERT_NOT_EXISTS, DataMode::INSERT_NOT_EXISTS_FROM_TMF480])) {
                        //業者の登録食材
                        $shokuzaiData['業者企業食材'] = $tmf430Dao->selectInsertGyoshaShokuzaiData($requestData['hidShokuzaiId'], $tradeSetting['nPriceUseKubun'], $dataMode, $firstShoninFlag);
                    } else {
                        //業者の食材更新情報
                        $shokuzaiData['業者企業食材'] = $tmf430Dao->selectUpdateGyoshaShokuzaiData($requestData['hidShokuzaiId'], $tradeSetting['nPriceUseKubun'], $dataMode, $firstShoninFlag);
                    }
                    $kigyoName = $shokuzaiData['業者企業食材']['kigyoName_Gyosha'];
                    if ($requestData['hidShoriMode'] === ShoriMode::SHONIN && !$firstShoninFlag && !$shoriPhase->isComplete()) {
                        //承認の場合、企業食材名称、ｶﾅ名称、取扱開始終了日、大分類、中分類は値の移し替え
                        $temp = [1 => $shokuzaiData['企業食材']['daibunruiCode'], 2 => $shokuzaiData['業者企業食材']['daibunruiCode_Gyosha']];
                        $shokuzaiData['企業食材']['daibunruiCode'] = $temp[2];
                        $shokuzaiData['業者企業食材']['daibunruiCode_Gyosha'] = $temp[1];
                        $temp = [1 => $shokuzaiData['企業食材']['daibunruiName'], 2 => $shokuzaiData['業者企業食材']['daibunruiName_Gyosha']];
                        $shokuzaiData['企業食材']['daibunruiName'] = $temp[2];
                        $shokuzaiData['業者企業食材']['daibunruiName_Gyosha'] = $temp[1];
                        $temp = [1 => $shokuzaiData['企業食材']['chubunruiCode'], 2 => $shokuzaiData['業者企業食材']['chubunruiCode_Gyosha']];
                        $shokuzaiData['企業食材']['chubunruiCode'] = $temp[2];
                        $shokuzaiData['業者企業食材']['chubunruiCode_Gyosha'] = $temp[1];
                        $temp = [1 => $shokuzaiData['企業食材']['chubunruiName'], 2 => $shokuzaiData['業者企業食材']['chubunruiName_Gyosha']];
                        $shokuzaiData['企業食材']['chubunruiName'] = $temp[2];
                        $shokuzaiData['業者企業食材']['chubunruiName_Gyosha'] = $temp[1];
                        $temp = [1 => $shokuzaiData['企業食材']['kigyoShokuzaiName'], 2 => $shokuzaiData['業者企業食材']['kigyoShokuzaiName_Gyosha']];
                        $shokuzaiData['企業食材']['kigyoShokuzaiName'] = $temp[2];
                        $shokuzaiData['業者企業食材']['kigyoShokuzaiName_Gyosha'] = $temp[1];
                        $temp = [1 => $shokuzaiData['企業食材']['kigyoShokuzaiKana'], 2 => $shokuzaiData['業者企業食材']['kigyoShokuzaiKana_Gyosha']];
                        $shokuzaiData['企業食材']['kigyoShokuzaiKana'] = $temp[2];
                        $shokuzaiData['業者企業食材']['kigyoShokuzaiKana_Gyosha'] = $temp[1];
                        $temp = [1 => $shokuzaiData['企業食材']['handlingDateStart'], 2 => $shokuzaiData['業者企業食材']['handlingDateStart_Gyosha']];
                        $shokuzaiData['企業食材']['handlingDateStart'] = $temp[2];
                        $shokuzaiData['業者企業食材']['handlingDateStart_Gyosha'] = $temp[1];
                        $temp = [1 => $shokuzaiData['企業食材']['handlingDateEnd'], 2 => $shokuzaiData['業者企業食材']['handlingDateEnd_Gyosha']];
                        $shokuzaiData['企業食材']['handlingDateEnd'] = $temp[2];
                        $shokuzaiData['業者企業食材']['handlingDateEnd_Gyosha'] = $temp[1];
                        $temp = [1 => $shokuzaiData['企業食材']['newTaxKubun'], 2 => $shokuzaiData['企業食材']['newTaxKubun_Gyosha']];
                        $shokuzaiData['企業食材']['newTaxKubun'] = $temp[2];
                        $shokuzaiData['企業食材']['newTaxKubun_Gyosha'] = $temp[1];
                        $temp = [1 => $shokuzaiData['企業食材']['newTaxKubunBeginDate'], 2 => $shokuzaiData['企業食材']['newTaxKubunBeginDate_Gyosha']];
                        $shokuzaiData['企業食材']['newTaxKubunBeginDate'] = $temp[2];
                        $shokuzaiData['企業食材']['newTaxKubunBeginDate_Gyosha'] = $temp[1];
                    }
                    //承認、更新（食材）の場合、FDB関連データの取得
                    $shokuzaiData['FDB関連'] = $tmf430Dao->selectFDBData($requestData['hidShiiresakiCd'], $requestData['hidGyoshaShokuzaiCd'], $kigyoCode);
                    //承認、更新（食材）の場合、仕入先・追加配送パターンの取得
                    $tempDeliveryPatternList = $tmf430Dao->selectShiiresakiAddedDeliveryPatternList($requestData['hidShokuzaiId'], $firstShoninFlag, $kigyoCode);
                    $shokuzaiData['追加配送ﾊﾟﾀｰﾝ名称ﾘｽﾄ'] = array_column($tempDeliveryPatternList, '配送ﾊﾟﾀｰﾝ名称');
                    $shokuzaiData['追加配送ﾊﾟﾀｰﾝCDﾘｽﾄ'] = array_column($tempDeliveryPatternList, '配送ﾊﾟﾀｰﾝCD');
                }
                //未取得のデータがあれば初期値で埋めておく
                $shokuzaiData = $this->initializeShokuzaiData($shokuzaiData, $requestData);

                if (ShoriMode::isShoninOrUpdate($requestData['hidShoriMode']) || $requestData['hidShoriMode'] === ShoriMode::CHECK || $shoriPhase->isComplete()) {
                    //承認、更新（食材）、または更新（半製品）の場合、配送部門・追加配送パターンの取得
                    $tempDeliveryPatternList = $tmf430Dao->selectDeliveryBumonAddedDeliveryPatternList($requestData['hidKigyoShokuzaiCd'], $kigyoCode);
                    $shokuzaiData['本部追加配送ﾊﾟﾀｰﾝ名称ﾘｽﾄ'] = array_column($tempDeliveryPatternList, '配送ﾊﾟﾀｰﾝ名称');
                    $shokuzaiData['本部追加配送ﾊﾟﾀｰﾝCDﾘｽﾄ'] = array_column($tempDeliveryPatternList, '配送ﾊﾟﾀｰﾝCD');
                }

                //比較用の「初期表示時点の値」を保持
                if ($firstShoninFlag) {
                    //一次承認済み、または差し戻し済みの場合は元々の値を保持する（本部配送ﾊﾟﾀｰﾝは一次承認時は触れないので考慮不要）
                    $deliveryPatternCode = $tmf430Dao->selectDeliveryPatternByBeforeShonin($requestData['hidShokuzaiId']);
                    $shokuzaiData['業者企業食材']['oldDeliveryPatternCode'] = $deliveryPatternCode;
                } else {
                    $shokuzaiData['業者企業食材']['oldDeliveryPatternCode'] = $shokuzaiData['業者企業食材']['deliveryPatternCode'];
                }
                $shokuzaiData['old追加配送ﾊﾟﾀｰﾝCDﾘｽﾄ'] = $shokuzaiData['追加配送ﾊﾟﾀｰﾝCDﾘｽﾄ'];
                $shokuzaiData['企業食材']['oldHonbuDeliveryPatternCode'] = $shokuzaiData['企業食材']['honbuDeliveryPatternCode'];
                $shokuzaiData['old本部追加配送ﾊﾟﾀｰﾝCDﾘｽﾄ'] = $shokuzaiData['本部追加配送ﾊﾟﾀｰﾝCDﾘｽﾄ'];
            }
            //添付ファイル名を取得する
            foreach ($tmf430Dao->selectFileName($shokuzaiData) as $key => $value) {
                $shokuzaiData['企業食材'][$key] = $value;
            }
            /*--------------------------------------------------------------------------------
             * ■ 導出値を求める
             *--------------------------------------------------------------------------------*/
            //新規 かつ 入力フェーズ の場合、食材データを取得していないので処理不要
            if (!ShoriMode::isInsert($requestData['hidShoriMode']) || !$shoriPhase->isInput()) {
                if (in_array($requestData['hidShoriMode'], [ShoriMode::SHONIN, ShoriMode::CONFIRM])) {
                    //承認、または確認のとき、食材分類表示フラグを取得する
                    $shokuzaiData['食材分類表示フラグ'] = $dataMode !== DataMode::INSERT_NOT_EXISTS && $shokuzaiData['業者企業食材']['trustFlag'] === '1';
                }
                if ($shokuzaiData['業者企業食材']) {
                    //単価計算
                    $temp = $shokuzaiData['業者企業食材'];
                    $shokuzaiData['業者企業食材']['tenpoPrice'] = $this->calculateTanka($temp['honbuTanka'], $temp['tenpoTanka'], $temp['tenpoTankaKubun']);
                    $shokuzaiData['業者企業食材']['newTenpoPrice'] = $this->calculateTanka($temp['newHonbuTanka'], $temp['newTenpoTanka'], $temp['newTenpoTankaKubun']);
                    $shokuzaiData['業者企業食材']['tenpoPrice_Gyosha'] = $this->calculateTanka($temp['honbuTanka_Gyosha'], $temp['tenpoTanka_Gyosha'], $temp['tenpoTankaKubun_Gyosha']);
                    $shokuzaiData['業者企業食材']['newTenpoPrice_Gyosha'] = $this->calculateTanka($temp['newHonbuTanka_Gyosha'], $temp['newTenpoTanka_Gyosha'], $temp['newTenpoTankaKubun_Gyosha']);
                    //単価終了日（新単価開始日の前日）
                    if ($temp['newPriceBeginDate'] === '9999/99/99' || $temp['newPriceBeginDate'] === '') {
                        $shokuzaiData['業者企業食材']['newPriceBeginDate'] = '';
                        $shokuzaiData['業者企業食材']['priceDateEnd'] = '';
                    } else {
                        $shokuzaiData['業者企業食材']['priceDateEnd'] = date_create_immutable($temp['newPriceBeginDate'])->modify('-1 day')->format(DateTimeUtility::DATE);
                    }
                    if ($temp['newPriceBeginDate_Gyosha'] === '9999/99/99' || $temp['newPriceBeginDate_Gyosha'] === '') {
                        $shokuzaiData['業者企業食材']['newPriceBeginDate_Gyosha'] = '';
                        $shokuzaiData['業者企業食材']['priceDateEnd_Gyosha'] = '';
                    } else {
                        $shokuzaiData['業者企業食材']['priceDateEnd_Gyosha'] = date_create_immutable($temp['newPriceBeginDate_Gyosha'])->modify('-1 day')->format(DateTimeUtility::DATE);
                    }
                    //2価、3価のデータがあれば単価計算
                    if ($shokuzaiData['業者企業食材']['settingFlag2'] === '1') {
                        $shokuzaiData['業者企業食材']['tenpoPrice2'] = $this->calculateTanka($temp['honbuTanka2'], $temp['tenpoTanka2'], $temp['tenpoTankaKubun2']);
                        $shokuzaiData['業者企業食材']['newTenpoPrice2'] = $this->calculateTanka($temp['newHonbuTanka2'], $temp['newTenpoTanka2'], $temp['newTenpoTankaKubun2']);
                        $shokuzaiData['業者企業食材']['tenpoPrice_Gyosha2'] = $this->calculateTanka($temp['honbuTanka_Gyosha2'], $temp['tenpoTanka_Gyosha2'], $temp['tenpoTankaKubun_Gyosha2']);
                        $shokuzaiData['業者企業食材']['newTenpoPrice_Gyosha2'] = $this->calculateTanka($temp['newHonbuTanka_Gyosha2'], $temp['newTenpoTanka_Gyosha2'], $temp['newTenpoTankaKubun_Gyosha2']);
                    }
                    if ($shokuzaiData['業者企業食材']['settingFlag3'] === '1') {
                        $shokuzaiData['業者企業食材']['tenpoPrice3'] = $this->calculateTanka($temp['honbuTanka3'], $temp['tenpoTanka3'], $temp['tenpoTankaKubun3']);
                        $shokuzaiData['業者企業食材']['newTenpoPrice3'] = $this->calculateTanka($temp['newHonbuTanka3'], $temp['newTenpoTanka3'], $temp['newTenpoTankaKubun3']);
                        $shokuzaiData['業者企業食材']['tenpoPrice_Gyosha3'] = $this->calculateTanka($temp['honbuTanka_Gyosha3'], $temp['tenpoTanka_Gyosha3'], $temp['tenpoTankaKubun_Gyosha3']);
                        $shokuzaiData['業者企業食材']['newTenpoPrice_Gyosha3'] = $this->calculateTanka($temp['newHonbuTanka_Gyosha3'], $temp['newTenpoTanka_Gyosha3'], $temp['newTenpoTankaKubun_Gyosha3']);
                    }
                }
                if ($requestData['hidShoriMode'] === ShoriMode::SHONIN && !$shoriPhase->isComplete() &&
                    $shokuzaiData['企業食材']['shoninRouteCode'] !== '0' && $aspitSession->logonUserType() !== UserType::ASPIT) {
                    //承認モードのとき、食材の承認ルート設定とユーザ情報から承認権限を取得する（管理者ユーザは権限を無視できる）
                    if ($this->loadSessionCache('企業修正')['食材承認ルート設定使用段階'] === '1') {
                        //承認ルート設定が一段階まで
                        $firstShoninAuthority = $tmf430Dao->selectShoninAuthority($shokuzaiData['企業食材']['shoninRouteCode'], 1, $kigyoCode);
                        if ($firstShoninAuthority !== '1') {
                            //承認権限が無ければ参照モードで開く
                            $shoriPhase->setShoriPhase(ShoriPhase::REFER_PHASE);
                        }
                    } else if ($this->loadSessionCache('企業修正')['食材承認ルート設定使用段階'] === '2') {
                        //承認ルート設定が二段階まで
                        $firstShoninAuthority = $tmf430Dao->selectShoninAuthority($shokuzaiData['企業食材']['shoninRouteCode'], 1, $kigyoCode);
                        $finalShoninAuthority = $tmf430Dao->selectShoninAuthority($shokuzaiData['企業食材']['shoninRouteCode'], 2, $kigyoCode);
                        if (in_array($shokuzaiData['承認ステータス'],
                            [ShoninStatus::UNAPPROVED_INSERT, ShoninStatus::UNAPPROVED_UPDATE, ShoninStatus::REMANDED_INSERT, ShoninStatus::REMANDED_UPDATE])) {
                            //次に実施されるのが一次承認である
                            if ($firstShoninAuthority !== '1' && ($finalShoninAuthority !== '1' || $this->loadSessionCache('企業修正')['引上げ承認使用有無'] !== '1')) {
                                //一次承認権限が無い場合、最終承認者でない または 引上げ承認使用企業でない場合、参照モードで開く
                                $shoriPhase->setShoriPhase(ShoriPhase::REFER_PHASE);
                            }
                        } else if (in_array($shokuzaiData['承認ステータス'],
                            [ShoninStatus::FIRST_APPROVED_INSERT, ShoninStatus::FIRST_APPROVED_UPDATE])) {
                            //次に実施されるのが最終承認である
                            if ($finalShoninAuthority !== '1') {
                                //承認権限が無ければ参照モードで開く
                                $shoriPhase->setShoriPhase(ShoriPhase::REFER_PHASE);
                            }
                        }
                    }
                }
            }
            $requestData['shoriPhase'] = $shoriPhase->getShoriPhase();
            /*--------------------------------------------------------------------------------
             * ■ セレクトボックス用データ取得
             *--------------------------------------------------------------------------------*/
            //棚番データの取得
            $tanabanData = [0 => '棚番を選択してください'];
            $tanabanData += $tmf430Dao->selectTanabanData($kigyoCode);
            //単位データの取得
            $selectDao = new SelectboxUnitDao($this);
            $unitData = [-1 => '単位を選択してください'];
            foreach ($selectDao->selectList($criteria) as $data) {
                $unitData[$data['code']] = $data['name'];
            }
            //承認ルートのリストを取得
            $selectDao = new SelectboxShokuzaiShoninRouteDao($this);
            $shoninRouteData = [];
            foreach ($selectDao->selectList($criteria) as $data) {
                $shoninRouteData[$data['code']] = $data['name'];
            }
            if ($requestData['hidShoriMode'] !== ShoriMode::SHIIRESAKI_KIGYO_SHOKUZAI) {
                //配送部門リストの取得
                $selectDao = new SelectboxTenpoDao($this);
                $criteria['tenpoKubun'] = TenpoKubun::HAISOU;
                $deliveryBumonList = [0 => '選択無し'];
                foreach ($selectDao->selectList($criteria) as $data) {
                    $deliveryBumonList[$data['code']] = $data['name'];
                }
                $deliveryBumonList += [9999 => '配送部門（店舗指定）'];
                $deliveryBumonTabVisibleFlag = count($deliveryBumonList) > 2;
                //本部配送パターンの取得
                $honbuDeliveryPatternList = $tmf430Dao->selectDeliveryBumonAddedDeliveryPatternListForSelectbox(false, $kigyoCode);
            }
            /*--------------------------------------------------------------------------------
             * ■ 各種HTML要素出力用の値、配列生成
             *--------------------------------------------------------------------------------*/
            $minYear = '1900';
            $maxYear = '2999';
            $kubunData = $this->getKubunData($shokuzaiData['業者企業食材']['shokuchiKubun'] === ShokuchiKubun::SHOKUCHI, $requestData['hidShoriMode']);
            $masterSettingData = $this->loadSessionCache('');

            //取得した食材データの正規化
            $this->normalizeShokuzaiData($shokuzaiData, $requestData, false);

            //食材登録ルールマスタ、自動付番された企業食材CDの取得
            $shokuzaiRuleMaster = new ShokuzaiRuleMasterDao($this);
            $ruleAndAutoKigyoShokuzaiCode = $shokuzaiRuleMaster->selectRuleAndAutoKigyoShokuzaiCode($kigyoCode, $shiiresakiCode === '' ? '0' : $shiiresakiCode, $shokuzaiData['業者企業食材']['gyoshaShokuzaiCode'], '', $registerRule);
            $autoKigyoShokuzaiCode = $ruleAndAutoKigyoShokuzaiCode['autoKigyoShokuzaiCode'];
            $errorMessage = '';
            //新規食材登録 または 新規食材承認時は自動採番エラーで処理を中断する
            if (ShoriMode::isInsert($requestData['hidShoriMode']) ||
                ($requestData['hidShoriMode'] === ShoriMode::SHONIN && $dataMode->getCurrentDataMode() === DataMode::INSERT_NOT_EXISTS)) {
                $errorMessage = $ruleAndAutoKigyoShokuzaiCode['errorMessage'];
            }

            //・遷移先ごとの処理、利用するctpファイルの選択
            $validateResultCode = 0;
            switch ($shoriPhase->getShoriPhase()) {
                case ShoriPhase::REFER_PHASE:
                    $this->viewBuilder()->setTemplate('load_refer');
                    break;
                case ShoriPhase::INPUT_PHASE:
                    $this->viewBuilder()->setTemplate('load_input');
                    break;
                case ShoriPhase::CONFIRM_PHASE:
                    try {
                        //入力チェック処理
                        $dataMode = ($tmf430Dao->validateInputData($requestData, $shokuzaiData, $dataMode, $errorDeliveryPatternList, $multiGyoshaKigyoShokuzaiData, false, $kigyoCode));
                    } catch (AspitException $e) {
                        $validateResultCode = $e->getCode();
                    }
                    //却下理由テンプレートの取得
                    $rejectedReasonTemplateList = [];
                    if ($requestData['executeButtonId'] === 'commandConfirmReject') {
                        $rejectedReasonTemplateList = ['' => ''] + $tmf430Dao->selectRejectedReasonTemplate();
                    }
                    $this->viewBuilder()->setTemplate('load_refer');
                    break;
                default:
                    $this->viewBuilder()->setTemplate('load_refer');
            }
            if ((ShoriMode::isInsert($requestData['hidShoriMode']) || $dataMode->getCurrentDataMode() === DataMode::INSERT_NOT_EXISTS) && !$registerRule->isAutoNumber()) {
                //新規 または 承認（新規） かつ 自動付番でなければ企業食材CDに頭文字が含まれていた場合、取り除く
                if (key_exists('kigyoShokuzaiCode', $shokuzaiData['企業食材']) && $registerRule->getShokuzaiCodePrefix() !== '') {
                    if (strpos($shokuzaiData['企業食材']['kigyoShokuzaiCode'], $registerRule->getShokuzaiCodePrefix()) !== false) {
                        $shokuzaiData['企業食材']['kigyoShokuzaiCode'] = substr($shokuzaiData['企業食材']['kigyoShokuzaiCode'], $registerRule->getShokuzaiCodePrefixLength());
                    }
                }
            }
        } catch (AspitDatabaseException $e) {
            //エラー時のテンプレートファイルは load_refer.ctp を利用する
            $this->logger->error('Tmf430Controller->loadShokuzai：' . strval($e));
            $this->viewBuilder()->setTemplate('load_refer');
            $resultMessage = $this->getMessage($e->getCode());
        } catch (AspitException $e) {
            $this->logger->error('Tmf430Controller->loadShokuzai：' . strval($e));
            $this->viewBuilder()->setTemplate('load_refer');
            if ($e->getCode() === 0) {
                $resultMessage = $e->getMessage();
            } else {
                //エラーコードがある場合、js側でメッセージを決定するのでここでは空をセットする
                $resultCode = $e->getCode();
                $resultMessage = '';
            }
        }

        //・画面固有View変数の初期化
        $this->set(compact('validateResultCode', 'minYear', 'maxYear', 'requestData', 'kigyoCode',
            'shoriPhase', 'shokuzaiData', 'dataMode', 'shiiresakiData', 'unitData', 'tanabanData', 'masterSettingData',
            'chubunruiExistsFlag', 'deliveryPatternExistsFlag', 'kubunData', 'deliveryBumonList', 'honbuDeliveryPatternList', 'shoninRouteData',
            'registerRule', 'tradeSetting', 'kigyoShiiresaki', 'kikakuTrustFlag', 'addDeliveryDisplayFlag', 'resultCode', 'resultMessage',
            'errorDeliveryPatternList', 'multiGyoshaKigyoShokuzaiData', 'rejectedReasonTemplateList', 'autoKigyoShokuzaiCode', 'errorMessage',
            'firstShoninAuthority', 'finalShoninAuthority', 'deliveryBumonTabVisibleFlag', 'isSVR', 'hanseihinOnlyFlag', 'kigyoCode', 'kigyoName'));
    }

    /**
     * 登録処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf430/insertKigyoShokuzai で呼ばれる。
     */
    public
    function insertKigyoShokuzai()
    {
        $this->logger->operation('登録処理実行');
        $this->logger->debug('Tmf430Controller->insertKigyoShokuzai：登録処理' . var_export($this->request->getData(), TRUE));

        //・引継値の取得
        $requestData = $this->request->getData()
            + [
                'addDeliveryPatternCodeList'      => '',
                'addDeliveryPatternNameList'      => '',
                'addHonbuDeliveryPatternCodeList' => '',
                'addHonbuDeliveryPatternNameList' => '',
            ];
        $shokuzaiData = [
            '承認ステータス'           => '',
            '企業食材'            => [],
            '業者企業食材'        => [],
            'FDB関連'             => [],
            '追加配送パターンリスト'     => [],
            '本部追加配送パターンリスト' => [],
        ];

        $isSVR = $this->getFCMode() === FcMode::SVR;
        if ($isSVR) {
            $kigyoCode = $requestData['kigyoCode'];
        } else {
            $kigyoCode = $this->getAspitSession()->workComCode();
        }
        try {
            //・引継値から食材データを取得、未入力値は正規化
            $this->setShokuzaiDataFromRequest($requestData, $shokuzaiData);
            $this->normalizeShokuzaiData($shokuzaiData, $requestData, true);
            $tmf430Dao = new Tmf430Dao($this);

            $validateResultCode = CODE_SUCCESSFUL;
            $autoKigyoShokuzaiCode = '';
            $errorMessage = '';
            $errorDeliveryPatternList = [];
            $multiGyoshaKigyoShokuzaiData = [];
            try {
                //入力チェック処理
                $tmf430Dao->validateInputData($requestData, $shokuzaiData, new DataMode($requestData['hidDataMode']), $errorDeliveryPatternList, $multiGyoshaKigyoShokuzaiData, false, $kigyoCode);
            } catch (AspitException $e) {
                //再付番処理
                $shokuzaiRuleMasterDao = new ShokuzaiRuleMasterDao($this);
                $ruleAndAutoKigyoShokuzai = $shokuzaiRuleMasterDao->selectRuleAndAutoKigyoShokuzaiCode($kigyoCode, $requestData['shiiresakiCode'], $shokuzaiData['業者企業食材']['gyoshaShokuzaiCode'], $shokuzaiData['企業食材']['kigyoShokuzaiCode']);
                $autoKigyoShokuzaiCode = $ruleAndAutoKigyoShokuzai['autoKigyoShokuzaiCode'];
                $errorMessage = $ruleAndAutoKigyoShokuzai['errorMessage'];
                $validateResultCode = $e->getCode();
            }

            if ($validateResultCode === CODE_SUCCESSFUL) {
                //・登録処理
                $shokuzaiId = $this->transaction(function () use ($tmf430Dao, $shokuzaiData, $requestData, $kigyoCode) {
                    $updateDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                    //半製品の場合、M_業者企業食材のINSERT不要
                    $shokuzaiId = '0';
                    if ($shokuzaiData['企業食材']['hanseihinKubun'] !== '1') {
                        //業者企業食材
                        $shokuzaiId = $tmf430Dao->insertGyoshaKigyoShokuzai($shokuzaiData, $requestData['shiiresakiCode'], $this->getFinalUpdateStatus($requestData['executeButtonId']), $updateDateTime, $kigyoCode);
                        //業者企業食材_単価
                        if ($requestData['settingFlag2'] === '1') {
                            $tmf430Dao->insertGyoshaKigyoShokuzaiTanka($shokuzaiData, $shokuzaiId, '2');
                        }
                        if ($requestData['settingFlag3'] === '1') {
                            $tmf430Dao->insertGyoshaKigyoShokuzaiTanka($shokuzaiData, $shokuzaiId, '3');
                        }
                        //ストアド『PM_業者企業食材_承認履歴_登録更新』の実行
                        $tmf430Dao->executePMGyoshaKigyoShokuzaiShoninHistoryUpdate($requestData['hidShoriMode'], $shokuzaiId, $updateDateTime);
                        //FDB関連
                        if ($requestData['hidShoriMode'] === ShoriMode::INSERT_WITH_FDB) {
                            $tmf430Dao->insertFdbInformation($shokuzaiData, $requestData, $updateDateTime, $kigyoCode);
                        }
                    }
                    if (ShoriMode::isInsert($requestData['hidShoriMode'])) {
                        //企業食材
                        $tmf430Dao->insertKigyoShokuzai($shokuzaiData, $shokuzaiId, $this->getFinalUpdateStatus($requestData['executeButtonId']), $updateDateTime, $kigyoCode);
                    }
                    //追加配送パターンの削除登録
                    if ($shokuzaiData['企業食材']['hanseihinKubun'] !== '1') {
                        $tmf430Dao->deleteAddDeliveryPattern($shokuzaiId);
                        $tmf430Dao->insertAddDeliveryPattern($shokuzaiId, $shokuzaiData, $updateDateTime, $kigyoCode);
                    }
                    if ($requestData['hidShoriMode'] !== ShoriMode::SHIIRESAKI_KIGYO_SHOKUZAI) {
                        $tmf430Dao->deleteAddHonbuDeliveryPattern($shokuzaiData, $kigyoCode);
                        $tmf430Dao->insertAddHonbuDeliveryPattern($shokuzaiData, $updateDateTime, $kigyoCode);
                    }
                    return $shokuzaiId;
                }, $tmf430Dao->getConnectionNo());
                //登録成功
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitException $e) {
            //登録失敗
            $this->logger->error('Tmf430Controller->insertKigyoShokuzai：登録処理', $e);
            $shokuzaiId = '-1';
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'shokuzaiId', 'validateResultCode', 'autoKigyoShokuzaiCode', 'errorMessage'));
    }

    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf430/updateKigyoShokuzai で呼ばれる。
     */
    public function updateKigyoShokuzai()
    {
        $this->logger->operation('更新処理実行');
        $this->logger->debug('Tmf430Controller->updateKigyoShokuzai：更新処理' . var_export($this->request->getData(), TRUE));

        //・引継値の取得
        $requestData = $this->request->getData()
            + [
                'addDeliveryPatternCodeList'         => '',
                'addDeliveryPatternNameList'         => '',
                'oldAddDeliveryPatternCodeList'      => '',
                'addHonbuDeliveryPatternCodeList'    => '',
                'addHonbuDeliveryPatternNameList'    => '',
                'oldAddHonbuDeliveryPatternCodeList' => '',
                'modifiedFlag'                       => '0',
                'modifiedFlagGyosha'                 => '0',
            ];
        $shokuzaiId = $requestData['hidShokuzaiId'];
        $shokuzaiData = [];
        $resultCode = CODE_SUCCESSFUL;
        $isSVR = $this->getFCMode() === FcMode::SVR;
        if ($isSVR) {
            $kigyoCode = $requestData['kigyoCode'];
        } else {
            $kigyoCode = $this->getAspitSession()->workComCode();
        }
        //更新対象有り
        try {
            //・引継値から食材データを取得、未入力値は正規化
            $this->setShokuzaiDataFromRequest($requestData, $shokuzaiData);
            $this->normalizeShokuzaiData($shokuzaiData, $requestData, true);
            $tmf430Dao = new Tmf430Dao($this);

            try {
                //入力チェック処理
                $errorDeliveryPatternList = [];
                $multiGyoshaKigyoShokuzaiData = [];
                $tmf430Dao->validateInputData($requestData, $shokuzaiData, new DataMode($requestData['hidDataMode']), $errorDeliveryPatternList, $multiGyoshaKigyoShokuzaiData, false, $kigyoCode);
            } catch (AspitException $e) {
                //処理中止
                $shokuzaiId = '-1';
                $resultCode = $e->getCode();
            }

            if ($shokuzaiId !== '-1') {
                //・更新処理
                if ($requestData['modifiedFlag'] === '1') {
                    $this->transaction(function () use ($tmf430Dao, $requestData, $shokuzaiData, $shokuzaiId, $kigyoCode) {
                        $updateDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                        if ($this->loadSessionCache('企業修正')['食の安心情報ｻｰﾋﾞｽ使用区分'] === '1' && $shokuzaiData['企業食材']['infoKanriKubun'] === InfoKanriKubun::NOT_TARGET) {
                            //商品情報管理区分が対象外となっている場合、FDB関連付け削除
                            $tmf430Dao->deleteFDBItemRelationMaster($shokuzaiData, $kigyoCode);
                        }
                        //業者企業食材
                        if (ShoriMode::isShoninOrUpdateShokuzai($requestData['hidShoriMode'])) {
                            $tmf430Dao->updateGyoshaKigyoShokuzai($updateDateTime, $requestData, $shokuzaiData, $this->loadSessionCache(''), $this->getFinalUpdateStatus($requestData['executeButtonId']));
                            if ($requestData['hidShoriMode'] === ShoriMode::SHONIN ||
                                $tmf430Dao->isUpdateGyoshaKigyoShokuzai($shokuzaiId, $updateDateTime)) {
                                //承認モード、またはM_業者企業食材に更新があった場合、[M_業者企業食材_単価]の更新処理
                                if ($this->loadSessionCache('取引設定')[$shokuzaiData['企業食材']['shiiresakiCode']]['N価使用区分'] !== '1') {
                                    //N価を使用する場合、設定があれば INSERT、無ければ DELETE
                                    if ($requestData['settingFlag2'] === '1') {
                                        if ($tmf430Dao->updateGyoshaKigyoShokuzaiTanka($shokuzaiId, '2', $updateDateTime, $shokuzaiData) === 0) {
                                            //更新対象が無ければINSERT
                                            $tmf430Dao->insertGyoshaKigyoShokuzaiTanka($shokuzaiData, $shokuzaiId, '2');
                                        }
                                    } else {
                                        $tmf430Dao->deleteGyoshaKigyoShokuzaiTanka($shokuzaiId, '2');
                                    }
                                    if ($requestData['settingFlag3'] === '1') {
                                        if ($tmf430Dao->updateGyoshaKigyoShokuzaiTanka($shokuzaiId, '3', $updateDateTime, $shokuzaiData) === 0) {
                                            //更新対象が無ければINSERT
                                            $tmf430Dao->insertGyoshaKigyoShokuzaiTanka($shokuzaiData, $shokuzaiId, '3');
                                        }
                                    } else {
                                        $tmf430Dao->deleteGyoshaKigyoShokuzaiTanka($shokuzaiId, '3');
                                    }
                                } else {
                                    //N価を使用しない場合、2価、3価ともに DELETE
                                    $tmf430Dao->deleteGyoshaKigyoShokuzaiTanka($shokuzaiId, '2');
                                    $tmf430Dao->deleteGyoshaKigyoShokuzaiTanka($shokuzaiId, '3');
                                }
                                //ストアド『PM_業者企業食材_承認履歴_登録更新』の実行
                                $tmf430Dao->executePMGyoshaKigyoShokuzaiShoninHistoryUpdate($requestData['hidShoriMode'], $shokuzaiId, $updateDateTime);
                            }
                        }
                        //企業食材
                        if ($requestData['hidDataMode'] === DataMode::INSERT_NOT_EXISTS_FROM_TMF480) {
                            //企業食材が存在しない場合、登録
                            $tmf430Dao->insertKigyoShokuzai($shokuzaiData, $shokuzaiId, $this->getFinalUpdateStatus($requestData['executeButtonId']), $updateDateTime, $kigyoCode);
                        } else {
                            //企業食材が存在する場合、更新とストアド『PM_レシピ関連食材設定変更』の実行
                            $tmf430Dao->updateKigyoShokuzai($shokuzaiData, $this->getFinalUpdateStatus($requestData['executeButtonId']), $updateDateTime, $kigyoCode);
                            $tmf430Dao->executePMUpdateRecipeShokuzaiSetting($updateDateTime, $shokuzaiData, $kigyoCode);
                        }
                        //追加配送パターンの削除登録
                        if ($shokuzaiData['企業食材']['hanseihinKubun'] !== '1') {
                            $tmf430Dao->deleteAddDeliveryPattern($shokuzaiId);
                            $tmf430Dao->insertAddDeliveryPattern($shokuzaiId, $shokuzaiData, $updateDateTime, $kigyoCode);
                        }
                        if ($requestData['hidShoriMode'] !== ShoriMode::SHIIRESAKI_KIGYO_SHOKUZAI) {
                            $tmf430Dao->deleteAddHonbuDeliveryPattern($shokuzaiData, $kigyoCode);
                            $tmf430Dao->insertAddHonbuDeliveryPattern($shokuzaiData, $updateDateTime, $kigyoCode);
                        }
                        //業者企業食材（既存処理を踏襲して一回目の更新処理とは分ける）
                        $tmf430Dao->updateGyoshaKigyoShokuzai_2nd($updateDateTime, $shokuzaiData['企業食材']['kigyoShokuzaiCode'], $kigyoCode);
                    }, $tmf430Dao->getConnectionNo());
                    //更新成功
                    $resultCode = CODE_SUCCESSFUL;
                } else {
                    //更新対象無し
                    $resultCode = CODE_UPDATE_NO_RECORD;
                }
            }
        } catch (AspitException $e) {
            //更新失敗
            $this->logger->error('Tmf430Controller->insertKigyoShokuzai：更新処理', $e);
            $shokuzaiId = '-1';
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }
        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'shokuzaiId', 'errorDeliveryPatternList'));
    }

    /**
     * 削除（削除予定解除）処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf430/deleteKigyoShokuzai で呼ばれる。
     */
    public
    function deleteKigyoShokuzai()
    {
        $this->logger->operation('削除処理実行');
        $this->logger->debug('Tmf430Controller->deleteKigyoShokuzai：削除処理' . var_export($this->request->getData(), TRUE));

        //・引継値の取得
        $requestData = $this->request->getData()
            + [
                'addDeliveryPatternCodeList'      => '',
                'addDeliveryPatternNameList'      => '',
                'addHonbuDeliveryPatternCodeList' => '',
                'addHonbuDeliveryPatternNameList' => '',
                'cancelFlag'                      => '0',
            ];
        $shokuzaiData = [
            '承認ステータス'           => '',
            '企業食材'            => [],
            '業者企業食材'        => [],
            'FDB関連'             => [],
            '追加配送パターンリスト'     => [],
            '本部追加配送パターンリスト' => [],
        ];
        $shokuzaiId = $requestData['hidShokuzaiId'];
        $isSVR = $this->getFCMode() === FcMode::SVR;
        if ($isSVR) {
            $kigyoCode = $requestData['kigyoCode'];
        } else {
            $kigyoCode = $this->getAspitSession()->workComCode();
        }
        try {
            //・引継値から食材データを取得、未入力値は正規化
            $this->setShokuzaiDataFromRequest($requestData, $shokuzaiData);
            $this->normalizeShokuzaiData($shokuzaiData, $requestData, true);
            $tmf430Dao = new Tmf430Dao($this);

            try {
                //入力チェック処理
                $errorDeliveryPatternList = [];
                $multiGyoshaKigyoShokuzaiData = [];
                $tmf430Dao->validateInputData($requestData, $shokuzaiData, new DataMode($requestData['hidDataMode']), $errorDeliveryPatternList, $multiGyoshaKigyoShokuzaiData, false, $kigyoCode);
            } catch (AspitException $e) {
                //処理中止
                $shokuzaiId = '-1';
                $resultCode = $e->getCode();
            }

            if ($shokuzaiId !== '-1') {
                //・削除処理
                $this->transaction(function () use ($tmf430Dao, $shokuzaiData, $requestData, $shokuzaiId, $kigyoCode) {
                    $updateDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);

                    if ($requestData['cancelFlag'] === '1') {
                        //削除予定解除処理
                        $finalUpdateStatus = $this->getFinalUpdateStatus($requestData['executeButtonId']);
                        $tmf430Dao->updateDeleteFlag($shokuzaiData['企業食材']['kigyoShokuzaiCode'], $finalUpdateStatus, $updateDateTime, $kigyoCode);
                    } else {
                        //削除処理
                        if ($shokuzaiData['企業食材']['hanseihinKubun'] !== '1') {
                            if ($shokuzaiData['FDB関連']['TBLFLG'] === '0') {
                                //FDB関連付け
                                $tmf430Dao->deleteFDBItemRelationMaster($shokuzaiData, $kigyoCode);
                            }
                        }
                        //企業食材
                        $tmf430Dao->deleteKigyoShokuzai($shokuzaiData['企業食材']['kigyoShokuzaiCode'], $kigyoCode);
                        //ストアド『PM_レシピ関連食材設定変更』の実行
                        $tmf430Dao->executePMUpdateRecipeShokuzaiSetting($updateDateTime, $shokuzaiData, $kigyoCode);
                        //本部追加配送パターン
                        $tmf430Dao->deleteHonbuDeliveryPattern($shokuzaiData['企業食材']['kigyoShokuzaiCode'], $kigyoCode);
                    }
                }, $tmf430Dao->getConnectionNo());
                //削除成功
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $requestData['cancelFlag'] === '1' ? '削除予定を解除しました。' : '削除が完了しました。';
            }
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tmf430Controller->deleteKigyoShokuzai：削除処理', $e);
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'shokuzaiId'));
    }

    /**
     * 承認処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf430/updateShokuzaiShonin で呼ばれる。
     */
    public
    function updateShokuzaiShonin()
    {
        $this->logger->operation('承認処理実行');
        $this->logger->debug('Tmf430Controller->updateShokuzaiShonin：承認処理' . var_export($this->request->getData(), TRUE));

        //・引継値の取得
        $requestData = $this->request->getData()
            + [
                'addDeliveryPatternCodeList'      => '',
                'addDeliveryPatternNameList'      => '',
                'addHonbuDeliveryPatternCodeList' => '',
                'addHonbuDeliveryPatternNameList' => '',
            ];
        $shokuzaiData = [
            '承認ステータス'           => '',
            '企業食材'            => [],
            '業者企業食材'        => [],
            'FDB関連'             => [],
            '追加配送パターンリスト'     => [],
            '本部追加配送パターンリスト' => [],
        ];
        $resultCode = CODE_SUCCESSFUL;
        $shokuzaiId = $requestData['hidShokuzaiId'];
        $isSVR = $this->getFCMode() === FcMode::SVR;
        if ($isSVR) {
            $kigyoCode = $requestData['kigyoCode'];
        } else {
            $kigyoCode = $this->getAspitSession()->workComCode();
        }
        try {
            //・引継値から食材データを取得、未入力値は正規化
            $this->setShokuzaiDataFromRequest($requestData, $shokuzaiData);
            $this->normalizeShokuzaiData($shokuzaiData, $requestData, true);
            $tmf430Dao = new Tmf430Dao($this);
            $shokuzaiRuleMasterDao = new ShokuzaiRuleMasterDao($this);
            $registerRule = $shokuzaiRuleMasterDao->selectShokuzaiRuleMaster($kigyoCode, $requestData['shiiresakiCode']);
            $dataMode = new DataMode($requestData['hidDataMode']);
            try {
                //入力チェック処理
                $errorDeliveryPatternList = [];
                $multiGyoshaKigyoShokuzaiData = [];
                $dataMode = $tmf430Dao->validateInputData($requestData, $shokuzaiData, new DataMode($requestData['hidDataMode']), $errorDeliveryPatternList, $multiGyoshaKigyoShokuzaiData, $registerRule->isAutoNumberRange(), $kigyoCode);
            } catch (AspitException $e) {
                //エラー
                $shokuzaiId = '-1';
                $shokuzaiRuleMasterDao = new ShokuzaiRuleMasterDao($this);
                $ruleAndAutoKigyoShokuzai = $shokuzaiRuleMasterDao->selectRuleAndAutoKigyoShokuzaiCode($kigyoCode, $requestData['shiiresakiCode'], $shokuzaiData['業者企業食材']['gyoshaShokuzaiCode'], $shokuzaiData['企業食材']['kigyoShokuzaiCode']);
                $autoKigyoShokuzaiCode = $ruleAndAutoKigyoShokuzai['autoKigyoShokuzaiCode'];
                $errorMessage = $ruleAndAutoKigyoShokuzai['errorMessage'];
                $resultCode = $e->getCode();
            }

            if ($shokuzaiId !== '-1') {
                //・承認処理
                $this->transaction(function () use ($tmf430Dao, $shokuzaiData, $requestData, $shokuzaiId, $dataMode, $kigyoCode) {
                    $updateDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                    if ($requestData['executeButtonId'] === 'commandShonin' || $requestData['executeButtonId'] === 'commandFinalShonin') {
                        //最終承認処理
                        if ($this->loadSessionCache('企業修正')['食の安心情報ｻｰﾋﾞｽ使用区分'] === '1' && $shokuzaiData['企業食材']['infoKanriKubun'] === InfoKanriKubun::NOT_TARGET) {
                            //商品情報管理区分が対象外となっている場合、FDB関連付け削除
                            $tmf430Dao->deleteFDBItemRelationMaster($shokuzaiData, $kigyoCode);
                        }
                        //業者企業食材
                        if (ShoriMode::isShoninOrUpdateShokuzai($requestData['hidShoriMode'])) {
                            $tmf430Dao->updateGyoshaKigyoShokuzai($updateDateTime, $requestData, $shokuzaiData, $this->loadSessionCache(''), $this->getFinalUpdateStatus($requestData['executeButtonId']));
                            if ($requestData['hidShoriMode'] === ShoriMode::SHONIN ||
                                $tmf430Dao->isUpdateGyoshaKigyoShokuzai($shokuzaiId, $updateDateTime)) {
                                //承認モード、またはM_業者企業食材に更新があった場合、[M_業者企業食材_単価]の更新処理
                                if ($this->loadSessionCache('取引設定')[$shokuzaiData['企業食材']['shiiresakiCode']]['N価使用区分'] !== '1') {
                                    //N価を使用する場合、設定があれば INSERT、無ければ DELETE
                                    if ($requestData['settingFlag2'] === '1') {
                                        if ($tmf430Dao->updateGyoshaKigyoShokuzaiTanka($shokuzaiId, '2', $updateDateTime, $shokuzaiData) === 0) {
                                            //更新対象が無ければINSERT
                                            $tmf430Dao->insertGyoshaKigyoShokuzaiTanka($shokuzaiData, $shokuzaiId, '2');
                                        }
                                    } else {
                                        $tmf430Dao->deleteGyoshaKigyoShokuzaiTanka($shokuzaiId, '2');
                                    }
                                    if ($requestData['settingFlag3'] === '1') {
                                        if ($tmf430Dao->updateGyoshaKigyoShokuzaiTanka($shokuzaiId, '3', $updateDateTime, $shokuzaiData) === 0) {
                                            //更新対象が無ければINSERT
                                            $tmf430Dao->insertGyoshaKigyoShokuzaiTanka($shokuzaiData, $shokuzaiId, '3');
                                        }
                                    } else {
                                        $tmf430Dao->deleteGyoshaKigyoShokuzaiTanka($shokuzaiId, '3');
                                    }
                                } else {
                                    //N価を使用しない場合、2価、3価ともに DELETE
                                    $tmf430Dao->deleteGyoshaKigyoShokuzaiTanka($shokuzaiId, '2');
                                    $tmf430Dao->deleteGyoshaKigyoShokuzaiTanka($shokuzaiId, '3');
                                }
                                //[TMP_M_業者企業食材_1次承認] の削除
                                $tmf430Dao->deleteGyoshaKigyoShokuzai_FirstShonin($shokuzaiId);
                            }
                            //ストアド『PM_業者企業食材_承認履歴_登録更新』の実行
                            $tmf430Dao->executePMGyoshaKigyoShokuzaiShoninHistoryUpdate($requestData['hidShoriMode'], $shokuzaiId, $updateDateTime);
                        }
                        //企業食材
                        if ($dataMode->getCurrentDataMode() === DataMode::INSERT_NOT_EXISTS) {
                            //企業食材が存在しない場合、登録
                            $tmf430Dao->insertKigyoShokuzai($shokuzaiData, $shokuzaiId, $this->getFinalUpdateStatus($requestData['executeButtonId']), $updateDateTime, $kigyoCode);
                        } else {
                            //企業食材が存在する場合、更新
                            $tmf430Dao->updateKigyoShokuzai($shokuzaiData, $this->getFinalUpdateStatus($requestData['executeButtonId']), $updateDateTime, $kigyoCode);
                        }
                        //レシピ更新要否判定
                        if ($dataMode->getCurrentDataMode() === DataMode::INSERT_NOT_EXISTS || $tmf430Dao->selectUpdateRecipeFlag($shokuzaiData, $kigyoCode)) {
                            //ストアド『PM_レシピ関連食材設定変更』の実行
                            $tmf430Dao->executePMUpdateRecipeShokuzaiSetting($updateDateTime, $shokuzaiData, $kigyoCode);
                        }
                        //業者企業食材（既存処理を踏襲して一回目の更新処理とは分ける）
                        $tmf430Dao->updateGyoshaKigyoShokuzai_2nd($updateDateTime, $shokuzaiData['企業食材']['kigyoShokuzaiCode'], $kigyoCode);

                        //追加配送パターンの削除登録
                        $tmf430Dao->deleteAddDeliveryPattern($shokuzaiId);
                        $tmf430Dao->insertAddDeliveryPattern($shokuzaiId, $shokuzaiData, $updateDateTime, $kigyoCode);
                        $tmf430Dao->deleteAddHonbuDeliveryPattern($shokuzaiData, $kigyoCode);
                        $tmf430Dao->insertAddHonbuDeliveryPattern($shokuzaiData, $updateDateTime, $kigyoCode);
                    } else {
                        //承認ステータスの再取得
                        $tempShoninData = $tmf430Dao->selectShoninStatus($shokuzaiId);
                        $shokuzaiData['承認ステータス'] = $tempShoninData['ステータス'];
                        //その他個別処理
                        switch ($requestData['executeButtonId']) {
                            case 'commandFirstShonin': //一次承認
                                //事前削除
                                $tmf430Dao->deleteGyoshaKigyoShokuzai_FirstShonin($shokuzaiId);
                                //TMP_M_業者企業食材_1次承認
                                $tmf430Dao->insertFirstGyoshaKigyoShokuzai($shokuzaiData, $this->getFinalUpdateStatus($requestData['executeButtonId']), $shokuzaiId, $updateDateTime);
                                //TMP_M_業者企業食材_1次承認_単価
                                if ($requestData['settingFlag2'] === '1') {
                                    $tmf430Dao->insertFirstGyoshaKigyoShokuzaiTanka($shokuzaiData, $shokuzaiId, '2');
                                }
                                if ($requestData['settingFlag3'] === '1') {
                                    $tmf430Dao->insertFirstGyoshaKigyoShokuzaiTanka($shokuzaiData, $shokuzaiId, '3');
                                }
                                //TMP_M_仕入先追加配送ﾊﾟﾀｰﾝ_1次承認
                                $tmf430Dao->insertFirstAddDeliveryPattern($shokuzaiId, $shokuzaiData, $updateDateTime, $kigyoCode);
                                //M_業者企業食材の最終更新情報を更新
                                $tmf430Dao->updateGyoshaKigyoShokuzai_finalOnly($updateDateTime, $shokuzaiId, $this->getFinalUpdateStatus($requestData['executeButtonId']));
                                //ストアド『PM_業者企業食材_承認履歴_登録更新』の実行
                                $tmf430Dao->executePMGyoshaKigyoShokuzaiShoninHistoryUpdate($requestData['hidShoriMode'], $shokuzaiId, $updateDateTime, true);
                                break;
                            case 'commandReject':       //却下
                                //M_業者企業食材、M_業者企業食材_承認履歴の更新
                                $tmf430Dao->updateGyoshaKigyoShokuzaiForShonin('reject', $requestData['reasonText'], $shokuzaiData['承認ステータス'], $shokuzaiId, $updateDateTime, $this->getFinalUpdateStatus($requestData['executeButtonId']));
                                //[TMP_M_業者企業食材_1次承認] の削除
                                $tmf430Dao->deleteGyoshaKigyoShokuzai_FirstShonin($shokuzaiId);
                                break;
                            case 'commandRemand':       //差し戻し
                                //M_業者企業食材の最終更新情報を更新
                                $tmf430Dao->updateGyoshaKigyoShokuzai_finalOnly($updateDateTime, $shokuzaiId, $this->getFinalUpdateStatus($requestData['executeButtonId']));
                                //TMP_M_業者企業食材_1次承認、M_業者企業食材_承認履歴の更新
                                $tmf430Dao->updateGyoshaKigyoShokuzaiForShonin('remand', $requestData['reasonText'], $shokuzaiData['承認ステータス'], $shokuzaiId, $updateDateTime, $this->getFinalUpdateStatus($requestData['executeButtonId']));
                                break;
                        }
                    }
                }, $tmf430Dao->getConnectionNo());
                //処理成功
                $resultCode = CODE_SUCCESSFUL;
                switch ($requestData['executeButtonId']) {
                    case 'commandShonin':
                        $resultMessage = '承認が完了しました。';
                        break;
                    case 'commandFinalShonin':
                        $resultMessage = '最終承認が完了しました。';
                        break;
                    case 'commandFirstShonin':
                        $resultMessage = '一次承認が完了しました。';
                        break;
                    case 'commandReject':
                        $resultMessage = '食材の承認依頼を却下しました。';
                        break;
                    case 'commandRemand':
                        $resultMessage = '食材の承認依頼を差し戻しました。';
                }
            }
        } catch (AspitException $e) {
            $shokuzaiId = '-1';
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = getAspitMessage($resultCode);
            $this->logger->error('Tmf430Controller->updateShokuzaiShonin：更新処理', $e);
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'shokuzaiId', 'autoKigyoShokuzaiCode', 'errorMessage', 'errorDeliveryPatternList'));
    }

    /**
     * 仕入先ごとのマスタ設定、自動付番された企業食材CDの取得処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf430/getRuleAndAutoKigyoShokuzaiCode で呼ばれる。
     */
    public
    function getRuleAndAutoKigyoShokuzaiCode()
    {
        $this->logger->operation('仕入先ごとのマスタ設定再取得');
        $this->logger->debug('Tmf430Controller->getRuleAndAutoKigyoShokuzaiCode：仕入先ごとのマスタ設定再取得処理' . var_export($this->request->getData(), TRUE));

        //・引継値の取得
        $requestData = $this->request->getData() + ['shiiresakiCode' => '0'];
        //string型をboolean型に変換
        $isSVR = filter_var($requestData['isSVR'], FILTER_VALIDATE_BOOLEAN);

        try {
            //各種マスタデータ
            $masterData = $this->getMasterDataByShiiresakiCode($requestData['shokuzaiId'], $requestData['shiiresakiCode'], $requestData['kigyoCode'], $isSVR);
            $tradeSetting = json_encode($masterData['tradeSetting']);
            $kigyoShiiresaki = json_encode($masterData['kigyoShiiresaki']);
            $kikakuTrustFlag = $masterData['kikakuTrustFlag'];
            $addDeliveryDisplayFlag = $masterData['addDeliveryDisplayFlag'];
            //食材登録ルールマスタと自動付番企業食材CD
            $shokuzaiRuleMasterDao = new ShokuzaiRuleMasterDao($this);
            $ruleAndAutoKigyoShokuzaiCode = $shokuzaiRuleMasterDao->selectRuleAndAutoKigyoShokuzaiCode($isSVR ? $requestData['kigyoCode'] : $this->getAspitSession()->workComCode(), $requestData['shiiresakiCode'], $requestData['gyoshaShokuzaiCode']);
            /* @var ShokuzaiRuleMaster $registerRule */
            $registerRule = $ruleAndAutoKigyoShokuzaiCode['shokuzaiRuleMaster'];
            $autoKigyoShokuzaiCode = $ruleAndAutoKigyoShokuzaiCode['autoKigyoShokuzaiCode'];
            $errorMessage = $ruleAndAutoKigyoShokuzaiCode['errorMessage'];
            //JSON形式
            $registerRule = $registerRule->getJsonEncoded();
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $this->logger->error('Tmf430Controller->getRuleAndAutoKigyoShokuzaiCode：仕入先ごとのマスタ設定再取得処理', $e);
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'registerRule', 'tradeSetting', 'kigyoShiiresaki', 'kikakuTrustFlag',
            'addDeliveryDisplayFlag', 'maxKigyoShokuzaiCode', 'autoKigyoShokuzaiCode', 'errorMessage'));
    }

    /**
     * 仕入先コードからマスタ設定データを取得する
     *
     * @param string $shokuzaiId     食材ID
     * @param string $shiiresakiCode 仕入先CD
     * @param string $kigyoCode      企業CD
     * @param bool   $isSVR          True:SVR FALSE:SVR以外
     * @return array 仕入先ごとのマスタ設定データ
     * @throws AspitException DBエラー時
     */
    private function getMasterDataByShiiresakiCode(string $shokuzaiId, string $shiiresakiCode, string $kigyoCode, bool $isSVR): array
    {
        $shiiresakiCode = $shiiresakiCode === '' ? '0' : $shiiresakiCode;
        $masterData = [];
        //食材登録ルール
        $ruleMasterDao = new ShokuzaiRuleMasterDao($this);
        $masterData['registerRule'] = $ruleMasterDao->selectShokuzaiRuleMaster($kigyoCode, $shiiresakiCode);
        //取引設定
        $tmf430Dao = new Tmf430Dao($this);
        $masterData['tradeSetting'] = $tmf430Dao->selectTradeSettingData($shokuzaiId, $shiiresakiCode, $kigyoCode);
        //企業仕入先
        $masterData['kigyoShiiresaki'] = $tmf430Dao->selectKigyoShiiresakiData($shiiresakiCode, $kigyoCode);
        //規格編集可否フラグ
        $masterData['kikakuTrustFlag'] = $tmf430Dao->selectKigyoKikakuTrustFlag($shiiresakiCode, $kigyoCode);
        //追加配送パターン表示フラグ
        $criteria = [
            'fcmode'         => $isSVR ? FcMode::SVR : FcMode::NORMAL,
            'kigyoCode'      => $kigyoCode,
            'shiiresakiCode' => $shiiresakiCode,
        ];
        $selectDao = new SelectboxShiiresakiDeliveryPatternDao($this);
        $masterData['addDeliveryDisplayFlag'] = ($selectDao->selectExistList($criteria) && $shiiresakiCode !== '0') ? '1' : '0';

        return $masterData;
    }

    /**
     * 単価設定レイヤ読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf430/loadLayerTankaSettingLayer で呼ばれる。
     */
    public
    function loadLayerTankaSettingLayer()
    {
        $this->logger->operation('単価設定レイヤ読み込み');
        $this->logger->debug('Tmf430Controller->loadLayerTankaSettingLayer：単価設定レイヤ読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $resultCode = CODE_SUCCESSFUL;
        $requestData = $this->request->getData()
            + [
                'buttonType'          => '',
                'settingFlag2'        => '0',
                'settingFlag3'        => '0',
                'honbuTanka'          => '0',
                'tenpoTanka'          => '0',
                'tenpoTankaKubun'     => '0',
                'newHonbuTanka'       => '0',
                'newTenpoTanka'       => '0',
                'newTenpoTankaKubun'  => '0',
                'honbuTanka2'         => '0',
                'tenpoTanka2'         => '0',
                'tenpoTankaKubun2'    => '0',
                'newHonbuTanka2'      => '0',
                'newTenpoTanka2'      => '0',
                'newTenpoTankaKubun2' => '0',
                'honbuTanka3'         => '0',
                'tenpoTanka3'         => '0',
                'tenpoTankaKubun3'    => '0',
                'newHonbuTanka3'      => '0',
                'newTenpoTanka3'      => '0',
                'newTenpoTankaKubun3' => '0',
                'newPriceBeginDate'   => '',
            ];
        //新単価開始日の前日を単価終了日とする
        $currentPriceFinishDate = date_create_immutable($requestData['newPriceBeginDate'])->modify('-1 day')->format(DateTimeUtility::DATE);
        $requestData['currentPriceFinishDate'] = $currentPriceFinishDate;

        $tankaKubunData = TankaKubun::getList();
        $minYear = '1900';
        $maxYear = '2999';

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'tankaKubunData', 'minYear', 'maxYear'));
    }

    /**
     * 追加配送パターンレイヤ読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf430/loadLayerAddDeliveryPattern で呼ばれる。
     */
    public
    function loadLayerAddDeliveryPattern()
    {
        $this->logger->operation('追加配送パターンレイヤ読み込み');
        $this->logger->debug('Tmf430Controller->loadLayerAddDeliveryPattern：追加配送パターンレイヤ読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData()
            + [
                'deliveryPatternType'         => '',
                'shiiresakiCode'              => '0',
                'mainDeliveryPatternCode'     => '0',
                'selectedDeliveryPatternCode' => '',
            ];
        //string型をboolean型に変換
        $isSVR = filter_var($requestData['isSVR'], FILTER_VALIDATE_BOOLEAN);
        if ($isSVR) {
            $kigyoCode = $requestData['kigyoCode'];
        } else {
            $kigyoCode = $this->getAspitSession()->workComCode();
        }

        $selectedDeliveryPatternCodeList = [];
        if ($requestData['selectedDeliveryPatternCode'] !== '') {
            $selectedDeliveryPatternCodeList = explode(',', $requestData['selectedDeliveryPatternCode']);
        }
        $resultCode = CODE_SUCCESSFUL;
        $resultList = [];
        try {
            switch ($requestData['deliveryPatternType']) {
                case 'deliveryPattern':
                    //仕入先配送パターン
                    $selectDao = new SelectboxShiiresakiDeliveryPatternDao($this);
                    $criteria = [
                        'fcmode'         => $isSVR ? FcMode::SVR : FcMode::NORMAL,
                        'kigyoCode'      => $kigyoCode,
                        'shiiresakiCode' => $requestData['shiiresakiCode'],
                    ];
                    $resultList = $selectDao->selectList($criteria);
                    break;
                case 'honbuDeliveryPattern':
                    //本部配送パターン
                    $tmf430Dao = new Tmf430Dao($this);
                    $resultList = $tmf430Dao->selectDeliveryBumonAddedDeliveryPatternListForSelectbox(true, $kigyoCode);
            }
            //基本配送は不要
            unset($resultList[0]);
        } catch (AspitException $e) {
            $this->logger->error('Tmf430Controller->loadLayerAddDeliveryPattern：追加配送パターンレイヤ読み込み失敗：' . strval($e));
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultList', 'requestData', 'selectedDeliveryPatternCodeList'));
    }

    /**
     * 最終更新ステータスを取得する
     *
     * @param string $executeButtonId 実行ボタンID
     * @return string 最終更新ステータス
     * @see BaseAspitFoodController
     */
    private
    function getFinalUpdateStatus(string $executeButtonId): string
    {
        switch ($executeButtonId) {
            case 'commandFirstShonin':
                return '1';
                break;
            case 'commandShonin':
            case 'commandFinalShonin':
                return '2';
                break;
            case 'commandRemand':
                return '3';
                break;
            case 'commandReject':
                return '4';
                break;
            default:
                return '10';
        }
    }

    /**
     * 食材データに初期値をマージする（既に取得されているデータがあればそちらが優先される）
     *
     * @param array $shokuzaiData 食材データ
     * @param array $requestData  画面引継値
     * @return array 初期値をマージした食材データ
     * @throws AspitException
     * @see BaseAspitFoodController
     */
    private
    function initializeShokuzaiData(array $shokuzaiData, array $requestData): array
    {
        $shokuzaiData += [
            '承認ステータス'                 => '',
            '企業食材'                  => [],
            '業者企業食材'              => [],
            'FDB関連'                   => [],
            '追加配送ﾊﾟﾀｰﾝCDﾘｽﾄ'        => [],
            '追加配送ﾊﾟﾀｰﾝ名称ﾘｽﾄ'      => [],
            'old追加配送ﾊﾟﾀｰﾝCDﾘｽﾄ'     => [],
            '本部追加配送ﾊﾟﾀｰﾝCDﾘｽﾄ'    => [],
            '本部追加配送ﾊﾟﾀｰﾝ名称ﾘｽﾄ'  => [],
            'old本部追加配送ﾊﾟﾀｰﾝCDﾘｽﾄ' => [],
        ];
        //処理モードが新規登録（FDBあり）であるかどうか
        $isInsertWithFDB = $requestData['hidShoriMode'] === ShoriMode::INSERT_WITH_FDB;

        foreach ($shokuzaiData['企業食材'] as $key => $value) {
            if (is_numeric($value) && strpos($value, '.') === 0) {
                //money型の値が「.0000」などで取得されるのに対応
                $shokuzaiData['企業食材'][$key] = '' . (float)$value;
            }
            if ($value === null || ($value === '' && $key !== 'handlingDateStartHanseihin')) {
                //null、空文字はデータ初期化対象（ただし半製品取扱開始日の未入力は入力済みとして扱う）
                unset($shokuzaiData['企業食材'][$key]);
            }
        }
        $nowDate = date_create_immutable('now')->format(DateTimeUtility::DATE);
        $shokuzaiData['企業食材'] += [
            'kigyoCode'                    => '',
            'kigyoName'                    => '',
            'kigyoShokuzaiCode'            => '',
            'kigyoShokuzaiName'            => $isInsertWithFDB ? $requestData['defaultShokuzaiName'] : '',
            'kigyoShokuzaiKana'            => $isInsertWithFDB ? $requestData['shohinNameKana'] : '',
            'hanseihinKubun'               => '0',
            'handlingDateStart'            => $nowDate,
            'handlingDateEnd'              => '',
            'daibunruiCode'                => '0',
            'daibunruiName'                => '',
            'chubunruiCode'                => '0',
            'chubunruiName'                => '',
            'shiireKubun'                  => '0',
            'expensesKubun'                => '0',
            'infoKanriKubun'               => '0',
            'tanabanCode'                  => '0',
            'brandKubun'                   => '1',
            'jishaKanriItem'               => '',
            'lossKanriTargetKubun'         => '1',
            'newPriceBeginDateHanseihin'   => '',
            'tankaHanseihin'               => '',
            'newTankaHanseihin'            => '',
            'shiiresakiCode'               => '0',
            'shiiresakiName'               => '',
            'kikakuName'                   => '',
            'kikakuKana'                   => '',
            'cookUnitCode'                 => '-1',
            'cookRate'                     => '1',
            'lossRate'                     => '0',
            'deliveryKubun'                => '0',
            'deliveryBumonCode'            => '0',
            'deliveryBumonName'            => '',
            'honbuHacchuUnit'              => '-1',
            'honbuDeliveryPatternCode'     => '0',
            'honbuDeliveryPatternName'     => '',
            'oldHonbuDeliveryPatternCode'  => '0',
            'honbuIrisu'                   => '1',
            'zaikoUnit'                    => '-1',
            'newChangePriceBeginDate'      => '',
            'changePrice'                  => '',
            'changePriceKubun'             => '2',
            'newChangePrice'               => '',
            'newChangePriceKubun'          => '2',
            'modifyDate'                   => '',
            'kigyoReflectDate'             => '',
            'handlingDateStartHanseihin'   => $nowDate,
            'handlingDateEndHanseihin'     => '',
            'kowakeTargetFlag'             => '0',
            'futeikanTargetKubun'          => FuteikanTargetKubun::CONSTANT,
            'denpyoMeisaiInputTargetKubun' => '0',
            'taxRateKubun'                 => '-1',  //-1のときは未入力なのでマスタ情報により初期化される
            'newTaxKubunBeginDate'         => '',
            'newTaxKubun'                  => '0',
            'newTaxKubunBeginDate_Gyosha'  => '',
            'newTaxKubun_Gyosha'           => '0',
            'shoninRouteCode'              => '0',
            'prevShoninRouteCode'          => '0',
            'fileId1'                      => '0',
            'fileId2'                      => '0',
            'fileId3'                      => '0',
            'fileId1_Gyosha'               => key_exists('fileId1', $shokuzaiData['企業食材']) ? $shokuzaiData['企業食材']['fileId1'] : '0',
            'fileId2_Gyosha'               => key_exists('fileId2', $shokuzaiData['企業食材']) ? $shokuzaiData['企業食材']['fileId2'] : '0',
            'fileId3_Gyosha'               => key_exists('fileId3', $shokuzaiData['企業食材']) ? $shokuzaiData['企業食材']['fileId3'] : '0',
            'deleteDate'                   => '9999/99/99',
            'deleteFlag'                   => '0',
            'soubahinInitialTanka'         => '',
            'cookUnitUseKubun2'            => '0',
            'cookUnitCode2'                => '-1',
            'cookRate2'                    => '1',
            'lossRate2'                    => '0',
            'cookUnitUseKubun3'            => '0',
            'cookUnitCode3'                => '-1',
            'cookRate3'                    => '1',
            'lossRate3'                    => '0',
            'fileName1'                    => '',
            'fileName2'                    => '',
            'fileName3'                    => '',
            'fileName1_Gyosha'             => '',
            'fileName2_Gyosha'             => '',
            'fileName3_Gyosha'             => '',
            'useKubun'                     => '0',
            'currentUseKubun'              => '0',
            '企業食材存在フラグ'              => '0',
        ];
        foreach ($shokuzaiData['業者企業食材'] as $key => $value) {
            if (is_numeric($value) && strpos($value, '.') === 0) {
                //money型の値が「.0000」などで取得されるのに対応
                $shokuzaiData['業者企業食材'][$key] = '' . (float)$value;
            }
            if ($value === null || $value === '') {
                //null、空文字はデータ初期化対象
                unset($shokuzaiData['業者企業食材'][$key]);
            }
        }
        $shokuzaiData['業者企業食材'] += [
            'kigyoShokuzaiName_Gyosha'     => '',
            'kigyoShokuzaiKana_Gyosha'     => '',
            'handlingDateStart_Gyosha'     => $this->getBaseDate(),
            'handlingDateEnd_Gyosha'       => '',
            'daibunruiCode_Gyosha'         => '0',
            'daibunruiName_Gyosha'         => '',
            'chubunruiCode_Gyosha'         => '0',
            'chubunruiName_Gyosha'         => '',
            'shiiresakiCode_Gyosha'        => '0',
            'shiiresakiName_Gyosha'        => '',
            'gyoshaShokuzaiCode'           => '0',
            'gyoshaShokuzaiName'           => '',
            'gyoshaShokuzaiKana'           => '',
            'deliveryPatternCode'          => '0',
            'deliveryPatternName'          => '',
            'oldDeliveryPatternCode'       => '0',
            'temperatureZone'              => '0',
            'tankaUnit'                    => '-1',
            'decimalHacchu'                => '0',
            'taxKubun'                     => '0',
            'hacchuKubun'                  => '0',
            'butsuryuKubun'                => '0',
            'shokuchiKubun'                => '0',
            'soubahinKubun'                => '0',
            'tankaUnit_Gyosha'             => '-1',
            'decimalHacchu_Gyosha'         => '0',
            'taxKubun_Gyosha'              => '0',
            'hacchuKubun_Gyosha'           => '0',
            'butsuryuKubun_Gyosha'         => '0',
            'soubahinKubun_Gyosha'         => '0',
            'shiiresakiHacchuKubun'        => '0',
            'trustFlag'                    => '0',
            'honbuTanka'                   => '',
            'tenpoTanka'                   => '',
            'tenpoPrice'                   => '',
            'tenpoTankaKubun'              => '2',
            'newPriceBeginDate'            => '',
            'priceDateEnd'                 => '',
            'honbuTanka_Gyosha'            => '',
            'tenpoTanka_Gyosha'            => '',
            'tenpoPrice_Gyosha'            => '',
            'tenpoTankaKubun_Gyosha'       => '2',
            'newPriceBeginDate_Gyosha'     => '',
            'priceDateEnd_Gyosha'          => '',
            'newHonbuTanka'                => '',
            'newTenpoTanka'                => '',
            'newTenpoPrice'                => '',
            'newTenpoTankaKubun'           => '2',
            'newHonbuTanka_Gyosha'         => '',
            'newTenpoTanka_Gyosha'         => '',
            'newTenpoPrice_Gyosha'         => '',
            'newTenpoTankaKubun_Gyosha'    => '2',
            'hacchuUnit'                   => '-1',
            'irisu'                        => '1',
            'hacchuUnit_Gyosha'            => '-1',
            'irisu_Gyosha'                 => '1',
            'memo'                         => '',
            'memo_Gyosha'                  => '',
            'prevHonbuTanka'               => '0',
            'prevTenpoTanka'               => '0',
            'prevHonbuTanka_Gyosha'        => '0',
            'prevTenpoTanka_Gyosha'        => '0',
            'prevNewPriceBeginDate'        => '',
            'prevNewPriceBeginDate_Gyosha' => '',
            'prevNewHonbuTanka'            => '0',
            'prevNewTenpoTanka'            => '0',
            'settingFlag2'                 => '0',
            'honbuTanka2'                  => '',
            'tenpoTanka2'                  => '',
            'tenpoPrice2'                  => '',
            'tenpoTankaKubun2'             => '2',
            'honbuTanka_Gyosha2'           => '',
            'tenpoTanka_Gyosha2'           => '',
            'tenpoPrice_Gyosha2'           => '',
            'tenpoTankaKubun_Gyosha2'      => '2',
            'newHonbuTanka2'               => '',
            'newTenpoTanka2'               => '',
            'newTenpoPrice2'               => '',
            'newTenpoTankaKubun2'          => '2',
            'newHonbuTanka_Gyosha2'        => '',
            'newTenpoTanka_Gyosha2'        => '',
            'newTenpoPrice_Gyosha2'        => '',
            'newTenpoTankaKubun_Gyosha2'   => '2',
            'hacchuUnit2'                  => '-1',
            'irisu2'                       => '1',
            'hacchuUnit_Gyosha2'           => '-1',
            'irisu_Gyosha2'                => '1',
            'memo2'                        => '',
            'memo_Gyosha2'                 => '',
            'prevHonbuTanka2'              => '0',
            'prevTenpoTanka2'              => '0',
            'prevNewHonbuTanka2'           => '0',
            'prevNewTenpoTanka2'           => '0',
            'prevHonbuTanka_Gyosha2'       => '0',
            'prevTenpoTanka_Gyosha2'       => '0',
            'prevNewHonbuTanka_Gyosha2'    => '0',
            'prevNewTenpoTanka_Gyosha2'    => '0',
            'settingFlag3'                 => '0',
            'honbuTanka3'                  => '',
            'tenpoTanka3'                  => '',
            'tenpoPrice3'                  => '',
            'tenpoTankaKubun3'             => '2',
            'honbuTanka_Gyosha3'           => '',
            'tenpoTanka_Gyosha3'           => '',
            'tenpoPrice_Gyosha3'           => '',
            'tenpoTankaKubun_Gyosha3'      => '2',
            'newHonbuTanka3'               => '',
            'newTenpoTanka3'               => '',
            'newTenpoPrice3'               => '',
            'newTenpoTankaKubun3'          => '2',
            'newHonbuTanka_Gyosha3'        => '',
            'newTenpoTanka_Gyosha3'        => '',
            'newTenpoPrice_Gyosha3'        => '',
            'newTenpoTankaKubun_Gyosha3'   => '2',
            'hacchuUnit3'                  => '-1',
            'irisu3'                       => '1',
            'hacchuUnit_Gyosha3'           => '-1',
            'irisu_Gyosha3'                => '1',
            'memo3'                        => '',
            'memo_Gyosha3'                 => '',
            'prevHonbuTanka3'              => '0',
            'prevTenpoTanka3'              => '0',
            'prevNewHonbuTanka3'           => '0',
            'prevNewTenpoTanka3'           => '0',
            'prevHonbuTanka_Gyosha3'       => '0',
            'prevTenpoTanka_Gyosha3'       => '0',
            'prevNewHonbuTanka_Gyosha3'    => '0',
            'prevNewTenpoTanka_Gyosha3'    => '0',
            'addNewPriceFlag'              => '0',
            'JANCode'                      => '',
            'shiiresakiJANCode'            => '',
        ];
        $shokuzaiData['FDB関連'] += [
            'makerCode'               => '',
            'makerPrivateCode'        => '',
            'commonShohinCode'        => '',
            'ITFCode'                 => '',
            'FDBFLG'                  => '0',
            'TBLFLG'                  => '0',
            'qualityNonPublicFlag'    => '0',
            'priceNonPublicFlag'      => '0',
            'showItemInfoDisplayFlag' => '0',
        ];
        return $shokuzaiData;
    }

    /**
     * 画面引継値から食材データをセットする
     *
     * @param array $requestData  画面引継値
     * @param array $shokuzaiData 食材データ(参照渡し)
     * @throws AspitException
     * @see BaseAspitFoodController
     */
    private
    function setShokuzaiDataFromRequest(array $requestData, array &$shokuzaiData)
    {
        //初期化
        $shokuzaiData = $this->initializeShokuzaiData($shokuzaiData, $requestData);
        $shokuzaiData['企業食材']['kigyoShokuzaiCode'] = $requestData['kigyoShokuzaiCode'];
        //値の移し替え
        $shokuzaiData['承認ステータス'] = $requestData['shoninStatus'];
        if ($requestData['addDeliveryPatternCodeList'] !== '') {
            $shokuzaiData['追加配送ﾊﾟﾀｰﾝCDﾘｽﾄ'] = explode(',', $requestData['addDeliveryPatternCodeList']);
        }
        if ($requestData['oldAddDeliveryPatternCodeList'] !== '') {
            $shokuzaiData['old追加配送ﾊﾟﾀｰﾝCDﾘｽﾄ'] = explode(',', $requestData['oldAddDeliveryPatternCodeList']);
        }
        if ($requestData['addDeliveryPatternNameList'] !== '') {
            $shokuzaiData['追加配送ﾊﾟﾀｰﾝ名称ﾘｽﾄ'] = explode(',', $requestData['addDeliveryPatternNameList']);
        }
        if ($requestData['addHonbuDeliveryPatternCodeList'] !== '') {
            $shokuzaiData['本部追加配送ﾊﾟﾀｰﾝCDﾘｽﾄ'] = explode(',', $requestData['addHonbuDeliveryPatternCodeList']);
        }
        if ($requestData['oldAddHonbuDeliveryPatternCodeList'] !== '') {
            $shokuzaiData['old本部追加配送ﾊﾟﾀｰﾝCDﾘｽﾄ'] = explode(',', $requestData['oldAddHonbuDeliveryPatternCodeList']);
        }
        if ($requestData['addHonbuDeliveryPatternNameList'] !== '') {
            $shokuzaiData['本部追加配送ﾊﾟﾀｰﾝ名称ﾘｽﾄ'] = explode(',', $requestData['addHonbuDeliveryPatternNameList']);
        }
        foreach ($requestData as $key => $value) {
            if (key_exists($key, $shokuzaiData['企業食材'])) {
                $shokuzaiData['企業食材'][$key] = $value;
            } elseif (key_exists($key, $shokuzaiData['業者企業食材'])) {
                $shokuzaiData['業者企業食材'][$key] = $value;
            } elseif (key_exists($key, $shokuzaiData['FDB関連'])) {
                $shokuzaiData['FDB関連'][$key] = $value;
            }
        }
    }

    /**
     * 食材データを正規化する
     *
     * @param array $shokuzaiData 食材データ(参照渡し)
     * @param array $requestData  画面引継値
     * @param bool  $isExecute    実行フラグ（true:更新前なので '' → '9999/99/99' などに正規化、false：画面表示なので '9999/99/99' → '' などに正規化）
     * @throws AspitException
     * @see BaseAspitFoodController
     */
    private
    function normalizeShokuzaiData(array &$shokuzaiData, array $requestData, bool $isExecute)
    {
        //配送部門の正規化
        if ($isExecute) {
            if ($shokuzaiData['企業食材']['deliveryBumonCode'] === '9999') {
                //DB更新時は 配送部門（店舗指定） は 配送部門CD = 0、配送区分 = 1 とする
                $shokuzaiData['企業食材']['deliveryBumonCode'] = '0';
                $shokuzaiData['企業食材']['deliveryKubun'] = '1';
            } else if ($shokuzaiData) {
                //店舗指定でない場合、配送区分 = 0 とする
                $shokuzaiData['企業食材']['deliveryKubun'] = '0';
            }
        } else {
            if ($shokuzaiData['企業食材']['deliveryBumonCode'] === '0' && $shokuzaiData['企業食材']['deliveryKubun'] === '1') {
                //画面表示時は 配送部門CD = 0 かつ 配送区分 = 1 は 配送部門（店舗指定）とする
                $shokuzaiData['企業食材']['deliveryBumonCode'] = '9999';
            }
        }
        //未入力値の初期化
        $shokuzaiData = $this->initializeShokuzaiData($shokuzaiData, $requestData);
        foreach ($shokuzaiData['企業食材'] as $key => $value) {
            switch ($key) {
                case "handlingDateEnd":
                case "newPriceBeginDateHanseihin":
                case "newChangePriceBeginDate":
                case "modifyDate":
                case "kigyoReflectDate":
                case "handlingDateEndHanseihin":
                case "newTaxKubunBeginDate":
                case "newTaxKubunBeginDate_Gyosha":
                    if ($isExecute) {
                        //日付： '' → '9999/99/99'
                        if (!$value) {
                            $shokuzaiData['企業食材'][$key] = '9999/99/99';
                        }
                    } else {
                        //日付： '9999/99/99' → ''
                        if ($value === '9999/99/99') {
                            $shokuzaiData['企業食材'][$key] = '';
                        }
                    }
                    break;
                case "handlingDateStartHanseihin":
                    if ($isExecute) {
                        if ($shokuzaiData['企業食材']['hanseihinKubun'] !== '1') {
                            //半製品でないとき、半製品取扱開始日は '9999/99/99'
                            $shokuzaiData['企業食材'][$key] = '9999/99/99';
                        } else {
                            //半製品かつ日付未指定時は '0000/00/00'
                            if (!$value) {
                                $shokuzaiData['企業食材'][$key] = '0000/00/00';
                            }
                        }
                    } else {
                        //日付： '0000/00/00' → ''
                        if ($value === '0000/00/00') {
                            $shokuzaiData['企業食材'][$key] = '';
                        }
                    }
                    break;
                case 'tankaHanseihin':
                case 'newTankaHanseihin':
                case 'changePrice':
                case 'newChangePrice':
                    if ($isExecute && $shokuzaiData['企業食材'][$key] === '') {
                        //単価関連は未入力→0
                        $shokuzaiData['企業食材'][$key] = '0';
                    }
            }
        }
        foreach ($shokuzaiData['業者企業食材'] as $key => $value) {
            switch ($key) {
                case "handlingDateEnd_Gyosha":
                case "newPriceBeginDate":
                case "newPriceBeginDate_Gyosha":
                case "prevNewPriceBeginDate":
                    if ($isExecute) {
                        //日付： '' → '9999/99/99'
                        if (!$value) {
                            $shokuzaiData['業者企業食材'][$key] = '9999/99/99';
                        }
                    } else {
                        //日付： '9999/99/99' → ''
                        if ($value === '9999/99/99') {
                            $shokuzaiData['業者企業食材'][$key] = '';
                        }
                    }
                    break;
                case 'honbuTanka':
                case 'tenpoTanka':
                case 'honbuTanka_Gyosha':
                case 'tenpoTanka_Gyosha':
                case 'newHonbuTanka':
                case 'newTenpoTanka':
                case 'newHonbuTanka_Gyosha':
                case 'newTenpoTanka_Gyosha':
                case 'honbuTanka2':
                case 'tenpoTanka2':
                case 'honbuTanka_Gyosha2':
                case 'tenpoTanka_Gyosha2':
                case 'newHonbuTanka2':
                case 'newTenpoTanka2':
                case 'newHonbuTanka_Gyosha2':
                case 'newTenpoTanka_Gyosha2':
                case 'honbuTanka3':
                case 'tenpoTanka3':
                case 'honbuTanka_Gyosha3':
                case 'tenpoTanka_Gyosha3':
                case 'newHonbuTanka3':
                case 'newTenpoTanka3':
                case 'newHonbuTanka_Gyosha3':
                case 'newTenpoTanka_Gyosha3':
                    if ($isExecute && $shokuzaiData['業者企業食材'][$key] === '') {
                        //単価関連は未入力→0
                        $shokuzaiData['業者企業食材'][$key] = '0';
                    }
            }
        }
    }

    /**
     * 各区分データを取得する（各HTML要素生成用）
     *
     * @param bool   $isShokuchi 諸口であるかどうか
     * @param string $shoriMode  処理モード
     * @return array
     * @see BaseAspitFoodController
     */
    private function getKubunData(bool $isShokuchi, string $shoriMode): array
    {
        $return = [];
        $return['taxKubun'] = TaxKubun::getList();
        $return['taxRateKubun'] = TaxRateKubun::getList();
        $return['tankaKubun'] = TankaKubun::getList();
        $return['hanseihinKubun'] = HanseihinKubun::getList();
        $return['shiireKubun'] = ShiireKubun::getList();
        $return['expensesKubun'] = ExpensesKubun::getList();
        $return['infoKanriKubun'] = InfoKanriKubun::getList();
        $return['brandKubun'] = BrandKubun::getList();
        $return['lossKanriTargetKubun'] = LossKanriTargetKubun::getList();
        $return['kowakeTargetFlag'] = KowakeTargetFlag::getList();
        $return['temperatureZone'] = TemperatureZone::getListForShokuzaiMaster(); //食材マスタ用リストの取得
        $return['decimalHacchu'] = DecimalHacchu::getListForShokuzaiMaster(); //食材マスタ用リストの取得
        $return['hacchuKubun'] = HacchuKubun::getList();
        $return['butsuryuKubun'] = ButsuryuKubun::getList();
        $return['shokuchiKubun'] = ShokuchiKubun::getListForShokuzaiMaster(); //食材マスタ用リストの取得
        $return['soubahinKubun'] = SoubahinKubun::getLimitedList(); //「相場品（通常）」を含まないリストの取得
        $return['futeikanTargetKubun'] = FuteikanTargetKubun::getList();
        $return['denpyoMeisaiInputTargetKubun'] = DenpyoMeisaiInputTargetKubun::getList();
        if ($isShokuchi && !(ShoriMode::isInsert($shoriMode) || $shoriMode === ShoriMode::SHIIRESAKI_KIGYO_SHOKUZAI)) {
            //諸口のとき、相場品は空白表示（諸口が入力可能なときは相場品もセレクトボックスなので空白表示にしない）
            $return['soubahinKubun'][SoubahinKubun::SOUBAHIN] = '';
        }
        return $return;
    }

    /**
     * 単価計算
     *
     * @param string $honbuBaika 本部売価
     * @param string $tenpoBaika 店舗売価
     * @param string $tankaKubun 単価適用区分
     * @return string
     * @see BaseAspitFoodController
     */
    private
    function calculateTanka(string $honbuBaika, string $tenpoBaika, string $tankaKubun): string
    {
        switch ($tankaKubun) {
            case '0':  //UP率
                return bcmul($honbuBaika, bcdiv(bcadd('100', $tenpoBaika, 4), '100', 4), 4);
            case '1':  //UP金額
                return bcadd($honbuBaika, $tenpoBaika, 4);
            default:  //金額
                return $tenpoBaika;
        }
    }

    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public
    function beforeRender(Event $event)
    {
        return parent::beforeRender($event);
    }

//region 画面の仕様に合わせて実装が必要な３メソッド

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see BaseAspitFoodController
     */
    public
    function getFCMode(): string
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
    public
    function getTenpoKubun(): string
    {
        return TenpoKubun::ALL;
    }

    /**
     * 閉店基点日の返却。
     *
     * @return string 閉店基点日。
     * @throws AspitException DBエラー発生時
     * @see BaseAspitFoodController
     */
    public
    function getBaseDate(): string
    {
        if ($this->baseDate === NULL) {
            //・決算日・月度フラグから起点日取得
            $MKigyoDao = new MKigyoDao($this);
            $this->baseDate = $MKigyoDao->selectBaseDateByKessanDay($this->getFCMode(), $this->getTenpoKubun());
        }
        return $this->baseDate;
    }
//endregion
}
