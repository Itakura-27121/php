<?php
//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\View\AspitFoodView;

/**
 * 「ポップアップ画面（明細無し）」のデータ部再表示のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $settingList
 * @var array         $resultRecord
 * @var string        $code
 * @version  Rev YY.M.D   No.nnn ＸＸＸＸＸ 新規作成 by ＸＸ
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>
<table id="criteriaTable" class="criteria-table">
    <tr>
        <td class="criteria-cell-label">コード</td>
        <td>
            <?= h($code . ($resultRecord['プロトタイプCD'] ? '' : '（削除済み）')); ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">名称</td>
        <td>
            <?= $this->AspitFood->text('name', 30, ['class' => 'width-full', 'val' => $resultRecord['プロトタイプ名称']]); ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">区分</td>
        <td>
            <?= $this->AspitFood->radio('kubun', ExistsFilter::getList(), ['val' => $resultRecord['プロトタイプ区分']]); ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">数量</td>
        <td>
            <?= $this->AspitFood->text('amount', 8, ['class' => 'numeric-8', 'val' => $resultRecord['プロトタイプ数量']]); ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">倍率</td>
        <td>
            <?= $this->AspitFood->text('rate', 8, ['class' => 'numeric-8', 'val' => $resultRecord['プロトタイプ倍率']]); ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">ファイル名</td>
        <td>
            <?= $this->AspitFood->text('fileName', 100, ['class' => 'width-full', 'val' => $resultRecord['プロトタイプファイル名']]); ?>
        </td>
    </tr>
</table>
<input type="hidden" id="resultCode_loadData" value="<?= h($resultCode) ?>"/>
