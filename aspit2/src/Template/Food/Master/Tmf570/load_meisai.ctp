<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「店舗メニューマスタ」のﾒﾆｭｰ明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 24.1.31  V2A9-514 メニューマスタ内における「レシピ原価反映」の改修（s-1209） 新規作成 by 山下
 * @version  Rev 24.6.28  V2A9-492 メニューマスタ画面統合と原価小数点対応（s-1223） by 伊藤
 */

$fixedHead = 'rows: 1; cols: 2; body-header-id:commandContainer; box-shadow:0 0 0 0;';
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea_loadMeisai" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_'); ?>
    </div>
    <div id="detailArea_loadMeisai">
        <!--suppress HtmlUnknownAttribute : ヘッダ固定の為 -->
        <table id="detailTable_loadMeisai" class="detail-table" _fixedhead="<?= $fixedHead; ?>">
            <thead>
            <tr>
                <td class="menu-code">メニューコード</td>
                <td class="menu-name">メニュー名称</td>
                <td class="sale-channel">販売チャネル</td>
                <td class="packing-material-fee">包材代</td>
                <td class="end-date">終了日</td>
                <td class="start-date">開始日</td>
                <td class="menu-bumon-name">メニュー部門名称</td>
                <td class="hacchu-lead-time">発注リードタイム</td>
                <td class="baika">売価</td>
                <td class="genka">原価</td>
                <td class="genka-rate">原価率</td>
                <td class="tax-kubun">消費税区分</td>
                <td class="tax-rate-kubun">消費税率区分</td>
                <td class="start-date-new">新開始日</td>
                <td class="menu-name-new">新メニュー名称</td>
                <td class="menu-bumon-name-new">新メニュー部門名称</td>
                <td class="hacchu-lead-time-new">新発注リードタイム</td>
                <td class="baika-new">新売価</td>
                <td class="genka-new">新原価</td>
                <td class="genka-rate-new">新原価率</td>
                <td class="tax-kubun-new">新消費税区分</td>
                <td class="tax-rate-kubun-new">新消費税率区分</td>
            </tr>
            </thead>
            <tbody>
            <?php
            $groupList = array_reduce($pagingData->data, function (array $carry, array $row) {
                if (!array_key_exists($row['店舗CD'], $carry)) {
                    $carry[$row['店舗CD']] = [];
                }
                $carry[$row['店舗CD']][] = $row;
                return $carry;
            }, []);
            ?>
            <?php foreach ($groupList as $groupRow): ?>
                <tr class="tenpo-row">
                    <td class="tenpo-name"><?= h($groupRow[0]['店舗名称']); ?></td>
                    <?php foreach (range(1, 21) as $idx): ?>
                        <td class="blank"></td>
                    <?php endforeach; ?>
                </tr>
                <?php foreach ($groupRow as $row): ?>
                    <tr>
                        <td class="menu-code">
                            <span class="link-text"
                                  data-menu-cd="<?= h($row['ﾒﾆｭｰCD']); ?>"
                                  data-gyotai-cd="<?= h($row['業態CD']); ?>"
                                  data-tenpo-cd="<?= h($row['店舗CD']); ?>"
                                  data-menu-bumon-cd="<?= h($row['ﾒﾆｭｰ部門CD']); ?>"><?= h($row['ﾒﾆｭｰCD']); ?></span>
                        </td>
                        <td class="menu-name">
                            <span class="link-text"
                                  data-menu-cd="<?= h($row['ﾒﾆｭｰCD']); ?>"
                                  data-gyotai-cd="<?= h($row['業態CD']); ?>"
                                  data-tenpo-cd="<?= h($row['店舗CD']); ?>"
                                  data-menu-bumon-cd="<?= h($row['ﾒﾆｭｰ部門CD']); ?>"><?= h($row['ﾒﾆｭｰ名称']); ?></span>
                        </td>
                        <td class="sale-channel">
                            <?= h($row['販売チャネルCD']) ?>
                        </td>
                        <td class="packing-material-fee">
                            <?= number_format($row['包材代']) ?>
                        </td>
                        <td class="end-date">
                            <?= h($row['終了日']) ?>
                        </td>
                        <td class="start-date">
                            <?= h($row['予約日']) ?>
                        </td>
                        <td class="menu-bumon-name">
                            <?= h($row['メニュー部門名称']) ?>
                        </td>
                        <td class="hacchu-lead-time">
                            <?= h($row['発注ﾘｰﾄﾞﾀｲﾑ']) ?>
                        </td>
                        <td class="baika">
                            <?= number_format($row['売価']) ?>
                        </td>
                        <td class="genka">
                            <?php if ($row['ﾒﾆｭｰ原価小数入力ﾌﾗｸﾞ'] == 1): ?>
                                <?= number_format($row['原価'], 2, null, ',') ?>
                            <?php else: ?>
                                <?= number_format($row['原価']) ?>
                            <?php endif; ?>
                        </td>
                        <td class="genka-rate">
                            <?= h($row['原価率']) ?>
                        </td>
                        <td class="tax-kubun">
                            <?= h($row['消費税区分']) ?>
                        </td>
                        <td class="tax-rate-kubun">
                            <?= h($row['消費税率区分']) ?>
                        </td>
                        <td class="start-date-new">
                            <?= h($row['新予約日']) ?>
                        </td>
                        <td class="menu-name-new">
                            <?= h($row['新ﾒﾆｭｰ名称']) ?>
                        </td>
                        <td class="menu-bumon-name-new">
                            <?= h($row['新メニュー部門名称']) ?>
                        </td>
                        <td class="hacchu-lead-time-new">
                            <?= h($row['新発注ﾘｰﾄﾞﾀｲﾑ']) ?>
                        </td>
                        <td class="baika-new">
                            <?= $row['新売価'] ? number_format($row['新売価']) : h($row['新売価']) ?>
                        </td>
                        <td class="genka-new">
                            <?php if ($row['新原価']): ?>
                                <?php if ($row['ﾒﾆｭｰ原価小数入力ﾌﾗｸﾞ'] == 1): ?>
                                    <?= number_format($row['新原価'], 2, null, ',') ?>
                                <?php else: ?>
                                    <?= number_format($row['新原価']) ?>
                                <?php endif; ?>
                            <?php else: ?>
                                <?= h($row['新原価']) ?>
                            <?php endif; ?>
                        </td>
                        <td class="genka-rate-new">
                            <?= h($row['新原価率']) ?>
                        </td>
                        <td class="tax-kubun-new">
                            <?= h($row['新消費税区分']) ?>
                        </td>
                        <td class="tax-rate-kubun-new">
                            <?= h($row['新消費税率区分']) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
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
            <?php if (($name === 'menuBunrui_1') || ($name === 'menuBunrui_2')): ?>
                <?php foreach ($value as $menuBunruiValue): ?>
                    <input type="hidden" name="<?= h($name) ?>[]" value="<?= h($menuBunruiValue) ?>"/>
                <?php endforeach; ?>
            <?php else: ?>
                <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
            <?php endif; ?>
        <?php endif; ?>
    <?php endforeach; ?>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

