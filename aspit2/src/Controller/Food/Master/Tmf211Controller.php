<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\Master\ShoninStatus;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\UnauthorizedAccessException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmf211Dao;


/**
 * 「食材変更履歴（仕入先食材マスタ）」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmf211/ と対応。
 *
 * 食材マスタの項目修正・追加時にやるべきことメモ
 * ・類似項目名の物理名と表示名をsrc配下とwebroot配下で全検索（PhpStormでは「Ctrl+Shift+F」が便利）
 * ・履歴テーブルの列情報は、Tmf211Dao->selectColumnInfoList() で管理されているので対応必要
 * ・列幅は'class'毎にTmf211.cssとTmf431Controller->getHistoryTableWidth() で管理されているので'class'追加時は要対応
 * ・DB値をそのまま表示でない場合は、Tmf211Dao->convertHistoryDataList() および Tmf431Controller->formatValue() を確認
 *
 * @category Controller
 * @version  Rev 19.1.25  No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) 新規作成 by 吉村
 * @version  Rev 19.10.7  保守対応・20191004 食材マスタの変更履歴不具合対応・Tmf211Dao->selectHistoryDataList()の判断処理修正 by 吉村
 */
class Tmf211Controller extends BaseAspitMasterController
{
    /** 画面Revision。 */
    const REVISION = '19.10.7';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;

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
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf211/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->operation('「食材変更履歴（仕入先食材マスタ）」画面初期表示');
        $this->logger->debug('Tmf211Controller->index：初期表示');

        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(13062, 2);
        //Tmf431.cssとTmf431.jsを流用する
        $this->programCss = 'Food/Master/Tmf431.css';
        $this->programJs = 'Food/Master/Tmf431.js';

        //・変数初期化処理
        if ($this->request->is('post')) {
            $requestData = $this->request->getData();
        } else {
            $requestData = $this->request->getQuery();
        }
        $requestData += [
            'shokuzaiId' => '',
        ];

        $dao = new Tmf211Dao($this);

        //・パラメータチェック
        if (!$requestData['shokuzaiId']) {
            //食材IDは必須
            $this->logger->error('Tmf211Controller->index：食材ID未指定');
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_DB_ERROR));
            return;
        }
        if ($this->getAspitSession()->workUserType() !== UserType::SHIIRE) {
            //仕入先ユーザ以外は利用不可
            throw new UnauthorizedAccessException('');
        }


        try {
            //・表示制御関連情報の取得
            $controlInfo = $dao->selectControlInfo($requestData);

            //・履歴テーブルの列情報リストの取得
            $columnInfoList = $dao->selectColumnInfoList($controlInfo);
            $historyTableWidth = Tmf431Controller::getHistoryTableWidth($columnInfoList);

            //・[M_業者企業食材_承認履歴].[ステータス] の取得
            $shoninStatus = $dao->selectShoninStatus($requestData['shokuzaiId']);

            //・履歴データリストの取得
            $historyDataList = $dao->selectHistoryDataList($requestData['shokuzaiId'], $controlInfo, $shoninStatus);
            $shiiresakiShokuzaiData = [
                'shiiresakiShokuzaiCode' => $historyDataList[0]['shiiresakiShokuzaiCode'],
                'shiiresakiShokuzaiName' => $historyDataList[0]['shiiresakiShokuzaiName'],
            ];

            //・区分値を変換
            $historyDataList = $dao->convertHistoryDataList($controlInfo, $historyDataList);

        } catch (AspitNoRecordException $e) {
            //食材情報が見つからない
            $this->logger->error('Tmf211Controller->index：食材情報が見つからない：' . strval($e));
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_NO_RECORD));
            return;
        } catch (AspitDatabaseException $e) {
            //DBエラー
            $this->logger->error('Tmf211Controller->index：表示情報取得失敗：' . strval($e));
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_DB_ERROR));
            return;
        }

        //・変更情報リストの取得
        $changedDataList = Tmf431Controller::getChangedDataList($columnInfoList, $historyDataList);
        $historyDataList = array_filter($historyDataList, function ($historyData) {
            return $historyData['visible'];
        });
        $historyCount = count($historyDataList);
        if ($historyCount > self::PAGE_LIMIT_DEFAULT) {
            $currentCount = self::PAGE_LIMIT_DEFAULT;
        } else {
            $currentCount = $historyCount;
        }

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsNumberParameter('historyCount', $historyCount);

        //・画面固有View変数の初期化
        $this->set(compact('shiiresakiShokuzaiData', 'historyCount', 'currentCount', 'historyTableWidth', 'columnInfoList', 'historyDataList', 'changedDataList'));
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
