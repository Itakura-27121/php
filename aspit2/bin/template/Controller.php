<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\{Category};

//インポート
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\PagingItem;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspit{Category}Controller;
use App\Controller\Food\{Category}\Dao\{ProgramId}Dao;
use Cake\Event\Event;
use Cake\Filesystem\File;
use Cake\Http\Response;
use Exception;


/**
 * 「{ProgramName}」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/{category}/{programId}/ と対応。
 *
 * TODO: コード生成後最初にやるべきこと
 * TODO: １．説明コメントの基本情報の修正（RevisionのＸＸを修正者名に）
 * TODO: ２．画面Revision定数の修正（'YY.M.D'を@versionと同じ値に）
 * TODO: ３．バージョン管理登録（１以外の修正なしにlocal_devにチェックインを実施し、さらにserver_devにマージしてください）
 *
 * TODO: 次にやるべきこと
 * TODO: １．メニュー定義へのプログラムの登録（不要な場合もあります。詳細設計を確認してください）
 * TODO: ２．{ProgramId}Controller->initialize() の整備（詳細設計を確認してください）
 * TODO: ３．ＵＲＬアクセスによる画面表示確認（レイアウトはまだ修正しないでください）
 *
 * TODO: 以降は、以下の手順での作業を推奨します
 * TODO: ・「CTPファイル＆CSSファイルだけを修正し、CTPファイルに書いたダミー値で見た目だけ作成」→チェックイン
 * TODO: ・「CTPファイル＆CSSファイル＆JSファイル」だけを修正し、見た目の動きを作成＆修正」→チェックイン
 * TODO: ・「CTPファイル＆Controller」だけを修正し、CTPファイルに書いたダミー値をController側へ引っ越し＆簡単なController処理を実装→チェックイン
 * TODO: ・「JSファイル＆Controller」だけを修正し、JSファイルとControllerの入出力を定義→チェックイン
 * TODO: ・「Controller＆Dao」を修正し、ＤＢ呼び出しの入出力を作成（※ＳＱＬはまだ書かずダミー処理とする）→チェックイン
 * TODO: ・Daoを修正し、ＳＱＬを実装→チェックイン
 * TODO: ・何かしら実装漏れやミスがあるはずなので修正
 * TODO: ※プログラム内の画面数が多い場合は、一度に実装せずに上記の流れを複数回繰り返すこと
 *
 * TODO: ソースコードのルールについて
 * TODO: ・チェックイン前にインポートの整理（Ctrl + Alt + O）とコードフォーマット（Ctrl + Alt + L）を行ってください。
 * TODO: ※テンプレートのコントローラーのインポートはちょっと多めなので、通常はインポートの整理をやらないと警告が出ると思います。
 * TODO: ・ローカル変数・パラメータ変数・functionはキャメルケース（複合語の先頭を小文字にする記法）で命名してください。
 * TODO: ・定数はスネークケース（複合語の単語の間をアンダースコア「_」で区切る記法）で命名してください。
 * TODO: ・Controllerのアクションメソッドは、「＠throws」禁止。privateメソッド等では可。
 *
 * TODO: コメントについて
 * TODO: ・説明コメントは必ず記載すること。特に関数の説明コメントの「引数」「戻り値」「例外」はある場合は必須（無い場合は書かない）
 * TODO: ・プログラム中のコメントはほどほどに書くこと。何をやっているか（What）の直訳ではなく、何のためにやるのか（Why）を心がけること。
 * TODO: ・コメントで『嘘』は書かない事。コピペした場合やプログラム実装の修正後に、コメントの修正漏れがありがち。
 * TODO: ・製造途中での「TODO」の活用を推奨。そして、製造完了時には無くなっていること。
 *
 * @category Controller
 * @version  {History}
 */
class {ProgramId}Controller extends BaseAspit{Category}Controller
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = 'YY.M.D';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** ダウンロード履歴表示日数　直近3日 */
    const DOWNLOAD_HISTORY_KEEP_DAYS = 3;
    /** アップロード履歴表示件数　直近100件 */
    const UPLOAD_HISTORY_LIMIT_COUNT = 100;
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
        //TODO: 対応不可端末がある場合、以下のうち必要な行を有効にしてそれ以外を削除すること。 そうでない場合、この行と以下の行をコメントごと削除すること。
        //$this->AspitAuth->disablePc();
        //$this->AspitAuth->disableTablet();
        //$this->AspitAuth->disableSmartphone();
        //TODO: 通常のプログラムは、メニュー定義にプログラムを登録して、この行と次の行をコメントごと削除すること。
        //$this->AspitAuth->disableAuthorizeValidator();
        //TODO: ポップアップ画面の場合、$this->setIsPopup()を呼び出すこと。
        //TODO: 常にポップアップ画面の場合、判定無しで$this->setIsPopup()を呼び出すこと。
        //TODO: ポップアップになりえない場合は、まるごと削除すること。
        if ($this->isPopupRequest()) {
            $this->setIsPopup();
        }
    }

{methodList}

    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event)
    {
        //・テーマを指定 TODO: 不要な場合は削除してください
        //RequireSmartphone//if ($this->isSmartphone()) {
        //RequireSmartphone//    $this->viewTheme = 'Smartphone';
        //RequireSmartphone//}
        //RequireTablet//if ($this->isTablet()) {
        //RequireTablet//    $this->viewTheme = 'Tablet';
        //RequireTablet//}
        //・BaseAspitFoodController.phpの処理を呼ぶ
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
