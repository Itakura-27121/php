<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety;

//インポート
use App\Common\Enum\Food\Safety\MasterKeyCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitSafetyController;
use App\Controller\Food\Safety\Dao\Fmf200Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「商品情報アップロード比較確認」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/safety/fmf200/ と対応。
 *
 * @category Controller
 * @version  Rev 19.12.10 No.19_040  食の安心項目アップロード(s-980) 新規作成 by 川村
 */
class Fmf200Controller extends BaseAspitSafetyController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '19.12.10';
    //endregion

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
        //利用不可端末の設定
        $this->AspitAuth->disableTablet();
        $this->AspitAuth->disableSmartphone();
        //利用ユーザチェックは不要（FMF180からのみ起動可能）
        $this->AspitAuth->disableAuthorizeValidator();
        //常にポップアップ画面
        $this->setIsPopup();
    }

    /**
     * 比較画面初期表示。
     *
     * URL:/ASPIT_BASE/food/safety/fmf200/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('比較画面初期表示');
        $this->logger->debug('Fmf200Controller->index：比較画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(22002, 0);

            //・変数初期化処理
            //元画面より引継値取得
            //TODO：処理ID・メーカーコード・プライベートコード・共通商品コード（仮値）
            $requestData = $this->request->getData() + [
                    'shoriId'          => '99999999',
                    'makerCode'        => '4902388',
                    'makerPrivateCode' => '3741',
                    'commonShohinCode' => '4902388033914',
                ];
            $dao = new Fmf200Dao($this);

            //・L_商品情報UL履歴のデータ取得
            $headerList = $dao->selectShohinInfoUploadHistory($requestData);

            //・L_商品情報UL履歴の存在チェック
            if (!$headerList) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '対象のアップロード履歴はありません。');
                return;
            }

            //・表示する項目名を取得
            $shohinColumnList = $dao->selectShowColumnNameByMasterKeyCode(MasterKeyCode::SHOHIN);
            $itfColumnList = $dao->selectShowColumnNameByMasterKeyCode(MasterKeyCode::ITF);
            $uchiwakeColumnList = $dao->selectShowColumnNameByMasterKeyCode(MasterKeyCode::UCHIWAKE);
            $imageColumnList = $dao->selectShowColumnNameByMasterKeyCode(MasterKeyCode::IMAGE);

            //・変更前表示用データの取得
            $shohinHistory = $dao->selectHistoryFDBShohinInfo($requestData, $shohinColumnList);
            $itfHistory = $dao->selectHistoryFDBITFInfo($requestData, $itfColumnList);
            $uchiwakeHistory = $dao->selectHistoryFDBUchiwakeInfo($requestData, $uchiwakeColumnList);
            $imageHistory = $dao->selectHistoryFDBImageInfo($requestData, $imageColumnList);

            //・変更後表示用データの取得
            $shohinHistoryUL = $dao->selectHistoryFDBShohinInfoUL($requestData, $shohinColumnList);
            $itfHistoryUL = $dao->selectHistoryFDBITFInfoUL($requestData, $itfColumnList);
            $uchiwakeHistoryUL = $dao->selectHistoryFDBUchiwakeInfoUL($requestData, $uchiwakeColumnList);
            $imageHistoryUL = $dao->selectHistoryFDBImageInfoUL($requestData, $imageColumnList);

            //・画面JavaScriptの変数初期化用配列への追加
            //TODO: URL以外に文字列や数値など必要に応じて
            $this->addJsUrlParameter('URL_UPDATE_RECORD', 'fmf200', 'updateRecord');

            //・画面固有View変数の初期化
            //TODO: index.ctpに渡す値を指定
            $this->set(compact('headerList', 'requestData'));
        } catch (AspitException $e) {
            $this->logger->error('Fmf200Controller->index：比較画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf200/updateRecord で呼ばれる。
     */
    public function updateRecord()
    {
        $this->logger->operation('更新処理');
        $this->logger->debug('Fmf200Controller->updateRecord：更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Fmf200Dao($this);

        //・更新処理
        try {

            $updateDateTime = date_create('now')->format(DateTimeUtility::DATE_TIME);
            $rowCount = $dao->updateRecord($requestData, $updateDateTime);

            if ($rowCount > 0) {
                $this->logger->debug('Fmf200Controller->updateRecord：更新処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Fmf200Controller->updateRecord：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = '既に確認処理済みです。';
            }
        } catch (AspitException $e) {
            $this->logger->error('Fmf200Controller->updateRecord：更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'resultMessage'));
    }


    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event)
    {
        return parent::beforeRender($event);
    }

    //region 画面の仕様に合わせて実装が必要な３～４メソッド

//TODO: 仕入先ログオンの場合に必要。そうでない場合は削除してください。
//    /**
//     * 企業店舗選択の返却。
//     *
//     * ※M_店舗仕入先選択とM_仕入先営業所設定を参照。
//     *
//     * @return string 企業店舗選択。
//     * @see BaseAspitFoodController
//     */
//    public function getKigyoTenpo(): string
//    {
//        return KigyoTenpoSelection::TENPO_SHIIRE_SELECTION_SHIIRE_EIGYOSHO;
//    }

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
        //TODO: 仕入先ログオンの場合は以下のような固定記述で良い
        //TODO: return FcMode::NORMAL;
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
            //TODO: 企業ユーザログオンの場合、決算日を元に閉店基点日を求める以下のような実装も定番
            //$dao = new MKigyoDao($this);
            //try {
            //    $this->baseDate = $dao->selectBaseDateByKessanDay($this->getFCMode(), $this->getTenpoKubun());
            //} catch (AspitException $e) {
            //    $this->baseDate = '';
            //}
        }
        return $this->baseDate;
    }

    //endregion
}
