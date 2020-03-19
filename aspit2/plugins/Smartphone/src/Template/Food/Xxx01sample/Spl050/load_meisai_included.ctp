<?php
//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「サンプル画面(明細再表示)」のスマートフォン用load_meisai.ctp とload_meisai_for_append.ctp から include されるファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・include元と共通の変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @var int           $key
 * @var array         $row
 * @version Rev YY.M.D   No.YY_nnn ＸＸＸＸＸ 新規作成 by ＸＸ
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>
<table id="detailTable_loadMeisai_<?= h($key); ?>" class="denpyo-meisai-table border-table">
    <thead>
    <tr>
        <td class="criteria-cell-label" colspan="2">
            <div class="flexbox-space-between">
                <div>
                    <span class="link-text" data-code="<?= h($row['プロトタイプCD']); ?>">コード：<?= h($row['プロトタイプCD']); ?></span>
                </div>
                <div>
                    <span>
                        <?= $this->AspitFood->checkbox('deleteFlag_' . $key, ['class' => 'delete', 'checked' => $row['削除フラグ']]); ?>
                        削除
                    </span>
                </div>
                <input type="hidden" name="key" value="<?= h($key) ?>"/>
                <?= $this->AspitFood->hidden('code_' . $key, ['val' => $row['プロトタイプCD']]); ?>
            </div>
        </td>
    </tr>
    </thead>
    <tbody>
    <tr>
        <td class="criteria-cell-label">名称</td>
        <td class="cell-plain">
            <?= $this->AspitFood->text('name_' . $key, 30, ['class' => 'width-full', 'val' => $row['プロトタイプ名称']]); ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">区分</td>
        <td class="cell-plain">
            <?= $this->AspitFood->radio('kubun_' . $key, ExistsFilter::getList(), ['val' => $row['プロトタイプ区分']]); ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label description">数量<input type="hidden" class="id"
                                                             value="description_amount"></td>
        <td class="cell-plain">
            <?= $this->AspitFood->text('amount_' . $key, 8, ['class' => 'numeric-8', 'val' => $row['プロトタイプ数量']]); ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">倍率</td>
        <td class="cell-plain">
            <?= $this->AspitFood->text('rate_' . $key, 8, ['class' => 'numeric-8', 'val' => $row['プロトタイプ倍率']]); ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">ファイル名</td>
        <td class="cell-plain">
            <?= $this->AspitFood->text('fileName_' . $key, 100, ['class' => 'width-full', 'val' => $row['プロトタイプファイル名']]); ?>
        </td>
    </tr>
    </tbody>
</table>
