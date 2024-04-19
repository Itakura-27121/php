<?php
//インポート
use App\Common\Enum\UserType;
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「商品関連付けマスタ」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @var string        $titleKey
 * @var string        $createDateTime
 * @var string        $shokuzaiKbn
 * @version  Rev 23.9.26  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 中間
 */
?>

<?php if ($pagingData->total > 0): ?>
    <?php if ($this->getAspitSession()->workUserType() === UserType::SHIIRE): ?>
        <?= $shokuzaiKbn === "0" ? '<p><span class="rectangle">&nbsp;</span>：「企業依頼食材」：仕入先食材を登録してください。</p>' : '' ?>
    <?php endif; ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea_loadMeisai" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_', 'ページ内'); ?>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <?php if ($this->getAspitSession()->workUserType() === UserType::SHIIRE): ?>
                <?php /*仕入先ログイン*/ ?>
                <thead>
                <tr>
                    <td class="shokuzaiCode">仕入先食材コード</td>
                    <td class="shokuzaiName">仕入先食材名称</td>
                    <?php if ($shokuzaiKbn === "0"): ?>
                        <td class="kigyoName">企業名称</td>
                    <?php endif; ?>
                    <td class="select">選択</td>
                    <td class="shohinInfo">現関連商品情報</td>
                    <td class="relation">関連</td>
                    <?php if ($shokuzaiKbn === "0"): ?>
                        <td class="request">依頼</td>
                    <?php endif; ?>
                    <td class="delete">削除</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($pagingData->data as $key => $row): ?>
                    <?php if ($titleKey !== $row['業者食材CD'] . $row['業者食材名称'] and $row['新規ﾌﾗｸﾞ'] === "0"): ?>
                        <?php //タイトル行 ?>
                        <?php //タイトルキーをセットする ?>
                        <?php $titleKey = $row['業者食材CD'] . $row['業者食材名称'] ?>
                        <tr id="titleRow">
                            <td class="shokuzaiCode">
                                <span><?= h($row['業者食材CD']) ?></span>
                                <input type="hidden" name="key" value="<?= h($key) ?>"/>
                                <?= $this->AspitFood->hidden('shokuzaiCode', ['val' => $row['業者食材CD']]); ?>
                            </td>
                            <td class="shokuzaiName" <?= $shokuzaiKbn === "0" ? 'colspan="2"' : '' ?>>
                                <span><?= h($row['業者食材名称']) ?></span>
                                <?= $this->AspitFood->hidden('shokuzaiName', ['val' => $row['業者食材名称']]); ?>
                            </td>
                            <td class="select">
                                <?php if ($row['全企業選択ﾌﾗｸﾞ'] !== "9"): ?>
                                    <?= $this->AspitFood->checkbox('selectFlag', ['class' => 'select', 'checked' => $row['全企業選択ﾌﾗｸﾞ'], 'value' => $row['選択フラグ']]); ?>
                                <?php else: ?>
                                    <?= $this->AspitFood->checkbox('selectFlag', ['class' => 'select', 'disabled' => 'true', 'value' => $row['全企業選択ﾌﾗｸﾞ']]); ?>
                                <?php endif; ?>
                            </td>
                            <td class="shohinInfo">
                                <div class="text-button input-button normal-color-button">関連付け</div>
                            </td>
                            <td class="relation">
                                <?php if ($row['全企業メーカーコード']): ?>
                                    <span class="link-text name-link" id="codeLink<?= h($key) ?>">有</span>
                                <?php endif; ?>
                            </td>
                            <?= $shokuzaiKbn === "0" ? '<td class="request"></td>' : '' ?>
                            <td class="delete">
                                <?php if ($row['全企業メーカーコード']): ?>
                                    <div class="text-button input-button normal-color-button">削除</div>
                                <?php endif; ?>
                            </td>
                            <?= $this->AspitFood->hidden('kigyoCode', ['val' => 0]); ?>
                            <?php if ($row['全企業FDBFLG'] === "1"): ?>
                                <?= $this->AspitFood->hidden('shohinInfoGyoshaCode', ['val' => 0]); ?>
                            <?php else: ?>
                                <?= $this->AspitFood->hidden('shohinInfoGyoshaCode', ['val' => $this->getAspitSession()->workComCode()]); ?>
                            <?php endif; ?>
                            <?= $this->AspitFood->hidden('makerCode', ['val' => $row['全企業メーカーコード']]); ?>
                            <?= $this->AspitFood->hidden('makerPrivateCode', ['val' => $row['全企業メーカープライベートコード']]); ?>
                            <?= $this->AspitFood->hidden('janCode', ['val' => $row['全企業共通商品コード']]); ?>
                            <?= $this->AspitFood->hidden('fdbFlg', ['val' => $row['全企業FDBFLG']]); ?>
                            <?= $this->AspitFood->hidden('itfCode', ['val' => $row['全企業ITFコード']]); ?>
                            <?= $this->AspitFood->hidden('shiiresakiKigyoShokuzaiJanCode', ['val' => $row['業者企業食材JANCD']]); ?>
                            <?= $this->AspitFood->hidden('titleFlg', ['val' => true]); ?>
                            <?= $this->AspitFood->hidden('titleKey', ['val' => $titleKey]); ?>
                        </tr>
                    <?php endif; ?>

                    <?php //データ行 ?>
                    <?php if ($row['新規ﾌﾗｸﾞ'] === "0" and $shokuzaiKbn === "0"): ?>
                        <tr>
                            <td colspan="2">
                            </td>
                            <td class="kigyoName">
                                <span><?= h($row['企業名称']) ?></span>
                                <?= $this->AspitFood->hidden('kigyoName', ['val' => $row['企業名称']]); ?>
                                <?= $this->AspitFood->hidden('kigyoCode', ['val' => $row['企業CD']]); ?>
                            </td>
                            <td class="select">
                                <?= $this->AspitFood->checkbox('selectFlag', ['class' => 'select', 'checked' => $row['選択フラグ'], 'value' => $row['選択フラグ']]); ?>
                            </td>
                            <td class="shohinInfo">
                            </td>
                            <td class="relation">
                                <?php if ($row['メーカーコード']): ?>
                                    <span class="link-text name-link" id="codeLink<?= h($key) ?>">有</span>
                                <?php endif; ?>
                            </td>
                            <td class="request">
                                <?php if ($row['関連依頼']): ?>
                                    有
                                <?php endif; ?>
                            </td>
                            <td class="delete">
                                <?php if ($row['メーカーコード']): ?>
                                    <div class="text-button input-button normal-color-button">削除</div>
                                <?php endif; ?>
                            </td>
                            <?= $this->AspitFood->hidden('shokuzaiCode', ['val' => $row['業者食材CD']]); ?>
                            <?= $this->AspitFood->hidden('shokuzaiName', ['val' => $row['業者食材名称']]); ?>
                            <?php if ($row['FDBFLG'] === "1"): ?>
                                <?= $this->AspitFood->hidden('shohinInfoGyoshaCode', ['val' => 0]); ?>
                            <?php else: ?>
                                <?= $this->AspitFood->hidden('shohinInfoGyoshaCode', ['val' => $this->getAspitSession()->workComCode()]); ?>
                            <?php endif; ?>
                            <?= $this->AspitFood->hidden('makerCode', ['val' => $row['メーカーコード']]); ?>
                            <?= $this->AspitFood->hidden('makerPrivateCode', ['val' => $row['メーカープライベートコード']]); ?>
                            <?= $this->AspitFood->hidden('janCode', ['val' => $row['共通商品コード']]); ?>
                            <?= $this->AspitFood->hidden('fdbFlg', ['val' => $row['FDBFLG']]); ?>
                            <?= $this->AspitFood->hidden('itfCode', ['val' => $row['企業ITFコード']]); ?>
                            <?= $this->AspitFood->hidden('shiiresakiKigyoShokuzaiJanCode', ['val' => $row['業者企業食材JANCD']]); ?>
                            <?= $this->AspitFood->hidden('key', ['val' => $key]); ?>
                            <?= $this->AspitFood->hidden('titleFlg', ['val' => false]); ?>
                            <?= $this->AspitFood->hidden('titleKey', ['val' => $titleKey]); ?>
                        </tr>
                    <?php elseif ($row['新規ﾌﾗｸﾞ'] === "1"): ?>
                        <tr id="newDataRow">
                            <td class="shokuzaiCode">
                                <span><?= h($row['業者食材CD']) ?></span>
                                <input type="hidden" name="key" value="<?= h($key) ?>"/>
                                <?= $this->AspitFood->hidden('shokuzaiCode', ['val' => $row['業者食材CD']]); ?>
                            </td>
                            <td class="shokuzaiName">
                                <span><?= h($row['業者食材名称']) ?></span>
                                <?= $this->AspitFood->hidden('shokuzaiName', ['val' => $row['業者食材名称']]); ?>
                            </td>
                            <td class="kigyoName">
                                <span><?= h($row['企業名称']) ?></span>
                                <?= $this->AspitFood->hidden('kigyoName', ['val' => $row['企業名称']]); ?>
                                <?= $this->AspitFood->hidden('kigyoCode', ['val' => $row['企業CD']]); ?>
                            </td>
                            <td class="select">
                                <?= $this->AspitFood->checkbox('selectFlag', ['class' => 'select', 'checked' => $row['選択フラグ']]); ?>
                            </td>
                            <td class="shohinInfo">
                                <div class="text-button input-button normal-color-button">食材登録</div>
                            </td>
                            <td class="relation">
                                <?php if ($row['全企業メーカーコード']): ?>
                                    <span class="link-text name-link" id="codeLink<?= h($key) ?>">有</span>
                                <?php endif; ?>
                            </td>
                            <td class="request">
                                <?php if ($row['関連依頼']): ?>
                                    有
                                <?php endif; ?>
                            </td>
                            <td class="delete">
                            </td>
                            <?= $this->AspitFood->hidden('fdbFlg', ['val' => $row['FDBFLG']]); ?>
                        </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
                </tbody>
            <?php else: ?>
                <?php /*企業ログイン*/ ?>
                <thead>
                <tr>
                    <td class="shokuzaiCode">仕入先名称</td>
                    <td class="shokuzaiName">仕入先食材コード</td>
                    <td class="kigyoName">仕入先食材名称</td>
                    <td class="select">選択</td>
                    <td class="shohinInfo">現関連商品情報</td>
                    <td class="relation">関連</td>
                    <td class="delete">削除</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($pagingData->data as $key => $row): ?>
                    <?php if ($titleKey !== $row['企業食材CD'] . $row['企業食材名称']): ?>
                        <?php //タイトル行 ?>
                        <?php //タイトルキーをセットする ?>
                        <?php $titleKey = $row['企業食材CD'] . $row['企業食材名称'] ?>
                        <tr id="titleRow">
                            <td class="kigyoShokuzai" colspan="7">
                                <span><?= '<<企業食材>>  ' . h($row['企業食材CD']) . ' ： ' . h($row['企業食材名称']) ?></span>
                                <?= $this->AspitFood->hidden('shokuzaiCode', ['val' => $row['企業食材CD']]); ?>
                            </td>
                        </tr>
                    <?php endif; ?>

                    <?php //データ行 ?>
                    <tr>
                        <td class="shiiresakiName">
                            <span><?= h($row['業者名称']) ?></span>
                            <?= $this->AspitFood->hidden('kigyoName', ['val' => $row['業者名称']]); ?>
                            <?= $this->AspitFood->hidden('kigyoCode', ['val' => $row['業者CD']]); ?>
                        </td>
                        <td class="shokuzaiCode">
                            <span><?= h($row['業者食材CD']) ?></span>
                            <?= $this->AspitFood->hidden('shokuzaiCode', ['val' => $row['業者食材CD']]); ?>
                        </td>
                        <td class="shokuzaiName">
                            <span><?= h($row['業者食材名称']) ?></span>
                            <?= $this->AspitFood->hidden('shokuzaiName', ['val' => $row['業者食材名称']]); ?>
                        </td>
                        <td class="select">
                            <?= $this->AspitFood->checkbox('selectFlag', ['class' => 'select', 'checked' => $row['選択フラグ'], 'value' => $row['選択フラグ']]); ?>
                        </td>
                        <td class="shohinInfo">
                            <div class="text-button input-button normal-color-button">関連付け</div>
                        </td>
                        <td class="relation">
                            <?php if ($row['メーカーコード']): ?>
                                <span class="link-text name-link" id="codeLink<?= h($key) ?>">有</span>
                            <?php endif; ?>
                        </td>
                        <td class="delete">
                            <?php if ($row['企業関連ﾌﾗｸﾞ'] === "1"): ?>
                                <div class="text-button input-button normal-color-button">削除</div>
                            <?php endif; ?>
                        </td>
                        <?= $this->AspitFood->hidden('makerCode', ['val' => $row['メーカーコード']]); ?>
                        <?= $this->AspitFood->hidden('makerPrivateCode', ['val' => $row['メーカープライベートコード']]); ?>
                        <?= $this->AspitFood->hidden('janCode', ['val' => $row['共通商品コード']]); ?>
                        <?= $this->AspitFood->hidden('itfCode', ['val' => $row['ITFコード']]); ?>
                        <?= $this->AspitFood->hidden('fdbFlg', ['val' => $row['FDBFLG']]); ?>
                        <?= $this->AspitFood->hidden('tblFlg', ['val' => $row['企業登録商品フラグ']]); ?>
                        <?= $this->AspitFood->hidden('shohinInfoGyoshaCode', ['val' => $row['商品情報業者CD']]); ?>
                        <?= $this->AspitFood->hidden('shiiresakiKigyoShokuzaiJanCode', ['val' => $row['業者企業食材JANCD']]); ?>
                        <?= $this->AspitFood->hidden('key', ['val' => $key]); ?>
                        <?= $this->AspitFood->hidden('titleKey', ['val' => $titleKey]); ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            <?php endif; ?>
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
        $nameList = ['page', 'limit', 'shokuzaiCode', 'shokuzaiName', 'kigyoName', 'kigyoCode', 'selectFlag', 'fdbFlg', 'itfCode'];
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

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>
<input type="hidden" id="createDateTime_shohinRequest" value="">

