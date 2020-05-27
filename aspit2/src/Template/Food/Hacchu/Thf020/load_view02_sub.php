<?php
/**
 * Aspit
 *
 * @noinspection SpellCheckingInspection 発注入力ではASP互換の名前を使っているためスペルチェックしない
 */

//インポート
use App\Common\Enum\Food\Hacchu\DailyShowItemID;
use App\View\AspitFoodView;

/**
 * 「発注入力」の明細表示のCTPファイル load_view02.ctp から include されるファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・include元と共通の変数
 * @var array         $meisaiFormData
 * @var array         $colLabelDataList
 * @var array         $row
 * @version Rev 20.5.25  No.131 PHP発注画面への「お気に入り」機能と「単価」列の追加（s-1061） by 吉村
 */
?>
<hr/>
<table class="sub-contents-table">
    <?php if ($meisaiFormData['hidZenBumonFlag'] === '1'): ?>
        <tr>
            <?php /* 全部門の場合は固定表示 */ ?>
            <td>合計発注締済量</td>
        </tr>
        <tr>
            <td id="idHacchuShimezumiAmount_<?= $row['行番号'] ?>"
                class="hacchu-complete-amount cell-criteria-field <?= 'short-width' . $classFooterPcOrTablet ?>">
                <?= h($row[DailyShowItemID::HACCHU_SHIME_FINISHED_AMOUNT]) ?>
            </td>
        </tr>
    <?php endif; ?>
    <?php foreach ($colLabelDataList['サブ項目'] as $subCell): ?>
        <tr>
            <td><?= h($subCell['表示項目名']) ?></td>
        </tr>
        <tr>
            <td>
                <?php if ($subCell['項目ID'] === DailyShowItemID::KINGAKU): ?>
                    <div id="totalHacchuKingaku_<?= h($row['行番号']) ?>"
                         class="<?= h($subCell['className']) ?>">
                        <?= h($row[$subCell['項目ID']]) ?>
                    </div>
                <?php elseif ($subCell['項目ID'] === DailyShowItemID::TOTAL_HACCHU_AMOUNT): ?>
                    <div id="totalHacchuAmount_<?= h($row['行番号']) ?>_01"
                         class="<?= h($subCell['className']) ?>">
                        <?= h($row[$subCell['項目ID']]) ?>
                    </div>
                <?php else: ?>
                    <div class="<?= h($subCell['className']) ?>">
                        <?= h($row[$subCell['項目ID']]) ?>
                    </div>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if ($meisaiFormData['summaryDisplayFlag'] === '1' && $row['摘要区分'] !== '0' && ($row['使用日'] === '' || strtotime($row['使用日']) >= strtotime($row[DailyShowItemID::NOUHIN_DATE]))): ?>
        <tr>
            <td>
                <div id="shokuzaiNameText_<?= h($row['行番号']) ?>"
                     class="link-text shokuzai-name-text">摘要入力
                </div>
            </td>
        </tr>
    <?php endif; ?>
</table>
