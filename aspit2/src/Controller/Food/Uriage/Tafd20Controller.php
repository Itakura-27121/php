<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Uriage;

//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitUriageController;
use App\Controller\Food\Uriage\Dao\Tafd20Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「日報内訳・明細入力(POS非連動)」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/uriage/tafd20/ と対応。
 *
 * TODO: コード生成後最初にやるべきこと
 * TODO: １．説明コメントの基本情報の修正（RevisionのＸＸを修正者名に）
 * TODO: ２．画面Revision定数の修正（'YY.M.D'を@versionと同じ値に）
 * TODO: ３．masterブランチへのマージ
 * TODO:     （１以外の修正なしに作業ブランチにコミット→プッシュ→backlogにてプルリクエストを作成した後、担当者にマージしてもらう）
 *
 * TODO: 次にやるべきこと
 * TODO: １．メニュー定義へのプログラムの登録（不要な場合もあります。詳細設計を確認してください）
 * TODO: ２．Tafd20Controller->initialize() の整備（詳細設計を確認してください）
 * TODO: ３．ＵＲＬアクセスによる画面表示確認（レイアウトはまだ修正しないでください）
 *
 * TODO: 以降は、以下の手順での作業を推奨します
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
 * @version  Rev 22.10.12 V2A9-306 売上日報入力の機能追加 新規作成 by 村山
 */
