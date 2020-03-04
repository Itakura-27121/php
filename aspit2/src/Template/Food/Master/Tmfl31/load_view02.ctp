<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var PagingItem    $pagingData
 * @var int           $resultCode
 * @var mixed[]       $meisaiFormData
 * @var string        $kigyoCode
 *
 * @version Rev 20.1.24 No.19_017 警告機能追加(s-939、s-1006) by 藤本
 */
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'meisai_', ''); ?>
    </div>
    <div id="detailArea">
        <table id="detailTable" class="detail-table">
            <thead>
            <tr>
                <td>パターンコード</td>
                <td>パターン名</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <?php if ($row["変形詳細ﾊﾟﾀｰﾝCD"] === "0") { ?>
                        <td colspan="2" class="kigyo-setting-row">
                            <label class="pattern-name link-text"
                                   data-pattern-code="0"><?= h($row["変形詳細ﾊﾟﾀｰﾝ名称"]) ?></label>
                        </td>
                    <?php } else { ?>
                        <td class="pattern-code">
                            <label><?= h($row["変形詳細ﾊﾟﾀｰﾝCD"]) ?></label>
                        </td>
                        <td>
                            <label class="pattern-name link-text"
                                   data-pattern-code="<?= h($row["変形詳細ﾊﾟﾀｰﾝCD"]) ?>"><?= h($row["変形詳細ﾊﾟﾀｰﾝ名称"]) ?></label>
                        </td>
                    <?php } // end if ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <input type="hidden" name="patternCodeFrom" value="<?= h($meisaiFormData['patternCodeFrom']) ?>"/>
    <input type="hidden" name="patternCodeTo" value="<?= h($meisaiFormData['patternCodeTo']) ?>"/>
    <input type="hidden" name="patternCodeMethod" value="<?= h($meisaiFormData['patternCodeMethod']) ?>"/>
    <input type="hidden" name="patternNameSearch" value="<?= h($meisaiFormData['patternNameSearch']) ?>"/>
    <input type="hidden" name="patternNameMethod" value="<?= h($meisaiFormData['patternNameMethod']) ?>"/>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>
    <input type="hidden" name="createDateTime" value="<?= h($meisaiFormData['createDateTime']) ?>"/>
    <?php /*▲▲▲ リンク押下時に変動するのパラメータ ▲▲▲*/ ?>
    <input type="hidden" id="selectedPatternCode" name="selectedPatternCode" value="0"/>
    <input type="hidden" id="selectedPatternName" name="selectedPatternName" value=""/>
    <input type="hidden" id="kigyoCode" name="kigyoCode" value="<?= h($kigyoCode) ?>"/>
    <input type="hidden" id="execMode" name="execMode" value="1"/>

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>

    <div id="underPaginationArea" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'meisaiUnder_', ''); ?>
    </div>

<?php endif; ?>
<input type="hidden" id="resultCode" value="<?= h($resultCode) ?>"/>
