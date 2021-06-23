<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Uriage;

//インポート
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitException;
use App\Common\Exception\UnauthorizedAccessException;
use App\Common\Utility\AspitPath;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitUriageController;
use App\Controller\Food\Uriage\Dao\Tafc21Dao;


/**
 * 「売上データアップロード - フォーマット設定」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/uriage/tafc21/ と対応。
 *
 * @category Controller
 * @version  Rev 18.3.28  No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
class Tafc21Controller extends BaseAspitUriageController
{
    /** 画面Revision。 */
    const REVISION = '18.3.28';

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
        $this->AspitAuth->disableTablet();
        $this->AspitAuth->disableSmartphone();
        if (self::getHidPopupByRequest() === "1") {
            $this->setIsPopup();
        }
    }

    /**
     * リクエストからのhidPopup取得処理。
     *
     * @return string hidPopup ("0":ポップアップ無し "1":ポップアップ)
     */
    private function getHidPopupByRequest(): string
    {
        // URLパラメータ --> hidden値パラメータ --> デフォルト値 の順で取得を試みる
        $hidPopup = $this->isPopupRequest() ? "1" : "0";
        if (!$hidPopup) {
            $hidPopup = $this->request->getData('hidPopup');
        }
        if (!$hidPopup) {
            $hidPopup = "0";
        }
        return $hidPopup;
    }

    /**
     * 保持しているプログラムIDの返却。
     * ※画面としては「売上データアップロード」内の1画面となるためtafc20を返す形へオーバーライド
     *
     * @return string 「売上データアップロード」のプログラムID
     * @see AspitItem
     */
    public function getProgramId(): string
    {
        return 'tafc20';
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/uriage/tafc21/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        // 本部以外のユーザの場合、メッセージ部に表示して終了
        if ($this->getAspitSession()->workUserType() !== UserType::HONBU) {
            throw new UnauthorizedAccessException(AspitPath::getMenuUrl(self::getAspitSession()->workUserType()));
        }

        $this->logger->operation('フォーマット設定表示');
        $this->logger->debug('売上データアップロード - フォーマット設定画面初期表示');
        $this->logger->debug('Tafc21Controller->index：初期画面');
        if ($this->isEdge()) {
            $this->logger->debug('Edgeでのアクセスの模様');
        }
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(1010, 0);

        $hidPopup = self::getHidPopupByRequest();

        $dao = new Tafc21Dao($this);
        $this->logger->debug('Tafc21Controller->loadView02：[MNT_売上ﾃﾞｰﾀULﾃﾞｰﾀ種別] データ種別リストを取得');
        $mnt_UriageUL_dataKind = $dao->selectMNT_uriageUL_dataKind();

        //・「戻る」用変数初期化処理(null合体演算子を使い、渡ってきていなければ(nullであれば)空白をセットする
        $urlCommandBack = $this->request->getData('hidCommandBackURL') ?? "";

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_VIEW02', 'tafc21', 'loadView02');
        $this->addJsUrlParameter('URL_UPDATE_TRAN_BY_WORK', 'tafc21', 'updateTranByWork');
        $this->addJsUrlParameter('URL_LOAD_UPLOAD_HISTORY', 'tafc20', 'loadView02');

        //View変数の初期化
        $this->set(compact('mnt_UriageUL_dataKind', 'urlCommandBack', 'hidPopup'));
    }

    /**
     * 明細表示処理。
     *
     * URL:/ASPIT_BASE/food/uriage/tafc21/loadView02 で呼ばれる。
     */
    public function loadView02()
    {
        $this->logger->debug('Tafc21Controller->loadView02：パターン詳細表示処理：' . var_export($this->request->getData(), TRUE));

        $dao = new Tafc21Dao($this);

        $meisaiFormData = $this->request->getData()
            + [
                'dataKind'       => '1',
                'createDateTime' => '',
                'sortButtonId'   => '',
            ];

        try {

            if ($meisaiFormData['createDateTime'] === '') {
                /* [WTA_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細] ワークデータ登録 */
                $meisaiFormData['createDateTime'] = date_create('now')->format('Y/m/d H:i:s');
                $this->logger->debug('Tafc21Controller->loadView02：[M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細] ログオン企業,ﾃﾞｰﾀ種別あたりのﾃﾞｰﾀ存在チェックを実施し、フラグとして保持する(画面の表示制御に使用)');
                $mUriageDataULPattern = $dao->selectMUriageDataULPattern($meisaiFormData['dataKind']);
                /* 企業設定が存在しない場合に立つフラグを設定 */
                $flgKigyoSettingsNotExist = ($mUriageDataULPattern['企業CD'] === "0" ? "1" : "0");
                $this->logger->debug('Tafc21Controller->loadView02：[WTA_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細] 選択データ種別のフォーマット情報を取得しワークテーブルに登録する');
                $dao->deleteWA_UriageDataULPatternDetail($meisaiFormData['createDateTime']);
                $dao->insertWA_UriageDataULPatternDetail($meisaiFormData['createDateTime'], $mUriageDataULPattern['企業CD'], $meisaiFormData['dataKind']);
                // if (1 = 1) {     支払明細2表示ﾌﾗｸﾞ=1のとき
                    $dao->insertWA_UriageDataULPatternDetail_HihyojiKoumoku($meisaiFormData['createDateTime'], $mUriageDataULPattern['企業CD'], $meisaiFormData['dataKind']);
                 //}
            } else {
                //[WTA_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細] ワークデータ更新
                $this->logger->debug('Tafc21Controller->loadView02：ワークテーブル更新');
                $dao->updateWA_UriageDataULPatternDetail($meisaiFormData);
                $flgKigyoSettingsNotExist = $meisaiFormData["flgKigyoSettingsNotExist"];
            }

            $this->logger->debug('Tafc21Controller->loadView02：変換区分設定情報を取得 ([M_店舗詳細] 自社管理店舗設定取得内容 + [M_売上ﾃﾞｰﾀUL変換区分表] 設定済み変換区分取得内容');
            $uriageDataULHenkanKubunList = $dao->selectUriageDataULHenkanKubunList();

            $this->logger->debug('Tafc21Controller->loadView02：[MT_ﾌｫｰﾏｯﾄ形式] フォーマット設定情報を取得');
            $mtFormat = $dao->selectMTFormat();

            $this->logger->debug('Tafc21Controller->loadView02：[WTA_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細] 画面表示用のデータを指定の表示順で取得');
            $patternDetail = $dao->selectWAUriageDataPatternDetail($meisaiFormData['createDateTime'], $meisaiFormData['dataKind'], ($meisaiFormData['sortButtonId'] === "actionSortOrderRowNumber"));

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //View変数の初期化
        $this->set(compact('resultCode', 'uriageDataULHenkanKubunList', 'mtFormat', 'mUriageDataULPattern', 'patternDetail', 'meisaiFormData', 'flgKigyoSettingsNotExist'));
    }

    /**
     * [M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ]および[M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細]の登録/更新処理。
     *
     * URL:/ASPIT_BASE/food/uriage/tafc21/updateTranByWork で呼ばれる。
     */
    public function updateTranByWork()
    {

        //・変数初期化処理
        $createDateTime = $this->request->getData('createDateTime');
        $dao = new Tafc21Dao($this);

        $meisaiFormData = $this->request->getData()
            + [
                'dataKind'          => '1',       /* ﾃﾞｰﾀ種別 */
                'createDateTime'    => '',       /* 作成日時 */
                'headerOutputOnOff' => '0',     /* ﾍｯﾀﾞ出力有無 */
                'shoriKubun'        => '1'      /* 処理区分(1:登録  2:更新  3:削除) */
            ];

        $this->logger->operation('フォーマット設定' . ($meisaiFormData['shoriKubun'] === "3" ? "削除" : "更新"));

        try {
            //[WTA_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細] ワークデータ更新 (削除のみの場合は実施しない)
            if ($meisaiFormData['shoriKubun'] !== "3") {
                $this->logger->debug('Tafc21Controller->updateTranByWork：ワークテーブル更新' . var_export($this->request->getData(), TRUE));
                $dao->updateWA_UriageDataULPatternDetail($meisaiFormData);
            }

            //[M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ]および[M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細]の更新トランザクション処理
            $rowCount = $this->transaction(function () use ($dao, $createDateTime, $meisaiFormData) {
                // 更新日時を取得
                $meisaiFormData['updateDate'] = date_create('now')->format('Y/m/d H:i:s');

                //[M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ]および[M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細]のDELETE処理
                $this->logger->debug('Tafc21Controller->updateTranByWork：実テーブル更新 ①DELETE [M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ]');
                $rowCount = $dao->deletePatternTranByKey($meisaiFormData['dataKind']);
                $this->logger->debug('Tafc21Controller->updateTranByWork：実テーブル更新 ②DELETE [M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細]');
                $rowCount += $dao->deletePatternDetailTranByKey($meisaiFormData['dataKind']);

                // INSERT処理を実施 (削除のみの場合は実施しない)
                if ($meisaiFormData['shoriKubun'] !== "3") {
                    //[M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ]および[M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細]のINSERT処理
                    $this->logger->debug('Tafc21Controller->updateTranByWork：実テーブル更新 ③INSERT [M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ]');
                    $rowCount += $dao->insertPatternTranByMeisaiData($meisaiFormData);
                    $this->logger->debug('Tafc21Controller->updateTranByWork：実テーブル更新 ④INSERT [M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細]');
                    $rowCount += $dao->insertPatternDetailTranByWork($createDateTime, $meisaiFormData['dataKind'], $meisaiFormData['updateDate']);
                }
                return $rowCount;
            }, $dao->getConnectionNo());
            if ($rowCount > 0) {
                //更新成功
                $resultCode = CODE_SUCCESSFUL;
                switch ($meisaiFormData['shoriKubun']) {
                    case "1":  /* 登録 */
                        $resultMessage = "データ種別「" . $meisaiFormData['dataKindName'] . "」のフォーマットを登録しました。";
                        break;
                    case "2":  /* 更新 */
                        $resultMessage = "データ種別「" . $meisaiFormData['dataKindName'] . "」のフォーマットを更新しました。";
                        break;
                    default:   /* 削除 */
                        $resultMessage = "データ種別「" . $meisaiFormData['dataKindName'] . "」のフォーマットを削除しました。"
                            . "\n次回からは「標準フォーマット」で取込み可能となります。";
                        break;
                }
            } else {
                $resultCode = CODE_UNEXPECTED_ERROR;
                $resultMessage = $this->getMessage(CODE_UNEXPECTED_ERROR);
            }
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tafc21Controller->updateTranByWork：delete-insert失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    //↓以下の３つは各画面で個別に実装する事。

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
     * @throws AspitException DBエラー発生時
     * @see BaseAspitFoodController
     */
    public function getBaseDate(): string
    {
        if ($this->baseDate === NULL) {
            //・決算日・月度フラグから起点日取得
            $dao = new MKigyoDao($this);
            $this->baseDate = $dao->selectBaseDateByKessanDay($this->getFCMode(), $this->getTenpoKubun());
        }
        return $this->baseDate;
    }
}
