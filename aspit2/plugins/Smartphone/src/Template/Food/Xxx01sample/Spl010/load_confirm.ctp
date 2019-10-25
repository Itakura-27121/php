<?php
//インポート
use App\Common\Enum\Food\EnableFilter;
use App\View\AspitFoodView;

/**
 * 「サンプル画面(明細無し)」の確認画面表示のCTPファイル（スマートフォン用）。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $settingList
 * @version Rev YY.M.D   No.YY_nnn ＸＸＸＸＸ 新規作成 by ＸＸ
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>
<table id="criteriaTable" class="criteria-table">
    <tr>
        <td class="criteria-cell-label">
            <label class="description">
                名称検索可否
                <input type="hidden" class="id" value="description_enableSearchName">
                <?php /* ↑は押下時に表示する項目説明レイヤのIDを指定します */ ?>
            </label>
        </td>
        <td>
            <div class="flexbox-flex-start">
                <?= h(EnableFilter::getText($requestData['enableSearchName'])) ?>
                <?= $this->AspitFood->hidden('enableSearchName', ['val' => $requestData['enableSearchName']]); ?>
            </div>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            <label class="description">
                数量最小値
                <input type="hidden" class="id" value="description_minAmount">
                <?php /* ↑は押下時に表示する項目説明レイヤのIDを指定します */ ?>
            </label>
        </td>
        <td>
            <div class="flexbox-flex-start">
                <?= h(number_format($requestData['minAmount'])) ?>
                <?= $this->AspitFood->hidden('minAmount', ['val' => $requestData['minAmount']]); ?>
            </div>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            <label class="description">
                数量最大値
                <input type="hidden" class="id" value="description_maxAmount">
                <?php /* ↑は押下時に表示する項目説明レイヤのIDを指定します */ ?>
            </label>
        </td>
        <td>
            <div class="flexbox-flex-start">
                <?= h(number_format($requestData['maxAmount'])) ?>
                <?= $this->AspitFood->hidden('maxAmount', ['val' => $requestData['maxAmount']]); ?>
            </div>
        </td>
    </tr>
</table>
<input type="hidden" id="resultCode_loadConfirm" value="<?= h($resultCode) ?>"/>
