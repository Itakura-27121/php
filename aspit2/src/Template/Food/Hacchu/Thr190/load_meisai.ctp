<?php
//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Hacchu\Item\Thr190Define;
use App\View\AspitFoodView;

/**
 * 「入荷予定／発注実績一覧」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var string        $workUserType
 * @var string        $nouhinDateLabel
 * @version  Rev 20.6.15  No.129 入荷予定／発注実績一覧画面の数量金額一覧表示（s-1059） 新規作成 by 吉村
 */
//ヘッダ固定用
$fixedHead = "rows: 1; body-header-id:commandContainer; box-shadow:0 0 0 0;";
//TODO: $pageCode と $pageCodeList は後日対応
$pageCode = 0;
$pageCodeList = [];
?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
<?= $this->AspitFood->hidden('dataKubun', ['val' => $requestData['dataKubun']]); ?>
<?= $this->AspitFood->hidden('showHacchuComment', ['val' => $requestData['showHacchuComment']]); ?>
<?= $this->AspitFood->hidden('unitKubun', ['val' => $requestData['unitKubun']]); ?>
<?= $this->AspitFood->hidden('showShokuzaiCode', ['val' => $requestData['showShokuzaiCode']]); ?>
<?= $this->AspitFood->hidden('meisaiDataKubun', ['val' => $requestData['meisaiDataKubun']]); ?>
<?= $this->AspitFood->hidden('targetDateFrom', ['val' => $requestData['targetDateFrom']]); ?>
<?= $this->AspitFood->hidden('targetDateRange', ['val' => $requestData['targetDateRange']]); ?>
<?= $this->AspitFood->hidden('kigyo', ['val' => $requestData['kigyo']]); ?>
<?= $this->AspitFood->hidden('kigyoName', ['val' => $requestData['kigyoName']]); ?>
<?= $this->AspitFood->hidden('tenpo', ['val' => $requestData['tenpo']]); ?>
<?= $this->AspitFood->hidden('tenpoName', ['val' => $requestData['tenpoName']]); ?>
<?= $this->AspitFood->hidden('bumon', ['val' => $requestData['bumon']]); ?>
<?= $this->AspitFood->hidden('bumonName', ['val' => $requestData['bumonName']]); ?>
<?= $this->AspitFood->hidden('kamoku', ['val' => $requestData['kamoku']]); ?>
<?= $this->AspitFood->hidden('kamokuName', ['val' => $requestData['kamokuName']]); ?>
<?= $this->AspitFood->hidden('shiiresaki', ['val' => $requestData['shiiresaki']]); ?>
<?= $this->AspitFood->hidden('shiiresakiName', ['val' => $requestData['shiiresakiName']]); ?>
<?= $this->AspitFood->hidden('sortOrder', ['val' => $requestData['sortOrder']]); ?>
<?= $this->AspitFood->hidden('fcmode', ['val' => $requestData['fcmode']]); ?>
<?= $this->AspitFood->hidden('tenpoKubun', ['val' => $requestData['tenpoKubun']]); ?>
<?= $this->AspitFood->hidden('baseDate', ['val' => $requestData['baseDate']]); ?>
<?= $this->AspitFood->hidden('createDateTime', ['val' => $requestData['createDateTime']]); ?>
<?= $this->AspitFood->formEnd(); ?>

