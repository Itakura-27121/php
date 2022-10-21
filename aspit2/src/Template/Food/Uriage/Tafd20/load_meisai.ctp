<?php
//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「日報内訳・明細入力(POS非連動)」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int $resultCode
 * @var array $requestData
 * @var PagingItem $pagingData
 *
 * //TODO:ダミー用（最終的には消す）
 *
 * @var array $meisaiAddRowTitle
 * @var array $secondHeaderArray
 * @var array $meisaiAddRowList
 *
 * @var array $koguchiGenlinList
 *
 * @var array $nyukinTableArray
 *
 * @var array $meisaiDataList
 *
 * @version  Rev 22.10.12 V2A9-306 売上日報入力の機能追加 新規作成 by 村山
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
//TODO: CSS部分をまだ残している←いずれはすべてCSSファイルに移す
//TODO: オブジェクトの名前も全然付けれていないので後で付ける。
//
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>

    <div id="tourokuzumiField">
        <div id="tourokuzumiHeadline">
            登録済カテゴリデータ
        </div>

        <? //明細行追加のｶﾃｺﾞﾘ?>
        <? //if (明細種区分 == 0) {?>

        <div id="detailArea_loadMeisai">
            <table id="meisaiAddRowTable" class="detail-table" style="margin-bottom: 0px">
                <thead>
                <tr>
                    <td id="bunruiWidth">
                        <?= $meisaiAddRowTitle[0] //JCB ?>
                    </td>
                    <td id="bikouWidth">
                        備考
                    </td>
                    <td>行削除</td>
                </tr>
                </thead>
                <tbody>

                <?//TODO: if (明細行が0行じゃないとき) {?>
                <?php foreach ($meisaiAddRowList as $meisaiKey => $meisaiAddRow): ?>
                    <tr class="meisaiAddRow_Row">
                        <td style="text-align:right" onMouseOut="asOnchangeTotalPrice();">
                            <?= $this->AspitFood->text('meisaiAddRowPrice_' . $meisaiKey
                                , 10, ['class' => 'meisaiPriceRow numeric-12', 'val' => $meisaiAddRow['明細金額']]); ?>
                            円
                        </td>
                        <td>
                            <?= $this->AspitFood->text('meisaiAddRowBikou_' . $meisaiKey
                                , 50, ['class' => 'width-full', 'val' => $meisaiAddRow['備考']]); ?>
                        </td>
                        <td style="text-align: center;">
                            <div id="commandDeleteRow_<?=$meisaiKey?>" class="request-action-button text-button commandDeleteRow">
                                行削除
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?//TODO:}?>
                </tbody>
            </table>

            <table class="detail-table">
                <tbody>
                <tr>
                <td colspan="3">
                    <div class="flexbox-space-between detailTable_TotalLine">
                        <div id="commandAddRow_01" class="request-action-button text-button commandAddRow">
                            行追加
                        </div>
                        <span>合計</span>
                        <span id="meisaiAddRowKensu">件</span>
                        <span>
                            <span id="meisaiTotalPrice">0</span>&nbsp;円
                        </span>
                    </div>
                </td>
                </tr>
                </tbody>
            </table>

            <?php //追加行用の空の行
            $meisaiKey++; ?>

            <table id="Sub_MeisaiAddRow_AddRow" class="detail-table display-none">
                <tbody>
                <tr class="meisaiAddRow_Row">
                    <td style="text-align:right" onMouseOut="asOnchangeTotalPrice();">
                        <?= $this->AspitFood->text(''
                            , 10, ['class' => 'meisaiPriceRow numeric-12','val'=>0]); ?>
                        円
                    </td>
                    <td>
                        <?= $this->AspitFood->text(''
                            , 50, ['class' => 'meisaiBikouRow width-full']); ?>
                    </td>
                    <td style="text-align: center;">
                        <div id="" class="deleteButton_01 request-action-button text-button commandDeleteRow">
                            行削除
                        </div>
                    </td>
                </tr>
                </tbody>
            </table>

            <?//} else if (明細種区分 == 1) {?>

            <? //小口明細のｶﾃｺﾞﾘ?>

            <table id="detailTable_loadMeisai" class="detail-table">
                <thead>
                <tr>
                    <td id="bunruiWidth">
                        小口明細
                    </td>
                    <td id="bikouWidth">
                        品目
                    </td>
                    <td>行削除</td>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td id="koguchiDenpyoHeader" colspan="3" style="text-align: left;">
                        <span id="koguchiRowDetail">

                            <?= $this->AspitFood->text('koguchiMeisaiName', 50
                                , ['class' => 'code-from alphabet numeric-20' ,'val'=>'八百屋']); ?>

                        </span>

                        <span style="_display: inline; text-align: left">
                        (伝票番号：1)
                        <div id="commandMeisaiTsuika" class="request-action-button text-button">
                            明細追加
                        </div></span>
                    </td>
                </tr>
                <tr>
                    <td>
                    <span id="detailTable_KoguchiMeisai">
                    <span>
                    <?= $this->AspitFood->text('kounyusaki', 50, ['class' => 'code-from alphabet numeric-20']); ?>
                    </span>
                    <span>
                    <?= $this->AspitFood->select('koguchiGenkin', $koguchiGenlinList, ['val' => '0']); ?>
                    </span>
                        <span>
                    <?= $this->AspitFood->text('price', 50, ['class' => 'code-from alphabet numeric-10']); ?>
                    </span>
                    <span>
                    <?= $this->AspitFood->text('price', 50, ['class' => 'code-from alphabet numeric-10']); ?>
                    円
                    </span>
                    </span>
                    </td>
                    <td>
                        <?= $this->AspitFood->text('bikou', 100, ['class' => 'width-full']); ?>
                    </td>
                    <td>
                        <div id="commandDeleteRow" class="request-action-button text-button commandDeleteRow">
                            行削除
                        </div>
                    </td>
                </tr>
                <td colspan="3">
                    <div class="flexbox-space-between detailTable_TotalLine">
                        <div id="commandAddRow" class="request-action-button text-button commandAddRow">
                            行追加
                        </div>
                        <span>合計</span>
                        <span>〇件</span>
                        <span>円</span>
                    </div>
                </td>
                </tr>
                </tbody>
            </table>

            <?//} else if (明細種区分 == 2) {?>

            <? //事前明細項目設定 ?>

            <table id="detailTable_loadMeisai" class="detail-table">
                <thead>
                <tr>
                    <td id="bunruiWidth">
                        入金
                    </td>
                    <td id="bikouWidth">
                        <?= $secondHeaderArray[0] //備考 ?>
                    </td>
                    <td></td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($nyukinTableArray as $nyukinKey => $nyukinRow): ?>
                <tr>
                    <td>
                    <span id="detailTable_NyukinMeisai">
                    <span>
                        <?= $this->AspitFood->text('nyukinName_' . $nyukinKey
                            , 20, ['class' => 'numeric-100', 'val' => $nyukinRow['明細名称']]); ?>
                     </span>
                    <Span>
                        <?= $this->AspitFood->text('nyukinPrice_' . $nyukinKey
                            , 10, ['class' => 'numeric-12', 'val' => $nyukinRow['明細金額']]); ?>
                    円</Span>
                    </span>
                    </td>
                    <td>
                        <?= $this->AspitFood->text('nyukinBikou_' . $nyukinKey
                            , 50, ['class' => 'width-full', 'val' => $nyukinRow['備考']]); ?>
                    </td>
                    <td>
                    </td>
                </tr>
                <?php endforeach; ?>
                <td colspan="3">
                    <div class="flexbox-space-between detailTable_TotalLine">
                        <div id="commandDenpyoButton" class="request-action-button text-button">
                            伝票追加
                        </div>
                        <span>合計</span>
                        <span><?=$nyukinKey + 1?>件</span>
                        <input id="nyukinKensu" type="hidden" value="<?=$nyukinKey?>">
                        <span>
                            <span id="nyukinTotalPrice">0</span>&nbsp;円
                        </span>
                    </div>
                </td>
                </tr>
                </tbody>
            </table>

            <table id="detailTable_loadMeisai" class="detail-table">
                <thead>
                <tr>
                    <td id="bunruiWidth">
                        出金
                    </td>
                    <td id="bikouWidth">
                        <?= $secondHeaderArray[2] //摘要 ?>
                    </td>
                    <td>行削除</td>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td>
                    <span class="flexbox-space-between">
                    <span style="margin-right: 20px;">
                    <?= $this->AspitFood->text('shukkinMeisai', 50); ?></span>
                    <span>
                    <?= $this->AspitFood->text('', 50); ?></span>
                    <Span>
                    <?= $this->AspitFood->text('price', 50, ['class' => 'code-from alphabet numeric-10']); ?>
                    円</Span>
                    </span>
                    </td>
                    <td>
                        <?= $this->AspitFood->text('bikou', 100, ['class' => 'width-full']); ?>
                    </td>
                    <td>
                        <div id="commandDeleteRow_03" class="request-action-button text-button commandDeleteRow">
                            行削除
                        </div>
                    </td>
                </tr>
                <td colspan="3">
                    <div class="flexbox-space-between detailTable_TotalLine">
                        <div id="commandAddRow_03" class="request-action-button text-button commandAddRow">
                            行追加
                        </div>
                        <span>合計</span>
                        <span>〇件</span>
                        <span>円</span>
                    </div>
                </td>
                </tr>
                </tbody>
            </table>
        </div>
        <br>
    </div>

    <div id="paginationArea_loadMeisai" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_', 'ページ内'); ?>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="code">コード</td>
                <td class="name">名称</td>
                <td class="kubun">区分</td>
                <td class="amount description">数量<input type="hidden" class="id" value="description_amount"></td>
                <td class="rate">倍率</td>
                <td class="file">ファイル名</td>
                <td class="delete">削除</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <td class="code">
                        <span><?= h($row['プロトタイプCD']) ?></span>
                        <input type="hidden" name="key" value="<?= h($key) ?>"/>
                        <?= $this->AspitFood->hidden('code_' . $key, ['val' => $row['プロトタイプCD']]); ?>
                    </td>
                    <td class="name">
                        <?= $this->AspitFood->text('name_' . $key, 30, ['class' => 'width-full', 'val' => $row['プロトタイプ名称']]); ?>
                    </td>
                    <td class="kubun">
                        <?= $this->AspitFood->radio('kubun_' . $key, ExistsFilter::getList(), ['val' => $row['プロトタイプ区分']]); ?>
                    </td>
                    <td class="amount">
                        <?= $this->AspitFood->text('amount_' . $key, 8, ['class' => 'numeric-8', 'val' => $row['プロトタイプ数量']]); ?>
                    </td>
                    <td class="rate">
                        <?= $this->AspitFood->text('rate_' . $key, 8, ['class' => 'numeric-8', 'val' => $row['プロトタイプ倍率']]); ?>
                    </td>
                    <td class="file">
                        <?= $this->AspitFood->text('fileName_' . $key, 100, ['class' => 'width-full', 'val' => $row['プロトタイプファイル名']]); ?>
                    </td>
                    <td class="delete">
                        <?= $this->AspitFood->checkbox('deleteFlag_' . $key, ['class' => 'delete', 'checked' => $row['削除フラグ']]); ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <br><br>

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <?php
    /**
     * meisaiFormに含まれる名称かどうか判定
     *
     * @param string $name 名称
     * @return bool meisaiFormに含まれる名称の場合true
     */
    $includeFormName = function (string $name) {
        $nameList = ['page', 'limit', 'aspitDummy', 'key', 'detailCount'];
        if (in_array($name, $nameList)) {
            return true;
        }
        $prefixList = ['code_', 'name_', 'kubun_', 'amount_', 'rate_', 'fileName_', 'deleteFlag_'];
        foreach ($prefixList as $prefix) {
            if (strpos($name, $prefix) === 0) {
                return true;
            }
        }
        return false;
    };
    ?>
    <?php foreach ($requestData as $name => $value): ?>
        <?php if (!$includeFormName($name)): ?>
            <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
        <?php endif; ?>
    <?php endforeach; ?>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

