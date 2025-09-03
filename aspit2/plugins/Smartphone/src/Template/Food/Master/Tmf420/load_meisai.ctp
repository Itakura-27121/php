<?php
//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Item\Food\Master\ShokuzaiRuleMaster;
use App\Common\Item\PagingItem;
use App\Controller\Food\Master\Item\Tmf420StatusDefine;
use App\View\AspitFoodView;

/**
 * 「食材承認一覧」の明細画面のCTPファイル（スマートフォン用）。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var PagingItem    $pagingData
 * @var array         $requestData
 * @var int           $maxTankaNum
 * @var array         $kigyoMasterSetting
 * @var bool          $isCheckMode
 * @var bool          $chubunruiExists
 * @var array         $daibunruiList
 * @var string        $fcmode
 * @version Rev 18.11.26 No.18_041  食材マスタ関連機能改修 新規作成 by 村井
 * @version Rev 18.11.26 No.18_041  食材マスタ関連機能改修 修正 by 吉村
 * @version Rev 25.8.20 V2A9-1040 SVRの食材マスタ編集権限付与対応（s-1324） by 高柳
 */

//大分類セレクトの<option>
$daibunruiOptions = [];
$daibunruiOptions[0] = '選択してください';
foreach ($daibunruiList as $item) {
    $daibunruiOptions[$item['code']] = $item['name'];
}