<?php
$pageInfoListList = [];
//納品日
$pageInfoList = [$nouhinDateLabel, '：', ''];
$pageInfoList[2] = $requestData['targetDateFrom'];
$pageInfoList[2] .= '～';
$pageInfoList[2] .= date_create_immutable($requestData['targetDateFrom'])->modify('+' . ($requestData['targetDateRange'] - 1) . ' days')->format(DateTimeUtility::DATE);
$pageInfoListList[] = $pageInfoList;
if (Thr190Define::hasPageBreak_Kigyo($requestData['sortOrder'])) {
    if ($requestData['fcmode'] === FcMode::FC_SEE || $requestData['fcmode'] === FcMode::FC_SER) {
        //企業
        $pageInfoList = ['', '：', ''];
        $pageInfoList[0] = $requestData['fcmode'] === FcMode::FC_SEE ? '企業(R)' : '企業(E)';
        if (Thr190Define::hasPageBreak_Tenpo($requestData['sortOrder'])) {
            $pageInfoList[2] = 'TODO:企業名称';
        } else {
            //TODO: $pageCode と $pageCodeList は後日対応
            $pageCode = 12345678;
            $pageCodeList = [12345678 => 'TODO:企業名称'];
            $pageInfoList[2] = $this->AspitFood->select('loadMeisai_page', $pageCodeList, ['val' => $pageCode]);
        }
        $pageInfoListList[] = $pageInfoList;
    }
}
if (Thr190Define::hasPageBreak_Tenpo($requestData['sortOrder'])) {
    //店舗
    $pageInfoList = ['店舗', '：', ''];
    //TODO: $pageCode と $pageCodeList は後日対応
    $pageCode = 123456781234;
    $pageCodeList = [123456781234 => 'TODO:店舗名称'];
    $pageInfoList[2] = $this->AspitFood->select('loadMeisai_page', $pageCodeList, ['val' => $pageCode]);
    $pageInfoListList[] = $pageInfoList;
}
?>
<div id="pageInfoArea_loadMeisai" class="base-color-border">
    <table id="pageInfoTable_loadMeisai">
        <?php foreach ($pageInfoListList as $pageInfoList): ?>
            <tr>
                <?php foreach ($pageInfoList as $pageInfo): ?>
                    <td><?= $pageInfo ?></td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
    </table>
</div>
<?php
$dummyPagingData = new PagingItem();
$dummyPagingData->page = array_search($pageCode, $pageCodeList) + 1;
$dummyPagingData->maxpage = count($pageCodeList);
?>
<div id="paginationArea_loadMeisai" class="flexbox-flex-start">
    <?php if ($dummyPagingData->maxpage > 1): ?>
        <div id="previewAll_loadMeisai" class="toggle-checkbox-button text-button">全データ出力</div>
        <div id="previewPage_loadMeisai" class="toggle-checkbox-button text-button">選択データ出力</div>
    <?php else: ?>
        <div id="previewAll_loadMeisai" class="toggle-checkbox-button text-button">データ出力</div>
    <?php endif; ?>
    <?= $this->AspitPaginator->prev($dummyPagingData, 'loadMeisai_'); ?>
    <?= $this->AspitPaginator->next($dummyPagingData, 'loadMeisai_'); ?>
</div>


