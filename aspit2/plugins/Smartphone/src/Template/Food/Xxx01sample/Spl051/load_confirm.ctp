<?php
//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\View\AspitFoodView;

/**
 * 「ポップアップ画面（明細無し）」の確認画面表示のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @version  Rev YY.M.D   No.nnn ＸＸＸＸＸ 新規作成 by ＸＸ
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>
<table id="criteriaTable" class="criteria-table">
    <tr>
        <td class="criteria-cell-label">コード</td>
        <td>
            <?= h($requestData['code']); ?>
            <?= $this->AspitFood->hidden('code', ['value' => $requestData['code']]); ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">名称</td>
        <td>
            <?= h($requestData['name']); ?>
            <?= $this->AspitFood->hidden('name', ['value' => $requestData['name']]); ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">区分</td>
        <td>
            <?= h(ExistsFilter::getList()[$requestData['kubun']]); ?>
            <?= $this->AspitFood->hidden('kubun', ['value' => $requestData['kubun']]); ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">数量</td>
        <td>
            <?= h($requestData['amount']); ?>
            <?= $this->AspitFood->hidden('amount', ['value' => $requestData['amount']]); ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">倍率</td>
        <td>
            <?= h(number_format($requestData['rate'], 3)); ?>
            <?= $this->AspitFood->hidden('rate', ['value' => $requestData['rate']]); ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">ファイル名</td>
        <td>
            <?= h($requestData['fileName']); ?>
            <?= $this->AspitFood->hidden('fileName', ['value' => $requestData['fileName']]); ?>
        </td>
    </tr>
</table>
<input type="hidden" id="resultCode_loadConfirm" value="<?= h($resultCode) ?>"/>
