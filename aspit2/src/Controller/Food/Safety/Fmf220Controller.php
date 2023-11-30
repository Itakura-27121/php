<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety;

//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitArgumentException;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitSafetyController;
use App\Controller\Food\Safety\Dao\Fmf220Dao;
use Cake\Event\Event;
use Cake\Http\Response;

/**
 * 「仕入先自社管理食材マスタ」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/safety/fmf220/ と対応。
 *
 * @category Controller
 * @version  Rev 23.6.26  V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 */
class Fmf220Controller extends BaseAspitSafetyController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '23.6.26';
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    //処理モード定数
    /** 新規食材登録モード */
    const INSERT_SHOKUZAI = '1';
    /** 食材更新モード */
    const UPDATE_SHOKUZAI = '2';
    /** 食材削除モード */
    const DELETE_SHOKUZAI = '3';

    //処理フェーズ定数
    /** 参照 */
    const SHORI_PHASE_REFER = "0";
    /** 入力 */
    const SHORI_PHASE_INPUT = "1";
    /** 確認 */
    const SHORI_PHASE_CONFIRM = "2";
    /** 完了 */
    const SHORI_PHASE_COMPLETE = "3";

    //endregion

    /**
     * 共通で呼び出される初期処理。
     */
    public function initialize()
    {
        //Aspit業務基盤コントローラーの初期処理を呼ぶ
        parent::initialize();
        //画面Revisionの設定
        $this->revision = self::REVISION;
        //対応不可端末の設定
        $this->AspitAuth->disableSmartphone();
        //メニュー定義登録対象外
        $this->AspitAuth->disableAuthorizeValidator();
        //ポップアップ画面
        $this->setIsPopup();
    }

    //region index 初期表示処理

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf220/index で呼ばれる。
     *
     * 他画面からの遷移時に受け取るパラメータは以下の通り。
     * ・shoriMode                 ：処理モード（更新or新規登録）
     * ・shokuzaiCode              ：自社管理食材CD
     */
    public function index()
    {
        $this->logger->operation('初期表示処理');
        $this->logger->debug('Fmf220Controller->index：初期表示処理');

        //遷移元画面からの引継情報を取得
        $requestData = $this->request->getData();

        //画面の処理フェーズを設定
        if ($requestData['shoriMode'] === self::UPDATE_SHOKUZAI) {
            $shoriPhase = self::SHORI_PHASE_REFER;
        } else {
            $shoriPhase = self::SHORI_PHASE_INPUT;
        }

        $requestData += [
            'shoriMode'                 => self::INSERT_SHOKUZAI,
            'shokuzaiCode'              => '',
            'shoriPhase'                => $shoriPhase,
            'minYear'                   => DateTimeUtility::MIN_YEAR,
            'maxYear'                   => DateTimeUtility::MAX_YEAR,
        ];

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            switch ($requestData['shoriMode']) {
                case self::UPDATE_SHOKUZAI:
                    parent::initializeForIndexPage(22004, 0);
                    break;
                case self::INSERT_SHOKUZAI:
                    parent::initializeForIndexPage(22004, 1);
                    break;
                default:
                    throw new AspitArgumentException($requestData['shoriMode']);
            }

            //・変数初期化処理
            $dao = new Fmf220Dao($this);

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_SHOKUZAI', 'fmf220', 'loadShokuzai');
            $this->addJsUrlParameter('URL_UPDATE_SHOKUZAI', 'fmf220', 'updateShokuzai');

            $this->addJsNumberParameter('MIN_YEAR', $requestData['minYear']);
            $this->addJsNumberParameter('MAX_YEAR', $requestData['maxYear']);

            // 食の安心機能の使用区分チェック
            if ($dao->selectFDBKubun() !== '1') {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage','食の安心機能を使用しない設定となっています。本画面は利用できません。');
                return;
            }

            // 更新時、既に食材が削除されていないかをチェック
            if ($requestData['shoriMode'] === self::UPDATE_SHOKUZAI) {
                if (!$dao->selectExistShokuzaiCode($requestData['shokuzaiCode'])) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage',"仕入先コード「{$this->getWorkComCode()}」・自社管理食材コード「{$requestData['shokuzaiCode']}」は、\n" .
                        "すでにデータが削除されています。");
                    return;
                }
            }

            //・画面固有View変数の初期化
            $this->set(compact( 'requestData'));
        } catch (AspitException $e) {
            $this->logger->error('Fmf220Controller->index：初期表示画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    //endregion

    //region loadShokuzai 画面HTML読み込み処理

    /**
     * 画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf220/loadShokuzai または
     * URL:/ASPIT_BASE/food/safety/fmf220/loadInput で呼ばれる。
     */
    public function loadShokuzai()
    {
        $this->logger->operation('画面HTML読み込み処理');
        $this->logger->debug('Fmf220Controller->loadShokuzai：画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf220Dao($this);

        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        if ($this->isAspit()) {
            $minYear = DateTimeUtility::MIN_YEAR;
            $maxYear = DateTimeUtility::MAX_YEAR;
        } else {
            $minYear = date_create()->modify('-1 year')->format('Y');
            $maxYear = date_create()->modify('+1 year')->format('Y');
        }

        //遷移元画面からの引継情報を取得
        $requestData = $this->request->getData();
        $requestData += [
            'shoriMode'              => self::INSERT_SHOKUZAI,
            'baseDate'               => $this->getBaseDate(),
            'minYear'                => $minYear,
            'maxYear'                => $maxYear,
            'commandId'              => '',
            'errorMessage'           => '',
            'shoriModeList'          => self::getShoriModeList(),
            'temperatureZoneList'    => self::getTemperatureZoneList(),
            'itemInfoKanriKubunList' => self::getItemInfoKanriKubunList(),
        ];

        //食材データの初期値をセット（新規登録時の初期画面用）
        if ($requestData['shoriMode'] === self::INSERT_SHOKUZAI && $requestData['shoriPhase'] === self::SHORI_PHASE_INPUT && $requestData['commandId'] === '') {
            $defaultShokuzaiData = self::getDefaultShokuzaiData();
            $requestData = array_merge($requestData, $defaultShokuzaiData);
        }

        try {
            if ($requestData['shoriMode'] === self::UPDATE_SHOKUZAI) {
                // [M_仕入先自社管理食材]レコード取得
                $shokuzaiMasterData = $dao->selectShokuzaiData($requestData);
                if ($shokuzaiMasterData) {
                    $resultCode = CODE_SUCCESSFUL;
                } else {
                    $resultCode = CODE_NO_RECORD;
                }
                // 関連商品情報のレコード取得
                $FDBItemRelationData = $dao->selectFDBItemRelationData($requestData);
                if ($requestData['commandId'] === '' || $requestData['commandId'] === 'actionConfirmData') {
                    //更新時、配列キーとDB項目名を揃えて初期値から上書きを行う
                    $shokuzaiMasterData = self::getShokuzaiDataByRecordData($shokuzaiMasterData + $FDBItemRelationData);
                    $requestData = array_merge($requestData, $shokuzaiMasterData);
                }
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }

            // 新規食材登録時に自社管理食材コードの重複確認を行う
            if ($requestData['shoriMode'] === self::INSERT_SHOKUZAI) {
                if ($dao->selectExistShokuzaiCode($requestData['shokuzaiCode'])) {
                    $errorMessage = "仕入先コード「{$this->getWorkComCode()}」・自社管理食材コード「{$requestData['shokuzaiCode']}」は、\n" .
                        "すでに登録済みです。コードが重複しないように登録をお願いします。";
                    $requestData = array_merge($requestData, ['errorMessage' => $errorMessage]);
                }
            }

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf220Controller->loadShokuzai：HTML読み込みデータ取得処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        // 遷移するctpファイルの選択
        switch ($requestData['shoriPhase']) {
            case self::SHORI_PHASE_REFER:
            case self::SHORI_PHASE_CONFIRM:
            case self::SHORI_PHASE_COMPLETE:
                $this->viewBuilder()->setTemplate('load_shokuzai');
                break;
            case self::SHORI_PHASE_INPUT:
                $this->viewBuilder()->setTemplate('load_input');
                break;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData'));
    }

    //endregion

    //region updateShokuzai 食材の登録・更新・削除処理

    /**
     * 食材の登録・更新・削除処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf220/updateShokuzai で呼ばれる。
     */
    public function updateShokuzai()
    {
        $this->logger->operation('食材の登録・更新・削除処理');
        $this->logger->debug('Fmf220Controller->updateShokuzai：食材の登録・更新・削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Fmf220Dao($this);
        $resultMessage = "";
        $resultCode = "";
        $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

        //・DB処理
        try {
            switch ($requestData['shoriMode']) {
                case self::INSERT_SHOKUZAI:
                    // 新規食材登録処理のトランザクション
                    $rowCount = $this->transaction(function () use ($dao, $requestData, $updateDateTime) {
                        $count = 0;
                        // 食材のデータ登録
                        $count += $dao->insertShokuzaiRecord($requestData, $updateDateTime);
                        // FDB関連情報の登録
                        $count += $dao->deleteInsertFDBItemRelationData($requestData, $updateDateTime);
                        return $count;
                    }, $dao->getConnectionNo());

                    if ($rowCount > 0) {
                        $resultCode = CODE_SUCCESSFUL;
                        $this->logger->debug('Fmf220Controller->insertShokuzaiRecord：登録処理成功');
                        $resultMessage = $this->getMessage(CODE_INSERT_SUCCESSFUL);
                    }
                    break;

                case self::UPDATE_SHOKUZAI:
                    // 食材更新処理のトランザクション
                    $rowCount = $this->transaction(function () use ($dao, $requestData, $updateDateTime) {
                        $count = 0;
                        // 画面入力データに変更箇所が存在する場合は食材情報を更新する
                        if ($dao->selectExistChangedColumnShokuzaiData($requestData)) {
                            // 食材のデータ更新
                            $count += $dao->updateShokuzaiRecord($requestData, $updateDateTime);
                        }
                        // 商品関連情報の選択が変更されている場合はFDB関連情報を更新する
                        if (self::checkRelationDataExecuteUpdate($requestData)) {
                            $count += $dao->deleteInsertFDBItemRelationData($requestData, $updateDateTime);
                        }
                        return $count;
                    }, $dao->getConnectionNo());
                    if ($rowCount > 0) {
                        $resultCode = CODE_SUCCESSFUL;
                        $this->logger->debug('Fmf220Controller->updateShokuzaiRecord：更新処理成功');
                        $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
                    } else {
                        $this->logger->debug('Fmf220Controller->updateShokuzaiRecord：更新対象データ無し');
                        $resultCode = CODE_UPDATE_NO_RECORD;
                        $resultMessage = "食材の内容に変更がないため、登録は行いませんでした。\n".
                            "変更、登録が必要な場合は再度食材の内容を見直してください。";
                    }
                    break;

                case self::DELETE_SHOKUZAI:
                    // 食材削除時のトランザクション
                    $rowCount = $this->transaction(function () use ($dao, $requestData) {
                        $count = 0;
                        // 食材データの削除
                        $count += $dao->deleteShokuzaiRecord($requestData);
                        // FDB関連情報の削除
                        $count += $dao->deleteFDBItemRelationData($requestData);
                        return $count;
                    }, $dao->getConnectionNo());
                    if ($rowCount > 0) {
                        $resultCode = CODE_SUCCESSFUL;
                        $this->logger->debug('Fmf220Controller->DeleteShokuzaiData：削除処理成功');
                        $resultMessage = "自社管理食材の削除が完了しました。";
                    } else {
                        $this->logger->debug('Fmf220Controller->DeleteShokuzaiData：削除対象データ無し');
                        $resultCode = CODE_DELETED;
                    }
            }
        } catch (AspitException $e) {
            $this->logger->error('Fmf220Controller->updateShokuzai：登録・更新・削除処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'requestData'));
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
        return parent::beforeRender($event);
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

    //region Item

    /**
     * 食材データの初期値取得処理
     *
     * @return array 食材データの初期値の配列
     */
    private
    static function getDefaultShokuzaiData(): array
    {
        return [
            'shokuzaiCode'              => '',
            'shokuzaiName'              => '',
            'shokuzaiKana'              => '',
            'kikaku'                    => '',
            'kikakuKana'                => '',
            'handlingDateStart'         => date_create_immutable('today')->format(DateTimeUtility::DATE),
            'handlingDateEnd'           => '',
            'temperatureZone'           => 0 ,
            'itemInfoKanriKubun'        => 1 ,
            'JANCode'                   => '',
            'attachmentFileName1'       => '',
            'attachmentFileName2'       => '',
            'attachmentFileName3'       => '',
            'attachmentFileId1'         => 0 ,
            'attachmentFileId2'         => 0 ,
            'attachmentFileId3'         => 0 ,
            'txtShohinName'             => '',
            'makerCode'                 => '',
            'makerPrivateCode'          => '',
            'commonShohinCode'          => '',
            'ITFCode'                   => '',
            'FDBFLG'                    => '',
            'makerCodeOriginal'         => '',
            'makerPrivateCodeOriginal'  => '',
            'commonShohinCodeOriginal'  => '',
            'ITFCodeOriginal'           => '',
            'FDBFLGOriginal'            => '',
        ];
    }

    /**
     * 画面項目とDBレコード項目名の紐付け処理。
     *
     * @param array $recordData DBから取得したレコードデータ
     * @return array キーを置き換えたレコードデータ
     */
    private
    static function getShokuzaiDataByRecordData(array $recordData): array
    {
        return [
            'shokuzaiCode'              => $recordData['自社管理食材CD'],
            'shokuzaiName'              => $recordData['食材名称'],
            'shokuzaiKana'              => $recordData['食材ｶﾅ名称'],
            'kikaku'                    => $recordData['規格'],
            'kikakuKana'                => $recordData['規格ｶﾅ名称'],
            'handlingDateStart'         => $recordData['取扱開始日'],
            'handlingDateEnd'           => $recordData['取扱終了日'],
            'temperatureZone'           => $recordData['温度帯'],
            'itemInfoKanriKubun'        => $recordData['商品情報管理区分'],
            'JANCode'                   => $recordData['JANCD'],
            'attachmentFileId1'         => $recordData['添付ﾌｧｲﾙID1'],
            'attachmentFileId2'         => $recordData['添付ﾌｧｲﾙID2'],
            'attachmentFileId3'         => $recordData['添付ﾌｧｲﾙID3'],
            'attachmentFileName1'       => $recordData['添付ﾌｧｲﾙ名称1'],
            'attachmentFileName2'       => $recordData['添付ﾌｧｲﾙ名称2'],
            'attachmentFileName3'       => $recordData['添付ﾌｧｲﾙ名称3'],

            'txtShohinName'             => $recordData['商品名称'],
            'makerCode'                 => $recordData['メーカーコード'],
            'makerPrivateCode'          => $recordData['メーカープライベートコード'],
            'commonShohinCode'          => $recordData['共通商品コード'],
            'ITFCode'                   => $recordData['ITFコード'],
            'FDBFLG'                    => $recordData['FDBFLG'],
        ];
    }

    /**
     * 処理モード、処理フェーズの定数の返却
     *
     * @return array 「テキスト => 定数」の一覧。
     */
    private static function getShoriModeList(): array
    {
        return [
            // 処理モード定数
            "INSERT_SHOKUZAI" => self::INSERT_SHOKUZAI,
            "UPDATE_SHOKUZAI" => self::UPDATE_SHOKUZAI,
            "DELETE_SHOKUZAI" => self::DELETE_SHOKUZAI,
        ];
    }

    /**
     * 「値 => テキスト」の一覧の返却
     *
     * 「温度帯」項目で使用。
     *
     * @return array 「値 => テキスト」の一覧。
     */
    private static function getTemperatureZoneList(): array
    {
        return [
            0   => "選択無し",
            1   => "常温",
            2   => "冷蔵",
            3   => "冷凍",
        ];
    }

    /**
     * 「値 => テキスト」の一覧の返却
     *
     * 「商品情報管理区分」項目で使用。
     *
     * @return array 「値 => テキスト」の一覧。
     */
    private static function getItemInfoKanriKubunList(): array
    {
        return [
            1 => "対象外",
            0 => "対象",
        ];
    }

    /**
     * 関連商品情報に変更が行われているかのチェック処理。
     *
     * @param array $requestData 画面情報
     * @return bool true:変更有り false:変更無し
     */
    private
    static function checkRelationDataExecuteUpdate(array $requestData): bool
    {
        if ($requestData['hidMakerCd'] !== $requestData['makerCodeOriginal']) {
            return true;
        }
        if ($requestData['hidMakerPCd'] !== $requestData['makerPrivateCodeOriginal']) {
            return true;
        }
        if ($requestData['hidCoShohin'] !== $requestData['commonShohinCodeOriginal']) {
            return true;
        }
        if ($requestData['hidFDBFLG'] !== $requestData['FDBFLGOriginal']) {
            return true;
        }
        if ($requestData['hidITFCode'] !== $requestData['ITFCodeOriginal']) {
            return true;
        }
        return false;
    }

    //endregion

}
