<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food;


use App\Common\Enum\ConnectionNo;
use App\Common\Enum\Food\FormatOfDate;
use App\Common\Enum\Food\FormatOfPage;
use App\Common\Enum\Food\FormatOfTime;
use App\Common\Exception\AspitException;
use Cake\Event\Event;
use Cake\Http\Response;

/**
 * 「請求」モジュール用の業務カテゴリ基盤コントローラー。
 *
 * 業務カテゴリ単位の固有処理を実装。
 *
 * @category Controller
 * @version  Rev 17.12.5  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 22.8.17  V2A9-81 請求システム開発支援（s-1115） 請求用接続の追加に対応 by 吉村
 */
abstract class BaseAspitSeikyuController extends BaseAspitFoodController
{
    /**
     * 業務モジュールの返却メソッド。
     *
     * @return string 業務モジュール。
     * @see BaseAspitFoodController
     */
    protected function getModule(): string
    {
        return 'Seikyu';
    }

    /**
     * 業務モジュールCSSの返却メソッド。
     *
     * @return string 業務モジュールCSS。
     * @see BaseAspitFoodController
     */
    protected function getModuleCss(): string
    {
        return 'Food/Seikyu.css';
    }


    /**
     * ComponentのbeforeFilter()の後、Componentのstartup()の前に呼ばれる処理。
     *
     * アクションが存在しない場合でも呼ばれる。
     *
     * @param Event $event イベントオブジェクト
     * @return Response|null
     * @throws AspitException DBエラー発生時
     */
    public function beforeFilter(Event $event): ?Response
    {
        //・DB接続（通常接続）
        $this->connectDatabase(ConnectionNo::STANDARD);
        //・DB接続（請求用接続）
        $this->connectDatabase(ConnectionNo::SEIKYU);
        //nullをreturnすることで、アクションメソッドの命名規則を変更している
        //「parent::beforeFilter($event);」ならば既定の命名規則が有効になる
        return null;
    }

    /**
     * 帳票出力要求処理。
     *
     * 引数省略時の接続先を請求用接続に変更。
     *
     * @param string $layoutFileName 帳票レイアウトファイル名（例：sample_1.xml）
     * @param string $pdfSql         帳票SQL文字列
     * @param string $formatOfPage   出力形式(ページ数)（※0:無し、1:n、2:n/m(規定値)）
     * @param string $formatOfDate   出力形式(日付)（※0:無し、1:yyyy/mm/dd、2:yy/mm/dd、3:yyyy年mm月dd日(規定値)、4:yy年mm月dd日）
     * @param string $formatOfTime   出力形式(時間)（※0:無し、1:hh24:mm(規定値)、2:AM/PM hh:mm）
     * @param array  $itemBreakList  改行項目リスト（※未指定可・一次元配列）
     * @param array  $itemAssignList 代入項目・値リスト（※未指定可・KEY=VALUE配列）
     * @param string $outputDateTime 指定出力日時（※未指定可）
     * @param string $pdfFileName    帳票PDFファイル名（※原則指定しない事）
     * @param int    $connectionNo   接続番号
     * @return array ['resultCode'=>結果コード,'resultMessage'=>結果メッセージ,'batchId'=>バッチ処理ID,'fileName'=>ファイル名]
     */
    protected function requestPdf(string $layoutFileName,
                                  string $pdfSql,
                                  string $formatOfPage = FormatOfPage::CURRENT_PER_TOTAL,
                                  string $formatOfDate = FormatOfDate::YYYY_MM_DD_JP,
                                  string $formatOfTime = FormatOfTime::HH24_MM,
                                  array  $itemBreakList = [],
                                  array  $itemAssignList = [],
                                  string $outputDateTime = '',
                                  string $pdfFileName = '',
                                  int    $connectionNo = ConnectionNo::SEIKYU): array
    {
        return parent::requestPdf($layoutFileName, $pdfSql, $formatOfPage, $formatOfDate, $formatOfTime, $itemBreakList, $itemAssignList, $outputDateTime, $pdfFileName, $connectionNo);
    }
}
