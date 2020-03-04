<?php
//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var PagingItem    $pagingData
 * @var int           $resultCode
 * @var mixed[]       $meisaiFormData
 * @var string        $selectedKigyoName
 * @var array         $selectList
 * @var string        $kigyoCode
 *
 * @version Rev 20.1.24 No.19_017 警告機能追加(s-939、s-1006) by 藤本
 */
?>

<?php if ($pagingData->total > 0): ?>
    <?php if ($meisaiFormData["fcMode"] === "1") { ?>
        <table class="kigyo-title-table">
            <tr>
                <td class="criteria-cell-label">
                    <?= h($selectedKigyoName) ?>
                </td>
            </tr>
        </table>
    <?php } // end if ?>

    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'meisai_'); ?>
    </div>
    <div id="detailArea">
        <table id="detailTable" class="detail-table">
            <thead>
            <tr>
                <td>店舗コード</td>
                <td>店舗名</td>
                <td>
                    <?php if ($meisaiFormData["fcMode"] === FcMode::NORMAL) { ?>
                        <span class="description">
                            警告詳細パターン選択
                            <input type="hidden" class="id" value="description_warningDetailPatternSelect">
                        </span>
                    <?php } else { ?>
                        警告詳細パターン選択
                    <?php } // end if ?>
                </td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <?php if ($row["業態CD"] === "0" && $row["店舗CD"] === "0") { ?>
                    <tr class="kigyo-setting-row">
                        <td class="" colspan="2">
                            <?= h($row["表示名称"]) ?>
                        </td>
                        <td class="">
                            <?= h($row["FC変形詳細ﾊﾟﾀｰﾝ名称"]) ?>
                        </td>
                    </tr>
                <?php } else if ($row["業態CD"] !== "0" && $row["店舗CD"] === "0") { ?>
                    <tr class="gyotai-setting-row">
                        <td class="" colspan="2">
                            <?= h($row["表示名称"]) ?>
                        </td>
                        <td class="">
                            <?= $this->AspitFood->select('selectPattern_' . $key, $selectList, ['class' => 'width-full select-pattern-list', 'val' => $row['変形詳細ﾊﾟﾀｰﾝCD'], 'empty' => true]); ?>
                            <input type="hidden" id="hidTenpoCode_<?= h($key) ?>" name="hidTenpoCode_<?= h($key) ?>"
                                   value="<?= h($row["店舗CD"]) ?>">
                            <input type="hidden" id="hidGyotaiCode_<?= h($key) ?>" name="hidGyotaiCode_<?= h($key) ?>"
                                   value="<?= h($row["業態CD"]) ?>">
                            <input type="hidden" id="hidIsChangeFlg_<?= h($key) ?>" class="select-pattern-flg"
                                   name="hidIsChangeFlg_<?= h($key) ?>" value="0">
                        </td>
                    </tr>
                <?php } else { ?>
                    <tr>
                        <td class="tenpo-code">
                            <?= h($row["店舗CD"]) ?>
                        </td>
                        <td class="">
                            <?= h($row["表示名称"]) ?>
                        </td>
                        <td class="">
                            <?php if (($meisaiFormData['fcMode'] !== "1" && !$row["FC設定ﾌﾗｸﾞ"]) || ($meisaiFormData['fcMode'] === "1" && $row["FC設定ﾌﾗｸﾞ"])) { ?>
                                <?= $this->AspitFood->select('selectPattern_' . $key, $selectList, ['class' => 'width-full select-pattern-list', 'val' => $row['変形詳細ﾊﾟﾀｰﾝCD'], 'empty' => true]); ?>
                            <?php } else { ?>
                                <span class="link-text warning-pattern-label-link"><?= h($row["FC変形詳細ﾊﾟﾀｰﾝ名称"]) ?></span>
                            <?php } // end if ?>
                            <input type="hidden" class="pattern-code" id="hidPatternCode_<?= h($key) ?>"
                                   name="hidPatternCode_<?= h($key) ?>" value="<?= h($row["変形詳細ﾊﾟﾀｰﾝCD"]) ?>">
                            <input type="hidden" class="setting-kigyo-code" id="hidKigyoCode_<?= h($key) ?>"
                                   name="hidKigyoCode_<?= h($key) ?>" value="<?= h($row["設定企業CD"]) ?>">
                            <input type="hidden" id="hidTenpoCode_<?= h($key) ?>" name="hidTenpoCode_<?= h($key) ?>"
                                   value="<?= h($row["店舗CD"]) ?>">
                            <input type="hidden" id="hidGyotaiCode_<?= h($key) ?>" name="hidGyotaiCode_<?= h($key) ?>"
                                   value="<?= h($row["業態CD"]) ?>">
                            <input type="hidden" id="hidIsChangeFlg_<?= h($key) ?>" class="select-pattern-flg"
                                   name="hidIsChangeFlg_<?= h($key) ?>" value="0">
                        </td>
                    </tr>
                <?php } // end if ?>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <input type="hidden" name="gyotaiCode" value="<?= h($meisaiFormData['gyotaiCode']) ?>"/>
    <input type="hidden" name="tenpoCodeFrom" value="<?= h($meisaiFormData['tenpoCodeFrom']) ?>"/>
    <input type="hidden" name="tenpoCodeTo" value="<?= h($meisaiFormData['tenpoCodeTo']) ?>"/>
    <input type="hidden" name="tenpoCodeMethod" value="<?= h($meisaiFormData['tenpoCodeMethod']) ?>"/>
    <input type="hidden" name="tenpoName" value="<?= h($meisaiFormData['tenpoName']) ?>"/>
    <input type="hidden" name="tenpoNameMethod" value="<?= h($meisaiFormData['tenpoNameMethod']) ?>"/>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>
    <input type="hidden" name="key" value="<?= h($key) ?>"/>
    <input type="hidden" name="createDateTime" value="<?= h($meisaiFormData['createDateTime']) ?>"/>
    <input type="hidden" name="selectedKigyoCode" value="<?= h($meisaiFormData['selectedKigyoCode']) ?>"/>
    <input type="hidden" name="fcMode" value="<?= h($meisaiFormData['fcMode']) ?>"/>
    <input type="hidden" name="baseDate" value="<?= h($meisaiFormData['baseDate']) ?>"/>

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>

    <div id="underPaginationArea" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'meisaiUnder_', ''); ?>
    </div>

<?php endif; ?>
<input type="hidden" id="resultCode" value="<?= h($resultCode) ?>"/>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'readOnlyForm', 'type' => 'post']); ?>
<input type="hidden" id="selectedPatternCode" name="selectedPatternCode" value=""/>
<input type="hidden" id="selectedPatternName" name="selectedPatternName" value=""/>
<input type="hidden" id="execMode" name="execMode" value="0"/>
<input type="hidden" id="kigyoCode" name="kigyoCode" value="<?= h($kigyoCode) ?>"/>
<input type="hidden" id="moveFromPatternSelectFlg" name="moveFromPatternSelectFlg" value="1"/>
<?= $this->AspitFood->formEnd(); ?>
