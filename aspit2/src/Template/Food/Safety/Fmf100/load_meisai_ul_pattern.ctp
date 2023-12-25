<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「商品情報条件設定」のULパターン明細のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $meisaiData
 * @version  Rev 23.9.26  V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 */
?>

<?php if (count($meisaiData) > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="detailArea_loadMeisaiUlPattern">
        <table id="detailTable_loadMeisaiUlPattern" class="detail-table">
            <thead>
            <tr>
                <td class="patternName">パターン名</td>
                <td class="control">操作</td>
            </tr>
            </thead>
            <tbody>

            <?php foreach ($meisaiData as $key => $row): ?>
                <?php if ($key === 0): ?>
                    <tr>
                        <th colspan="2" class="light-color">自社登録パターン</th>
                    </tr>
                <?php endif; ?>
                <?php if ((h($row['企業区分'] !== "0") && h($row['企業CD'] !== "0"))): ?>
                    <tr>
                        <td class="patternName">
                            <span><?= h($row['パターン名']) ?></span>
                        </td>
                        <td class="control center">
                            <?php if ($this->getAspitSession()->logonUserId() === h($row['ユーザID'])): ?>
                                <div class="text-button normal-button modifyPattern" data-id="<?= h($row['パターンID']) ?>" data-action="modify">編集
                                </div>
                                <div class="text-button normal-button duplicatePattern" data-id="<?= h($row['パターンID']) ?>" data-action="duplicate">
                                    複写
                                </div>
                                <div class="text-button normal-button deletePattern" data-id="<?= h($row['パターンID']) ?>">削除</div>
                            <?php else: ?>
                                <div class="text-button normal-button duplicatePattern" data-id="<?= h($row['パターンID']) ?>" data-action="duplicate">複写
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php if (h($row['企業区分'] === "0") && h($row['企業CD'] === "0")): ?>
                    <tr>
                        <th colspan="2" class="light-color">ASPIT標準パターン</th>
                    </tr>
                    <tr>
                        <td class="patternName">
                            <span><?= h($row['パターン名']) ?></span>
                        </td>
                        <td class="control center">
                            <div class="text-button normal-button duplicatePattern" data-id="<?= h($row['パターンID']) ?>" data-action="duplicate">
                                複写
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <?php
    /**
     * meisaiFormに含まれる名称かどうか判定
     *
     * @param string $name 名称
     * @return bool meisaiFormに含まれる名称の場合true
     */
    $includeFormName = function (string $name) {
        $nameList = ['page', 'limit', 'aspitDummy', 'key', 'detailCount'];
        if (in_array($name, $nameList)) {
            return true;
        }
        $prefixList = ['code_', 'name_', 'kubun_', 'amount_', 'rate_', 'fileName_', 'deleteFlag_'];
        foreach ($prefixList as $prefix) {
            if (strpos($name, $prefix) === 0) {
                return true;
            }
        }
        return false;
    };
    ?>
    <?php foreach ($requestData as $name => $value): ?>
        <?php if (!$includeFormName($name)): ?>
            <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
        <?php endif; ?>
    <?php endforeach; ?>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisaiUlPattern" value="<?= h($resultCode) ?>"/>

