<?php
//インポート
use App\Common\Enum\Food\EnableFilter;
use App\View\AspitFoodView;

/**
 * 「パターン設定」のパターン設定画面（ステップ４）のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $settingList
 * @version  Rev 25.2.5   V2A9-1011 売上報告メールの機能追加（s-1302） 新規作成 by 川上
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>
<table id="criteriaTable" class="criteria-table">
    <tr>
        <td class="criteria-cell-label">
            <span class="description">
                名称検索可否
                <input type="hidden" class="id" value="description_enableSearchName">
                <?php /* ↑は押下時に表示する項目説明レイヤのIDを指定します */ ?>
            </span>
        </td>
        <td>
            <div class="flexbox-flex-start">
                <?= $this->AspitFood->radio('enableSearchName', EnableFilter::getList10(), ['val' => $settingList['名称検索可否']]); ?>
            </div>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            <span class="description">
                数量最小値
                <input type="hidden" class="id" value="description_minAmount">
                <?php /* ↑は押下時に表示する項目説明レイヤのIDを指定します */ ?>
            </span>
        </td>
        <td>
            <div class="flexbox-flex-start">
                <?= $this->AspitFood->text('minAmount', 8, ['class' => 'numeric-8', 'val' => $settingList['数量最小値']]); ?>
            </div>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            <span class="description">
                数量最大値
                <input type="hidden" class="id" value="description_maxAmount">
                <?php /* ↑は押下時に表示する項目説明レイヤのIDを指定します */ ?>
            </span>
        </td>
        <td>
            <div class="flexbox-flex-start">
                <?= $this->AspitFood->text('maxAmount', 8, ['class' => 'numeric-8', 'val' => $settingList['数量最大値']]); ?>
            </div>
        </td>
    </tr>
</table>
<input type="hidden" id="resultCode_loadCriteriaSetting" value="<?= h($resultCode) ?>"/>
