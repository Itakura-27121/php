<?php
//インポート
use App\Common\Item\Food\Master\ShokuzaiRuleMaster;
use App\Common\Item\Food\Master\ShoriPhase;
use App\Controller\Food\Master\Item\Tmf210ShokuzaiData;
use App\View\AspitFoodView;

/**
 * 食材一覧の表示用
 *
 * ・Viewクラス
 * @var AspitFoodView      $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string             $module
 * @var string             $tenpoKubun
 * @var string             $baseDate
 * @var bool               $isAspit
 * ・コントローラーで設定したView変数
 * @var int                $resultCode
 * @var ShoriPhase         $shoriPhase
 * @var array              $requestData
 * @var Tmf210ShokuzaiData $shokuzai
 * @var array              $unitData
 * @var array              $controlMaster
 * @var array              $shiiresakiMaster
 * @var ShokuzaiRuleMaster $shokuzaiRuleMaster
 * @var array              $otherMaster
 *
 * @version  Rev 18.9.14  No.18_041  食材マスタ関連機能改修 新規作成（原案） by 吉村
 * @version  Rev 18.9.14  No.18_041  食材マスタ関連機能改修 新規作成 by 田原
 * @version  Rev 20.10.26 No.202 【保守】食材マスタの複写登録について（help-5830） by 鈴木
 */
//colSpanを計算（単価ヘッダは3価まで表示した場合を考慮）
$colSpan = 1 + ($shokuzai->isUpdateMode() ? 1 : 0);
$colSpan_tankaHeader = $colSpan * (1 + ($shokuzai->getValue('tankaExistFlag_2') ? 1 : 0) + ($shokuzai->getValue('tankaExistFlag_3') ? 1 : 0));
?>

<?php if ($shokuzai->existRejectReason()): ?>
    <div class="criteria-none-tab-area">
        <table id="rejectReasonTable" class="criteria-table">
            <tr>
                <?php //「最終承認却下理由」：ラベル ?>
                <td class="criteria-cell-label">
                    最終承認却下理由
                </td>
                <td class="cell-criteria-field">
                    <span><?= h($shokuzai->getValue('rejectReason')) ?></span>
                </td>
            </tr>
        </table>
    </div>
