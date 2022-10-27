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
 * @var array $koguchiGenlinList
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

        <div id="detailArea_loadMeisai">

            <? //明細行追加のｶﾃｺﾞﾘ?>
            <?php foreach ($meisaiDataList as $caregoryId => $categoryData): ?>

                <?php
                switch ($categoryData[0]['明細種区分']):
                    case 0:
                        ?>

                        <table id="meisaiAddRowTable_<?= $caregoryId ?>" class="detail-table table-category"
                               data-meisaikubun="<?= $categoryData[0]['明細種区分'] ?>"
                               data-caregory-id="<?= $caregoryId ?>">
                            <thead>
                            <tr>
                                <td class="bunruiWidth">
                                    <?= $categoryData[0]['カテゴリ名称'] ?>
                                </td>

                                <td class="bikouWidth">
                                    備考
                                </td>
                                <td class="text-deleteRowWidth">
                                    行削除
                                </td>
                            </tr>
                            </thead>
                            <tbody>


                            <?php foreach ($categoryData as $meisaiKey => $meisaiAddRow): ?>

                                <?php if ($meisaiAddRow['明細金額'] != null): ?>
                                    <tr>
                                        <td class="detailTable_meisaiAddRowTable">

                                            <?php if ($meisaiAddRow['名称入力可否'] == 1) : ?>
                                                <span>
                                        <?= $this->AspitFood->text('meisaiAddRowName_' . $caregoryId . '_' . $meisaiKey
                                            , 20, ['class' => 'numeric-100']); ?>
                                        </span>
                                            <?php else: ?>
                                                <span></span>
                                            <?php endif; ?>
                                            <span></span>
                                            <?php if ($meisaiAddRow['件数入力可否'] == 1) : ?>
                                                <span>
                                                    <?= $this->AspitFood->text('meisaiAddRowKensu_' . $caregoryId . '_' . $meisaiKey
                                                    , 20, ['class' => 'numeric-5 kensuInput', 'val' => $meisaiAddRow['明細件数']]); ?>
                                                </span>
                                            <?php else: ?>
                                            <?php endif; ?>

                                            <?php if ($meisaiAddRow['金額入力可否'] == 1) : ?>
                                                <span>
                                            <?= $this->AspitFood->text('meisaiAddRowPrice_' . $caregoryId . '_' . $meisaiKey
                                                , 10, ['class' => 'meisaiPrice numeric-12', 'val' => $meisaiAddRow['明細金額']]); ?>
                                            円
                                        </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?= $this->AspitFood->text('meisaiAddRowBikou_' . $caregoryId . '_' . $meisaiKey
                                                , 50, ['class' => 'width-full', 'val' => $meisaiAddRow['備考']]); ?>
                                        </td>
                                        <td class="text-center">
                                            <div id="commandMeisaiAddRowDelete_<?= $caregoryId . '_' . $meisaiKey ?>"
                                                 class="request-action-button text-button commandDeleteRow">
                                                行削除
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            <?php endforeach; ?>


                            </tbody>
                            <tfoot class="tableTfoot">
                            <tr>
                                <td colspan="3" class="detail-table">
                                    <div class="flexbox-space-between detailTable_TotalLine">
                                        <div id="commandAddRow_<?= $caregoryId ?>"
                                             class="request-action-button text-button commandAddRow"
                                             data-caregory-id="<?= $caregoryId ?>">
                                            行追加
                                        </div>
                                        <span></span>
                                        <span>合計 &nbsp;
                                            <span class="total-kensu">0</span>件
                                        </span>
                                        <span>
                                            <span class="total-price">0</span>&nbsp;円
                                        </span>
                                    </div>
                                </td>
                            </tr>
                            </tfoot>
                        </table>

                        <?php //追加行用の行
                        ?>
                        <table id="sub_meisaiAddRowTable_<?= $caregoryId ?>" class="detail-table display-none">
                            <tbody>
                            <tr>
                                <td class="detailTable_meisaiAddRowTable">
                                    <?php if ($meisaiAddRow['名称入力可否'] == 1) : ?>
                                        <span>
                                        <?= $this->AspitFood->text('', 20, ['class' => 'meisaiName numeric-100']); ?>
                                    </span>
                                    <?php else: ?>
                                        <span></span>
                                    <?php endif; ?>
                                    <span></span>
                                    <?php if ($meisaiAddRow['件数入力可否'] == 1) : ?>
                                        <?= $this->AspitFood->text('', 20, ['class' => 'meisaiKensu numeric-5 kensuInput']); ?>
                                    <?php else: ?>
                                        <span></span>
                                    <?php endif; ?>

                                    <span>
                                    <?php if ($meisaiAddRow['金額入力可否'] == 1) : ?>
                                        <?= $this->AspitFood->text('', 10, ['class' => 'meisaiPrice numeric-12', 'val' => 0]); ?>
                                    円
                                    </span>
                                <?php else: ?>
                                    <span></span>
                                </span>
                                <?php endif; ?>
                                </td>
                                <td>
                                    <?= $this->AspitFood->text(''
                                        , 50, ['class' => 'meisaiBikou width-full']); ?>
                                </td>
                                <td class="text-center">
                                    <div id="" class="deleteButton request-action-button text-button commandDeleteRow">
                                        行削除
                                    </div>
                                </td>
                            </tr>
                            </tbody>
                        </table>
                        <?php break; ?>
                    <?php case 1: ?>

                    <? //小口明細のｶﾃｺﾞﾘ?>

                    <table id="koguchiMeisaiTable_<?= $caregoryId ?>" class="detail-table table-category"
                           data-caregory-id="<?= $categoryData[0]['明細種区分'] ?>">
                        <thead>
                        <tr>
                            <td class="bunruiWidth">
                                小口明細
                            </td>
                            <td class="bikouWidth">
                                品目
                            </td>
                            <td class="deleteRowWidth">行削除</td>
                        </tr>
                        </thead>
                        <tbody>


                        <?php foreach ($categoryData as $KoguchiKey => $koguchiMeisai): ?>
                            <tr>
                                <td id="koguchiDenpyoHeader" colspan="3" style="text-align: left;">
                        <span id="koguchiRowDetail">

                            <?= $this->AspitFood->text('koguchi_Kounyusaki_' . $KoguchiKey, 50
                                , ['class' => 'code-from alphabet numeric-20', 'val' => $koguchiMeisai['購入先名']]); ?>

                        </span>

                                    <span style="_display: inline; text-align: left">
                        (伝票番号：
                                <?= $koguchiMeisai['伝票番号'] ?>
                                )
                        <div id="commandMeisaiTsuika" class="request-action-button text-button">
                            明細追加
                        </div></span>
                                </td>
                            </tr>
                            <tr>
                                <td>
                    <span id="detailTable_KoguchiMeisai">
                    <span>
                    <?= $this->AspitFood->select('koguchiGenkinList_', $koguchiGenlinList, ['val' => '0']); ?>
                    </span>
                        <span>
                        <?= $this->AspitFood->text('hinmoku_', 50, ['class' =>
                            'code-from alphabet numeric-10', 'val' => $koguchiMeisai['数量']]); ?>
                        </span>
                    <span>
                        <?= $this->AspitFood->text('koguchiPrice_', 50, ['class' =>
                            'code-from alphabet numeric-12 meisaiPrice', 'val' => $koguchiMeisai['金額']]); ?>
                        円
                        </span>
                    </span>
                                </td>
                                <td>
                                    <?= $this->AspitFood->text('bikou', 100, ['class' =>
                                        'width-full', 'val' => $koguchiMeisai['品目']]); ?>
                                </td>
                                <td>
                                    <div id="commandDeleteRow_Koguchi_<?= $meisaiKey ?>"
                                         class="request-action-button text-button commandDeleteRow">
                                        行削除
                                    </div>
                                </td>
                            </tr>

                        <?php endforeach; ?>
                        </tbody>
                        <tfoot class="tableTfoot">
                        <td colspan="3">
                            <div class="flexbox-space-between detailTable_TotalLine">
                                <div id="commandAddDenpyo" class="request-action-button text-button commandAddDenpyo">
                                    伝票追加
                                </div>
                                <span>合計</span>
                                <span>件</span>
                                <span>
                                    <span class="total-price">0</span>&nbsp;円
                                </span>
                            </div>
                        </td>
                        </tr>
                        </tfoot>
                    </table>

                    <?php break; ?>
                <?php case 2: ?>

                    <? //事前明細項目設定 ?>

                    <table id="jizenMeisaiTable_<?= $caregoryId ?>" class="detail-table table-category"
                           data-caregory-id="<?= $categoryData[0]['明細種区分'] ?>">
                        <thead>
                        <tr>
                            <td class="bunruiWidth">
                                入金
                            </td>
                            <td class="bikouWidth">
                                備考
                            </td>
                            <td class="deleteRowWidth">
                                <div></div>
                            </td>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($categoryData as $nyukinKey => $nyukinRow): ?>
                            <tr>
                                <td id="detailTable_NyukinMeisai">
                                    <span>
                                        <?= $this->AspitFood->text('nyukinName_' . $nyukinKey
                                        , 20, ['class' => 'numeric-100', 'val' => $nyukinRow['明細名称']]); ?>
                                    </span>
                                    <span></span>
                                    <Span>
                                        <?= $this->AspitFood->text('nyukinPrice_' . $nyukinKey
                                        , 10, ['class' => 'meisaiPrice numeric-12', 'val' => $nyukinRow['明細金額']]); ?>
                                    円</Span>
                                </td>
                                <td>
                                    <?= $this->AspitFood->text('nyukinBikou_' . $nyukinKey
                                        , 50, ['class' => 'width-full', 'val' => $nyukinRow['備考']]); ?>
                                </td>
                                <td>
                                    <div class="deleteRowWidth"></div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr>
                            <td colspan="3">
                                <div class="flexbox-space-between detailTable_TotalLine">
                                    <div style="width: 50px"></div>
                                    <span></span>
                                    <span>合計 &nbsp;
                                        <span>
                                            <span class="total-kensu">0</span>件
                                        </span>
                                    </span>
                                    <span>
                                        <span class="total-price">0</span>&nbsp;円
                                    </span>
                                </div>
                            </td>
                        </tr>
                        </tbody>
                    </table>

                    <?php break; ?>

                <?php default: ?>
                    <?php break; ?>

                <?php endswitch; ?>
            <?php endforeach; ?>

        </div>
        <br>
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

