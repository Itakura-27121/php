<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「商品情報変更履歴（商品情報登録）」のサンプル明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $masterColumnList
 * @var array         $historyList
 * @var array         $currentData
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 吉村
 */
switch ($requestData['masterIdCode']) {
    case 0:
    case 1:
        $rowspan = 2;
        break;
    default:
        $rowspan = 1;
        break;
}
$categorizedColumnList = array_reduce($masterColumnList, function (array $carry, array $item) {
    $categoryCode = $item['ｶﾃｺﾞﾘｰCD'] ?? '';
    if (!array_key_exists($categoryCode, $carry)) {
        $carry[$categoryCode] = [];
    }
    $carry[$categoryCode][] = $item;
    return $carry;
}, []);
$fixedHead = 'rows: 1; cols: 2; body-header-id:commandContainer; box-shadow:0 0 0 0;';
?>
<?php if ($resultCode === CODE_SUCCESSFUL): ?>
    <div class="sample-container">
        <div class="sample-changed"></div>
        <div class="sample-text">：変更時に内容が変わった項目</div>
        <div class="sample-current"></div>
        <div class="sample-text">：現在の設定内容</div>
        <div class="sample-text">現在の表示件数：<?= 1 + count($historyList) ?>件</div>
    </div>
    <div id="detailArea_loadMeisai">
        <!--suppress HtmlUnknownAttribute : 履歴見出し固定の為 -->
        <table id="detailTable_loadMeisai" class="detail-table" _fixedhead="<?= $fixedHead; ?>">
            <thead>
            <tr>
                <td class="changed-date" rowspan="<?= $rowspan ?>">変更日付</td>
                <td class="changed-user" rowspan="<?= $rowspan ?>">変更ユーザ</td>
                <?php foreach ($categorizedColumnList as $key => $list): ?>
                    <?php if ($list[0]['ｶﾃｺﾞﾘｰ名称']): ?>
                        <td colspan="<?= count($list) ?>"><?= h($list[0]['ｶﾃｺﾞﾘｰ名称']) ?></td>
                    <?php else: ?>
                        <?php foreach ($list as $item): ?>
                            <td rowspan="<?= $rowspan ?>"><?= h($item['表示用項目名']) ?></td>
                        <?php endforeach; ?>
                    <?php endif; ?>
                <?php endforeach; ?>
            </tr>
            <tr>
                <?php foreach ($categorizedColumnList as $key => $list): ?>
                    <?php if ($list[0]['ｶﾃｺﾞﾘｰ名称']): ?>
                        <?php foreach ($list as $item): ?>
                            <td rowspan="<?= $rowspan ?>"><?= h($item['表示用項目名']) ?></td>
                        <?php endforeach; ?>
                    <?php endif; ?>
                <?php endforeach; ?>
            </tr>
            </thead>
            <tbody>
            <tr class="current">
                <td class="changed-date"><?= h($currentData['更新日付']) ?></td>
                <td class="changed-user"><?= h($currentData['ﾕｰｻﾞID']) ?></td>
                <?php foreach ($categorizedColumnList as $list): ?>
                    <?php foreach ($list as $item): ?>
                        <?php
                        $cellId = "history_current_col_{$item['項目連番']}";
                        switch ($item['非公開フラグ']) {
                            case 1:
                                $cellClass = 'private';
                                $cellText = '非公開';
                                break;
                            case 2:
                                $cellClass = 'private2';
                                $cellText = '';
                                break;
                            default:
                                $cellClass = "cell-type-{$item['型区分']}";
                                $cellText = h($currentData["col_{$item['項目連番']}"]);
                                break;
                        }
                        ?>
                        <td id="<?= $cellId ?>" class="<?= $cellClass ?>"><?= $cellText ?></td>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </tr>
            <?php foreach ($historyList as $key => $history): ?>
                <tr id="historyRow_<?= $key ?>" data-key="<?= $key ?>" data-date="<?= $history['変更日付'] ?>" data-user="<?= $history['ﾕｰｻﾞID'] ?>"
                    class="history-row-loading">
                    <td class="changed-date"><?= h($history['変更日付']) ?></td>
                    <td class="changed-user"><?= h($history['ﾕｰｻﾞID']) ?></td>
                    <?php foreach ($categorizedColumnList as $list): ?>
                        <?php foreach ($list as $item): ?>
                            <?php
                            $cellId = "history_{$key}_col_{$item['項目連番']}";
                            switch ($item['非公開フラグ']) {
                                case 1:
                                    $cellClass = 'private';
                                    $cellText = '非公開';
                                    break;
                                case 2:
                                    $cellClass = 'private2';
                                    $cellText = '';
                                    break;
                                default:
                                    $cellClass = "cell-type-{$item['型区分']}";
                                    $cellText = $this->AspitFood->loadingWaitIcon();
                                    break;
                            }
                            ?>
                            <td id="<?= $cellId ?>" class="<?= $cellClass ?> loading"><?= $cellText ?></td>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="sample-container">
        <div class="sample-changed"></div>
        <div class="sample-text">：変更時に内容が変わった項目</div>
        <div class="sample-current"></div>
        <div class="sample-text">：現在の設定内容</div>
        <div class="sample-text">現在の表示件数：<?= count($historyList) ?>件</div>
    </div>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <input type="hidden" name="dataType" value="<?= $requestData['dataType'] ?>">
    <input type="hidden" name="comCode" value="<?= $requestData['comCode'] ?>">
    <input type="hidden" name="makerCode" value="<?= $requestData['makerCode'] ?>">
    <input type="hidden" name="makerPrivateCode" value="<?= $requestData['makerPrivateCode'] ?>">
    <input type="hidden" name="commonItemCode" value="<?= $requestData['commonItemCode'] ?>">
    <input type="hidden" name="masterIdCode" value="<?= $requestData['masterIdCode'] ?>">
    <input type="hidden" name="itfCode" value="<?= $requestData['itfCode'] ?>">
    <input type="hidden" name="uchiwakeCode" value="<?= $requestData['uchiwakeCode'] ?>">
    <input type="hidden" name="imageKubun" value="<?= $requestData['imageKubun'] ?>">
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