<?php endif; ?>
    <div class="criteria-none-tab-area">
        <div id="actionResetCriteria" class="reset-criteria-button text-button">
            <?= $this->AspitFood->resetIcon(); ?>入力リセット
        </div>
    </div>
    <div class="criteria-none-tab">

        <?php if ($shokuzai->isUpdateMode()): ?>
            <div class="shokuzai-cell-information">
                <label class="cell_field shokuzai-cell-default"></label><span
                        class="cell_span">：&nbsp;&nbsp; 登録先企業での設定情報</span>
                <label class="cell_field shokuzai-cell-changed"></label><span
                        class="cell_span">：&nbsp;&nbsp; 企業と内容が異なる項目</span>
                <label class="cell_field shokuzai-cell-caution"></label><span
                        class="cell_span">：&nbsp;&nbsp; 企業と内容が異なる項目（注意項目）</span>
            </div>
        <?php endif; ?>

        <?= $this->AspitFood->formCreate(NULL, ['id' => 'inputForm', 'type' => 'post', 'name' => 'inputForm']); ?>
        <table id="criteriaTable" class="criteria-table">
            <tr>
                <?php //「仕入先食材コード」：参照時・ラベル表示 左記以外・テキストボックス ?>
                <td class="criteria-cell-label">
                    仕入先食材コード
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                </td>
                <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                    <span class="click-caution"
                          data-label="仕入先食材コード"
                          data-text="仕入先食材コードは重複登録できません。"><?= $this->AspitFood->cautionIcon() ?></span>
                    <?= $this->AspitFood->text('shiiresakiShokuzaiCode', 13,
                        ['class' => 'alphabet numeric-13 required-item', 'data-validate' => 'stringCode', 'value' => $shokuzai->getValue('shiiresakiShokuzaiCode')]); ?>
                    <span class="form-input-validation">（半角13文字以内）</span>
                    <span class="form-input-information">貴社の食材管理番号を入力します。</span>
                    <span class="click-information"
                          data-label="仕入先食材コード"
                          data-text="管理している商品コードが特に存在しない場合は、連番で入力してください。"><?= $this->AspitFood->questionIcon() ?></span>
                    <?= $this->AspitFood->hidden('shiiresakiShokuzaiCodeOriginal', ['value' => $shokuzai->getValue('shiiresakiShokuzaiCodeOriginal')]) ?>
                </td>
            </tr>
            <tr>
                <?php //「登録先企業名称」：セレクトボックス ?>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="criteria-cell-label">
                        登録先企業名称
                    </td>
                    <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                        <?= $this->AspitFood->hidden('kigyoCode', ['value' => $shokuzai->getValue('kigyoCode')]) ?>
                        <?= $this->AspitFood->hidden('kigyoName', ['value' => $shokuzai->getValue('kigyoName')]) ?>
                        <span><?= h($shokuzai->getValue('kigyoName')) ?></span>
                    </td>
                <?php else: ?>
                    <td class="criteria-cell-label-search" id="idKigyoSearch">
                        <label>登録先企業名称<?= $this->AspitFood->loupeIcon(); ?></label>
                        <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                    </td>
                    <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                        <?= $this->AspitFood->hidden('kigyoCodeDefault', ['value' => $shokuzai->getValue('kigyoCode')]) ?>
                        <?= $this->AspitFood->select('kigyoCode', [], ['class' => 'width-normal', 'value' => '0']) ?>
                        <?= $this->AspitFood->hidden('kigyoName') ?>
                        <span class="form-input-information">登録先の外食企業本部を選択します。</span>
                    </td>
                <?php endif; ?>
            </tr>
            <tr id="kigyoShokuzaiCode_tr" class="autoShoninItem">
                <?php //「企業食材コード」：テキストボックス ?>
                <td class="criteria-cell-label">
                    企業食材コード
                    <?php if ($shokuzai->isUnapprovedInsert()): ?>
                        <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon display-none']); ?>
                    <?php endif; ?>
                </td>
                <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                    <?php if ($shokuzai->isUnapprovedInsert()): ?>
                        <span class="kigyo-shokuzai-code-item"
                              id="kigyoShokuzaiCodePrefixLabel"><?php /* js制御により頭文字をセット */ ?></span>
                        <?= $this->AspitFood->text('kigyoShokuzaiCode', 13,
                            ['class' => 'alphabet numeric-13 required-item kigyo-shokuzai-code-item', 'data-validate' => 'stringCode', 'value' => $shokuzai->getKigyoShokuzaiCodeSuffix($shokuzaiRuleMaster)]); ?>
                        <span class="value-label"></span>
                        <span id="autoKigyoShokuzaiCodeLabel" class="display-none"></span>
                        <span id="kigyoShokuzaiCodeValidation" class="form-input-validation">（半角13文字以内）</span>
                        <span class="form-input-information">外食企業本部側の食材管理番号を入力します。</span>
                        <span class="click-information"
                              data-label="企業食材コード"
                              data-text="頭文字に特定のアルファベットや数字をつける等、外食企業本部のルールに従って入力します。<br>
                                登録済み食材の企業食材コードをご確認ください。自動採番の場合は入力不要です。<br>
                                外食企業本部で承認されると、コードの変更はできなくなります。"><?= $this->AspitFood->questionIcon() ?></span>
                    <?php else: ?>
                        <span><?= h($shokuzai->getKigyoShokuzaiCodeLabel($shokuzaiRuleMaster, $shoriPhase)) ?></span>
                        <?= $this->AspitFood->hidden('kigyoShokuzaiCode', ['value' => $shokuzai->getValue('kigyoShokuzaiCode')]) ?>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <?php //「仕入先食材名称」：テキストボックス ?>
                <td class="criteria-cell-label">
                    仕入先食材名称
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                </td>
                <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                    <?= $this->AspitFood->text('shiiresakiShokuzaiName', 50,
                        ['class' => 'text-30 required-item', 'placeholder' => 'カットキャベツ', 'value' => $shokuzai->getValue('shiiresakiShokuzaiName')]); ?>
                    <span class="form-input-validation">（全角25文字以内）</span>
                    <span class="form-input-information">貴社側で管理する食材名称を入力します。</span>
                </td>
            </tr>
            <tr>
                <?php //「仕入先食材ｶﾅ名称」：テキストボックス ?>
                <td class="criteria-cell-label">
                    仕入先食材ｶﾅ名称
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                </td>
                <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                    <?= $this->AspitFood->text('shiiresakiShokuzaiKana', 30,
                        ['class' => 'text-30 required-item', 'placeholder' => 'ｶｯﾄｷｬﾍﾞﾂ', 'data-validate' => 'hankaku', 'value' => $shokuzai->getValue('shiiresakiShokuzaiKana')]); ?>
                    <span class="form-input-validation">（半角ｶﾅ30文字以内）</span>
                    <span class="click-information" data-label="仕入先食材ｶﾅ名称"
                          data-text="半角ｶﾅ文字は、文字入力後にキーボードの「F8」を押すと変換されます。"><?= $this->AspitFood->questionIcon() ?></span>
                </td>
            </tr>
            <tr id="kigyoShokuzaiName_tr" class="autoShoninItem">
                <?php //「企業食材名称」：テキストボックス ?>
                <td class="criteria-cell-label">
                    企業食材名称
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon display-none']); ?>
                </td>
                <td id="kigyoShokuzaiNameCell" class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                    <?= $this->AspitFood->text('kigyoShokuzaiName', 50,
                        ['class' => 'text-30 required-item gyoshaDelegationItem', 'placeholder' => 'カットキャベツ', 'value' => $shokuzai->getValue('kigyoShokuzaiName')]); ?>
                    <span class="value-label"></span>
                    <span class="form-input-validation">（全角25文字以内）</span>
                    <span class="form-input-information">外食企業本部側で管理する食材名称です。</span>
                    <span class="click-information" data-label="企業食材名称"
                          data-text="食材承認後は貴社側の画面では変更出来ません。"><?= $this->AspitFood->questionIcon() ?></span>
                </td>
            </tr>
            <tr id="kigyoShokuzaiKana_tr" class="autoShoninItem">
                <?php //「企業食材ｶﾅ名称」：テキストボックス ?>
                <td class="criteria-cell-label">
                    企業食材ｶﾅ名称
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon display-none']); ?>
                </td>
                <td id="kigyoShokuzaiKanaCell" class="cell-criteria-field gyoshaDelegationInfoText"
                    colspan="<?= $colSpan; ?>">
                    <?= $this->AspitFood->text('kigyoShokuzaiKana', 30,
                        ['class' => 'text-30 required-item gyoshaDelegationItem', 'placeholder' => 'ｶｯﾄｷｬﾍﾞﾂ', 'data-validate' => 'hankaku', 'value' => $shokuzai->getValue('kigyoShokuzaiKana')]); ?>
                    <span class="value-label"></span>
                    <span class="form-input-validation">（半角ｶﾅ30文字以内）</span>
                    <span class="click-information"
                          data-label="企業食材ｶﾅ名称"
                          data-text="半角ｶﾅ文字は、文字入力後にキーボードの「F8」を押すと変換されます。"
                          data-basetext="半角ｶﾅ文字は、文字入力後にキーボードの「F8」を押すと変換されます。"
                          data-additionaltext="<br>食材承認後は貴社側の画面では変更出来ません。">
                    <?= $this->AspitFood->questionIcon() ?></span>
                </td>
            </tr>
            <tr id="kikaku_tr">
                <?php //「規格」：テキストボックス ?>
                <td class="criteria-cell-label">
                    規格
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon display-none']); ?>
                </td>
                <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                    <?= $this->AspitFood->text('kikaku', 20, ['class' => 'text-20', 'placeholder' => '500g', 'value' => $shokuzai->getValue('kikaku')]); ?>
                    <span class="value-label"></span>
                    <span class="form-input-validation">(全角10文字以内)</span>
                    <span class="form-input-information">商品の詳細情報を入力します。</span>
                </td>
            </tr>
            <tr>
                <?php //「規格ｶﾅ名称」：テキストボックス ?>
                <td class="criteria-cell-label">
                    規格ｶﾅ名称
                </td>
                <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                    <?= $this->AspitFood->text('kikakuKana', 20, ['class' => 'text-20', 'placeholder' => '500g', 'data-validate' => 'hankaku', 'value' => $shokuzai->getValue('kikakuKana')]); ?>
                    <span class="value-label"></span>
                    <span class="form-input-validation">(半角ｶﾅ20文字以内)</span>
                    <span class="click-information" data-label="規格ｶﾅ名称"
                          data-text="半角ｶﾅ文字は、文字入力後にキーボードの「F8」を押すと変換されます。"><?= $this->AspitFood->questionIcon() ?></span>
                </td>
            </tr>
            <tr id="daibunruiCode_tr" class="autoShoninItem">
                <?php //「大分類」：セレクトボックス ?>
                <td class="criteria-cell-label-search" id="idDaibunruiSearch">
                    <label>大分類<?= $this->AspitFood->loupeIcon(); ?></label>
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon display-none']); ?>
                </td>
                <td class="criteria-cell-label display-none" id="idDaibunruiSearchDisabled">
                    <label>大分類</label>
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon display-none']); ?>
                </td>
                <td id="daibunruiCell" class="cell-criteria-field gyoshaDelegationInfoText" colspan="<?= $colSpan; ?>">
                    <?= $this->AspitFood->hidden('daibunruiCodeDefault', ['value' => $shokuzai->getValue('daibunruiCode')]) ?>
                    <?= $this->AspitFood->select('daibunruiCode', [], ['class' => 'width-normal required-item gyoshaDelegationItem', 'value' => '0']) ?>
                    <?= $this->AspitFood->hidden('daibunruiName', ['value' => $shokuzai->getValue('daibunruiName')]) ?>
                    <span class="value-label"></span>
                    <span class="form-input-information">登録する食材の分類を選択します。</span>
                    <span class="click-information"
                          data-label="大分類"
                          data-text="登録する食材がどの分類に属するのか選択してください。「必須」表示がある場合は、選択必須です。"
                          data-basetext="登録する食材がどの分類に属するのか選択してください。「必須」表示がある場合は、選択必須です。"
                          data-additionaltext="<br>食材承認後は貴社側の画面では変更出来ません。">
                    <?= $this->AspitFood->questionIcon() ?></span>
                </td>
            </tr>
            <tr id="chubunruiCode_tr" class="chubunruiExistItem">
                <?php //「中分類」：セレクトボックス ?>
                <td class="criteria-cell-label-search" id="idChubunruiSearch">
                    <label>中分類<?= $this->AspitFood->loupeIcon(); ?></label>
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon display-none']); ?>
                </td>
                <td class="criteria-cell-label display-none" id="idChubunruiSearchDisabled">
                    <label>中分類</label>
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon display-none']); ?>
                </td>
                <td id="chubunruiCell" class="cell-criteria-field gyoshaDelegationInfoText" colspan="<?= $colSpan; ?>">
                    <?= $this->AspitFood->hidden('chubunruiCodeDefault', ['value' => $shokuzai->getValue('chubunruiCode')]) ?>
                    <?= $this->AspitFood->select('chubunruiCode', [], ['class' => 'width-normal required-item gyoshaDelegationItem', 'value' => '0']) ?>
                    <?= $this->AspitFood->hidden('chubunruiName', ['value' => $shokuzai->getValue('chubunruiName')]) ?>
                    <span class="value-label"></span>
                    <span class="form-input-information">登録する食材の分類を選択します。</span>
                    <span class="click-information"
                          data-label="中分類"
                          data-text="登録する食材の詳細な分類を選択してください。外食企業本部側で中分類の設定が無い場合は、「無し」が表示されます。"
                          data-basetext="登録する食材の詳細な分類を選択してください。外食企業本部側で中分類の設定が無い場合は、「無し」が表示されます。"
                          data-additionaltext="<br>食材承認後は貴社側の画面では変更出来ません。">
                    <?= $this->AspitFood->questionIcon() ?></span>
                </td>
            </tr>
            <tr>
                <?php //「取扱開始日」：セレクトボックス ?>
                <td class="criteria-cell-label">
                    取扱開始日
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                </td>
                <td class="cell-criteria-field date-format <?= h($shokuzai->getTankaInfoClass('handlingDateStart')); ?>">
                    <?= $this->AspitFood->nengappi('handlingDateStart', $requestData['minYear'], $requestData['maxYear']
                        , h($shokuzai->getDateValue('handlingDateStart')), ['unlimitedYear' => true, 'data-validate' => 'date']); ?>
                    <?php if (!$shokuzai->isUpdateMode()): ?>
                        <span class="form-input-information">食材の取引開始日を入力します。</span>
                    <?php endif; ?>
                    <span class="click-information"
                          data-label="取扱開始日"
                          data-text="注文や伝票登録は取扱開始日以降可能です。"><?= $this->AspitFood->questionIcon() ?></span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field shokuzai-cell-default">
                        <?= $this->AspitFood->hidden('handlingDateStart_kigyo', ['class' => 'width-full', 'value' => $shokuzai->getValue('handlingDateStart_kigyo')]) ?>
                        <span><?= h($shokuzai->getDateValueFormatted('handlingDateStart_kigyo')) ?></span>
                    </td>
                <?php endif; ?>
            </tr>
            <tr>
                <?php //「取扱終了日」：セレクトボックス ?>
                <td class="criteria-cell-label">
                    取扱終了日
                </td>
                <td class="cell-criteria-field date-format <?= h($shokuzai->getTankaInfoClass('handlingDateEnd')); ?>">
                    <?= $this->AspitFood->nengappi('handlingDateEnd', $requestData['minYear'], $requestData['maxYear']
                        , h($shokuzai->getDateValue('handlingDateEnd')), ['unlimitedYear' => true, 'data-validate' => 'date', 'prependBlank' => true]); ?>
                    <?php if (!$shokuzai->isUpdateMode()): ?>
                        <span class="form-input-information">食材の取引終了日を入力します。</span>
                    <?php endif; ?>
                    <span class="click-information"
                          data-label="取扱終了日"
                          data-text="取引終了日以降は、発注画面や伝票登録画面に該当食材が表示されなくなります。"><?= $this->AspitFood->questionIcon() ?></span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field shokuzai-cell-default">
                        <?= $this->AspitFood->hidden('handlingDateEnd_kigyo', ['class' => 'width-full', 'value' => $shokuzai->getValue('handlingDateEnd_kigyo')]) ?>
                        <span><?= h($shokuzai->getDateValueFormatted('handlingDateEnd_kigyo')) ?></span>
                    </td>
                <?php endif; ?>
            </tr>
            <tr>
                <?php //「配送パターン」：セレクトボックス ?>
                <td class="criteria-cell-label" id="idDeliveryPatternSearch">
                    配送パターン
                </td>
                <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                    <?= $this->AspitFood->hidden('deliveryPatternCodeOriginal', ['value' => $shokuzai->getValue('deliveryPatternCodeOriginal')]) ?>
                    <?= $this->AspitFood->hidden('deliveryPatternCodeDefault', ['value' => $shokuzai->getValue('deliveryPatternCode')]) ?>
                    <?= $this->AspitFood->select('deliveryPatternCode', [], ['class' => 'width-normal', 'value' => '0']) ?>
                    <?= $this->AspitFood->hidden('deliveryPatternName') ?>
                    <span class="form-input-information">基本配送以外に設定する場合は選択します。</span>
                    <span class="click-information" data-label="配送パターン"
                          data-text="配送パターンマスタで設定したパターンが表示されます。"><?= $this->AspitFood->questionIcon() ?></span>
                </td>
            </tr>
            <tr class="optionalDeliveryPatternItem">
                <?php //「追加配送パターン」：ボタン ?>
                <td class="criteria-cell-label criteria-label-indent" id="idDeliveryPatternSearch">
                    追加配送パターン
                </td>
                <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                    <div id="optionalDeliveryPatternNameListLabel">
                        <?= h($shokuzai->getValue('optionalDeliveryPatternNameList')); ?>
                    </div>
                    <span class="authority-input">
                    <span id="actionOptionalDeliveryPattern" class="text-button shokuzai-input-button">追加</span>
                    <span class="form-input-information">配送パターンを複数設定する場合は追加を押します。</span>
                </span>

                    <?= $this->AspitFood->hidden('optionalDeliveryPatternCodeList', ['value' => $shokuzai->getValue('optionalDeliveryPatternCodeList')]) ?>
                    <?= $this->AspitFood->hidden('optionalDeliveryPatternCodeListOriginal', ['value' => $shokuzai->getValue('optionalDeliveryPatternCodeListOriginal')]) ?>
                    <?= $this->AspitFood->hidden('optionalDeliveryPatternNameList', ['value' => $shokuzai->getValue('optionalDeliveryPatternNameList')]) ?>
                    <?= $this->AspitFood->hidden('optionalDeliveryPatternNameListOriginal', ['value' => $shokuzai->getValue('optionalDeliveryPatternNameListOriginal')]) ?>
                </td>
            <tr>
            <tr>
                <?php //「温度帯」：セレクトボックス ?>
                <td class="criteria-cell-label">
                    温度帯
                </td>
                <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                    <?= $this->AspitFood->select('temperatureZone', Tmf210ShokuzaiData::getTemperatureZoneList(), ['class' => 'width-select-short', 'value' => $shokuzai->getValue('temperatureZone')]) ?>
                    <span class="form-input-information">食材によって温度帯が異なる場合は選択します。</span>
                </td>
            </tr>
            <?php if ($shiiresakiMaster['FDB使用区分'] === "1"): ?>
                <tr>
                    <?php //「商品情報管理区分」：新規時・ラジオボタン ?>
                    <td class="criteria-cell-label">
                        商品情報管理区分
                    </td>
                    <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                        <?php if (!$shokuzaiRuleMaster->isKigyoOnly_changeAuthorityUpdate_itemInfoKanri() || $shokuzai->isInsertShoninStatus()): ?>
                            <?= $this->AspitFood->radio('itemInfoKanriKubun', Tmf210ShokuzaiData::getItemInfoKanriKubunList(), ['value' => $shokuzai->getValue('itemInfoKanriKubun')]) ?>
                        <?php else: ?>
                            <span><?= h(Tmf210ShokuzaiData::getItemInfoKanriKubunList()[$shokuzai->getValue('itemInfoKanriKubun')]) ?></span>
                            <?= $this->AspitFood->hidden('itemInfoKanriKubun', ['value' => $shokuzai->getValue('itemInfoKanriKubun')]) ?>
                        <?php endif; ?>
                        <?= $this->AspitFood->hidden('itemInfoKanriKubunOriginal', ['value' => $shokuzai->getValue('itemInfoKanriKubunOriginal')]) ?>
                    </td>
                </tr>
                <tr>
                    <?php //「関連商品情報」 ?>
                    <td class="criteria-cell-label">
                        関連商品情報
                    </td>
                    <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                        <?php if (!$shokuzaiRuleMaster->isKigyoOnly_changeAuthorityUpdate_itemInfoKanri() || $shokuzai->isInsertShoninStatus()): ?>
                            <div id="shokuzai_button" class="shokuzai-input-button text-button">食材選択</div>
                            <?= $this->AspitFood->text('txtShohinName', 20, ['id'    => 'shohinInfo_shohinName', 'readonly' => 'readonly',
                                                                             'value' => $shokuzai->getValue('shohinInfo_shohinName'), 'class' => 'text-30']); ?>
                            <br>
                            <div><?= $this->AspitFood->radio('relatedItemInfo', [0 => '企業毎', 1 => '全企業'], ['val' => $shokuzai->getValue('relatedItemInfo')]); ?>
                                <div id="delete_relation_button" class="shokuzai-input-button text-button">関連削除</div>
                            </div>
                        <?php else: ?>
                            <?php if ($shokuzai->hasShohinInfoSetting()): ?>
                                <span><?= h($shokuzai->getValue('shohinInfo_shohinName')); ?></span>
                                <br>
                                <span><?= h(($shokuzai->getValue('relatedItemInfo') === "1") ? '全企業' : '企業毎'); ?></span>
                            <?php endif; ?>
                            <?= $this->AspitFood->hidden('shohinInfo_shohinName', ['value' => $shokuzai->getValue('shohinInfo_shohinName')]) ?>
                            <?= $this->AspitFood->hidden('relatedItemInfo', ['value' => $shokuzai->getValue('relatedItemInfo')]) ?>
                        <?php endif; ?>
                        <?= $this->AspitFood->hidden('shohinInfo_shohinNameOriginal', ['value' => $shokuzai->getValue('shohinInfo_shohinNameOriginal')]) ?>
                        <?= $this->AspitFood->hidden('relatedItemInfoOriginal', ['value' => $shokuzai->getValue('relatedItemInfoOriginal')]) ?>
                    </td>
                </tr>
            <?php endif; ?>
            <tr class="useShoninRouteItem">
                <?php //「承認ルート」：セレクトボックス ?>
                <td class="criteria-cell-label">
                    承認ルート
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                </td>
                <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                    <?= $this->AspitFood->hidden('shokuzaiShoninRouteCodeDefault', ['value' => $shokuzai->getValue('shokuzaiShoninRouteCode')]) ?>
                    <?= $this->AspitFood->select('shokuzaiShoninRouteCode', [], ['class' => 'width-normal required-item', 'value' => '0']) ?>
                    <?= $this->AspitFood->hidden('shokuzaiShoninRouteName') ?>
                    <span class="form-input-information">食材の承認ルートを設定します。</span>
                    <span class="click-information" data-label="承認ルート"
                          data-text="初期値は外食企業本部が設定した承認ルートとなります。<br>
                                承認ルートが異なる場合は、外食企業本部に相談後、変更をしてください。"><?= $this->AspitFood->questionIcon() ?></span>
                </td>
            </tr>
        </table>

        <?php if ($shokuzai->isUpdateMode()): ?>
            <div class="shokuzai-cell-information">
                <label class="cell_field shokuzai-cell-default"></label><span
                        class="cell_span">：&nbsp;&nbsp; 登録先企業での設定情報</span>
                <label class="cell_field shokuzai-cell-changed"></label><span
                        class="cell_span">：&nbsp;&nbsp; 企業と内容が異なる項目</span>
                <label class="cell_field shokuzai-cell-caution"></label><span
                        class="cell_span">：&nbsp;&nbsp; 企業と内容が異なる項目（注意項目）</span>
            </div>
        <?php endif; ?>

        <div id="actionNewTankaSetting"
             class="shokuzai-input-button text-button <?= $shokuzai->isUpdateMode() ? '' : 'display-none'; ?>">
            新たな単価を設定する
        </div>
        <div id="actionEditTanka"
             class="shokuzai-input-button text-button <?= $shokuzai->isUpdateMode() ? '' : 'display-none'; ?>">
            単価設定を上書き修正する
        </div>

        <table id="criteriaTankaTable" class="criteria-table">
            <colgroup class="table-col-width">
                <col>
                <col>
                <col>
                <col>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <col>
                    <col>
                    <col>
                <?php endif; ?>
            </colgroup>
            <?php if (!$shokuzai->isUpdateMode()): ?>
                <tr>
                    <td id="tankaSettingHeader" class="criteria-cell-label table-cell-center"
                        colspan="<?= h($colSpan_tankaHeader + 1); ?>">単価設定
                    </td>
                </tr>
            <?php endif; ?>
            <tr id="tankaNHeaderTr" class="display-none">
                <td class="criteria-cell-label">単価の重複設定</td>
                <td class="criteria-cell-label table-cell-center tankaNArea_1" colspan="<?= $colSpan; ?>">
                    <div class="flexbox-space-between">
                        <div>
                            <div class="shokuzai-tanka-button text-button visibility-hidden">
                                〇〇〇〇<?php // 配置調整用ダミー ?></div>
                        </div>
                        <div class="price_header">単価</div>
                        <div>
                            <div id="addTanka2button" class="shokuzai-tanka-button text-button visibility-hidden">単価追加
                            </div>
                        </div>
                    </div>
                </td>
                <td class="criteria-cell-label table-cell-center useTankaNItem tankaNArea_2" colspan="<?= $colSpan; ?>">
                    <div class="flexbox-space-between">
                        <div>
                            <div id="deleteTanka2button" class="shokuzai-tanka-button text-button visibility-hidden">
                                単価削除
                            </div>
                        </div>
                        <div class="price_header">単価２
                        </div>
                        <div>
                            <div id="addTanka3button" class="shokuzai-tanka-button text-button visibility-hidden">単価追加
                            </div>
                        </div>
                    </div>
                </td>
                <td class="criteria-cell-label table-cell-center useTankaNItem tankaNArea_3" colspan="<?= $colSpan; ?>">
                    <div class="flexbox-space-between">
                        <div>
                            <div id="deleteTanka3button" class="shokuzai-tanka-button text-button visibility-hidden">
                                単価削除
                            </div>
                        </div>
                        <div class="price_header">単価３
                        </div>
                        <div>
                            <div class="shokuzai-tanka-button text-button visibility-hidden">
                                〇〇〇〇<?php // 配置調整用ダミー ?></div>
                        </div>

                    </div>
                </td>
            </tr>
            <?php // 新規時は、単価設定→新単価設定 の順で表示する ?>
            <?php if (!$shokuzai->isUpdateMode()): ?>
                <tr>
                    <?php //「本部単価」：テキストボックス ?>
                    <td class="criteria-cell-label">
                        本部単価
                        <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                    </td>
                    <td class="cell-criteria-field tankaNArea_1 <?= h($shokuzai->getTankaInfoClass('honbuTanka')); ?>">
                        <?php // １価 ?>
                        <span class="tanka-label"><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('honbuTanka'), 2, true)); ?></span>
                        <?= $this->AspitFood->text('honbuTanka', 10, ['class' => 'numeric-9 required-item tanka-input', 'placeholder' => '120', 'data-validate' => 'positiveNumeric',
                                                                      'value' => Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('honbuTanka'), 2, false)]); ?>
                        <span class="form-input-validation">（整数7桁、小数2桁以内）</span>
                        <span class="click-information" data-label="本部単価"
                              data-text="単価単位「1」あたりの価格を入力します。<br>（例１）単価単位が「個」の場合1個の価格<br>（例２）単価単位が「ケース」の場合、1ケースの価格"><?= $this->AspitFood->questionIcon() ?></span>
                    </td>
                    <?php if ($shokuzai->isUpdateMode()): ?>
                        <td class="cell-criteria-field tankaNArea_1 shokuzai-cell-default">
                            <?php // １価（企業情報） ?>
                            <?= $this->AspitFood->hidden('honbuTanka_kigyo', ['value' => $shokuzai->getValue('honbuTanka_kigyo')]) ?>
                            <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('honbuTanka_kigyo'), 2, true)); ?></span>
                        </td>
                    <?php endif; ?>
                    <td class="cell-criteria-field useTankaNItem tankaNArea_2 <?= h($shokuzai->getTankaInfoClass('honbuTanka_2')); ?>">
                        <?php // ２価 ?>
                        <span class="tanka-label"><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('honbuTanka_2'), 2, true)); ?></span>
                        <?= $this->AspitFood->text('honbuTanka_2', 10, ['class' => 'numeric-9 tanka-input validate-through', 'placeholder' => '120', 'data-validate' => 'positiveNumeric',
                                                                        'value' => Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('honbuTanka_2'), 2, false)]); ?>
                        <span class="form-input-validation">（整数7桁、小数2桁以内）</span>
                    </td>
                    <?php if ($shokuzai->isUpdateMode()): ?>
                        <td class="cell-criteria-field useTankaNItem tankaNArea_2 shokuzai-cell-default">
                            <?php // ２価（企業情報） ?>
                            <?= $this->AspitFood->hidden('honbuTanka_2_kigyo', ['value' => $shokuzai->getValue('honbuTanka_2_kigyo')]) ?>
                            <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('honbuTanka_2_kigyo'), 2, true)); ?></span>
                        </td>
                    <?php endif; ?>
                    <td class="cell-criteria-field useTankaNItem tankaNArea_3 <?= h($shokuzai->getTankaInfoClass('honbuTanka_3')); ?>">
                        <?php // ３価 ?>
                        <span class="tanka-label"><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('honbuTanka_3'), 2, true)); ?></span>
                        <?= $this->AspitFood->text('honbuTanka_3', 10, ['class' => 'numeric-9 tanka-input validate-through', 'placeholder' => '120', 'data-validate' => 'positiveNumeric',
                                                                        'value' => Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('honbuTanka_3'), 2, false)]); ?>
                        <span class="form-input-validation">（整数7桁、小数2桁以内）</span>
                    </td>
                    <?php if ($shokuzai->isUpdateMode()): ?>
                        <td class="cell-criteria-field useTankaNItem tankaNArea_3 shokuzai-cell-default">
                            <?php // ３価（企業情報） ?>
                            <?= $this->AspitFood->hidden('honbuTanka_3_kigyo', ['value' => $shokuzai->getValue('honbuTanka_3_kigyo')]) ?>
                            <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('honbuTanka_3_kigyo'), 2, true)); ?></span>
                        </td>
                    <?php endif; ?>
                </tr>
                <tr>
                    <?php //「店舗単価」：テキストボックス ?>
                    <td class="criteria-cell-label">
                        店舗単価
                        <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                    </td>
                    <td class="cell-criteria-field tankaNArea_1 <?= h($shokuzai->getTankaInfoClass('tenpoTanka')); ?>">
                        <?php // １価 ?>
                        <span class="tanka-label"><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('tenpoTanka'), 2, true)); ?></span>
                        <?= $this->AspitFood->text('tenpoTanka', 10, ['class' => 'numeric-9 required-item tanka-input', 'placeholder' => '120', 'data-validate' => 'positiveNumeric',
                                                                      'value' => Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('tenpoTanka'), 2, false)]); ?>
                        <span id="tenpoTankaLabel"></span>
                        <span class="click-information" data-label="店舗単価"
                              data-text="外食企業本部から特に指示がない場合は、本部単価と同じ単価を入力します。"><?= $this->AspitFood->questionIcon() ?></span>
                        <br>
                        <span class="tanka-label">（<?= h(Tmf210ShokuzaiData::getTankaKubunList()[$shokuzai->getValue('tenpoTankaKubun')]) ?>
                            ）</span>
                        <?= $this->AspitFood->select('tenpoTankaKubun', Tmf210ShokuzaiData::getTankaKubunList(), ['class' => 'width-select-short tanka-input validate-through', 'value' => $shokuzai->getValue('tenpoTankaKubun')]) ?>
                        <span class="form-input-validation tenpoTankaDigitInfo">（整数7桁、小数2桁以内）</span>
                    </td>
                    <?php if ($shokuzai->isUpdateMode()): ?>
                        <td class="cell-criteria-field tankaNArea_1 shokuzai-cell-default">
                            <?php // １価（企業情報） ?>
                            <?= $this->AspitFood->hidden('tenpoTanka_kigyo', ['value' => $shokuzai->getValue('tenpoTanka_kigyo')]) ?>
                            <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('tenpoTanka_kigyo'), 2, true)); ?></span>
                            <span id="tenpoTankaLabel_kigyo"></span>
                            <br>
                            <?= $this->AspitFood->hidden('tenpoTankaKubun_kigyo', ['value' => $shokuzai->getValue('tenpoTankaKubun_kigyo')]) ?>
                            <span>（<?= h(Tmf210ShokuzaiData::getTankaKubunList()[$shokuzai->getValue('tenpoTankaKubun_kigyo')]) ?>
                                ）</span>
                        </td>
                    <?php endif; ?>
                    <td class="cell-criteria-field useTankaNItem tankaNArea_2 <?= h($shokuzai->getTankaInfoClass('tenpoTanka_2')); ?>">
                        <?php // ２価 ?>
                        <span class="tanka-label"><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('tenpoTanka_2'), 2, true)); ?></span>
                        <?= $this->AspitFood->text('tenpoTanka_2', 10, ['class' => 'numeric-9 tanka-input validate-through', 'placeholder' => '120', 'data-validate' => 'positiveNumeric',
                                                                        'value' => Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('tenpoTanka_2'), 2, false)]); ?>
                        <span id="tenpoTankaLabel_2"></span>
                        <br>
                        <span class="tanka-label">（<?= h(Tmf210ShokuzaiData::getTankaKubunList()[$shokuzai->getValue('tenpoTankaKubun_2')]) ?>
                            ）</span>
                        <?= $this->AspitFood->select('tenpoTankaKubun_2', Tmf210ShokuzaiData::getTankaKubunList(), ['class' => 'width-select-short tanka-input validate-through', 'value' => $shokuzai->getValue('tenpoTankaKubun_2')]) ?>
                        <span class="form-input-validation tenpoTankaDigitInfo">（整数7桁、小数2桁以内）</span>
                    </td>
                    <?php if ($shokuzai->isUpdateMode()): ?>
                        <td class="cell-criteria-field useTankaNItem tankaNArea_2 shokuzai-cell-default">
                            <?php // ２価（企業情報） ?>
                            <?= $this->AspitFood->hidden('tenpoTanka_2_kigyo', ['value' => $shokuzai->getValue('tenpoTanka_2_kigyo')]) ?>
                            <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('tenpoTanka_2_kigyo'), 2, true)); ?></span>
                            <span id="tenpoTankaLabel_2_kigyo"></span>
                            <br>
                            <?= $this->AspitFood->hidden('tenpoTankaKubun_2_kigyo', ['value' => $shokuzai->getValue('tenpoTankaKubun_2_kigyo')]) ?>
                            <span>（<?= h(Tmf210ShokuzaiData::getTankaKubunList()[$shokuzai->getValue('tenpoTankaKubun_2_kigyo')]) ?>
                                ）</span>
                        </td>
                    <?php endif; ?>
                    <td class="cell-criteria-field useTankaNItem tankaNArea_3 <?= h($shokuzai->getTankaInfoClass('tenpoTanka_3')); ?>">
                        <?php // ３価 ?>
                        <span class="tanka-label"><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('tenpoTanka_3'), 2, true)); ?></span>
                        <?= $this->AspitFood->text('tenpoTanka_3', 10, ['class' => 'numeric-9 tanka-input validate-through', 'placeholder' => '120', 'data-validate' => 'positiveNumeric',
                                                                        'value' => Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('tenpoTanka_3'), 2, false)]); ?>
                        <span id="tenpoTankaLabel_3"></span>
                        <br>
                        <span class="tanka-label">（<?= h(Tmf210ShokuzaiData::getTankaKubunList()[$shokuzai->getValue('tenpoTankaKubun_3')]) ?>
                            ）</span>
                        <?= $this->AspitFood->select('tenpoTankaKubun_3', Tmf210ShokuzaiData::getTankaKubunList(), ['class' => 'width-select-short tanka-input validate-through', 'value' => $shokuzai->getValue('tenpoTankaKubun_3')]) ?>
                        <span class="form-input-validation tenpoTankaDigitInfo">（整数7桁、小数2桁以内）</span>
                    </td>
                    <?php if ($shokuzai->isUpdateMode()): ?>
                        <td class="cell-criteria-field useTankaNItem tankaNArea_3 shokuzai-cell-default">
                            <?php // ３価（企業情報） ?>
                            <?= $this->AspitFood->hidden('tenpoTanka_3_kigyo', ['value' => $shokuzai->getValue('tenpoTanka_3_kigyo')]) ?>
                            <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('tenpoTanka_3_kigyo'), 2, true)); ?></span>
                            <span id="tenpoTankaLabel_3_kigyo"></span>
                            <br>
                            <?= $this->AspitFood->hidden('tenpoTankaKubun_3_kigyo', ['value' => $shokuzai->getValue('tenpoTankaKubun_3_kigyo')]) ?>
                            <span>（<?= h(Tmf210ShokuzaiData::getTankaKubunList()[$shokuzai->getValue('tenpoTankaKubun_3_kigyo')]) ?>
                                ）</span>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endif; ?>
            <?php if (!$shokuzai->isUpdateMode()): ?>
                <tr id="header_newTanka">
                    <td class="criteria-cell-label">新単価設定</td>
                    <td id="setNewTankaCell" class="criteria-cell-field" colspan="<?= h($colSpan_tankaHeader); ?>">
                        <div id="setNewTanka_InsertMode" class="shokuzai-input-button text-button">新たな単価を設定する</div>
                    </td>
                </tr>
            <?php endif; ?>

            <tr class="display-none newTankaArea">
                <td id="newTankaSettingHeader" class="criteria-cell-label table-cell-center"
                    colspan="<?= h($colSpan_tankaHeader + 1); ?>">新単価設定
                </td>
            </tr>
            <tr id="tankaRowCountTr" class="display-none newTankaArea">
                <td class="criteria-cell-label">
                    新単価開始日
                </td>
                <td class="cell-criteria-field date-format tankaNArea_1 <?= h($shokuzai->getTankaInfoClass('newTankaBeginDate')); ?>">
                    <?php // １価 ?>
                    <span id="newTankaBeginDateLabel"
                          class="tanka-label"><?= h($shokuzai->getDateValueFormatted('newTankaBeginDate', 'より適用されます')) ?></span>
                    <span class="tanka-input"><?= $this->AspitFood->nengappi('newTankaBeginDate', $requestData['minYear'], $requestData['maxYear']
                            , h($shokuzai->getDateValue('newTankaBeginDate')), ['class' => '', 'unlimitedYear' => true, 'data-validate' => 'date', 'prependBlank' => true]); ?></span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field date-format tankaNArea_1 shokuzai-cell-default">
                        <?php // １価（企業情報） ?>
                        <?= $this->AspitFood->hidden('newTankaBeginDate_kigyo', ['value' => $shokuzai->getValue('newTankaBeginDate_kigyo')]) ?>
                        <span><?= h($shokuzai->getDateValueFormatted('newTankaBeginDate_kigyo', 'より適用されます')) ?></span>
                    </td>
                <?php endif; ?>
                <td class="cell-criteria-field date-format useTankaNItem tankaNArea_2"><?php // ２価 ?></td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field date-format useTankaNItem tankaNArea_2 shokuzai-cell-default"><?php // ２価（企業情報） ?></td>
                <?php endif; ?>
                <td class="cell-criteria-field date-format useTankaNItem tankaNArea_3"><?php // ３価 ?></td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field date-format useTankaNItem tankaNArea_3 shokuzai-cell-default"><?php // ３価（企業情報） ?></td>
                <?php endif; ?>
            </tr>
            <tr class="display-none newTankaArea">
                <?php //「本部新単価」：テキストボックス ?>
                <td class="criteria-cell-label">
                    本部新単価
                </td>
                <td class="cell-criteria-field tankaNArea_1 <?= h($shokuzai->getTankaInfoClass('newHonbuTanka')); ?>">
                    <?php // １価 ?>
                    <span id="label_newHonbuTanka"
                          class="tanka-label"><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('newHonbuTanka'), 2, true)); ?></span>
                    <?= $this->AspitFood->text('newHonbuTanka', 10, ['class' => 'numeric-9 tanka-input', 'placeholder' => '120', 'data-validate' => 'positiveNumeric',
                                                                     'value' => Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('newHonbuTanka'), 2, false)]); ?>
                    <span class="form-input-validation">（整数7桁、小数2桁以内）</span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field tankaNArea_1 shokuzai-cell-default">
                        <?php // １価（企業情報） ?>
                        <?= $this->AspitFood->hidden('newHonbuTanka_kigyo', ['value' => $shokuzai->getValue('newHonbuTanka_kigyo')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('newHonbuTanka_kigyo'), 2, true)); ?></span>
                    </td>
                <?php endif; ?>
                <td class="cell-criteria-field useTankaNItem tankaNArea_2 <?= h($shokuzai->getTankaInfoClass('newHonbuTanka_2')); ?>">
                    <?php // ２価 ?>
                    <span id="label_newHonbuTanka_2"
                          class="tanka-label"><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('newHonbuTanka_2'), 2, true)); ?></span>
                    <?= $this->AspitFood->text('newHonbuTanka_2', 10, ['class' => 'numeric-9 tanka-input validate-through', 'placeholder' => '120', 'data-validate' => 'positiveNumeric',
                                                                       'value' => Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('newHonbuTanka_2'), 2, false)]); ?>
                    <span class="form-input-validation">（整数7桁、小数2桁以内）</span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field useTankaNItem tankaNArea_2 shokuzai-cell-default">
                        <?php // ２価（企業情報） ?>
                        <?= $this->AspitFood->hidden('newHonbuTanka_2_kigyo', ['value' => $shokuzai->getValue('newHonbuTanka_2_kigyo')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('newHonbuTanka_2_kigyo'), 2, true)); ?></span>
                    </td>
                <?php endif; ?>
                <td class="cell-criteria-field useTankaNItem tankaNArea_3 <?= h($shokuzai->getTankaInfoClass('newHonbuTanka_3')); ?>">
                    <?php // ３価 ?>
                    <span id="label_newHonbuTanka_3"
                          class="tanka-label"><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('newHonbuTanka_3'), 2, true)); ?></span>
                    <?= $this->AspitFood->text('newHonbuTanka_3', 10, ['class' => 'numeric-9 tanka-input validate-through', 'placeholder' => '120', 'data-validate' => 'positiveNumeric',
                                                                       'value' => Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('newHonbuTanka_3'), 2, false)]); ?>
                    <span class="form-input-validation">（整数7桁、小数2桁以内）</span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field useTankaNItem tankaNArea_3 shokuzai-cell-default">
                        <?php // ３価（企業情報） ?>
                        <?= $this->AspitFood->hidden('newHonbuTanka_3_kigyo', ['value' => $shokuzai->getValue('newHonbuTanka_3_kigyo')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('newHonbuTanka_3_kigyo'), 2, true)); ?></span>
                    </td>
                <?php endif; ?>
            </tr>
            <tr class="display-none newTankaArea">
                <?php //「店舗新単価」：テキストボックス,セレクトボックス ?>
                <td class="criteria-cell-label">
                    店舗新単価
                </td>
                <td class="cell-criteria-field tankaNArea_1 <?= h($shokuzai->getTankaInfoClass('newTenpoTanka')); ?>">
                    <?php // １価 ?>
                    <span id="label_newTenpoTanka"
                          class="tanka-label"><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('newTenpoTanka'), 2, true)); ?></span>
                    <?= $this->AspitFood->text('newTenpoTanka', 10, ['class' => 'numeric-9 tanka-input', 'placeholder' => '120', 'data-validate' => 'positiveNumeric',
                                                                     'value' => Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('newTenpoTanka'), 2, false)]); ?>
                    <span id="newTenpoTankaLabel"></span>
                    <br>
                    <span id="label_newTenpoTankaKubun"
                          class="tanka-label">（<?= h(Tmf210ShokuzaiData::getTankaKubunList()[$shokuzai->getValue('newTenpoTankaKubun')]) ?>
                        ）</span>
                    <?= $this->AspitFood->select('newTenpoTankaKubun', Tmf210ShokuzaiData::getTankaKubunList(), ['class' => 'width-select-short tanka-input validate-through', 'value' => $shokuzai->getValue('newTenpoTankaKubun')]) ?>
                    <span class="form-input-validation tenpoTankaDigitInfo">（整数7桁、小数2桁以内）</span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field tankaNArea_1 shokuzai-cell-default">
                        <?php // １価（企業情報） ?>
                        <?= $this->AspitFood->hidden('newTenpoTanka_kigyo', ['value' => $shokuzai->getValue('newTenpoTanka_kigyo')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('newTenpoTanka_kigyo'), 2, true)); ?></span>
                        <span id="newTenpoTankaLabel_kigyo"></span>
                        <br>
                        <?= $this->AspitFood->hidden('newTenpoTankaKubun_kigyo', ['value' => $shokuzai->getValue('newTenpoTankaKubun_kigyo')]) ?>
                        <span>（<?= h(Tmf210ShokuzaiData::getTankaKubunList()[$shokuzai->getValue('newTenpoTankaKubun_kigyo')]) ?>
                            ）</span>
                    </td>
                <?php endif; ?>
                <td class="cell-criteria-field useTankaNItem tankaNArea_2 <?= h($shokuzai->getTankaInfoClass('newTenpoTanka_2')); ?>">
                    <?php // ２価 ?>
                    <span id="label_newTenpoTanka_2"
                          class="tanka-label"><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('newTenpoTanka_2'), 2, true)); ?></span>
                    <?= $this->AspitFood->text('newTenpoTanka_2', 10, ['class' => 'numeric-9 tanka-input validate-through', 'placeholder' => '120', 'data-validate' => 'positiveNumeric',
                                                                       'value' => Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('newTenpoTanka_2'), 2, false)]); ?>
                    <span id="newTenpoTankaLabel_2"></span>
                    <br>
                    <span id="label_newTenpoTankaKubun_2"
                          class="tanka-label">（<?= h(Tmf210ShokuzaiData::getTankaKubunList()[$shokuzai->getValue('newTenpoTankaKubun_2')]) ?>
                        ）</span>
                    <?= $this->AspitFood->select('newTenpoTankaKubun_2', Tmf210ShokuzaiData::getTankaKubunList(), ['class' => 'width-select-short tanka-input validate-through', 'value' => $shokuzai->getValue('newTenpoTankaKubun_2')]) ?>
                    <span class="form-input-validation tenpoTankaDigitInfo">（整数7桁、小数2桁以内）</span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field useTankaNItem tankaNArea_2 shokuzai-cell-default">
                        <?php // ２価（企業情報） ?>
                        <?= $this->AspitFood->hidden('newTenpoTanka_2_kigyo', ['value' => $shokuzai->getValue('newTenpoTanka_2_kigyo')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('newTenpoTanka_2_kigyo'), 2, true)); ?></span>
                        <span id="newTenpoTankaLabel_2_kigyo"></span>
                        <br>
                        <?= $this->AspitFood->hidden('newTenpoTankaKubun_2_kigyo', ['value' => $shokuzai->getValue('newTenpoTankaKubun_2_kigyo')]) ?>
                        <span>（<?= h(Tmf210ShokuzaiData::getTankaKubunList()[$shokuzai->getValue('newTenpoTankaKubun_2_kigyo')]) ?>
                            ）</span>
                    </td>
                <?php endif; ?>
                <td class="cell-criteria-field useTankaNItem tankaNArea_3 <?= h($shokuzai->getTankaInfoClass('newTenpoTanka_3')); ?>">
                    <?php // ３価 ?>
                    <span id="label_newTenpoTanka_3"
                          class="tanka-label"><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('newTenpoTanka_3'), 2, true)); ?></span>
                    <?= $this->AspitFood->text('newTenpoTanka_3', 10, ['class' => 'numeric-9 tanka-input validate-through', 'placeholder' => '120', 'data-validate' => 'positiveNumeric',
                                                                       'value' => Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('newTenpoTanka_3'), 2, false)]); ?>
                    <span id="newTenpoTankaLabel_3"></span>
                    <br>
                    <span id="label_newTenpoTankaKubun_3"
                          class="tanka-label">（<?= h(Tmf210ShokuzaiData::getTankaKubunList()[$shokuzai->getValue('newTenpoTankaKubun_3')]) ?>
                        ）</span>
                    <?= $this->AspitFood->select('newTenpoTankaKubun_3', Tmf210ShokuzaiData::getTankaKubunList(), ['class' => 'width-select-short tanka-input validate-through', 'value' => $shokuzai->getValue('newTenpoTankaKubun_3')]) ?>
                    <span class="form-input-validation tenpoTankaDigitInfo">（整数7桁、小数2桁以内）</span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field useTankaNItem tankaNArea_3 shokuzai-cell-default">
                        <?php // ３価（企業情報） ?>
                        <?= $this->AspitFood->hidden('newTenpoTanka_3_kigyo', ['value' => $shokuzai->getValue('newTenpoTanka_3_kigyo')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('newTenpoTanka_3_kigyo'), 2, true)); ?></span>
                        <span id="newTenpoTankaLabel_3_kigyo"></span>
                        <br>
                        <?= $this->AspitFood->hidden('newTenpoTankaKubun_3_kigyo', ['value' => $shokuzai->getValue('newTenpoTankaKubun_3_kigyo')]) ?>
                        <span>（<?= h(Tmf210ShokuzaiData::getTankaKubunList()[$shokuzai->getValue('newTenpoTankaKubun_3_kigyo')]) ?>
                            ）</span>
                    </td>
                <?php endif; ?>
            </tr>

            <?php // 更新時は、新単価設定→単価設定 の順で表示する ?>
            <?php if ($shokuzai->isUpdateMode()): ?>
                <tr>
                    <td id="tankaSettingHeader" class="criteria-cell-label table-cell-center"
                        colspan="<?= h($colSpan_tankaHeader + 1); ?>">単価設定
                    </td>
                </tr>
                <tr class="display-none newTankaArea">
                    <td class="criteria-cell-label">
                        単価終了日
                    </td>
                    <td class="cell-criteria-field date-format tankaNArea_1 <?= h($shokuzai->getTankaInfoClass('newTankaBeginDate')); ?>">
                        <?php // １価 ?>
                        <span id="currentTankaEndDateLabel"><?= h($shokuzai->getCurrentTankaEndDate($shokuzai->getDateValue('newTankaBeginDate'))) ?></span>
                    </td>
                    <?php if ($shokuzai->isUpdateMode()): ?>
                        <td class="cell-criteria-field date-format tankaNArea_1 shokuzai-cell-default">
                            <?php // １価（企業情報） ?>
                            <span><?= h($shokuzai->getCurrentTankaEndDate($shokuzai->getDateValue('newTankaBeginDate_kigyo'))) ?></span>
                        </td>
                    <?php endif; ?>
                    <td class="cell-criteria-field date-format useTankaNItem tankaNArea_2"><?php // ２価 ?></td>
                    <?php if ($shokuzai->isUpdateMode()): ?>
                        <td class="cell-criteria-field date-format useTankaNItem tankaNArea_2 shokuzai-cell-default"><?php // ２価（企業情報） ?></td>
                    <?php endif; ?>
                    <td class="cell-criteria-field date-format useTankaNItem tankaNArea_3"><?php // ３価 ?></td>
                    <?php if ($shokuzai->isUpdateMode()): ?>
                        <td class="cell-criteria-field date-format useTankaNItem tankaNArea_3 shokuzai-cell-default"><?php // ３価（企業情報） ?></td>
                    <?php endif; ?>
                </tr>
                <tr>
                    <?php //「本部単価」：テキストボックス ?>
                    <td class="criteria-cell-label">
                        本部単価
                        <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                    </td>
                    <td class="cell-criteria-field tankaNArea_1 <?= h($shokuzai->getTankaInfoClass('honbuTanka')); ?>">
                        <?php // １価 ?>
                        <span id="label_honbuTanka"
                              class="tanka-label"><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('honbuTanka'), 2, true)); ?></span>
                        <?= $this->AspitFood->text('honbuTanka', 10, ['class' => 'numeric-9 required-item tanka-input', 'placeholder' => '120', 'data-validate' => 'positiveNumeric',
                                                                      'value' => Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('honbuTanka'), 2, false)]); ?>
                        <span class="form-input-validation">（整数7桁、小数2桁以内）</span>
                        <span class="click-information" data-label="本部単価"
                              data-text="単価単位「1」あたりの価格を入力します。<br>（例１）単価単位が「個」の場合1個の価格<br>（例２）単価単位が「ケース」の場合、1ケースの価格"><?= $this->AspitFood->questionIcon(['class' => 'image-icon tanka-input']) ?></span>
                    </td>
                    <?php if ($shokuzai->isUpdateMode()): ?>
                        <td class="cell-criteria-field tankaNArea_1 shokuzai-cell-default">
                            <?php // １価（企業情報） ?>
                            <?= $this->AspitFood->hidden('honbuTanka_kigyo', ['value' => $shokuzai->getValue('honbuTanka_kigyo')]) ?>
                            <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('honbuTanka_kigyo'), 2, true)); ?></span>
                        </td>
                    <?php endif; ?>
                    <td class="cell-criteria-field useTankaNItem tankaNArea_2 <?= h($shokuzai->getTankaInfoClass('honbuTanka_2')); ?>">
                        <?php // ２価 ?>
                        <span id="label_honbuTanka_2"
                              class="tanka-label"><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('honbuTanka_2'), 2, true)); ?></span>
                        <?= $this->AspitFood->text('honbuTanka_2', 10, ['class' => 'numeric-9 tanka-input', 'placeholder' => '120', 'data-validate' => 'positiveNumeric',
                                                                        'value' => Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('honbuTanka_2'), 2, false)]); ?>
                        <span class="form-input-validation">（整数7桁、小数2桁以内）</span>
                    </td>
                    <?php if ($shokuzai->isUpdateMode()): ?>
                        <td class="cell-criteria-field useTankaNItem tankaNArea_2 shokuzai-cell-default">
                            <?php // ２価（企業情報） ?>
                            <?= $this->AspitFood->hidden('honbuTanka_2_kigyo', ['value' => $shokuzai->getValue('honbuTanka_2_kigyo')]) ?>
                            <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('honbuTanka_2_kigyo'), 2, true)); ?></span>
                        </td>
                    <?php endif; ?>
                    <td class="cell-criteria-field useTankaNItem tankaNArea_3 <?= h($shokuzai->getTankaInfoClass('honbuTanka_3')); ?>">
                        <?php // ３価 ?>
                        <span id="label_honbuTanka_3"
                              class="tanka-label"><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('honbuTanka_3'), 2, true)); ?></span>
                        <?= $this->AspitFood->text('honbuTanka_3', 10, ['class' => 'numeric-9 tanka-input', 'placeholder' => '120', 'data-validate' => 'positiveNumeric',
                                                                        'value' => Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('honbuTanka_3'), 2, false)]); ?>
                        <span class="form-input-validation">（整数7桁、小数2桁以内）</span>
                    </td>
                    <?php if ($shokuzai->isUpdateMode()): ?>
                        <td class="cell-criteria-field useTankaNItem tankaNArea_3 shokuzai-cell-default">
                            <?php // ３価（企業情報） ?>
                            <?= $this->AspitFood->hidden('honbuTanka_3_kigyo', ['value' => $shokuzai->getValue('honbuTanka_3_kigyo')]) ?>
                            <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('honbuTanka_3_kigyo'), 2, true)); ?></span>
                        </td>
                    <?php endif; ?>
                </tr>
                <tr>
                    <?php //「店舗単価」：テキストボックス ?>
                    <td class="criteria-cell-label">
                        店舗単価
                        <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                    </td>
                    <td class="cell-criteria-field tankaNArea_1 <?= h($shokuzai->getTankaInfoClass('tenpoTanka')); ?>">
                        <?php // １価 ?>
                        <span id="label_tenpoTanka"
                              class="tanka-label"><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('tenpoTanka'), 2, true)); ?></span>
                        <?= $this->AspitFood->text('tenpoTanka', 10, ['class' => 'numeric-9 required-item tanka-input', 'placeholder' => '120', 'data-validate' => 'positiveNumeric',
                                                                      'value' => Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('tenpoTanka'), 2, false)]); ?>
                        <span id="tenpoTankaLabel"></span>
                        <span class="click-information" data-label="店舗単価"
                              data-text="外食企業本部から特に指示がない場合は、本部単価と同じ単価を入力します。"><?= $this->AspitFood->questionIcon(['class' => 'image-icon tanka-input']) ?></span>
                        <br>
                        <span id="label_tenpoTankaKubun"
                              class="tanka-label">（<?= h(Tmf210ShokuzaiData::getTankaKubunList()[$shokuzai->getValue('tenpoTankaKubun')]) ?>
                            ）</span>
                        <?= $this->AspitFood->select('tenpoTankaKubun', Tmf210ShokuzaiData::getTankaKubunList(), ['class' => 'width-select-short tanka-input', 'value' => $shokuzai->getValue('tenpoTankaKubun')]) ?>
                        <span class="form-input-validation tenpoTankaDigitInfo">（整数7桁、小数2桁以内）</span>
                    </td>
                    <?php if ($shokuzai->isUpdateMode()): ?>
                        <td class="cell-criteria-field tankaNArea_1 shokuzai-cell-default">
                            <?php // １価（企業情報） ?>
                            <?= $this->AspitFood->hidden('tenpoTanka_kigyo', ['value' => $shokuzai->getValue('tenpoTanka_kigyo')]) ?>
                            <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('tenpoTanka_kigyo'), 2, true)); ?></span>
                            <span id="tenpoTankaLabel_kigyo"></span>
                            <br>
                            <?= $this->AspitFood->hidden('tenpoTankaKubun_kigyo', ['value' => $shokuzai->getValue('tenpoTankaKubun_kigyo')]) ?>
                            <span>（<?= h(Tmf210ShokuzaiData::getTankaKubunList()[$shokuzai->getValue('tenpoTankaKubun_kigyo')]) ?>
                                ）</span>
                        </td>
                    <?php endif; ?>
                    <td class="cell-criteria-field useTankaNItem tankaNArea_2 <?= h($shokuzai->getTankaInfoClass('tenpoTanka_2')); ?>">
                        <?php // ２価 ?>
                        <span id="label_tenpoTanka_2"
                              class="tanka-label"><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('tenpoTanka_2'), 2, true)); ?></span>
                        <?= $this->AspitFood->text('tenpoTanka_2', 10, ['class' => 'numeric-9 tanka-input', 'placeholder' => '120', 'data-validate' => 'positiveNumeric',
                                                                        'value' => Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('tenpoTanka_2'), 2, false)]); ?>
                        <span id="tenpoTankaLabel_2"></span>
                        <br>
                        <span id="label_tenpoTankaKubun_2"
                              class="tanka-label">（<?= h(Tmf210ShokuzaiData::getTankaKubunList()[$shokuzai->getValue('tenpoTankaKubun_2')]) ?>
                            ）</span>
                        <?= $this->AspitFood->select('tenpoTankaKubun_2', Tmf210ShokuzaiData::getTankaKubunList(), ['class' => 'width-select-short tanka-input', 'value' => $shokuzai->getValue('tenpoTankaKubun_2')]) ?>
                        <span class="form-input-validation tenpoTankaDigitInfo">（整数7桁、小数2桁以内）</span>
                    </td>
                    <?php if ($shokuzai->isUpdateMode()): ?>
                        <td class="cell-criteria-field useTankaNItem tankaNArea_2 shokuzai-cell-default">
                            <?php // ２価（企業情報） ?>
                            <?= $this->AspitFood->hidden('tenpoTanka_2_kigyo', ['value' => $shokuzai->getValue('tenpoTanka_2_kigyo')]) ?>
                            <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('tenpoTanka_2_kigyo'), 2, true)); ?></span>
                            <span id="tenpoTankaLabel_2_kigyo"></span>
                            <br>
                            <?= $this->AspitFood->hidden('tenpoTankaKubun_2_kigyo', ['value' => $shokuzai->getValue('tenpoTankaKubun_2_kigyo')]) ?>
                            <span>（<?= h(Tmf210ShokuzaiData::getTankaKubunList()[$shokuzai->getValue('tenpoTankaKubun_2_kigyo')]) ?>
                                ）</span>
                        </td>
                    <?php endif; ?>
                    <td class="cell-criteria-field useTankaNItem tankaNArea_3 <?= h($shokuzai->getTankaInfoClass('tenpoTanka_3')); ?>">
                        <?php // ３価 ?>
                        <span id="label_tenpoTanka_3"
                              class="tanka-label"><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('tenpoTanka_3'), 2, true)); ?></span>
                        <?= $this->AspitFood->text('tenpoTanka_3', 10, ['class' => 'numeric-9 tanka-input', 'placeholder' => '120', 'data-validate' => 'positiveNumeric',
                                                                        'value' => Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('tenpoTanka_3'), 2, false)]); ?>
                        <span id="tenpoTankaLabel_3"></span>
                        <br>
                        <span id="label_tenpoTankaKubun_3"
                              class="tanka-label">（<?= h(Tmf210ShokuzaiData::getTankaKubunList()[$shokuzai->getValue('tenpoTankaKubun_3')]) ?>
                            ）</span>
                        <?= $this->AspitFood->select('tenpoTankaKubun_3', Tmf210ShokuzaiData::getTankaKubunList(), ['class' => 'width-select-short tanka-input',
                                                                                                                    'value' => $shokuzai->getValue('tenpoTankaKubun_3')]) ?>
                        <span class="form-input-validation tenpoTankaDigitInfo">（整数7桁、小数2桁以内）</span>
                    </td>
                    <?php if ($shokuzai->isUpdateMode()): ?>
                        <td class="cell-criteria-field useTankaNItem tankaNArea_3 shokuzai-cell-default">
                            <?php // ３価（企業情報） ?>
                            <?= $this->AspitFood->hidden('tenpoTanka_3_kigyo', ['value' => $shokuzai->getValue('tenpoTanka_3_kigyo')]) ?>
                            <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('tenpoTanka_3_kigyo'), 2, true)); ?></span>
                            <span id="tenpoTankaLabel_3_kigyo"></span>
                            <br>
                            <?= $this->AspitFood->hidden('tenpoTankaKubun_3_kigyo', ['value' => $shokuzai->getValue('tenpoTankaKubun_3_kigyo')]) ?>
                            <span>（<?= h(Tmf210ShokuzaiData::getTankaKubunList()[$shokuzai->getValue('tenpoTankaKubun_3_kigyo')]) ?>
                                ）</span>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endif; ?>

        </table>

        <table id="criteriaOtherTankaInfoTable" class="criteria-table">
            <colgroup class="table-col-width">
                <col>
                <col>
                <col>
                <col>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <col>
                    <col>
                    <col>
                <?php endif; ?>
            </colgroup>
            <tr>
                <td id="tankaOtherInfo" class="criteria-cell-label table-cell-center"
                    colspan="<?= h($colSpan_tankaHeader + 1); ?>">その他情報
                </td>
            </tr>
            <tr>
                <?php //「発注単位」：セレクトボックス ?>
                <td class="criteria-cell-label-search">
                <span id="idHacchuTaniSearch">
                    <label>発注単位</label>
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?><?= $this->AspitFood->loupeIcon(); ?>
                </span>
                </td>
                <td class="cell-criteria-field tankaNArea_1 <?= h($shokuzai->getTankaInfoClass('hacchuTani')); ?>">
                    <?php // １価 ?>
                    <?= $this->AspitFood->select('hacchuTani', $unitData, ['class' => 'width-select-middle required-item', 'value' => $shokuzai->getValue('hacchuTani')]) ?>

                    <span class="click-information" data-label="発注単位"
                          data-text="店舗が発注する際の単位です。"><?= $this->AspitFood->questionIcon() ?></span>
                    <?= $this->AspitFood->hidden('hacchuTaniName', ['value' => $shokuzai->getValue('hacchuTaniName')]) ?>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field tankaNArea_1 shokuzai-cell-default">
                        <?php // １価（企業情報） ?>
                        <?= $this->AspitFood->hidden('hacchuTani_kigyo', ['value' => $shokuzai->getValue('hacchuTani_kigyo')]) ?>
                        <?= $this->AspitFood->hidden('hacchuTaniName_kigyo', ['value' => $shokuzai->getValue('hacchuTaniName_kigyo')]) ?>
                        <span><?= h($shokuzai->getValue('hacchuTaniName_kigyo')) ?></span>
                    </td>
                <?php endif; ?>
                <td class="cell-criteria-field useTankaNItem tankaNArea_2 <?= h($shokuzai->getTankaInfoClass('hacchuTani_2')); ?>">
                    <?php // ２価 ?>
                    <?= $this->AspitFood->select('hacchuTani_2', $unitData, ['class' => 'width-select-middle required-item validate-through', 'value' => $shokuzai->getValue('hacchuTani_2')]) ?>
                    <span id="idHacchuTaniSearch_2"><?= $this->AspitFood->loupeIcon(); ?></span>
                    <?= $this->AspitFood->hidden('hacchuTaniName_2', ['value' => $shokuzai->getValue('hacchuTaniName_2')]) ?>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field useTankaNItem tankaNArea_2 shokuzai-cell-default">
                        <?php // ２価（企業情報） ?>
                        <?= $this->AspitFood->hidden('hacchuTani_2_kigyo', ['value' => $shokuzai->getValue('hacchuTani_2_kigyo')]) ?>
                        <?= $this->AspitFood->hidden('hacchuTaniName_2_kigyo', ['value' => $shokuzai->getValue('hacchuTaniName_2_kigyo')]) ?>
                        <span><?= h($shokuzai->getValue('hacchuTaniName_2_kigyo')) ?></span>
                    </td>
                <?php endif; ?>
                <td class="cell-criteria-field useTankaNItem tankaNArea_3 <?= h($shokuzai->getTankaInfoClass('hacchuTani_3')); ?>">
                    <?php // ３価 ?>
                    <?= $this->AspitFood->select('hacchuTani_3', $unitData, ['class' => 'width-select-middle required-item validate-through', 'value' => $shokuzai->getValue('hacchuTani_3')]) ?>
                    <span id="idHacchuTaniSearch_3"><?= $this->AspitFood->loupeIcon(); ?></span>
                    <?= $this->AspitFood->hidden('hacchuTaniName_3', ['value' => $shokuzai->getValue('hacchuTaniName_3')]) ?>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field useTankaNItem tankaNArea_3 shokuzai-cell-default">
                        <?php // ３価（企業情報） ?>
                        <?= $this->AspitFood->hidden('hacchuTani_3_kigyo', ['value' => $shokuzai->getValue('hacchuTani_3_kigyo')]) ?>
                        <span><?= h($shokuzai->getValue('hacchuTaniName_3_kigyo')) ?></span>
                        <?= $this->AspitFood->hidden('hacchuTaniName_3_kigyo', ['value' => $shokuzai->getValue('hacchuTaniName_3_kigyo')]) ?>
                    </td>
                <?php endif; ?>
            </tr>
            <tr>
                <?php //「発注入数」：テキストボックス ?>
                <td class="criteria-cell-label">
                    発注入数
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                </td>
                <td class="cell-criteria-field tankaNArea_1 <?= h($shokuzai->getTankaInfoClass('hacchuIrisu')); ?>">
                    <?php // １価 ?>
                    <span class="click-caution"
                          data-label="発注入数"
                          data-text="発注単位と単価単位が同じ単位の場合は入数を1以外に設定しないでください。<br>(例)発注単位単価単位：ケース、入数10の場合、注文画面で「1ケース」発注すると10ケースが届く注文になります。"><?= $this->AspitFood->cautionIcon() ?></span>
                    <?= $this->AspitFood->text('hacchuIrisu', 10, ['class' => 'numeric-9 required-item', 'data-validate' => 'positiveNumeric',
                                                                   'value' => Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('hacchuIrisu'), 3, false)]); ?>
                    <span class="form-input-validation">（整数6桁、小数3桁以内）</span>
                    <span class="click-information" data-label="発注入数"
                          data-text="入数は「発注単位の中に単価単位が入っている数」です。<br>（例１）発注単位：ケース、単価単位：個、1ケース10個入の場合、入数10<br>（例２）発注単位：ケース、単価単位ケース、1ケース10個入の場合、入数1"><?= $this->AspitFood->questionIcon() ?></span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field tankaNArea_1 shokuzai-cell-default">
                        <?php // １価（企業情報） ?>
                        <?= $this->AspitFood->hidden('hacchuIrisu_kigyo', ['value' => $shokuzai->getValue('hacchuIrisu_kigyo')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('hacchuIrisu_kigyo'), 3, true)); ?></span>
                    </td>
                <?php endif; ?>
                <td class="cell-criteria-field useTankaNItem tankaNArea_2 <?= h($shokuzai->getTankaInfoClass('hacchuIrisu_2')); ?>">
                    <?php // ２価 ?>
                    <?= $this->AspitFood->text('hacchuIrisu_2', 10, ['class' => 'numeric-9', 'data-validate' => 'positiveNumeric',
                                                                     'value' => Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('hacchuIrisu_2'), 3, false)]); ?>
                    <span class="form-input-validation">（整数6桁、小数3桁以内）</span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field useTankaNItem tankaNArea_2 shokuzai-cell-default">
                        <?php // ２価（企業情報） ?>
                        <?= $this->AspitFood->hidden('hacchuIrisu_2_kigyo', ['value' => $shokuzai->getValue('hacchuIrisu_2_kigyo')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('hacchuIrisu_2_kigyo'), 3, true)); ?></span>
                    </td>
                <?php endif; ?>
                <td class="cell-criteria-field useTankaNItem tankaNArea_3 <?= h($shokuzai->getTankaInfoClass('hacchuIrisu_3')); ?>">
                    <?php // ３価 ?>
                    <?= $this->AspitFood->text('hacchuIrisu_3', 10, ['class' => 'numeric-9', 'data-validate' => 'positiveNumeric',
                                                                     'value' => Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('hacchuIrisu_3'), 3, false)]); ?>
                    <span class="form-input-validation">（整数6桁、小数3桁以内）</span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field useTankaNItem tankaNArea_3 shokuzai-cell-default">
                        <?php // ３価（企業情報） ?>
                        <?= $this->AspitFood->hidden('hacchuIrisu_3_kigyo', ['value' => $shokuzai->getValue('hacchuIrisu_3_kigyo')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('hacchuIrisu_3_kigyo'), 3, true)); ?></span>
                    </td>
                <?php endif; ?>
            </tr>
            <tr class="hacchuControlExistItem">
                <?php //「備考」：テキストエリアボックス ?>
                <td class="criteria-cell-label">
                    備考
                </td>
                <td class="cell-criteria-field tankaNArea_1 <?= h($shokuzai->getTankaInfoClass('memo')); ?>">
                    <?php // １価 ?>
                    <?= $this->AspitFood->textarea('memo', 5, ['class' => 'width-full', 'value' => $shokuzai->getValue('memo')]); ?>
                    <?= $this->AspitFood->hidden('memoOriginal', ['value' => $shokuzai->getValue('memoOriginal')]) ?>
                    <br>
                    <span class="form-input-validation">（全角50文字以内）</span>
                    <span class="click-information" data-label="備考"
                          data-text="注意事項や商品の特徴など、自由に入力します。"><?= $this->AspitFood->questionIcon() ?></span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field tankaNArea_1 field-memo shokuzai-cell-default">
                        <?php // １価（企業情報） ?>
                        <?= $this->AspitFood->hidden('memo_kigyo', ['value' => $shokuzai->getValue('memo_kigyo')]) ?>
                        <span><?= lfToBr(h($shokuzai->getValue('memo_kigyo'))) ?></span>
                    </td>
                <?php endif; ?>
                <td class="cell-criteria-field useTankaNItem tankaNArea_2 <?= h($shokuzai->getTankaInfoClass('memo_2')); ?>">
                    <?php // ２価 ?>
                    <?= $this->AspitFood->textarea('memo_2', 5, ['class' => 'width-full', 'value' => $shokuzai->getValue('memo_2')]); ?>
                    <?= $this->AspitFood->hidden('memoOriginal_2', ['value' => $shokuzai->getValue('memoOriginal_2')]) ?>
                    <br>
                    <span class="form-input-validation">（全角50文字以内）</span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field useTankaNItem tankaNArea_2 field-memo shokuzai-cell-default">
                        <?php // ２価（企業情報） ?>
                        <?= $this->AspitFood->hidden('memo_2_kigyo', ['value' => $shokuzai->getValue('memo_2_kigyo')]) ?>
                        <span><?= lfToBr(h($shokuzai->getValue('memo_2_kigyo'))) ?></span>
                    </td>
                <?php endif; ?>
                <td class="cell-criteria-field useTankaNItem tankaNArea_3 <?= h($shokuzai->getTankaInfoClass('memo_3')); ?>">
                    <?php // ３価 ?>
                    <?= $this->AspitFood->textarea('memo_3', 5, ['class' => 'width-full', 'value' => $shokuzai->getValue('memo_3')]); ?>
                    <?= $this->AspitFood->hidden('memoOriginal_3', ['value' => $shokuzai->getValue('memoOriginal_3')]) ?>
                    <br>
                    <span class="form-input-validation">（全角50文字以内）</span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field useTankaNItem tankaNArea_3 field-memo shokuzai-cell-default">
                        <?php // ３価（企業情報） ?>
                        <?= $this->AspitFood->hidden('memo_3_kigyo', ['value' => $shokuzai->getValue('memo_3_kigyo')]) ?>
                        <span><?= lfToBr(h($shokuzai->getValue('memo_3_kigyo'))) ?></span>
                    </td>
                <?php endif; ?>
            </tr>
            <tr>
                <?php //「単価単位（在庫単位）」：セレクトボックス ?>
                <td class="criteria-cell-label-search" id="idTankaTaniSearch">
                    <label>単価単位（在庫単位）<?= $this->AspitFood->loupeIcon(); ?></label>
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                </td>
                <td class="cell-criteria-field <?= h($shokuzai->getTankaInfoClass('tankaTani')); ?>">
                    <?= $this->AspitFood->select('tankaTani', $unitData, ['class' => 'width-select-middle required-item', 'value' => $shokuzai->getValue('tankaTani')]) ?>
                    <span class="click-information" data-label="単価単位（在庫単位）"
                          data-text="本部単価・店舗単価に入力している納品価格の単位です。"><?= $this->AspitFood->questionIcon() ?></span>
                    <?= $this->AspitFood->hidden('tankaTaniName', ['value' => $shokuzai->getValue('tankaTaniName')]) ?>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field shokuzai-cell-default">
                        <?php // 単価単位（企業情報） ?>
                        <?= $this->AspitFood->hidden('tankaTani_kigyo', ['value' => $shokuzai->getValue('tankaTani_kigyo')]) ?>
                        <?= $this->AspitFood->hidden('tankaTaniName_kigyo', ['value' => $shokuzai->getValue('tankaTaniName_kigyo')]) ?>
                        <span><?= h($shokuzai->getValue('tankaTaniName_kigyo')) ?></span>
                    </td>
                <?php endif; ?>
            </tr>
            <tr class="hacchuControlExistItem">
                <?php //「小数発注」：ラジオボタン ?>
                <td class="criteria-cell-label">
                    小数発注
                </td>
                <td class="cell-criteria-field <?= h($shokuzai->getTankaInfoClass('decimalHacchu')); ?>">
                    <?= $this->AspitFood->radio('decimalHacchu', Tmf210ShokuzaiData::getDecimalHacchuList(), ['value' => $shokuzai->getValue('decimalHacchu')]) ?>
                    <span class="click-information" data-label="小数発注"
                          data-text="「する」の場合、発注数として小数点第一位まで入力可能になります。"><?= $this->AspitFood->questionIcon() ?></span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field shokuzai-cell-default">
                        <?php // 小数発注 ?>
                        <?= $this->AspitFood->hidden('decimalHacchu_kigyo', ['value' => $shokuzai->getValue('decimalHacchu_kigyo')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getDecimalHacchuList()[$shokuzai->getValue('decimalHacchu_kigyo')]) ?></span>
                    </td>
                <?php endif; ?>
            </tr>
            <tr>
                <?php //「消費税率区分」：セレクトボックス ?>
                <td class="criteria-cell-label">
                    消費税率区分
                </td>
                <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                <span class="click-caution"
                      data-label="消費税率区分"
                      data-text="2019年10月からの軽減税率開始時に、個々の食材に仕入先の標準設定と異なる消費税率区分を適用する場合は、<br>事前に当該項目にて消費税率区分を設定しておいてください。"><?= $this->AspitFood->cautionIcon() ?></span>
                    <?= $this->AspitFood->select('taxRateKubun', Tmf210ShokuzaiData::getTaxRateKubunList(), ['class' => 'width-select-short', 'value' => $shokuzai->getValue('taxRateKubun')]) ?>
                    <?= $this->AspitFood->hidden('needInitializeTaxRateKubun', ['value' => $shokuzai->getValue('taxRateKubun') === '-1' ? '1' : '0']) ?>
                </td>
            </tr>
            <tr>
                <?php //「消費税区分」：セレクトボックス ?>
                <td class="criteria-cell-label">
                    消費税区分
                </td>
                <td class="cell-criteria-field <?= h($shokuzai->getTankaInfoClass('taxKubun')); ?>">
                    <?= $this->AspitFood->select('taxKubun', Tmf210ShokuzaiData::getTaxKubunList(), ['class' => 'width-select-short', 'value' => $shokuzai->getValue('taxKubun')]) ?>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field shokuzai-cell-default">
                        <?php // 消費税区分 ?>
                        <?= $this->AspitFood->hidden('taxKubun_kigyo', ['value' => $shokuzai->getValue('taxKubun_kigyo')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getTaxKubunList()[$shokuzai->getValue('taxKubun_kigyo')]) ?></span>
                    </td>
                <?php endif; ?>
            </tr>
            <?php if ($controlMaster['新消費税区分使用ﾌﾗｸﾞ'] === "1"): ?>
                <tr id="tr_newTaxKubunHeader" class="<?= $shokuzai->hasNewTaxKubun() ? 'display-none' : ''; ?>">
                    <?php //「新消費税区分」：ボタン ?>
                    <td class="criteria-cell-label">
                        新消費税区分
                    </td>
                    <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                        <div id="setNewTaxKubun" class="shokuzai-input-button text-button">新たな消費税区分を設定する</div>
                    </td>
                </tr>
                <tr class="tr_newTaxKubunItem <?= $shokuzai->hasNewTaxKubun() ? '' : 'display-none'; ?>">
                    <?php //「新消費税区分開始日」：セレクトボックス ?>
                    <td class="criteria-cell-label">
                        新消費税区分開始日
                    </td>
                    <td class="cell-criteria-field date-format <?= h($shokuzai->getTankaInfoClass('newTaxKubunBeginDate')); ?>">
                        <?= $this->AspitFood->nengappi('newTaxKubunBeginDate', $requestData['minYear'], $requestData['maxYear']
                            , $shokuzai->getDateValue('newTaxKubunBeginDate'), ['unlimitedYear' => true, 'data-validate' => 'date', 'prependBlank' => true]); ?>
                    </td>
                    <?php if ($shokuzai->isUpdateMode()): ?>
                        <td class="cell-criteria-field shokuzai-cell-default">
                            <?php // 新消費税区分開始日 ?>
                            <?= $this->AspitFood->hidden('newTaxKubunBeginDate_kigyo', ['value' => $shokuzai->getValue('newTaxKubunBeginDate_kigyo')]) ?>
                            <span><?= h($shokuzai->getDateValueFormatted('newTaxKubunBeginDate_kigyo')) ?></span>
                        </td>
                    <?php endif; ?>
                </tr>
                <tr class="tr_newTaxKubunItem <?= $shokuzai->hasNewTaxKubun() ? '' : 'display-none'; ?>">
                    <?php //「新消費税区分」：セレクトボックス ?>
                    <td class="criteria-cell-label">
                        新消費税区分
                    </td>
                    <td class="cell-criteria-field <?= h($shokuzai->getTankaInfoClass('newTaxKubun')); ?>">
                        <?= $this->AspitFood->select('newTaxKubun', Tmf210ShokuzaiData::getTaxKubunList(), ['class' => 'width-select-short', 'value' => $shokuzai->getValue('newTaxKubun')]) ?>
                    </td>
                    <?php if ($shokuzai->isUpdateMode()): ?>
                        <td class="cell-criteria-field shokuzai-cell-default">
                            <?php // 新消費税区分 ?>
                            <?= $this->AspitFood->hidden('newTaxKubun_kigyo', ['value' => $shokuzai->getValue('newTaxKubun_kigyo')]) ?>
                            <span><?= h(Tmf210ShokuzaiData::getTaxKubunList()[$shokuzai->getValue('newTaxKubun_kigyo')]) ?></span>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endif; ?>
            <tr>
                <?php //「発注区分」：セレクトボックス ?>
                <td class="criteria-cell-label">
                    発注区分
                </td>
                <td class="cell-criteria-field <?= h($shokuzai->getTankaInfoClass('hacchuKubun')); ?>">
                    <?= $this->AspitFood->select('hacchuKubun', Tmf210ShokuzaiData::getHacchuKubunList(), ['class' => 'width-select-short', 'value' => $shokuzai->getValue('hacchuKubun')]) ?>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field shokuzai-cell-default">
                        <?php // 発注区分 ?>
                        <?= $this->AspitFood->hidden('hacchuKubun_kigyo', ['value' => $shokuzai->getValue('hacchuKubun_kigyo')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getHacchuKubunList()[$shokuzai->getValue('hacchuKubun_kigyo')]) ?></span>
                    </td>
                <?php endif; ?>
            </tr>
            <tr>
                <?php //「物流区分」：セレクトボックス ?>
                <td class="criteria-cell-label">
                    物流区分
                </td>
                <td class="cell-criteria-field <?= h($shokuzai->getTankaInfoClass('butsuryuKubun')); ?>">
                    <?= $this->AspitFood->select('butsuryuKubun', Tmf210ShokuzaiData::getButsuryuKubunList(), ['class' => 'width-select-short', 'value' => $shokuzai->getValue('butsuryuKubun')]) ?>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field shokuzai-cell-default">
                        <?php // 物流区分 ?>
                        <?= $this->AspitFood->hidden('butsuryuKubun_kigyo', ['value' => $shokuzai->getValue('butsuryuKubun_kigyo')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getButsuryuKubunList()[$shokuzai->getValue('butsuryuKubun_kigyo')]) ?></span>
                    </td>
                <?php endif; ?>
            </tr>
            <tr>
                <?php //「諸口区分」：セレクトボックス ?>
                <td class="criteria-cell-label">
                    諸口区分
                </td>
                <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                    <?php if ($shokuzai->isUpdateMode()): ?>
                        <?php //「諸口区分」は更新時は変更不可?>
                        <?= $this->AspitFood->hidden('shokuchiKubun', ['value' => $shokuchiKubun = $shokuzai->getValue('shokuchiKubun')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getShokuchiKubunList()[$shokuzai->getValue('shokuchiKubun')]) ?></span>
                    <?php else: ?>
                        <?= $this->AspitFood->select('shokuchiKubun', Tmf210ShokuzaiData::getShokuchiKubunList(), ['class' => 'width-select-short', 'value' => $shokuzai->getValue('shokuchiKubun')]) ?>
                        <span class="click-information" data-label="諸口区分"
                              data-text="スポットで使用する食材を起票する場合、あらかじめ諸口区分「諸口」として登録しておきます。"><?= $this->AspitFood->questionIcon() ?></span>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <?php //「相場品区分」：セレクトボックス ?>
                <td class="criteria-cell-label">
                    相場品区分
                </td>
                <td class="cell-criteria-field <?= h($shokuzai->getTankaInfoClass('soubahinKubun')); ?>">
                                <span class="click-caution"
                                      data-label="相場品区分"
                                      data-text="外食企業本部側で「仕入先を相場品登録ができる企業」と設定していない場合、相場品の登録はできません。<br>設定に関しては外食企業本部に問合せください。"><?= $this->AspitFood->cautionIcon() ?></span>
                    <?= $this->AspitFood->select('soubahinKubun', Tmf210ShokuzaiData::getSoubahinKubunList(), ['class' => 'width-select-short', 'value' => $shokuzai->getValue('soubahinKubun')]) ?>
                    <span class="click-information" data-label="相場品区分"
                          data-text="単価の変動が頻繁にある食材は「相場品」として登録します。（伝票起票時に単価の入力をします）<br>相場品を登録するには事前の設定が必要ですので外食企業本部へご相談ください。"><?= $this->AspitFood->questionIcon() ?></span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field shokuzai-cell-default">
                        <?php // 相場品区分（企業） ?>
                        <?= $this->AspitFood->hidden('soubahinKubun_kigyo', ['value' => $shokuzai->getValue('soubahinKubun_kigyo')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getSoubahinKubunList($shokuzai->getValue('shokuchiKubun'))[$shokuzai->getValue('soubahinKubun_kigyo')]) ?></span>
                    </td>
                <?php endif; ?>
            </tr>
            <tr>
                <?php //「定貫／不定貫」：ラジオボタン ?>
                <td class="criteria-cell-label">
                    定貫／不定貫
                </td>
                <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                    <?= $this->AspitFood->radio('futeikanTargetKubun', Tmf210ShokuzaiData::getFuteikanTargetKubunList(), ['value' => $shokuzai->getValue('futeikanTargetKubun')]) ?>
                </td>
            </tr>
            <?php if ($controlMaster['伝票明細入力対象使用ﾌﾗｸﾞ'] === "1"): ?>
                <tr>
                    <?php //「伝票明細入力対象」：ラジオボタン ?>
                    <td class="criteria-cell-label">
                        伝票明細入力対象
                    </td>
                    <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                        <?= $this->AspitFood->radio('denpyoMeisaiInputTargetKubun', Tmf210ShokuzaiData::getDenpyoMeisaiInputTargetKubunList(), ['value' => $shokuzai->getValue('denpyoMeisaiInputTargetKubun')]) ?>
                    </td>
                </tr>
            <?php endif; ?>
            <tr>
                <?php //「添付ファイル」：ボタン,ラベル ?>
                <td class="criteria-cell-label">
                    添付ファイル
                </td>
                <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                    <div id="attachmentFileEdit" class="shokuzai-input-button text-button">ファイル添付</div>
                    <?php if (!$shokuzaiRuleMaster->isKigyoOnly_changeAuthorityEdit_attachmentFile() || $shokuzai->isInsertShoninStatus()): ?>
                        <span class="click-information" data-label="添付ファイル"
                              data-text="添付できるファイルのサイズは、1ファイルにつき3Mbyteまでとなります。"><?= $this->AspitFood->questionIcon() ?></span>
                        <br>
                    <?php endif; ?>
                    <div>
                        <div id="attachmentFileNameLabel1"><?= h($shokuzai->getValue('attachmentFileName1')); ?></div>
                        <?= $this->AspitFood->hidden('attachmentFileName1', ['value' => $shokuzai->getValue('attachmentFileName1')]) ?>
                        <div id="attachmentFileNameLabel2"><?= h($shokuzai->getValue('attachmentFileName2')); ?></div>
                        <?= $this->AspitFood->hidden('attachmentFileName2', ['value' => $shokuzai->getValue('attachmentFileName2')]) ?>
                        <div id="attachmentFileNameLabel3"><?= h($shokuzai->getValue('attachmentFileName3')); ?></div>
                        <?= $this->AspitFood->hidden('attachmentFileName3', ['value' => $shokuzai->getValue('attachmentFileName3')]) ?>
                    </div>
                </td>
            </tr>
        </table>

        <?php if ($shokuzai->isUpdateMode()): ?>
            <div class="shokuzai-cell-information">
                <label class="cell_field shokuzai-cell-default"></label><span
                        class="cell_span">：&nbsp;&nbsp; 登録先企業での設定情報</span>
                <label class="cell_field shokuzai-cell-changed"></label><span
                        class="cell_span">：&nbsp;&nbsp; 企業と内容が異なる項目</span>
                <label class="cell_field shokuzai-cell-caution"></label><span
                        class="cell_span">：&nbsp;&nbsp; 企業と内容が異なる項目（注意項目）</span>
            </div>
        <?php endif; ?>

        <?= $this->AspitFood->hidden('shokuzaiId', ['value' => $shokuzai->getShokuzaiId()]) ?>
        <?= $this->AspitFood->hidden('shoriMode', ['value' => $requestData['shoriMode']]); ?>
        <?= $this->AspitFood->hidden('shoriPhase', ['value' => $shoriPhase->getShoriPhase()]); ?>
        <?= $this->AspitFood->hidden('shokuzaiRuleMaster', ['value' => $shokuzaiRuleMaster->getJsonEncoded()]); ?>
        <?= $this->AspitFood->hidden('deleteDate', ['value' => $shokuzai->getValue('deleteDate')]); ?>
        <?= $this->AspitFood->hidden('kigyoUpdateFlag', ['value' => $shokuzai->getValue('kigyoUpdateFlag')]); ?>
        <?= $this->AspitFood->hidden('minYear', ['val' => $requestData['minYear']]); ?>
        <?= $this->AspitFood->hidden('maxYear', ['val' => $requestData['maxYear']]); ?>
        <?= $this->AspitFood->hidden('baseDate', ['val' => $requestData['baseDate']]); ?>
        <?= $this->AspitFood->hidden('kigyoShokuzaiDeleteFlag', ['value' => $shokuzai->getValue('kigyoShokuzaiDeleteFlag')]); ?>
        <?= $this->AspitFood->hidden('rejectFlag', ['value' => $shokuzai->existRejectReason()]); ?>
        <?= $this->AspitFood->hidden('rejectReason', ['value' => $shokuzai->getValue('rejectReason')]) ?>
        <?= $this->AspitFood->hidden('shoninStatus', ['value' => $shokuzai->getValue('shoninStatus')]); ?>
        <?= $this->AspitFood->hidden('layerNewTankaBeginDate', ['value' => $shokuzai->getValue('layerNewTankaBeginDate')]); ?>
        <?= $this->AspitFood->hidden('prevTankaInfoFlag', ['value' => $shokuzai->getValue('prevTankaInfoFlag')]); ?>
        <?= $this->AspitFood->hidden('modifiedFlag', ['value' => $shokuzai->getValue('modifiedFlag')]); ?>
        <?= $this->AspitFood->hidden('commandId'); ?>
        <?= $this->AspitFood->hidden('tankaExistFlag_2', ['value' => $shokuzai->getValue('tankaExistFlag_2')]) ?>
        <?= $this->AspitFood->hidden('tankaExistFlagOriginal_2', ['value' => $shokuzai->getValue('tankaExistFlagOriginal_2')]) ?>
        <?= $this->AspitFood->hidden('tankaDeleteNGFlag_2', ['value' => $shokuzai->getValue('tankaDeleteNGFlag_2')]) ?>
        <?= $this->AspitFood->hidden('tankaExistFlag_3', ['value' => $shokuzai->getValue('tankaExistFlag_3')]) ?>
        <?= $this->AspitFood->hidden('tankaExistFlagOriginal_3', ['value' => $shokuzai->getValue('tankaExistFlagOriginal_3')]) ?>
        <?= $this->AspitFood->hidden('tankaDeleteNGFlag_3', ['value' => $shokuzai->getValue('tankaDeleteNGFlag_3')]) ?>
        <?php // 入力リセット用情報（画面表示時の設定を保持する） ?>
        <?= $this->AspitFood->hidden('prevTankaInfoFlag_ForReset', ['value' => $shokuzai->getValue('prevTankaInfoFlag')]); ?>
        <?= $this->AspitFood->hidden('tankaExistFlag_2_ForReset', ['value' => $shokuzai->getValue('tankaExistFlag_2')]) ?>
        <?= $this->AspitFood->hidden('tankaExistFlag_3_ForReset', ['value' => $shokuzai->getValue('tankaExistFlag_3')]) ?>
        <?= $this->AspitFood->hidden('daibunruiCodeDefault_ForReset', ['value' => $shokuzai->getValue('daibunruiCode')]) ?>
        <?= $this->AspitFood->hidden('chubunruiCodeDefault_ForReset', ['value' => $shokuzai->getValue('chubunruiCode')]) ?>
        <?php // 食の安心情報（FDB企業CDは画面表示時の情報を引き継ぐ） ?>
        <?= $this->AspitFood->hidden('hidShohinName', ['value' => $shokuzai->getValue('shohinInfo_shohinName')]); ?>
        <?= $this->AspitFood->hidden('hidMakerCd', ['value' => $shokuzai->getValue('shohinInfo_makerCode')]); ?>
        <?= $this->AspitFood->hidden('hidMakerPCd', ['value' => $shokuzai->getValue('shohinInfo_makerPrivateCode')]); ?>
        <?= $this->AspitFood->hidden('hidCoShohin', ['value' => $shokuzai->getValue('shohinInfo_commonShohinCode')]); ?>
        <?= $this->AspitFood->hidden('hidFDBFLG', ['value' => $shokuzai->getValue('shohinInfo_FDBFLG')]); ?>
        <?= $this->AspitFood->hidden('hidITFCode', ['value' => $shokuzai->getValue('shohinInfo_ITFCode')]); ?>
        <?= $this->AspitFood->hidden('shohinInfo_kigyoCode', ['value' => $shokuzai->getValue('shohinInfo_kigyoCode')]); ?>
        <?php // 食の安心情報 （画面初期表示時情報・更新時に変更があったか否かの判断に利用）?>
        <?= $this->AspitFood->hidden('shohinInfo_makerCodeOriginal', ['value' => $shokuzai->getValue('shohinInfo_makerCodeOriginal')]); ?>
        <?= $this->AspitFood->hidden('shohinInfo_makerPrivateCodeOriginal', ['value' => $shokuzai->getValue('shohinInfo_makerPrivateCodeOriginal')]); ?>
        <?= $this->AspitFood->hidden('shohinInfo_commonShohinCodeOriginal', ['value' => $shokuzai->getValue('shohinInfo_commonShohinCodeOriginal')]); ?>
        <?= $this->AspitFood->hidden('shohinInfo_FDBFLGOriginal', ['value' => $shokuzai->getValue('shohinInfo_FDBFLGOriginal')]); ?>
        <?= $this->AspitFood->hidden('shohinInfo_ITFCodeOriginal', ['value' => $shokuzai->getValue('shohinInfo_ITFCodeOriginal')]); ?>
        <?php // 添付ファイル情報(入力リセット用情報も含む） ?>
        <?= $this->AspitFood->hidden('attachmentFile1', ['value' => $shokuzai->getValue('attachmentFile1')]) ?>
        <?= $this->AspitFood->hidden('attachmentFile2', ['value' => $shokuzai->getValue('attachmentFile2')]) ?>
        <?= $this->AspitFood->hidden('attachmentFile3', ['value' => $shokuzai->getValue('attachmentFile3')]) ?>
        <?= $this->AspitFood->hidden('attachmentFile1_ForReset', ['value' => $shokuzai->getValue('attachmentFile1')]) ?>
        <?= $this->AspitFood->hidden('attachmentFile2_ForReset', ['value' => $shokuzai->getValue('attachmentFile2')]) ?>
        <?= $this->AspitFood->hidden('attachmentFile3_ForReset', ['value' => $shokuzai->getValue('attachmentFile3')]) ?>
        <?= $this->AspitFood->hidden('attachmentFileName1_ForReset', ['value' => $shokuzai->getValue('attachmentFileName1')]) ?>
        <?= $this->AspitFood->hidden('attachmentFileName2_ForReset', ['value' => $shokuzai->getValue('attachmentFileName2')]) ?>
        <?= $this->AspitFood->hidden('attachmentFileName3_ForReset', ['value' => $shokuzai->getValue('attachmentFileName3')]) ?>
        <?= $this->AspitFood->formEnd(); ?>
    </div>

    <div id="shokuzaiRegisterRuleArea" class="display-none">
        <table class="criteria-table">
            <colgroup>
                <col>
                <col>
            </colgroup>
            <tr>
                <td colspan="2" class="criteria-cell-label"><span id="shokuzaiRegisterRuleLabel_kigyoName"></span>様との企業食材コードのルール
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">桁数</td>
                <td class="criteria-cell-field"><span id="shokuzaiRegisterRuleLabel_digit"></span></td>
            </tr>
            <tr>
                <td class="criteria-cell-label">頭文字</td>
                <td class="criteria-cell-field"><span id="shokuzaiRegisterRuleLabel_prefix"></span></td>
            </tr>
            <tr>
                <td class="criteria-cell-label">使用コード範囲</td>
                <td class="criteria-cell-field"><span id="shokuzaiRegisterRuleLabel_range"></span></td>
            </tr>
            <tr>
                <td class="criteria-cell-label">自動付番</td>
                <td class="criteria-cell-field"><span id="shokuzaiRegisterRuleLabel_autoNumber"></span></td>
            </tr>
        </table>
        <table class="criteria-table">
            <tr>
                <td class="criteria-cell-label">◆食材名称の登録ルール</td>
            </tr>
            <tr>
                <td id="td_shokuzaiRegisterRuleLabel_namingRules" class="criteria-cell-field"><span
                            id="shokuzaiRegisterRuleLabel_namingRules"></span></td>
            </tr>
        </table>
    </div>

<?= $this->AspitFood->hidden('otherMaster', ['value' => json_encode($otherMaster)]) ?>
<?= $this->AspitFood->hidden('resultCode', ['value' => $resultCode]) ?>
<?= $this->AspitFood->hidden('isDuplicate', ['id' => 'isDuplicate', 'value' => $isDuplicate ? '1' : '0']) ?>
