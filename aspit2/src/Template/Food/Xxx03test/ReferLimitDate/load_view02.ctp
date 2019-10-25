<?php
//インポート
use App\Common\Item\Food\ReferLimitDate;
use App\View\AspitFoodView;


/**
 * ・Viewクラス
 * @var AspitFoodView  $this
 * ・コントローラーで設定したView変数
 * @var ReferLimitDate $referLimitDate
 */
?>


<div id="detailArea">
    <table class="criteria-table">
        <tr>
            <td class="criteria-cell-label">下限日付</td>
            <td><span><?= h($referLimitDate->getLimitDate()) ?></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">下限月度</td>
            <td><span><?= h($referLimitDate->getLimitGetsudo()) ?></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">下限年度</td>
            <td><span><?= h($referLimitDate->getLimitNendo()) ?></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">参照下限期間表示用テキスト</td>
            <td><span><?= h($referLimitDate->getLimitText()) ?></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">参照下限期間表示用テキスト（年度のみ）</td>
            <td><span><?= h($referLimitDate->getLimitText(1)) ?></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">参照下限期間表示用テキスト（月度のみ）</td>
            <td><span><?= h($referLimitDate->getLimitText(2)) ?></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">参照下限期間表示用テキスト（年度＋月度）</td>
            <td><span><?= h($referLimitDate->getLimitText(3)) ?></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">参照下限期間表示用テキスト（日のみ）</td>
            <td><span><?= h($referLimitDate->getLimitText(4)) ?></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">参照下限期間表示用テキスト（年度＋日）</td>
            <td><span><?= h($referLimitDate->getLimitText(5)) ?></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">参照下限期間表示用テキスト（月度＋日）</td>
            <td><span><?= h($referLimitDate->getLimitText(6)) ?></span></td>
        </tr>
    </table>
</div>
