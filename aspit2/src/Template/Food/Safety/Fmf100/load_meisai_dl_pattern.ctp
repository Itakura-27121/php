<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「商品情報条件設定」のDLパターン明細のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $meisaiData
 * @var array         $defaultPatternData
 * @version  Rev 23.9.26  V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 * @version  Rev 25.3.12  V2A9-1156 食の安心情報サービス機能拡張の件（s-1371） by 川村
 */
?>

<?php if (count($meisaiData) > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="detailArea_loadMeisaiDlPattern">
        <table id="detailTable_loadMeisaiDlPattern" class="detail-table">
            <thead>
            <tr>
                <td class="patternName">パターン名</td>
                <td class="control">操作</td>
                <td class="fileType">ファイル<br>形式</td>
                <td class="outputType">出力<br>形式</td>
                <td class="itemName">項目名<br>出力</td>
                <td class="shohin">商品情報</td>
                <td class="itf">ITF情報</td>
                <td class="uchiwake">内訳情報</td>
                <td class="image">画像添付<br>ファイル情報</td>
                <td class="imageOutputPattern">画像ファイル名<br>出力パターン</td>
                <td class="shokuzai">食材情報</td>
                <td class="enabledUpload">UL可能</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($meisaiData as $key => $row): ?>
                <tr>
                    <td class="patternName">
                        <span><?= h($row['パターン名']) ?></span>
                    </td>
                    <td class="control table-cell-center">
                        <div class="button-container">
                            <?php if ($this->getAspitSession()->logonUserId() === h($row['ユーザID'])): ?>
                                <div class="text-button normal-button modifyPattern" data-id="<?= h($row['パターンID']) ?>" data-action="modify">
                                    編集
                                </div>
                            <?php endif; ?>
                            <div class="text-button normal-button duplicatePattern" data-id="<?= h($row['パターンID']) ?>" data-action="duplicate">
                                複写
                            </div>
                            <?php if ($this->getAspitSession()->logonUserId() === h($row['ユーザID'])): ?>
                                <div class="text-button normal-button deletePattern" data-id="<?= h($row['パターンID']) ?>">
                                    削除
                                </div>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="fileType table-cell-center">
                        <span><?= h($row['ファイル形式']) ?></span>
                    </td>
                    <td class="outputType table-cell-center">
                        <span><?= h($row['出力形式']) ?></span>
                    </td>
                    <td class="itemName table-cell-center">
                        <span><?= h($row['項目名出力']) ?></span>
                    </td>
                    <td class="shohin">
                        <span><?= h($row['商品情報']) ?></span>
                    </td>
                    <td class="itf">
                        <span><?= h($row['ITF情報']) ?></span>
                    </td>
                    <td class="uchiwake">
                        <span><?= h($row['内訳情報']) ?></span>
                    </td>
                    <td class="image">
                        <span><?= h($row['画像添付ファイル情報']) ?></span>
                    </td>
                    <td class="imageOutputPattern">
                        <span><?= h($row['画像ファイル名出力パターン']) ?></span>
                    </td>
                    <td class="shokuzai">
                        <span><?= h($row['食材情報ファイル名']) ?></span>
                    </td>
                    <td class="enabledUpload table-cell-center">
                        <span><?= h($row['UL可能真偽'] ? '〇' : '') ?></span>
                    </td>
                </tr>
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

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($meisaiData)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisaiDlPattern" value="<?= h($resultCode) ?>"/>

<?php /* ▼▼▼ ASPIT標準パターン ▼▼▼ */ ?>
<?php if (count($defaultPatternData) > 0): ?>
    <?php /* 明細件数０件でも表示する。テーブルのレイアウトは明細テーブルに倣う。 */ ?>
    <div id="defaultPatternArea_loadMeisaiDlPattern">
        <table id="defaultPatternTable_loadMeisaiDlPattern" class="detail-table">
            <thead>
            <tr>
                <td class="patternName table-cell-left">ASPIT標準パターン</td>
                <td class="control"></td>
                <td class="fileType"></td>
                <td class="outputType"></td>
                <td class="itemName"></td>
                <td class="shohin"></td>
                <td class="itf"></td>
                <td class="uchiwake"></td>
                <td class="image"></td>
                <td class="imageOutputPattern"></td>
                <td class="shokuzai"></td>
                <td class="enabledUpload"></td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($defaultPatternData as $key => $row): ?>
                <tr>
                    <td class="patternName">
                        <span><?= h($row['パターン名']) ?></span>
                    </td>
                    <td class="control table-cell-center">
                        <div class="button-container">
                            <div class="text-button normal-button duplicatePattern" data-id="<?= h($row['パターンID']) ?>" data-action="duplicate">
                                複写
                            </div>
                        </div>
                    </td>
                    <td class="fileType"></td>
                    <td class="outputType"></td>
                    <td class="itemName"></td>
                    <td class="shohin"></td>
                    <td class="itf"></td>
                    <td class="uchiwake"></td>
                    <td class="image"></td>
                    <td class="imageOutputPattern"></td>
                    <td class="shokuzai"></td>
                    <td class="enabledUpload"></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php /* ▲▲▲ ASPIT標準パターン ▲▲▲ */ ?>

