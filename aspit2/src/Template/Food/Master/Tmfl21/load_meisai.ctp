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
 * @version  Rev 19.1.4  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 吉村み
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
                    <td class="meisai-pattern-code">パターンコード</td>
                    <td class="meisai-pattern-name">パターン名</td>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pagingData->data as $key => $row): ?>
                    <tr>
                        <?php if ($row['変形労働ﾊﾟﾀｰﾝCD'] === '0'): ?>
                            <td colspan="2">
                                <span class="pattern-name link-text">
                                    <?= h($row['変形労働ﾊﾟﾀｰﾝ名称']) ?>
                                    <?= $this->AspitFood->hidden('', ['class' => 'selectedPatternCode', 'val' => '0']); ?>
                                    <?= $this->AspitFood->hidden('', ['class' => 'selectedPatternName', 'val' => $row['変形労働ﾊﾟﾀｰﾝ名称']]); ?>
                                </span>
                            </td>
                        <?php else: ?>
                            <td class="table-cell-right meisai-pattern-code">
                                <label><?= h($row['変形労働ﾊﾟﾀｰﾝCD']) ?></label>
                            </td>
                            <td class="table-cell-left meisai-pattern-name">
                                <span class="pattern-name link-text">
                                    <?= h($row['変形労働ﾊﾟﾀｰﾝ名称']) ?>
                                    <?= $this->AspitFood->hidden('', ['class' => 'selectedPatternCode', 'val' => h($row['変形労働ﾊﾟﾀｰﾝCD'])]); ?>
                                    <?= $this->AspitFood->hidden('', ['class' => 'selectedPatternName', 'val' => $row['変形労働ﾊﾟﾀｰﾝ名称']]); ?>
                                </span>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <?= $this->AspitFood->hidden('patternCodeFrom', ['val' => h($meisaiFormData['patternCodeFrom'])]); ?>
    <?= $this->AspitFood->hidden('patternCodeTo', ['val' => h($meisaiFormData['patternCodeTo'])]); ?>
    <?= $this->AspitFood->hidden('patternCodeMethod', ['val' => h($meisaiFormData['patternCodeMethod'])]); ?>
    <?= $this->AspitFood->hidden('patternName', ['val' => h($meisaiFormData['patternName'])]); ?>
    <?= $this->AspitFood->hidden('patternNameMethod', ['val' => h($meisaiFormData['patternNameMethod'])]); ?>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>
    <?= $this->AspitFood->hidden('createDateTime', ['val' => h($meisaiFormData['createDateTime'])]); ?>
    <?php /*▼▼▼ リンク押下時に変動するパラメータ ▼▼▼*/ ?>
    <?= $this->AspitFood->hidden('selectedPatternCode', ['val' => '0']); ?>
    <?= $this->AspitFood->hidden('selectedPatternName', ['val' => '']); ?>
    <?= $this->AspitFood->hidden('kigyoCode', ['val' => h($this->getAspitSession()->workComCode())]); ?>
    <?= $this->AspitFood->hidden('execMode', ['val' => '1']); ?>
    <?php /*▲▲▲ リンク押下時に変動するパラメータ ▲▲▲*/ ?>
    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<?= $this->AspitFood->hidden('resultCode', ['val' => h($resultCode)]); ?>