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
use App\Common\Item\PagingItem;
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
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tafd20Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'protoName'      => '',
        ];
        $dao = new Tafd20Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;

                //・ワークデータを登録
                $this->logger->debug('Tafd20Controller->loadMeisai：[WZ_PHPプロトタイプ用]ワークデータ登録');
                $dao->insertWorkTable($createDateTime, $requestData);

                //・初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
//           } else {
//                //・ワークデータ更新
//                $this->logger->debug('Tafd20Controller->loadMeisai：[WZ_PHPプロトタイプ用]ワークデータ更新');
//                $dao->updateWorkByRequestData($createDateTime, $requestData);
//
//                //・指定ページへのページネーション
//                $pagingData->limit = (int)$requestData['limit'];
//                $pagingData->page = (int)$requestData['page'];
            }

            //・ワークデータのレコードを取得
            $this->logger->debug('Tafd20Controller->loadMeisai：[WZ_PHPプロトタイプ用]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tafd20Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //TODO: ダミー用の変数は後で削除する
        //小口現金科目のリスト
        $kamokuList = [
            1 => '小口現金科目1',
            2 => '小口現金科目2',
            3 => '小口現金科目3',
            4 => '小口現金科目4'
        ];

        //[A_営業日報内訳明細]と[M_営業日報内訳カテゴリ]から取得できるデータ
        $meisaiList = [
            ['カテゴリID' => 1, 'カテゴリCD' => 1, '明細種区分' => 0, 'カテゴリ名称' => 'JCB', '名称入力可否' => 0, '件数入力可否' => 0, '金額入力可否' => 1, '明細ID' => 1, '明細CD' => 0, '明細名称' => NULL, '明細件数' => NULL, '明細金額' => 1000, '備考' => '備考テスト'],
            ['カテゴリID' => 1, 'カテゴリCD' => 1, '明細種区分' => 0, 'カテゴリ名称' => 'JCB', '名称入力可否' => 0, '件数入力可否' => 0, '金額入力可否' => 1, '明細ID' => 2, '明細CD' => 0, '明細名称' => NULL, '明細件数' => NULL, '明細金額' => 1500, '備考' => 'テストです'],
            ['カテゴリID' => 1, 'カテゴリCD' => 1, '明細種区分' => 0, 'カテゴリ名称' => 'JCB', '名称入力可否' => 0, '件数入力可否' => 0, '金額入力可否' => 1, '明細ID' => 3, '明細CD' => 0, '明細名称' => NULL, '明細件数' => NULL, '明細金額' => 10000, '備考' => 'あいうえお'],
            ['カテゴリID' => 1, 'カテゴリCD' => 1, '明細種区分' => 0, 'カテゴリ名称' => 'JCB', '名称入力可否' => 0, '件数入力可否' => 0, '金額入力可否' => 1, '明細ID' => 4, '明細CD' => 0, '明細名称' => NULL, '明細件数' => NULL, '明細金額' => 555, '備考' => '備考テスト4'],
            ['カテゴリID' => 1, 'カテゴリCD' => 1, '明細種区分' => 0, 'カテゴリ名称' => 'JCB', '名称入力可否' => 0, '件数入力可否' => 0, '金額入力可否' => 1, '明細ID' => 5, '明細CD' => 0, '明細名称' => NULL, '明細件数' => NULL, '明細金額' => 3, '備考' => '備考テスト5'],
            ['カテゴリID' => 2, 'カテゴリCD' => 2, '明細種区分' => 0, 'カテゴリ名称' => 'VISA', '名称入力可否' => 0, '件数入力可否' => 0, '金額入力可否' => 1, '明細ID' => 1, '明細CD' => 0, '明細名称' => NULL, '明細件数' => NULL, '明細金額' => 2000, '備考' => '備考テスト'],
            ['カテゴリID' => 2, 'カテゴリCD' => 2, '明細種区分' => 0, 'カテゴリ名称' => 'VISA', '名称入力可否' => 0, '件数入力可否' => 0, '金額入力可否' => 1, '明細ID' => 2, '明細CD' => 0, '明細名称' => NULL, '明細件数' => NULL, '明細金額' => 2500, '備考' => ''],
            ['カテゴリID' => 3, 'カテゴリCD' => 3, '明細種区分' => 0, 'カテゴリ名称' => 'MASTER', '名称入力可否' => 0, '件数入力可否' => 0, '金額入力可否' => 1, '明細ID' => 0, '明細CD' => 0, '明細名称' => NULL, '明細件数' => NULL, '明細金額' => NULL, '備考' => ''],
            ['カテゴリID' => 4, 'カテゴリCD' => 4, '明細種区分' => 1, 'カテゴリ名称' => '小口明細', '名称入力可否' => 0, '件数入力可否' => 1, '金額入力可否' => 1, '明細ID' => 0, '明細CD' => 0, '明細名称' => NULL, '明細件数' => NULL, '明細金額' => NULL, '備考' => NULL],
            ['カテゴリID' => 5, 'カテゴリCD' => 5, '明細種区分' => 2, 'カテゴリ名称' => '入金', '名称入力可否' => 1, '件数入力可否' => 0, '金額入力可否' => 1, '明細ID' => 1, '明細CD' => 1, '明細名称' => 'ライター', '明細件数' => NULL, '明細金額' => 1000, '備考' => 'ライターです'],
            ['カテゴリID' => 5, 'カテゴリCD' => 5, '明細種区分' => 2, 'カテゴリ名称' => '入金', '名称入力可否' => 1, '件数入力可否' => 0, '金額入力可否' => 1, '明細ID' => 2, '明細CD' => 2, '明細名称' => 'マジックファイブ', '明細件数' => NULL, '明細金額' => 500, '備考' => 'あいうえお'],
            ['カテゴリID' => 6, 'カテゴリCD' => 6, '明細種区分' => 0, 'カテゴリ名称' => '出金', '名称入力可否' => 1, '件数入力可否' => 1, '金額入力可否' => 1, '明細ID' => 1, '明細CD' => 0, '明細名称' => '', '明細件数' => 1, '明細金額' => 2000, '備考' => '備考テスト'],
            ['カテゴリID' => 6, 'カテゴリCD' => 6, '明細種区分' => 0, 'カテゴリ名称' => '出金', '名称入力可否' => 1, '件数入力可否' => 1, '金額入力可否' => 1, '明細ID' => 2, '明細CD' => 0, '明細名称' => '', '明細件数' => 2, '明細金額' => 2500, '備考' => ''],
        ];
        //[F_小口現金出金F]から取得できるデータ
        $koguchiList = [
            ['伝票番号' => 10, '行番号' => 1, '品目' => '洗剤', '購入先名' => '八百屋', '科目CD' => 1, '数量' => 2, '金額' => 500],
            ['伝票番号' => 10, '行番号' => 2, '品目' => 'キャベツ', '購入先名' => '八百屋', '科目CD' => 2, '数量' => 3, '金額' => 700],
            ['伝票番号' => 11, '行番号' => 1, '品目' => 'タクシー代', '購入先名' => '○○交通', '科目CD' => 1, '数量' => 1, '金額' => 820],
        ];
        //伝票番号をキーにしてグループ化
        $koguchiDenpyoList = array_reduce($koguchiList, function ($carry, $item) {
            $denpyoNo = $item['伝票番号'];
            if (!array_key_exists($denpyoNo, $carry)) {
                $carry[$denpyoNo] = [];
            }
            $carry[$denpyoNo][] = $item;
            return $carry;
        }, []);
        //$meisaiListの小口のレコードに$koguchiDenpyoListの情報を繋げる
        foreach ($meisaiList as &$item) {
            if ($item['明細種区分'] == 1) {
                //小口伝票のデータを追加
                $item['小口伝票'] = $koguchiDenpyoList;
                break;
            }
        }
        //カテゴリIDをキーにしてグループ化
        $meisaiDataList = array_reduce($meisaiList, function ($carry, $item) {
            $categoryId = $item['カテゴリID'];
            if (!array_key_exists($categoryId, $carry)) {
                $carry[$categoryId] = [];
            }
            $carry[$categoryId][] = $item;
            return $carry;
        }, []);

        //[M_営業日報内訳カテゴリ]と[M_営業日報内訳カテゴリ明細]から取得できるデータ
        $masterList = [
            ['カテゴリCD' => 7, '明細種区分' => 0, 'カテゴリ名称' => 'PayPay', '名称入力可否' => 0, '件数入力可否' => 0, '金額入力可否' => 1, '明細CD' => 0, '明細名称' => NULL,],
            ['カテゴリCD' => 8, '明細種区分' => 2, 'カテゴリ名称' => '入金２', '名称入力可否' => 1, '件数入力可否' => 0, '金額入力可否' => 1, '明細CD' => 2, '明細名称' => '名称２－２'],
            ['カテゴリCD' => 8, '明細種区分' => 2, 'カテゴリ名称' => '入金２', '名称入力可否' => 1, '件数入力可否' => 0, '金額入力可否' => 1, '明細CD' => 1, '明細名称' => '名称２－１'],
        ];
        //$masterListの小口のレコードに$koguchiDenpyoListの情報を繋げる（※今回のダミーではつながらない）
        foreach ($masterList as &$item) {
            if ($item['明細種区分'] == 1) {
                //小口伝票のデータを追加
                $item['小口伝票'] = $koguchiDenpyoList;
                break;
            }
        }
        //カテゴリCDをキーにしてグループ化
        $masterDataList = array_reduce($masterList, function ($carry, $item) {
            $categoryCode = $item['カテゴリCD'];
            if (!array_key_exists($categoryCode, $carry)) {
                $carry[$categoryCode] = [];
            }
            $carry[$categoryCode][] = $item;
            return $carry;
        }, []);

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
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('明細登録処理');
        $this->logger->debug('Tafd20Controller->update：明細登録処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $requestData = $this->request->getData();
        $dao = new Tafd20Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        //TODO: 業務要件に応じて実装してください。
        try {
            //・ワークデータ更新
            $this->logger->debug('Tafd20Controller->update：[WZ_PHPプロトタイプ用]ワークデータ更新');
            $dao->updateWorkByRequestData($createDateTime, $requestData);

            //・トランザクションテーブルの更新
            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            $rowCount = $this->transaction(function () use ($dao, $createDateTime) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                return $dao->updateRecords($createDateTime, $updateDateTime);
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