<div id="detailArea_loadMeisai">
    <!--suppress HtmlUnknownAttribute : ヘッダ固定の為 -->
    <table id="detailTable_loadMeisai" class="border-table" _fixedhead="<?= $fixedHead; ?>">
        <thead>
        <tr>
            <td class="criteria-cell-label">食材コード</td>
            <td class="criteria-cell-label">食材名称</td>
            <td class="criteria-cell-label">99/99<br>Ｎ</td>
            <td class="criteria-cell-label">99/99<br>Ｎ</td>
            <td class="criteria-cell-label">99/99<br>Ｎ</td>
            <td class="criteria-cell-label">99/99<br>Ｎ</td>
            <td class="criteria-cell-label">99/99<br>Ｎ</td>
            <td class="criteria-cell-label">99/99<br>Ｎ</td>
            <td class="criteria-cell-label">99/99<br>Ｎ</td>
            <td class="criteria-cell-label">合計</td>
            <td class="criteria-cell-label">発注単位</td>
        </tr>
        </thead>
        <tbody>
        <tr>
            <td colspan="11" class="cell-group">
                <div class="group-level-1">
                    部門：999 ＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮ
                </div>
                <div class="group-level-2">
                    科目：999 ＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮ
                </div>
                <div class="group-level-3">
                    仕入先：99999999 ＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮ
                </div>
                <div class="group-level-4 ">
                    ＜＜発注コメント＞＞
                    <div class="flexbox-flex-start">
                        <div>
                            99/99<br>(Ｎ)
                        </div>
                        <div>
                            ：
                        </div>
                        <div>
                            ＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮ<br>
                            ＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮ<br>
                            ＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮ
                        </div>
                    </div>
                </div>
            </td>
        </tr>
        <?php for ($idx = 0; $idx < 2; $idx++): ?>
            <tr>
                <td class="cell-plain">XXXXXXXXXXXXX</td>
                <td class="cell-plain">ＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮ</td>
                <?php
                $dataList = [];
                $dataList[] = ['99.9', '99,999'];
                $dataList[] = ['0', '0'];
                $dataList[] = ['2.5', '1,000'];
                $dataList[] = ['10', '1'];
                $dataList[] = ['12', '10,000'];
                $dataList[] = ['10.3', '2'];
                $dataList[] = ['1', '1'];
                $dataList[] = ['1', '100'];
                ?>
                <?php foreach ($dataList as list($quantity, $kingaku)): ?>
                    <td class="cell-plain">
                        <table class="cell-data-table">
                            <tr>
                                <td><?= h($quantity); ?></td>
                                <td>/</td>
                                <td><?= h($kingaku); ?></td>
                            </tr>
                        </table>
                    </td>
                <?php endforeach; ?>
                <td class="cell-plain table-cell-center">ＮＮＮＮ</td>
            </tr>
        <?php endfor; ?>
        <tr>
            <td colspan="11" class="cell-group">
                <div class="group-level-3">
                    仕入先：99999999 ＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮ
                </div>
            </td>
        </tr>
        <?php for ($idx = 0; $idx < 4; $idx++): ?>
            <tr>
                <td class="cell-plain">XXXXXXXXXXXXX</td>
                <td class="cell-plain">ＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮ</td>
                <?php
                $dataList = [];
                $dataList[] = ['0', '0'];
                $dataList[] = ['1', '1,111'];
                $dataList[] = ['2.5', '22'];
                $dataList[] = ['33', '333'];
                $dataList[] = ['4.4', '4'];
                $dataList[] = ['55.3', '55,555'];
                $dataList[] = ['6.1', '66'];
                $dataList[] = ['71', '777'];
                ?>
                <?php foreach ($dataList as list($quantity, $kingaku)): ?>
                    <td class="cell-plain">
                        <table class="cell-data-table">
                            <tr>
                                <td><?= h($quantity); ?></td>
                                <td>/</td>
                                <td><?= h($kingaku); ?></td>
                            </tr>
                        </table>
                    </td>
                <?php endforeach; ?>
                <td class="cell-plain table-cell-center">ＮＮＮＮ</td>
            </tr>
        <?php endfor; ?>
        <tr>
            <td colspan="11" class="cell-group">
                <div class="group-level-1">
                    部門：999 ＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮ
                </div>
                <div class="group-level-2">
                    科目：999 ＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮ
                </div>
                <div class="group-level-3">
                    仕入先：99999999 ＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮ
                </div>
            </td>
        </tr>
        <?php for ($idx = 0; $idx < 3; $idx++): ?>
            <tr>
                <td class="cell-plain">XXXXXXXXXXXXX</td>
                <td class="cell-plain">ＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮ</td>
                <?php
                $dataList = [];
                $dataList[] = ['0', '99,999'];
                $dataList[] = ['1', '0'];
                $dataList[] = ['99,999.9', '99,999,999'];
                $dataList[] = ['33', '1'];
                $dataList[] = ['4.4', '10,000'];
                $dataList[] = ['55.3', '2'];
                $dataList[] = ['6.1', '1'];
                $dataList[] = ['99,999.9', '99,999,999'];
                ?>
                <?php foreach ($dataList as list($quantity, $kingaku)): ?>
                    <td class="cell-plain">
                        <table class="cell-data-table">
                            <tr>
                                <td><?= h($quantity); ?></td>
                                <td>/</td>
                                <td><?= h($kingaku); ?></td>
                            </tr>
                        </table>
                    </td>
                <?php endforeach; ?>
                <td class="cell-plain table-cell-center">ＮＮＮＮ</td>
            </tr>
        <?php endfor; ?>
        </tbody>
    </table>
</div>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