class Tafd20Controller extends BaseAspitUriageController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '22.10.12';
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
        //スマートフォンは対応不可
        $this->AspitAuth->disableSmartphone();
    }

    /**
     * 初期表示画面初期表示。
     *
     * URL:/ASPIT_BASE/food/uriage/tafd20/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('初期表示画面初期表示');
        $this->logger->debug('Tafd20Controller->index：初期表示画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(1014, 0);

            //・変数初期化処理
            $dao = new Tafd20Dao($this);
            $minYear = date_create_immutable('today')->modify('-1 year')->format('Y');
            $maxYear = date_create_immutable('today')->modify('+0 year')->format('Y');

            //・必須マスタ存在チェック
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
            if (!$this->isTenpo()) {
                //-->店舗リストの存在チェック
                if (!$dao->selectExistTenpoList($criteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                    return;
                }
            }

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tafd20', 'loadMeisai');
            $this->addJsUrlParameter('URL_UPDATE', 'tafd20', 'update');

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsNumberParameter('MIN_YEAR', $minYear);
            $this->addJsNumberParameter('MAX_YEAR', $maxYear);

            //・画面固有View変数の初期化
            $this->set(compact('minYear', 'maxYear'));
        } catch (AspitException $e) {
            $this->logger->error('Tafd20Controller->index：初期表示画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/uriage/tafd20/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tafd20Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + ['tenpoCode' => $this->getWorkBrcCode()];
        $dao = new Tafd20Dao($this);
        $kamokuList = [];
        $meisaiDataList = [];
        $masterDataList = [];

        try {
            $kigyoCode = $this->getWorkComCode();

            $this->logger->debug('Tafd20Controller->loadMeisai：マスタ設定店舗の取得');
            $masterTenpoCode = $dao->getMasterTenpo($kigyoCode, $requestData['tenpoCode']);

            $this->logger->debug('Tafd20Controller->loadMeisai：マスタ設定の検証');
            $dao->validateMasterSetting($kigyoCode, $masterTenpoCode);

            $this->logger->debug('Tafd20Controller->loadMeisai：小口現金科目のリスト取得');
            $kamokuList = $dao->selectKoguchiKamokuList($kigyoCode);

            $this->logger->debug('Tafd20Controller->loadMeisai：小口現金の実績データを[F_小口現金出金F]から取得');
            $koguchiDenpyoList = $dao->selectFKoguchiCashWithdrawalList($kigyoCode, $requestData['tenpoCode'], $requestData['targetDate']);

            $this->logger->debug('Tafd20Controller->loadMeisai：実績データを[A_営業日報内訳明細]と[M_営業日報内訳カテゴリ]と[M_営業日報内訳カテゴリ明細]から取得');
            $meisaiList = $dao->selectMeisaiList($kigyoCode, $requestData['tenpoCode'], $masterTenpoCode, $requestData['targetDate']);

            $this->logger->debug('Tafd20Controller->loadMeisai：未登録マスタデータを[M_営業日報内訳カテゴリ]と[M_営業日報内訳カテゴリ明細]から取得');
            $masterList = $dao->selectMasterList($kigyoCode, $requestData['tenpoCode'], $masterTenpoCode, $requestData['targetDate']);

            if ($meisaiList || $masterList) {
                //$meisaiListまたは、$masterListの小口のレコードに$koguchiDenpyoListの情報を繋げる
                foreach ($meisaiList as &$item) {
                    if ($item['明細種区分'] == 1) {
                        //小口伝票のデータを追加
                        $item['小口伝票'] = $koguchiDenpyoList;
                        break;
                    }
                }
                foreach ($masterList as &$item) {
                    if ($item['明細種区分'] == 1) {
                        //小口伝票のデータを追加
                        $item['小口伝票'] = $koguchiDenpyoList;
                        break;
                    }
                }

                //$meisaiListをカテゴリIDをキーにしてグループ化
                $meisaiDataList = array_reduce($meisaiList, function ($carry, $item) {
                    $categoryId = $item['カテゴリID'];
                    if (!array_key_exists($categoryId, $carry)) {
                        $carry[$categoryId] = [];
                    }
                    $carry[$categoryId][] = $item;
                    return $carry;
                }, []);

                //$masterListをカテゴリCDをキーにしてグループ化
                $masterDataList = array_reduce($masterList, function ($carry, $item) {
                    $categoryCode = $item['カテゴリCD'];
                    if (!array_key_exists($categoryCode, $carry)) {
                        $carry[$categoryCode] = [];
                    }
                    $carry[$categoryCode][] = $item;
                    return $carry;
                }, []);

                $resultCode = CODE_SUCCESSFUL;
            } else {
                $resultCode = CODE_NO_RECORD;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tafd20Controller->loadMeisai：明細取得処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        } catch (AspitException $e) {
            $this->logger->error('Tafd20Controller->loadMeisai：明細取得前検証処理エラー', $e);
            $resultCode = $e->getCode();
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'kamokuList', 'meisaiDataList', 'masterDataList'));
    }

    /**
     * 明細登録処理。
     *
     * URL:/ASPIT_BASE/food/uriage/tafd20/update で呼ばれる。
     */
    public function update()
    {
        $this->logger->operation('明細登録処理');
        $this->logger->debug('Tafd20Controller->update：明細登録処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + ['denpyoNo' => [], 'denpyoAdd' => []];
        $dao = new Tafd20Dao($this);

        //・更新処理
        try {
            //・トランザクションテーブルの更新
            $rowCount = $this->transaction(function () use ($dao, $requestData) {
                $kigyoCode = $this->getWorkComCode();
                $tenpoCode = $requestData['tenpoCode'];
                $targetDate = $requestData['targetDate'];
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

                $this->logger->debug('Tafd20Controller->update：[A_営業日報内訳明細] の該当日のレコードを事前削除');
                $dao->deleteMeisai($kigyoCode, $tenpoCode, $targetDate);
                $rowCount = 0;
                foreach ($requestData['categoryId'] as $categoryId) {
                    switch ($requestData['meisaiType_' . $categoryId]) {
                        case '0': //明細種区分＝0:明細行追加
                            if (array_key_exists('meisaiId_' . $categoryId, $requestData)) {
                                $this->logger->debug("Tafd20Controller->update：[A_営業日報内訳明細]へ1行ごとに登録する：$categoryId");
                                $rowCount += $dao->insertMeisaiList($requestData, $categoryId, $updateDateTime);
                            } else {
                                $this->logger->debug("Tafd20Controller->update：[A_営業日報内訳明細]にヘッダー情報のみ登録する：$categoryId");
                                $rowCount += $dao->insertMeisaiHeader($requestData, $categoryId, $updateDateTime);
                            }
                            break;
                        case '1': //明細種区分＝1:小口明細
                            $this->logger->debug("Tafd20Controller->update：[F_小口現金締F]締チェック：$categoryId");
                            $shimeDate = $dao->selectKoguchiFixedDate($kigyoCode, $tenpoCode);
                            if ($shimeDate >= $targetDate) {
                                throw new AspitException("小口現金締済です。{$shimeDate}以前の購入日での入力および修正はできません。");
                            }
                            if ($requestData['denpyoNo'] || $requestData['denpyoAdd']) {
                                $this->logger->debug("Tafd20Controller->update：[A_営業日報内訳明細]にヘッダー情報のみ登録する：$categoryId");
                                $rowCount += $dao->insertMeisaiHeader($requestData, $categoryId, $updateDateTime);
                            }
                            //既存伝票
                            foreach ($requestData['denpyoNo'] as $denpyoNo) {
                                $this->logger->debug("Tafd20Controller->update： [F_小口現金出金F]のデータ確定済チェック：$denpyoNo");
                                if ($dao->selectKoguchiDenpyoIsFixed($kigyoCode, $tenpoCode, $targetDate, $denpyoNo)) {
                                    throw new AspitException("小口現金確認済です。入力および修正はできません。。");
                                }
                                if (array_key_exists('koguchiIndex_' . $denpyoNo, $requestData)) {
                                    $this->logger->debug("Tafd20Controller->update：[F_小口現金出金F]へ1行ごとに登録する：$denpyoNo");
                                    $rowCount += $dao->insertKoguchiList($requestData, $denpyoNo, $updateDateTime);
                                } else {
                                    $this->logger->debug("Tafd20Controller->update：[F_小口現金出金F]にヘッダー情報のみ登録する：$denpyoNo");
                                    $rowCount += $dao->insertKoguchiHeader($requestData, $denpyoNo, $updateDateTime);
                                }
                            }
                            //新規伝票
                            foreach ($requestData['denpyoAdd'] as $denpyoIndex) {
                                if (array_key_exists('koguchiAddIndex_' . $denpyoIndex, $requestData)) {
                                    $this->logger->debug("Tafd20Controller->update：[F_小口現金出金F]へ1行ごとに登録する：新規伝票：$denpyoIndex");
                                    $rowCount += $dao->insertKoguchiNewList($requestData, $denpyoIndex, $updateDateTime);
                                }
                            }
                            break;
                        case '2': //明細種区分＝2:事前明細項目設定
                            if (array_key_exists('meisaiId_' . $categoryId, $requestData)) {
                                $this->logger->debug("Tafd20Controller->update：[A_営業日報内訳明細]へ1行ごとに登録する：$categoryId");
                                $rowCount += $dao->insertMeisaiList($requestData, $categoryId, $updateDateTime);
                            } else {
                                $this->logger->debug("Tafd20Controller->update：[A_営業日報内訳明細]にヘッダー情報のみ登録する：$categoryId");
                                $rowCount += $dao->insertMeisaiHeader($requestData, $categoryId, $updateDateTime);
                            }
                            break;
                    }
                }
                return $rowCount;
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Tafd20Controller->update：明細登録処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Tafd20Controller->update：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Tafd20Controller->update：明細登録処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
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
        return TenpoKubun::TENPO;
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