?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>

    <div class="actionButtonArea">
        <?php if ($isCheckMode): ?>
            <div id="actionCheck" class="text-button input-button light-color-button">チェック</div>
            <div id="actionCheckAll" class="text-button input-button light-color-button">一括チェック</div>
        <?php else: ?>
            <div id="actionShonin" class="text-button input-button light-color-button">承認</div>
            <div id="actionShoninAll" class="text-button input-button light-color-button">一括承認</div>
        <?php endif; ?>
        <div id="actionSelectAll" class="text-button input-button base-color-button">全選択</div>
        <div id="actionReleaseAll" class="text-button input-button base-color-button">全選択解除</div>
    </div>
    <div id="smartphone_caption">文字が赤色になっている個所は、<br>仕入先様が変更された項目になります。</div>

    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <?php
                // 背景色の決定
                $colorClass = Tmf420StatusDefine::statusColorClassFunc($row, $kigyoMasterSetting['食材承認ルート設定使用段階']);

                // 企相・仕相を結合するかどうか
                if ($row['相場品区分'] === $row['仕入先相場品区分']) {
                    $isSoubahinKubunMerge = true;
                } else {
                    if ($row['ステータス'] === Tmf420StatusDefine::DB_STATUS_UNAPPROVED_UPDATE) {
                        $isSoubahinKubunMerge = false;
                    } else {
                        $isSoubahinKubunMerge = true;
                    }
                }
                ?>
                <tr class="smartphone-header-row <?= h($colorClass); ?>">
                    <td>
                        <label>
                            <?= $this->AspitFood->hidden('key', ['val' => $key]); ?>
                            <?= $this->AspitFood->hidden('shokuzaiID_' . $key, ['val' => $row['食材ID']]); ?>
                            <?= $this->AspitFood->checkbox('check_' . $key,
                                ['id'       => 'check_' . $key,
                                 'class'    => 'check',
                                 'checked'  => 0,
                                 'disabled' => Tmf420StatusDefine::isUpdateCheckboxDisabled($row, $isCheckMode),
                                ]); ?>
                            <?= Tmf420StatusDefine::statusNameFunc($row['ステータス'], $row['処理中ﾌﾗｸﾞ'], $kigyoMasterSetting['食材承認確認機能_使用有無']); ?>
                        </label>
                        <div class="open-close-icon">
                            <span class="open">▼</span>
                            <span class="close display-none">▲</span>
                        </div>

                    </td>
                </tr>
                <tr class="<?= h($colorClass); ?>">
                    <td>
                        <table>
                            <tr>
                                <td>企業食材ｺｰﾄﾞ</td>
                                <td>
                                    <?php if (Tmf420StatusDefine::isShokuzaiLink($row, $isCheckMode)): ?>
                                        <?php if ($row['企業食材CD'] === '' && $row['企業食材名_text'] === '' && $row['企業食材ｶﾅ名称_仕入先'] === ''): ?>
                                            <?php /* 企業食材ｺｰﾄﾞ（「未設定」＝＞ラベル表示＝＞空白） */ ?>
                                            <?= h($row['企業食材CD']); ?>
                                        <?php elseif ($row['企業食材CD'] === ''): ?>
                                            <?php if ($row['自動付番区分'] === ShokuzaiRuleMaster::AUTO_NUMBER_RANGE): ?>
                                                <?php /* 企業食材ｺｰﾄﾞ（使用コード範囲にしたがって自動付番） */ ?>
                                                （自動付番）
                                                <?= $this->AspitFood->hidden('shokuzaiCode_' . $key, ['val' => $row['企業食材CD']]); ?>
                                                <?= $this->AspitFood->hidden('shiiresakiShokuzaiCode_' . $key, ['val' => $row['仕入先食材CD']]); ?>
                                            <?php elseif ($row['自動付番区分'] === ShokuzaiRuleMaster::AUTO_NUMBER_PREFIX): ?>
                                                <?php /* 企業食材ｺｰﾄﾞ（頭文字 + 業者食材コード で自動付番） */ ?>
                                                <?= h(Tmf420StatusDefine::getAutoNumber($row)); ?>
                                                <?= $this->AspitFood->hidden('shokuzaiCode_' . $key, ['val' => $row['企業食材CD']]); ?>
                                                <?= $this->AspitFood->hidden('shiiresakiShokuzaiCode_' . $key, ['val' => $row['仕入先食材CD']]); ?>
                                            <?php else: ?>
                                                <?php /* 企業食材ｺｰﾄﾞ（テキストフィールド） */ ?>
                                                <?= h(Tmf420StatusDefine::getKigyoCodePrefix($row)); ?>
                                                <?= $this->AspitFood->text('shokuzaiCode_' . $key,
                                                    Tmf420StatusDefine::getKigyoCodeMaxLength($row),
                                                    ['class' => 'alphabet', 'val' => h($row['入力企業食材CD'])]); ?>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <?php /* 企業食材ｺｰﾄﾞ（ラベル表示） */ ?>
                                            <?= h($row['企業食材CD']); ?>
                                            <?= $this->AspitFood->hidden('shokuzaiCode_' . $key, ['val' => $row['企業食材CD']]); ?>
                                            <?= $this->AspitFood->hidden('shiiresakiShokuzaiCode_' . $key, ['val' => $row['仕入先食材CD']]); ?>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <?php /* 企業食材ｺｰﾄﾞ（ラベル表示） */ ?>
                                        <?= h($row['企業食材CD']); ?>
                                        <?= $this->AspitFood->hidden('shokuzaiCode_' . $key, ['val' => $row['企業食材CD']]); ?>
                                        <?= $this->AspitFood->hidden('shiiresakiShokuzaiCode_' . $key, ['val' => $row['仕入先食材CD']]); ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <td>企業食材名称</td>
                                <td class="<?= h($row['企業食材名_class']); ?> shokuzai-name"><?= h($row['企業食材名_text']); ?></td>
                            </tr>
                            <tr>
                                <td>本部単価</td>
                                <td class="<?= h($row['本部単価_class']); ?>"><?= h($row['本部単価']); ?></td>
                            </tr>
                            <tr>
                                <td>店舗単価</td>
                                <td class="<?= h($row['店舗単価_class']); ?>"><?= h($row['店舗単価_calc']); ?></td>
                            </tr>
                            <tr>
                                <td>新単価開始日</td>
                                <td class="<?= h($row['新単価開始日_class']); ?>"><?= h($row['新単価開始日_text']); ?></td>
                            </tr>
                            <tr>
                                <td>本部新単価</td>
                                <td class="<?= h($row['本部新単価_class']); ?>"><?= h($row['本部新単価']); ?></td>
                            </tr>
                            <tr>
                                <td>店舗新単価</td>
                                <td class="<?= h($row['店舗新単価_class']); ?>"><?= h($row['店舗新単価_calc']); ?></td>
                            </tr>
                            <tr>
                                <td>大分類</td>
                                <td class="<?= h($row['大分類_class']); ?>">
                                    <?php if (Tmf420StatusDefine::isDaibunruiIsSelectable($row, $isCheckMode)): ?>
                                        <?php if ($fcmode === FcMode::SVR): ?>
                                            <?php /* SVRの場合は大分類がセレクト表示の場合は、行単位で取得 */ ?>
                                            <?= $this->AspitFood->select('daibunrui_' . h($key), [], ['class' => 'daibunrui width-full']) ?>
                                            <?= $this->AspitFood->hidden('daibunrui_default_' . $key, ['val' => $row['選択大分類CD']]); ?>
                                        <?php else: ?>
                                            <?= $this->AspitFood->select('daibunrui_' . h($key), $daibunruiOptions,
                                                ['class' => 'width-full', 'multiple' => false, 'val' => $row['選択大分類CD']]) ?>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <?= h($row['大分類_text']); ?>
                                        <?= $this->AspitFood->hidden('daibunrui_' . $key, ['val' => $row['大分類CD']]); ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php if ($chubunruiExists): ?>
                                <tr>
                                    <td>中分類</td>
                                    <td class="<?= h($row['中分類_class']); ?>">
                                        <?php if (Tmf420StatusDefine::isChubunruiIsSelectable($row, $isCheckMode)): ?>
                                            <?= $this->AspitFood->select('chubunrui_' . h($key), [], ['class' => 'chubunrui width-full']) ?>
                                            <?= $this->AspitFood->hidden('chubunrui_default_' . $key, ['val' => $row['選択中分類CD']]); ?>
                                        <?php else: ?>
                                            <?= h($row['中分類_text']); ?>
                                            <?= $this->AspitFood->hidden('chubunrui_' . $key, ['val' => $row['中分類CD']]); ?>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </table>

                    </td>
                </tr>
                <tr class="smartphone-detail-row display-none <?= h($colorClass); ?>">
                    <td>
                        <table>
                            <?php if ($kigyoMasterSetting['食材承認ルート設定使用段階'] > '0'): ?>
                                <tr>
                                    <td>承認ステータス</td>
                                    <td><?= Tmf420StatusDefine::shoninStatusNameFunc($row['ステータス']); ?></td>
                                </tr>
                                <tr>
                                    <td>承認ルート</td>
                                    <td class="<?= h($row['食材承認ルート_class']); ?>"><?= h($row['食材承認ﾙｰﾄ名']); ?></td>
                                </tr>
                            <?php endif; ?>
                            <tr>
                                <td>企業コード</td>
                                <td>
                                    <?= h($row['企業CD']); ?>
                                    <?= $this->AspitFood->hidden('kigyoCode_' . $key, ['val' => $row['企業CD']]); ?>
                                </td>
                            </tr>
                            <tr>
                                <td>企業名</td>
                                <td><?= h($row['企業略称']); ?></td>
                            </tr>
                            <tr>
                                <td>仕入先コード</td>
                                <td><?= h($row['仕入先CD']); ?></td>
                            </tr>
                            <tr>
                                <td>仕入先名</td>
                                <td><?= h($row['仕入先略称']); ?></td>
                            </tr>
                            <tr>
                                <td>単価適用区分</td>
                                <td><?= h($row['店舗単価']) . h($row['単価適用区分_text']); ?></td>
                            </tr>
                            <tr>
                                <td>新単価適用区分</td>
                                <td><?= h($row['店舗新単価']) . h($row['新単価適用区分_text']); ?></td>
                            </tr>
                            <tr>
                                <td>規格</td>
                                <td><?= h($row['規格']); ?></td>
                            </tr>
                            <tr>
                                <td>単価単位</td>
                                <td class="<?= h($row['単価単位_class']); ?>"><?= h($row['単価単位']); ?></td>
                            </tr>
                            <tr>
                                <td>発注単位</td>
                                <td class="<?= h($row['発注単位_class']); ?>"><?= h($row['発注単位']); ?></td>
                            </tr>
                            <tr>
                                <td>発注入数</td>
                                <td class="<?= h($row['発注入数_class']); ?>"><?= h($row['発注入数']); ?></td>
                            </tr>
                            <?php if ($isSoubahinKubunMerge): ?>
                                <tr>
                                    <td>企業相場品区分</td>
                                    <td><?= h($row['仕相_text']); ?></td>
                                </tr>
                                <tr>
                                    <td>仕入先相場品区分</td>
                                    <td><?= h($row['仕相_text']); ?></td>
                                </tr>
                            <?php else: ?>
                                <tr>
                                    <td>企業相場品区分</td>
                                    <td class="text-difference"><?= h($row['企相_text']); ?></td>
                                </tr>
                                <tr>
                                    <td>仕入先相場品区分</td>
                                    <td class="text-difference"><?= h($row['仕相_text']); ?></td>
                                </tr>
                            <?php endif; ?>
                            <tr>
                                <td>変更日</td>
                                <td><?= h($row['変更日_text']); ?></td>
                            </tr>
                            <tr>
                                <td>更新日</td>
                                <td><?= h($row['企業反映日付']); ?></td>
                            </tr>
                            <tr>
                                <td>取扱開始日</td>
                                <td class="<?= h($row['取扱開始日_class']); ?>"><?= h($row['取扱開始日_text']); ?></td>
                            </tr>
                            <tr>
                                <td>取扱終了日</td>
                                <td class="<?= h($row['取扱終了日_class']); ?>"><?= h($row['取扱終了日_text']); ?></td>
                            </tr>
                            <?php if ($maxTankaNum >= 2): ?>
                                <tr>
                                    <td colspan="2">【2価】</td>
                                </tr>
                                <tr>
                                    <td>本部単価</td>
                                    <td class="<?= h($row['2価本部単価_class']); ?>"><?= h($row['2価本部単価']); ?></td>
                                </tr>
                                <tr>
                                    <td>店舗単価</td>
                                    <td class="<?= h($row['2価店舗単価_class']); ?>"><?= h($row['2価店舗単価_calc']); ?></td>
                                </tr>
                                <tr>
                                    <td>新単価開始日</td>
                                    <td class="<?= h($row['2価新単価開始日_class']); ?>"><?= h($row['2価新単価開始日_text']); ?></td>
                                </tr>
                                <tr>
                                    <td>本部新単価</td>
                                    <td class="<?= h($row['2価本部新単価_class']); ?>"><?= h($row['2価本部新単価']); ?></td>
                                </tr>
                                <tr>
                                    <td>店舗新単価</td>
                                    <td class="<?= h($row['2価店舗新単価_class']); ?>"><?= h($row['2価店舗新単価_calc']); ?></td>
                                </tr>
                                <tr>
                                    <td>単価適用区分</td>
                                    <td><?= h($row['2価店舗単価']) . h($row['2価単価適用区分_text']); ?></td>
                                </tr>
                                <tr>
                                    <td>新単価適用区分</td>
                                    <td><?= h($row['2価店舗新単価']) . h($row['2価新単価適用区分_text']); ?></td>
                                </tr>
                                <tr>
                                    <td>単価単位</td>
                                    <td class="<?= h($row['2価単価単位_class']); ?>"><?= h($row['2価単価単位']); ?></td>
                                </tr>
                                <tr>
                                    <td>発注単位</td>
                                    <td class="<?= h($row['2価発注単位_class']); ?>"><?= h($row['2価発注単位']); ?></td>
                                </tr>
                                <tr>
                                    <td>発注入数</td>
                                    <td class="<?= h($row['2価発注入数_class']); ?>"><?= h($row['2価発注入数']); ?></td>
                                </tr>
                            <?php endif; ?>
                            <?php if ($maxTankaNum >= 3): ?>
                                <tr>
                                    <td colspan="2">【3価】</td>
                                </tr>
                                <tr>
                                    <td>本部単価</td>
                                    <td class="<?= h($row['3価本部単価_class']); ?>"><?= h($row['3価本部単価']); ?></td>
                                </tr>
                                <tr>
                                    <td>店舗単価</td>
                                    <td class="<?= h($row['3価店舗単価_class']); ?>"><?= h($row['3価店舗単価_calc']); ?></td>
                                </tr>
                                <tr>
                                    <td>新単価開始日</td>
                                    <td class="<?= h($row['3価新単価開始日_class']); ?>"><?= h($row['3価新単価開始日_text']); ?></td>
                                </tr>
                                <tr>
                                    <td>本部新単価</td>
                                    <td class="<?= h($row['3価本部新単価_class']); ?>"><?= h($row['3価本部新単価']); ?></td>
                                </tr>
                                <tr>
                                    <td>店舗新単価</td>
                                    <td class="<?= h($row['3価店舗新単価_class']); ?>"><?= h($row['3価店舗新単価_calc']); ?></td>
                                </tr>
                                <tr>
                                    <td>単価適用区分</td>
                                    <td><?= h($row['3価店舗単価']) . h($row['3価単価適用区分_text']); ?></td>
                                </tr>
                                <tr>
                                    <td>新単価適用区分</td>
                                    <td><?= h($row['3価店舗新単価']) . h($row['3価新単価適用区分_text']); ?></td>
                                </tr>
                                <tr>
                                    <td>単価単位</td>
                                    <td class="<?= h($row['3価単価単位_class']); ?>"><?= h($row['3価単価単位']); ?></td>
                                </tr>
                                <tr>
                                    <td>発注単位</td>
                                    <td class="<?= h($row['3価発注単位_class']); ?>"><?= h($row['3価発注単位']); ?></td>
                                </tr>
                                <tr>
                                    <td>発注入数</td>
                                    <td class="<?= h($row['3価発注入数_class']); ?>"><?= h($row['3価発注入数']); ?></td>
                                </tr>
                            <?php endif; ?>
                        </table>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <input type="hidden" name="fcmode" value="<?= h($fcmode) ?>">
    <div id="detailArea_loadMeisai_footer" class="display-none"></div>

    <div id="buttonArea_footer" class="actionButtonArea display-none">
        <div id="actionSelectAll_footer" class="text-button input-button base-color-button">全選択</div>
        <div id="actionReleaseAll_footer" class="text-button input-button base-color-button">全選択解除</div>
        <?php if ($isCheckMode): ?>
            <div id="actionCheck" class="text-button input-button light-color-button">チェック</div>
            <div id="actionCheckAll" class="text-button input-button light-color-button">一括チェック</div>
        <?php else: ?>
            <div id="actionShonin_footer" class="text-button input-button light-color-button">承認</div>
            <div id="actionShoninAll_footer" class="text-button input-button light-color-button">一括承認</div>
        <?php endif; ?>
    </div>

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <?php if ($kigyoMasterSetting['食材承認ルート設定使用段階'] !== '2'): ?>
        <input type="hidden" name="status" value="<?= h($requestData['status']) ?>"/>
        <input type="hidden" name="onlyEndDateUpdate" value="<?= h($requestData['onlyEndDateUpdate']) ?>"/>
        <input type="hidden" name="expectEndDateUpdate" value="<?= h($requestData['expectEndDateUpdate']) ?>"/>
    <?php endif; ?>
    <?php if ($kigyoMasterSetting['食材承認ルート設定使用段階'] === '2'): ?>
        <input type="hidden" name="isYet" value="<?= h($requestData['isYet']) ?>"/>
        <input type="hidden" name="isAlready" value="<?= h($requestData['isAlready']) ?>"/>
        <?php if ($kigyoMasterSetting['食材承認確認機能_使用有無']): ?>
            <input type="hidden" name="isShoninAndNotChecked"
                   value="<?= h($requestData['isShoninAndNotChecked']) ?>"/>
        <?php endif; ?>
        <input type="hidden" name="isShonin" value="<?= h($requestData['isShonin']) ?>"/>
        <input type="hidden" name="isRemand" value="<?= h($requestData['isRemand']) ?>"/>
        <input type="hidden" name="isReject" value="<?= h($requestData['isReject']) ?>"/>
        <?php if ($kigyoMasterSetting['食材承認確認機能_使用有無']): ?>
            <input type="hidden" name="isShoninAndChecked" value="<?= h($requestData['isShoninAndChecked']) ?>"/>
        <?php endif; ?>
        <input type="hidden" name="notShonin" value="<?= h($requestData['notShonin']) ?>"/>
        <input type="hidden" name="onlyEndDateUpdate" value="<?= h($requestData['onlyEndDateUpdate']) ?>"/>
        <input type="hidden" name="expectEndDateUpdate" value="<?= h($requestData['expectEndDateUpdate']) ?>"/>
    <?php endif; ?>
    <?php if ($kigyoMasterSetting['食材承認ルート設定使用段階'] > '0'): ?>
        <input type="hidden" name="radioShoninUser" value="<?= h($requestData['radioShoninUser']) ?>"/>
        <?php if (array_key_exists('shoninUserLabel', $requestData)): ?>
            <input type="hidden" name="shoninUserLabel" value="<?= h($requestData['shoninUserLabel']) ?>"/>
        <?php endif; ?>
    <?php endif; ?>
    <input type="hidden" name="kigyoName" value="<?= h($requestData['kigyoName']) ?>"/>
    <input type="hidden" name="shiiresakiName" value="<?= h($requestData['shiiresakiName']) ?>"/>
    <input type="hidden" name="daibunruiName" value="<?= h($requestData['daibunruiName']) ?>"/>
    <?php if (array_key_exists('chubunruiName', $requestData)): ?>
        <input type="hidden" name="chubunruiName" value="<?= h($requestData['chubunruiName']) ?>"/>
    <?php endif; ?>
    <?= $this->AspitFood->hidden('shokuzaiCodeFrom', ['val' => h($requestData['shokuzaiCodeFrom'])]); ?>
    <?= $this->AspitFood->hidden('shokuzaiCodeTo', ['val' => h($requestData['shokuzaiCodeTo'])]); ?>
    <?= $this->AspitFood->hidden('shokuzaiCodeList', ['val' => h($requestData['shokuzaiCodeList'])]); ?>
    <?= $this->AspitFood->hidden('shokuzaiCodeMethod', ['val' => h($requestData['shokuzaiCodeMethod'])]); ?>
    <input type="hidden" name="shokuzaiName" value="<?= h($requestData['shokuzaiName']) ?>"/>
    <input type="hidden" name="shokuzaiNameCondition" value="<?= h($requestData['shokuzaiNameCondition']) ?>"/>
    <input type="hidden" name="dateBaseDateFrom" value="<?= h($requestData['dateBaseDateFrom']) ?>"/>
    <input type="hidden" name="dateBaseDateTo" value="<?= h($requestData['dateBaseDateTo']) ?>"/>
    <input type="hidden" name="sequence" value="<?= h($requestData['sequence']) ?>"/>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>
    <input type="hidden" name="createDateTime" value="<?= h($requestData['createDateTime']) ?>"/>
    <?= $this->AspitFood->hidden('shoriMode', ['val' => h($requestData['shoriMode'])]); ?>
    <?= $this->AspitFood->hidden('checkMode', ['val' => $isCheckMode ? 1 : 0]); ?>

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

