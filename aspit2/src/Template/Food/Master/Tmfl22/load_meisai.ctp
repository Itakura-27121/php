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
 * @var string        $selectedKigyoName
 * @var array         $selectList
 * @var string        $kigyoCode
 * @version  Rev 19.1.4  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 吉村み
 */
?>

<?php if ($pagingData->total > 0): ?>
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
                    <td>パターン名</td>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pagingData->data as $key => $row): ?>
                    <?php if ($row['業態CD'] === '0' && $row['店舗CD'] === '0'): ?>
                        <tr class="kigyo-setting-row">
                            <td colspan="2" class="table-cell-left">
                                <?= h($row['表示名称']) ?>
                            </td>
                            <td class="table-cell-left">
                                <?= h($selectList[0]) ?>
                            </td>
                        </tr>
                    <?php elseif ($row['業態CD'] !== '0' && $row['店舗CD'] === '0'): ?>
                        <tr class="gyotai-setting-row">
                            <td colspan="2" class="table-cell-left">
                                <?= h($row['表示名称']) ?>
                            </td>
                            <td>
                                <?= $this->AspitFood->select('selectPattern_' . $key, $selectList, ['class' => 'width-full select-pattern-list', 'val' => $row['変形労働ﾊﾟﾀｰﾝCD']]); ?>
                                <?= $this->AspitFood->hidden('hidGyotaiCode_' . $key, ['val' => h($row['業態CD'])]); ?>
                                <?= $this->AspitFood->hidden('hidTenpoCode_' . $key, ['val' => h($row['店舗CD'])]); ?>
                                <?= $this->AspitFood->hidden('hidIsChangeFlg_' . $key, ['class' => 'select-pattern-flg', 'val' => '0']); ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <td class="table-cell-right meisai-tenpo-code">
                                <?= h($row['店舗CD']) ?>
                            </td>
                            <td class="table-cell-left meisai-tenpo-name">
                                <?= h($row['表示名称']) ?>
                            </td>
                            <td class="meisai-pattern-name">
                                <?= $this->AspitFood->select('selectPattern_' . $key, $selectList, ['class' => 'width-full select-pattern-list', 'val' => $row['変形労働ﾊﾟﾀｰﾝCD']]); ?>
                                <?= $this->AspitFood->hidden('hidPatternCode_' . $key, ['class' => 'pattern-code', 'val' => h($row['変形労働ﾊﾟﾀｰﾝCD'])]); ?>
                                <?= $this->AspitFood->hidden('hidGyotaiCode_' . $key, ['val' => h($row['業態CD'])]); ?>
                                <?= $this->AspitFood->hidden('hidTenpoCode_' . $key, ['val' => h($row['店舗CD'])]); ?>
                                <?= $this->AspitFood->hidden('hidIsChangeFlg_' . $key, ['class' => 'select-pattern-flg', 'val' => '0']); ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <?= $this->AspitFood->hidden('gyotaiCode', ['val' => h($meisaiFormData['gyotaiCode'])]); ?>
    <?= $this->AspitFood->hidden('tenpoCodeFrom', ['val' => h($meisaiFormData['tenpoCodeFrom'])]); ?>
    <?= $this->AspitFood->hidden('tenpoCodeTo', ['val' => h($meisaiFormData['tenpoCodeTo'])]); ?>
    <?= $this->AspitFood->hidden('tenpoCodeMethod', ['val' => h($meisaiFormData['tenpoCodeMethod'])]); ?>
    <?= $this->AspitFood->hidden('tenpoName', ['val' => h($meisaiFormData['tenpoName'])]); ?>
    <?= $this->AspitFood->hidden('tenpoNameMethod', ['val' => h($meisaiFormData['tenpoNameMethod'])]); ?>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>
    <?= $this->AspitFood->hidden('key', ['val' => h($key)]); ?>
    <?= $this->AspitFood->hidden('createDateTime', ['val' => h($meisaiFormData['createDateTime'])]); ?>
    <?= $this->AspitFood->hidden('baseDate', ['val' => h($meisaiFormData['baseDate'])]); ?>
    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<?= $this->AspitFood->hidden('resultCode', ['val' => h($resultCode)]); ?>