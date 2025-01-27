<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「店舗価格マスタ」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 24.5.24  V2A9-984 店舗価格マスタの機能追加（s-1291） 新規作成 by 川上
 */
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="meisai_note">※「適用後単価」は目安です。食材設定によっては、実際の単価と異なる場合があります。</div>
    <div id="paginationArea_loadMeisai" class="flexbox-flex-start">
        <div class="flexbox-space-between width-full">
            <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_'); ?>
        </div>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td rowspan="2" class="settingTani">
                    <span class="description">
                    設定<br>単位
                    <input type="hidden" class="id" value="description_settingTani">
                </span>
                </td>
                <td rowspan="2" class="code">コード</td>
                <td rowspan="2" class="name">名称【規格】</td>
                <?php if ($requestData['kensakuDisplay_shokuzai']): /* 検索表示指定で 食材 選択時　*/ ?>
                    <td colspan="3" class="shokuzaiMaster">食材マスタ情報</td>
                <?php endif; ?>
                <td colspan="3" class="currentData">店舗価格情報</td>
                <td colspan="4" class="newData">新店舗価格情報</td>
            </tr>
            <tr>
                <?php if ($requestData['kensakuDisplay_shokuzai']): /* 検索表示指定で 食材 選択時　*/ ?>
                    <td class="masterTanka">マスタ単価</td>
                    <td class="tankaStartDate_new">新単価開始日</td>
                    <td class="masterTanka_new">新マスタ単価</td>
                <?php endif; ?>
                <td class="settingKubun">設定区分</td>
                <td class="priceSetting">価格設定</td>
                <td class="appliedTanka">適用後単価</td>
                <td class="applyStartDate_new">適用開始日</td>
                <td class="settingKubun_new">設定区分</td>
                <td class="priceSetting_new">価格設定</td>
                <td class="appliedTanka_new">適用後単価</td>
            </tr>
            </thead>
            <tbody>
            <?php
            $headerFcOwnerCd = "";
            $headerTenpoCd = "";
            $headerShiireCd = "";
            $headerDaibunruiCd = "";
            foreach ($pagingData->data as $key => $row): ?>
                <?php /* ▼▼▼ ここから 上位設定が非表示の時に行を作る */ ?>
                <?php
                if ($requestData['priceSettingTani'] < '3') { /* 検索表示指定で FC/FC+仕入先 選択時　*/
                    if ($row['単位NO'] === '1') {
                        $headerFcOwnerCd = $row['FCｵｰﾅｰ企業CD'];
                    } else if ($row['単位NO'] > '1') {
                        if ($headerFcOwnerCd !== $row['FCｵｰﾅｰ企業CD']) {
                            ?>
                            <tr class="cell_field_fcOwner_tenpo">
                                <td class="settingTani cell_field">
                                    FCｵｰﾅｰ
                                </td>
                                <td class="code">
                                    <?= h($row['FCｵｰﾅｰ企業CD']) ?>
                                </td>
                                <td class="name">
                                    <?= h($row['FC_店舗名']) ?>
                                </td>
                                <?php if ($requestData['kensakuDisplay_shokuzai']): /* 検索表示指定で 食材 選択時　*/ ?>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                <?php endif; ?>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                            </tr>
                            <?php
                            $headerFcOwnerCd = $row['FCｵｰﾅｰ企業CD'];
                        }
                    }
                } else {
                    ?>
                    <?php
                    if ($row['単位NO'] === '2') {
                        $headerTenpoCd = $row['店舗CD'];
                    } else if ($row['単位NO'] > '2') {
                        if ($headerTenpoCd !== $row['店舗CD']) {
                            ?>
                            <tr class="cell_field_fcOwner_tenpo">
                                <td class="settingTani cell_field">
                                    店舗
                                </td>
                                <td class="code">
                                    <?= h($row['店舗CD']) ?>
                                </td>
                                <td class="name">
                                    <?= h($row['FC_店舗名']) ?>
                                </td>
                                <?php if ($requestData['kensakuDisplay_shokuzai']): /* 検索表示指定で 食材 選択時　*/ ?>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                <?php endif; ?>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                            </tr>
                            <?php
                            $headerTenpoCd = $row['店舗CD'];
                        }
                    }
                } ?>
                <?php
                if ($requestData['priceSettingTani'] === '2' || $requestData['priceSettingTani'] === '4') { /* 検索表示指定で FC/FC+仕入先 選択時　*/
                    if ($row['単位NO'] === '3') {
                        $headerShiireCd = $row['仕入先CD'];
                    } else if ($row['単位NO'] > '3') {
                        if ($headerShiireCd !== $row['仕入先CD']) {
                            ?>
                            <tr class="cell_field_shiiresaki">
                                <td class="settingTani cell_field">
                                    仕入先
                                </td>
                                <td class="code">
                                    <?= h($row['仕入先CD']) ?>
                                </td>
                                <td class="name">
                                    <?= h($row['仕入先略称']) ?>
                                </td>
                                <?php if ($requestData['kensakuDisplay_shokuzai']): /* 検索表示指定で 食材 選択時　*/ ?>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                <?php endif; ?>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                            </tr>
                            <?php
                            $headerShiireCd = $row['仕入先CD'];
                        }
                    }
                } ?>
                <?php
                if ($requestData['kensakuDisplay_daibunrui']): /* 検索表示指定で 大分類 選択時　*/
                    if ($row['単位NO'] === '4') {
                        $headerDaibunruiCd = $row['大分類CD'];
                    } else if ($row['単位NO'] > '4') {
                        if ($headerDaibunruiCd !== $row['大分類CD']) {
                            ?>
                            <tr class="cell_field_daibunrui">
                                <td class="settingTani cell_field">
                                    大分類
                                </td>
                                <td class="code">
                                    <?= h($row['大分類CD']) ?>
                                </td>
                                <td class="name">
                                    <?= h($row['大分類名称']) ?>
                                </td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                            </tr>
                            <?php
                            $headerDaibunruiCd = $row['大分類CD'];
                        }
                    }
                endif; ?>
                <?php /* ▲▲▲ ここまで 上位設定が非表示の時に行を作る */ ?>
                <?php /* ▼▼▼ 単位設定によって背景色を変える */
                $cell_field_class = '';
                switch ($row['単位NO']) {
                    case '1': /* FCｵｰﾅｰ */
                    case '2': /* FCｵｰﾅｰ */
                        $cell_field_class = 'cell_field_fcOwner_tenpo';
                        break;
                    case '3': /* 仕入先 */
                        $cell_field_class = 'cell_field_shiiresaki';
                        break;
                    case '4': /* 大分類 */
                        $cell_field_class = 'cell_field_daibunrui';
                        break;
                } ?>
                <tr class="<?= $cell_field_class ?>">
                    <td class="settingTani cell_field">
                        <?php switch ($row['単位NO']) {
                            case '1': /* FCｵｰﾅｰ */ ?>
                                <span>FCｵｰﾅｰ</span>
                                <?php break;
                            case '2': /* 店舗 */ ?>
                                <span>店舗</span>
                                <?php break;
                            case '3': /* 仕入先 */ ?>
                                <span>仕入先</span>
                                <?php break;
                            case '4': /* 大分類 */ ?>
                                <span>大分類</span>
                                <?php break;
                            case '5': /* 食材 */ ?>
                                <span>食材</span>
                                <?php break;
                        }
                        ?>
                        <input type="hidden" name="key" value="<?= h($key) ?>"/>
                        <?= $this->AspitFood->hidden('settingTani_' . $key, ['val' => $row['単位NO']]); ?>
                    </td>
                    <td class="code">
                        <?php switch ($row['単位NO']) {
                            case '1': /* FCｵｰﾅｰ */
                                ?>
                                <span class="link-text link-loadLayerInsert"
                                      data-price-setting-tani="<?= h($requestData['priceSettingTani']) ?>"
                                      data-tani-code="<?= h($row['単位NO']) ?>"
                                      data-fc-owner-code="<?= h($row['FCｵｰﾅｰ企業CD']) ?>"
                                      data-name="<?= h($row['名称']) ?>"
                                      data-fc-tenpo-name="<?= h($row['FC_店舗名']) ?>"
                                      data-shiiresaki-name="<?= h($row['仕入先略称']) ?>"
                                ><?= h($row['FCｵｰﾅｰ企業CD']) ?></span>
                                <?= $this->AspitFood->hidden('code_' . $key, ['val' => $row['FCｵｰﾅｰ企業CD']]); ?>
                                <?php break;
                            case '2': /* 店舗 */
                                ?>
                                <span class="link-text link-loadLayerInsert"
                                      data-price-setting-tani="<?= h($requestData['priceSettingTani']) ?>"
                                      data-tani-code="<?= h($row['単位NO']) ?>"
                                      data-tenpo-code="<?= h($row['店舗CD']) ?>"
                                      data-name="<?= h($row['名称']) ?>"
                                      data-fc-tenpo-name="<?= h($row['FC_店舗名']) ?>"
                                      data-shiiresaki-name="<?= h($row['仕入先略称']) ?>"
                                ><?= h($row['店舗CD']) ?></span>
                                <?= $this->AspitFood->hidden('code_' . $key, ['val' => $row['店舗CD']]); ?>
                                <?php break;
                            case '3': /* 仕入先 */
                                ?>
                                <span class="link-text link-loadLayerInsert"
                                      data-price-setting-tani="<?= h($requestData['priceSettingTani']) ?>"
                                      data-tani-code="<?= h($row['単位NO']) ?>"
                                      data-tenpo-code="<?= h($row['店舗CD']) ?>"
                                      data-fc-owner-code="<?= h($row['FCｵｰﾅｰ企業CD']) ?>"
                                      data-shiiresaki-code="<?= h($row['仕入先CD']) ?>"
                                      data-name="<?= h($row['名称']) ?>"
                                      data-fc-tenpo-name="<?= h($row['FC_店舗名']) ?>"
                                      data-shiiresaki-name="<?= h($row['仕入先略称']) ?>"
                                ><?= h($row['仕入先CD']) ?></span>
                                <?= $this->AspitFood->hidden('code_' . $key, ['val' => $row['仕入先CD']]); ?>
                                <?php break;
                            case '4': /* 大分類 */
                                ?>
                                <span class="link-text link-loadLayerInsert"
                                      data-price-setting-tani="<?= h($requestData['priceSettingTani']) ?>"
                                      data-tani-code="<?= h($row['単位NO']) ?>"
                                      data-tenpo-code="<?= h($row['店舗CD']) ?>"
                                      data-fc-owner-code="<?= h($row['FCｵｰﾅｰ企業CD']) ?>"
                                      data-shiiresaki-code="<?= h($row['仕入先CD']) ?>"
                                      data-daibunrui-code="<?= h($row['大分類CD']) ?>"
                                      data-name="<?= h($row['名称']) ?>"
                                      data-fc-tenpo-name="<?= h($row['FC_店舗名']) ?>"
                                      data-shiiresaki-name="<?= h($row['仕入先略称']) ?>"
                                ><?= h($row['大分類CD']) ?></span>
                                <?= $this->AspitFood->hidden('code_' . $key, ['val' => $row['大分類CD']]); ?>
                                <?php break;
                            case '5': /* 食材 */
                                ?>
                                <span class="link-text link-loadLayerInsert"
                                      data-price-setting-tani="<?= h($requestData['priceSettingTani']) ?>"
                                      data-tani-code="<?= h($row['単位NO']) ?>"
                                      data-tenpo-code="<?= h($row['店舗CD']) ?>"
                                      data-fc-owner-code="<?= h($row['FCｵｰﾅｰ企業CD']) ?>"
                                      data-shiiresaki-code="<?= h($row['仕入先CD']) ?>"
                                      data-shokuzai-code="<?= h($row['企業食材CD']) ?>"
                                      data-name="<?= h($row['名称']) ?>"
                                      data-fc-tenpo-name="<?= h($row['FC_店舗名']) ?>"
                                      data-shiiresaki-name="<?= h($row['仕入先略称']) ?>"
                                      data-handing-start="<?= h($row['取扱開始日']) ?>"
                                ><?= h($row['企業食材CD']) ?></span>
                                <?= $this->AspitFood->hidden('code_' . $key, ['val' => $row['企業食材CD']]); ?>
                                <?php break;
                        }
                        ?>
                    </td>
                    <td class="name">
                        <?php switch ($row['単位NO']) {
                            case '1': /* FCｵｰﾅｰ */
                                ?>
                                <span class="link-text link-loadLayerInsert"
                                      data-price-setting-tani="<?= h($requestData['priceSettingTani']) ?>"
                                      data-tani-code="<?= h($row['単位NO']) ?>"
                                      data-fc-owner-code="<?= h($row['FCｵｰﾅｰ企業CD']) ?>"
                                      data-name="<?= h($row['名称']) ?>"
                                      data-fc-tenpo-name="<?= h($row['FC_店舗名']) ?>"
                                      data-shiiresaki-name="<?= h($row['仕入先略称']) ?>"
                                ><?= h($row['名称']) ?>
                                    <?php if ($row['規格']): ?>【<?= h($row['規格']) ?>】<?php endif; ?>
                        </span>
                                <?= $this->AspitFood->hidden('name_' . $key, ['val' => $row['名称']]); ?>
                                <?php break;
                            case '2': /* 店舗 */
                                ?>
                                <span class="link-text link-loadLayerInsert"
                                      data-price-setting-tani="<?= h($requestData['priceSettingTani']) ?>"
                                      data-tani-code="<?= h($row['単位NO']) ?>"
                                      data-tenpo-code="<?= h($row['店舗CD']) ?>"
                                      data-name="<?= h($row['名称']) ?>"
                                      data-fc-tenpo-name="<?= h($row['FC_店舗名']) ?>"
                                      data-shiiresaki-name="<?= h($row['仕入先略称']) ?>"
                                ><?= h($row['名称']) ?>
                                    <?php if ($row['規格']): ?>【<?= h($row['規格']) ?>】<?php endif; ?>
                        </span>
                                <?= $this->AspitFood->hidden('name_' . $key, ['val' => $row['名称']]); ?>
                                <?php break;
                            case '3': /* 仕入先 */
                                ?>
                                <span class="link-text link-loadLayerInsert"
                                      data-price-setting-tani="<?= h($requestData['priceSettingTani']) ?>"
                                      data-tani-code="<?= h($row['単位NO']) ?>"
                                      data-tenpo-code="<?= h($row['店舗CD']) ?>"
                                      data-fc-owner-code="<?= h($row['FCｵｰﾅｰ企業CD']) ?>"
                                      data-shiiresaki-code="<?= h($row['仕入先CD']) ?>"
                                      data-name="<?= h($row['名称']) ?>"
                                      data-fc-tenpo-name="<?= h($row['FC_店舗名']) ?>"
                                      data-shiiresaki-name="<?= h($row['仕入先略称']) ?>"
                                ><?= h($row['名称']) ?>
                                    <?php if ($row['規格']): ?>【<?= h($row['規格']) ?>】<?php endif; ?>
                        </span>
                                <?= $this->AspitFood->hidden('name_' . $key, ['val' => $row['名称']]); ?>
                                <?php break;
                            case '4': /* 大分類 */
                                ?>
                                <span class="link-text link-loadLayerInsert"
                                      data-price-setting-tani="<?= h($requestData['priceSettingTani']) ?>"
                                      data-tani-code="<?= h($row['単位NO']) ?>"
                                      data-tenpo-code="<?= h($row['店舗CD']) ?>"
                                      data-fc-owner-code="<?= h($row['FCｵｰﾅｰ企業CD']) ?>"
                                      data-shiiresaki-code="<?= h($row['仕入先CD']) ?>"
                                      data-daibunrui-code="<?= h($row['大分類CD']) ?>"
                                      data-name="<?= h($row['名称']) ?>"
                                      data-fc-tenpo-name="<?= h($row['FC_店舗名']) ?>"
                                      data-shiiresaki-name="<?= h($row['仕入先略称']) ?>"
                                ><?= h($row['名称']) ?>
                                    <?php if ($row['規格']): ?>【<?= h($row['規格']) ?>】<?php endif; ?>
                        </span>
                                <?= $this->AspitFood->hidden('name_' . $key, ['val' => $row['名称']]); ?>
                                <?php break;
                            case '5': /* 食材 */
                                ?>
                                <span class="link-text link-loadLayerInsert"
                                      data-price-setting-tani="<?= h($requestData['priceSettingTani']) ?>"
                                      data-tani-code="<?= h($row['単位NO']) ?>"
                                      data-tenpo-code="<?= h($row['店舗CD']) ?>"
                                      data-fc-owner-code="<?= h($row['FCｵｰﾅｰ企業CD']) ?>"
                                      data-shiiresaki-code="<?= h($row['仕入先CD']) ?>"
                                      data-shokuzai-code="<?= h($row['企業食材CD']) ?>"
                                      data-name="<?= h($row['名称']) ?>"
                                      data-fc-tenpo-name="<?= h($row['FC_店舗名']) ?>"
                                      data-shiiresaki-name="<?= h($row['仕入先略称']) ?>"
                                      data-handing-start="<?= h($row['取扱開始日']) ?>"
                                ><?= h($row['名称']) ?>
                                    <?php if ($row['規格']): ?>【<?= h($row['規格']) ?>】<?php endif; ?>
                        </span>
                                <?= $this->AspitFood->hidden('name_' . $key, ['val' => $row['名称']]); ?>
                                <?php break;
                        }
                        ?>
                    </td>
                    <?php if ($requestData['kensakuDisplay_shokuzai']): /* 検索表示指定で 食材 選択時　*/ ?>
                        <?php /* 食材マスタ情報　*/ ?>
                        <?php if ($row['単位NO'] === '5'): ?>
                            <td class="masterTanka"><?= $row['マスタ単価'] === '' ? '' : number_format_trim_zero(floatval($row['マスタ単価']), 3); ?></td>
                            <?php if ($row['新単価開始日'] === '9999/99/99'): ?>
                                <td class="tankaStartDate_new"></td>
                                <td class="masterTanka_new"></td>
                            <?php else: ?>
                                <td class="tankaStartDate_new"><?= h($row['新単価開始日']) ?></td>
                                <td class="masterTanka_new"><?= $row['新マスタ単価'] === '' ? '' : number_format_trim_zero(floatval($row['新マスタ単価']), 3); ?></td>
                            <?php endif; ?>
                        <?php else: ?>
                            <td class="masterTanka"></td>
                            <td class="tankaStartDate_new"></td>
                            <td class="masterTanka_new"></td>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php /* 店舗価格情報　*/ ?>
                    <td class="settingKubun"><?= h($row['現_設定区分']) ?></td>
                    <td class="priceSetting"><?= $row['現_設定区分'] === "UP率(%)" ? h($row['現_価格設定']) : ($row['現_価格設定'] === '' ? '' : number_format_trim_zero(floatval($row['現_価格設定']), 3)) ?></td>
                    <td class="appliedTanka"><?= $row['単位NO'] <> '5' || $row['現_設定区分'] === '' ? '' : ($row['現_適用後単価'] === '' ? '' : number_format_trim_zero(floatval($row['現_適用後単価']), 3)); ?></td>
                    <?php /* 新店舗価格情報　*/ ?>
                    <td class="applyStartDate_new"><?= h($row['新_開始日']) ?></td>
                    <td class="settingKubun_new"><?= h($row['新_設定区分']) ?></td>
                    <td class="priceSetting_new"><?= $row['新_設定区分'] === "UP率(%)" ? h($row['新_価格設定']) : ($row['新_価格設定'] === '' ? '' : number_format_trim_zero(floatval($row['新_価格設定']), 3)) ?></td>
                    <td class="appliedTanka_new"><?= $row['単位NO'] <> '5' || $row['新_設定区分'] === '' ? '' : ($row['新_適用後単価'] === '' ? '' : number_format_trim_zero(floatval($row['新_適用後単価']), 3)); ?></td>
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
            <?php if (($name === 'fcOwner') || ($name === 'tenpo')): ?>
                <?php foreach ($value as $selectValue): ?>
                    <input type="hidden" name="<?= h($name) ?>[]" value="<?= h($selectValue) ?>"/>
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

