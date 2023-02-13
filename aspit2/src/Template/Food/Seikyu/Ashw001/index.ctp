<?php
//画面毎のcss、jsはここで指定
$this->append('localCss', $this->Html->css('food/seikyu/width_rate.css',['timestamp' => 'force']));
$this->append('localCss', $this->Html->css('food/seikyu/ashw001.css',['timestamp' => 'force']));
$this->append('localScripts', $this->Html->script('food/seikyu/ashw001.js',['timestamp' => 'force']));
?>
<div class="main_inner">
  <div class="tabs">
    <div class="contents">
      <div class="contents_inner">
        <?php //相関エラー表示 ?>
        <?php if(!empty($arrErrorList['area'])): ?>
        <div class='error_area'>
          <ul>
            <li><?= h(implode('</li><li>', $arrErrorList['area'])) ?></li>
          </ul>
        </div>
        <?php elseif(!empty($arrSuccessList)): ?>
          <div class='success_area'>
          <ul>
            <li><?= implode('</li><li>', $arrSuccessList) ?></li>
          </ul>
        </div>
        <?php endif; ?>
        <?php ///相関エラー表示 ?>
        <?= $this->AspitFood->formCreate('data_form', ['type' => 'post', 'id' => 'data_form', 'class' => 'data_form']); ?>
        <input type='hidden' name='strFormType' id='strFormType' value='<?= isset($arrDataParams['strFormType']) ? $arrDataParams['strFormType'] : '' ?>'>
        <div class='data_conditions_area'>
          <div class='btn_area'>
            <ul>
            <?php if (isset($arrDataParams['newCreate']) && $arrDataParams['newCreate']): ?>
              <li>
                <a href="javascript:createDataSet();" class="btn btn_green" id="btn_Submit">登録</a>
              </li>
              <li>
                <a href="javascript:selectData();" class="btn btn_green" id="btn_Create">戻る</a>
              </li>
            <?php else: ?>
              <?php if($arrSeikyushoKbnList): ?>
                <li>
                  <a href="javascript:editDataSet();" class="btn btn_green" id="btn_Update">変更</a>
                </li>
                <!-- <li>
                  <a href="javascript:deleteDataSet();" class="btn btn_green" id="btn_Delete">削除</a>
                </li> -->
              <?php else: ?>
                <li>
                  <a href="javascript:createDataSet();" class="btn btn_green" id="btn_Submit">登録</a>
                </li>
              <?php endif; ?>
            <?php endif; ?>
            </ul>
          </div>

          <?php if (isset($arrDataParams['newCreate']) && $arrDataParams['newCreate']): ?>
          <div class="create_seikyusho_kbn">
            <input type='hidden' name='hdn_SeikyushoKubun_Shinki' id='hdn_SeikyushoKubun_Shinki' value='<?= $intSeikyushoKbnMax ?>'>
            <dl class="table_input">
              <dt>
                書式名
                <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "1") ?>
                <span class="must"></span>
              </dt>
              <dd class="item1">
                <?= $this->Form->control('txt_SeikyushoKubunName', [
                  'type' => 'text',
                  'id' => 'txt_SeikyushoKubunName',
                  'class' => 'txt w30',
                  'label' => false,
                  'value' => isset($arrDataParams['txt_SeikyushoKubunName']) ? $arrDataParams['txt_SeikyushoKubunName'] : '',
                  'maxlength' => 25,
                ])
                ?>
                <?php if(!empty($arrErrorList['fields']['insert']['txt_SeikyushoKubunName'])): ?>
                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['txt_SeikyushoKubunName']) ?></span>
                <?php endif; ?>
              </dd>
            </dl>
          </div>

          <?php else: ?>

            <?php if($arrSeikyushoKbnList): ?>
              <dl class="table_input head_area">
                <dt>
                  書式
                  <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "1") ?>
                </dt>
                <dd class="item1 flex">
                <div class="w33">
                  <?= $this->Form->control('sel_SeikyushoKubun', [
                    'type' => 'select',
                    'id' => 'sel_SeikyushoKubun',
                    'class' => 'js_seikyushoKubun',
                    'label' => false,
                    'options' => $arrSeikyushoKbnList,
                    'onchange' => 'changeEvents()',
                  ]) ?>
                </div>
                <a href="javascript:createData();" class="btn btn_green" id="btn_Create">新規作成</a>
                <?php if(!empty($arrErrorList['fields']['insert']['sel_SeikyushoKubun'])): ?>
                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['sel_SeikyushoKubun']) ?></span>
                <?php endif; ?>
                </dd>
              </dl>
            <?php else: ?>
              <div class="create_seikyusho_kbn">
                <input type='hidden' name='hdn_SeikyushoKubun_Shinki' id='hdn_SeikyushoKubun_Shinki' value='<?= $intSeikyushoKbnMax ?>'>
                <dl class="table_input">
                  <dt>
                    書式名
                    <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "1") ?>
                    <span class="must"></span>
                  </dt>
                  <dd class="item1">
                    <?= $this->Form->control('txt_SeikyushoKubunName', [
                      'type' => 'text',
                      'id' => 'txt_SeikyushoKubunName',
                      'class' => 'txt w30',
                      'label' => false,
                      'value' => 'ASPIT請求書',
                      'maxlength' => 25,
                      'disabled' => true,
                    ])
                    ?>
                    <?php if(!empty($arrErrorList['fields']['insert']['txt_SeikyushoKubunName'])): ?>
                      <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['txt_SeikyushoKubunName']) ?></span>
                    <?php endif; ?>
                  </dd>
                </dl>
              </div>
            <?php endif; ?>
          <?php endif; ?>

          <div class="sub_inner">
            <div class="sub_title">請求書情報</div>
            <dl class="table_input touroku">
              <dt>
                登録番号
              </dt>
              <dd class="item1">
                <?= $this->Form->control('txt_TourokuNo', [
                  'type' => 'text',
                  'id' => 'txt_TourokuNo',
                  'class' => 'txt w25',
                  'label' => false,
                  'value' => $arrDataParams['txt_TourokuNo'],
                  'pattern' => '^[0-9A-Za-z]+$',
                  'maxlength' => 13,
                ])
                ?>
                <?php if(!empty($arrErrorList['fields']['insert']['txt_TourokuNo'])): ?>
                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['txt_TourokuNo']) ?></span>
                <?php endif; ?>
              </dd>
            </dl>
            <dl class="table_input">
              <dt>
                請求書タイトル
                <span class="must"></span>
              </dt>
              <dd class="item1">
                <?= $this->Form->control('txt_SeikyuTitle', [
                  'type' => 'text',
                  'id' => 'txt_SeikyuTitle',
                  'class' => 'txt w30',
                  'label' => false,
                  'value' => $arrDataParams['txt_SeikyuTitle'],
                  'maxlength' => 15,
                ])
                ?>
                <?php if(!empty($arrErrorList['fields']['insert']['txt_SeikyuTitle'])): ?>
                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['txt_SeikyuTitle']) ?></span>
                <?php endif; ?>
              </dd>
            </dl>
            <dl class="table_input">
              <dt>
                請求書金額タイトル
                <span class="must"></span>
              </dt>
              <dd class="item1">
                <?= $this->Form->control('txt_SeikyuKingakuTitle', [
                  'type' => 'text',
                  'id' => 'txt_SeikyuKingakuTitle',
                  'class' => 'txt w30',
                  'label' => false,
                  'value' => $arrDataParams['txt_SeikyuKingakuTitle'],
                  'maxlength' => 15,
                ])
                ?>
                <?php if(!empty($arrErrorList['fields']['insert']['txt_SeikyuKingakuTitle'])): ?>
                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['txt_SeikyuKingakuTitle']) ?></span>
                <?php endif; ?>
              </dd>
            </dl>
            <dl class="table_input shiharaikigen">
              <dt>
                支払期限タイトル
                <span class="must"></span>
              </dt>
              <dd class="item1">
                <?= $this->Form->control('txt_ShiharaiKigenTitle', [
                  'type' => 'text',
                  'id' => 'txt_ShiharaiKigenTitle',
                  'class' => 'txt w30',
                  'label' => false,
                  'value' => $arrDataParams['txt_ShiharaiKigenTitle'],
                  'maxlength' => 15,
                ])
                ?>
                <?php if(!empty($arrErrorList['fields']['insert']['txt_ShiharaiKigenTitle'])): ?>
                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['txt_ShiharaiKigenTitle']) ?></span>
                <?php endif; ?>
              </dd>
            </dl>
            <div class="table_input">
              <div class="item1">
                <table>
                  <tr>
                    <th class="w20"><div class="table_row1">前回ご請求金額<span class="must"></span></div></th>
                    <th class="w20"><div class="table_row1">前回ご入金額<span class="must"></span></div></th>
                    <th class="w20"><div class="table_row1">調整金額<?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "2") ?><span class="must"></span></div></th>
                    <th class="w20"><div class="table_row1">差引繰越金額<span class="must"></span></div></th>
                    <th class="w20"><div class="table_row1">追加項目1</span></div></th>
                  </tr>
                  <tr>
                    <td>
                      <?= $this->Form->control('txt_ZenkaiSeikyu', [
                        'type' => 'text',
                        'id' => 'txt_ZenkaiSeikyu',
                        'class' => 'txt w100',
                        'label' => false,
                        'value' => $arrDataParams['txt_ZenkaiSeikyu'],
                        'maxlength' => 15,
                      ])
                      ?>
                      <?php if(!empty($arrErrorList['fields']['insert']['txt_ZenkaiSeikyu'])): ?>
                        <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['txt_ZenkaiSeikyu']) ?></span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?= $this->Form->control('txt_ZenkaiNyukin', [
                        'type' => 'text',
                        'id' => 'txt_ZenkaiNyukin',
                        'class' => 'txt w100',
                        'label' => false,
                        'value' => $arrDataParams['txt_ZenkaiNyukin'],
                        'maxlength' => 15,
                      ])
                      ?>
                      <?php if(!empty($arrErrorList['fields']['insert']['txt_ZenkaiNyukin'])): ?>
                        <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['txt_ZenkaiNyukin']) ?></span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?= $this->Form->control('txt_Chousei', [
                        'type' => 'text',
                        'id' => 'txt_Chousei',
                        'class' => 'txt w100',
                        'label' => false,
                        'value' => $arrDataParams['txt_Chousei'],
                        'maxlength' => 15,
                      ])
                      ?>
                      <?php if(!empty($arrErrorList['fields']['insert']['txt_Chousei'])): ?>
                        <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['txt_Chousei']) ?></span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?= $this->Form->control('txt_SashihikiKurikoshi', [
                        'type' => 'text',
                        'id' => 'txt_SashihikiKurikoshi',
                        'class' => 'txt w100',
                        'label' => false,
                        'value' => $arrDataParams['txt_SashihikiKurikoshi'],
                        'maxlength' => 15,
                      ])
                      ?>
                      <?php if(!empty($arrErrorList['fields']['insert']['txt_SashihikiKurikoshi'])): ?>
                        <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['txt_SashihikiKurikoshi']) ?></span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?= $this->Form->control('txt_Tsuika1', [
                        'type' => 'text',
                        'id' => 'txt_Tsuika1',
                        'class' => 'txt w100',
                        'label' => false,
                        'value' => $arrDataParams['txt_Tsuika1'],
                        'maxlength' => 15,
                      ])
                      ?>
                      <?php if(!empty($arrErrorList['fields']['insert']['txt_Tsuika1'])): ?>
                        <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['txt_Tsuika1']) ?></span>
                      <?php endif; ?>
                    </td>
                  </tr>
                </table>
                <table>
                  <tr>
                    <th class="w20"><div class="table_row1">追加項目2</span></div></th>
                    <th class="w20"><div class="table_row1">追加項目3</span></div></th>
                    <th class="w20"><div class="table_row1">追加項目4</span></div></th>
                    <th class="w20"><div class="table_row1">追加項目5</span></div></th>
                    <th class="w20"><div class="table_row1">追加項目6</span></div></th>
                  </tr>
                  <tr>
                    <td>
                      <?= $this->Form->control('txt_Tsuika2', [
                        'type' => 'text',
                        'id' => 'txt_Tsuika2',
                        'class' => 'txt w100',
                        'label' => false,
                        'value' => $arrDataParams['txt_Tsuika2'],
                        'maxlength' => 15,
                      ])
                      ?>
                      <?php if(!empty($arrErrorList['fields']['insert']['txt_Tsuika2'])): ?>
                        <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['txt_Tsuika2']) ?></span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?= $this->Form->control('txt_Tsuika3', [
                        'type' => 'text',
                        'id' => 'txt_Tsuika3',
                        'class' => 'txt w100',
                        'label' => false,
                        'value' => $arrDataParams['txt_Tsuika3'],
                        'maxlength' => 15,
                      ])
                      ?>
                      <?php if(!empty($arrErrorList['fields']['insert']['txt_Tsuika3'])): ?>
                        <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['txt_Tsuika3']) ?></span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?= $this->Form->control('txt_Tsuika4', [
                        'type' => 'text',
                        'id' => 'txt_Tsuika4',
                        'class' => 'txt w100',
                        'label' => false,
                        'value' => $arrDataParams['txt_Tsuika4'],
                        'maxlength' => 15,
                      ])
                      ?>
                      <?php if(!empty($arrErrorList['fields']['insert']['txt_Tsuika4'])): ?>
                        <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['txt_Tsuika4']) ?></span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?= $this->Form->control('txt_Tsuika5', [
                        'type' => 'text',
                        'id' => 'txt_Tsuika5',
                        'class' => 'txt w100',
                        'label' => false,
                        'value' => $arrDataParams['txt_Tsuika5'],
                        'maxlength' => 15,
                      ])
                      ?>
                      <?php if(!empty($arrErrorList['fields']['insert']['txt_Tsuika5'])): ?>
                        <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['txt_Tsuika5']) ?></span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?= $this->Form->control('txt_Tsuika6', [
                        'type' => 'text',
                        'id' => 'txt_Tsuika6',
                        'class' => 'txt w100',
                        'label' => false,
                        'value' => $arrDataParams['txt_Tsuika6'],
                        'maxlength' => 15,
                      ])
                      ?>
                      <?php if(!empty($arrErrorList['fields']['insert']['txt_Tsuika6'])): ?>
                        <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['txt_Tsuika6']) ?></span>
                      <?php endif; ?>
                    </td>
                  </tr>
                </table>
              </div>
            </div>
            <dl class="table_input keishou">
              <dt>
                請求書敬称
                <span class="must"></span>
              </dt>
              <dd class="item1">
                <div class="cp_ipselect cp_sl02 w10">
                  <?= $this->Form->control('sel_AtesakiKeishou', [
                    'type' => 'select',
                    'id' => 'sel_AtesakiKeishou',
                    'class' => 'js-select',
                    'label' => false,
                    'options' => $arrAtesakiKeishoList,
                    'value' => $arrDataParams['sel_AtesakiKeishou'],
                  ]) ?>
                </div>
              <?php if(!empty($arrErrorList['fields']['insert']['sel_AtesakiKeishou'])): ?>
                <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['sel_AtesakiKeishou']) ?></span>
              <?php endif; ?>
              </dd>
            </dl>
            <dl class="table_input">
              <dt>
                請求書文言
              </dt>
              <dd class="item1">
                <?= $this->Form->control('txt_SeikyuMongon', [
                  'type' => 'text',
                  'id' => 'txt_SeikyuMongon',
                  'class' => 'txt w100',
                  'label' => false,
                  'value' => $arrDataParams['txt_SeikyuMongon'],
                  'maxlength' => 50,
                ]) ?>
                <?php if(!empty($arrErrorList['fields']['insert']['txt_SeikyuMongon'])): ?>
                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['txt_SeikyuMongon']) ?></span>
                <?php endif; ?>
              </dd>
            </dl>
            <dl class="table_input nyukin">
              <dt>
                入金方法
                <span class="must"></span>
              </dt>
              <dd class="item1">
                <div class="cp_ipselect cp_sl02 w20">
                  <?= $this->Form->control('sel_NyukinHoho', [
                    'type' => 'select',
                    'id' => 'sel_NyukinHoho',
                    'class' => 'js-select',
                    'label' => false,
                    'options' => $arrNyukinHohoList,
                    'value' => $arrDataParams['sel_NyukinHoho'],
                  ]) ?>
                </div>
              <?php if(!empty($arrErrorList['fields']['insert']['sel_NyukinHoho'])): ?>
                <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['sel_NyukinHoho']) ?></span>
              <?php endif; ?>
              </dd>
            </dl>
            <dl class="table_input">
              <dt>
                標準税区分
              </dt>
              <dd class="item1">
                <div class="cp_ipselect cp_sl02 w15">
                  <?= $this->Form->control('sel_ZeiKb', [
                    'type' => 'select',
                    'id' => 'sel_ZeiKb',
                    'class' => 'js-select',
                    'label' => false,
                    'options' => $arrZeiKbList,
                    'value' => $arrDataParams['sel_ZeiKb'],
                  ]) ?>
                </div>
              <?php if(!empty($arrErrorList['fields']['insert']['sel_ZeiKb'])): ?>
                <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['sel_ZeiKb']) ?></span>
              <?php endif; ?>
              </dd>
            </dl>
            <dl class="table_input">
              <dt>
                標準消費税計算単位
              </dt>
              <dd class="item1">
                <div class="cp_ipselect cp_sl02 w40">
                  <?= $this->Form->control('sel_SeikyuTaxUnit', [
                    'type' => 'select',
                    'id' => 'sel_SeikyuTaxUnit',
                    'class' => 'js-select',
                    'label' => false,
                    'options' => $arrSeikyuTaxUnitList,
                    'value' => $arrDataParams['sel_SeikyuTaxUnit'],
                  ]) ?>
                </div>
              <?php if(!empty($arrErrorList['fields']['insert']['sel_SeikyuTaxUnit'])): ?>
                <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['sel_SeikyuTaxUnit']) ?></span>
              <?php endif; ?>
              </dd>
            </dl>
            <dl class="table_input">
              <dt>
                標準請求書出力パターン
                <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "3") ?>
              </dt>
              <dd class="item1">
                <div class="cp_ipselect cp_sl02 w50">
                  <?= $this->Form->control('sel_SeikyuPattern', [
                    'type' => 'select',
                    'id' => 'sel_SeikyuPattern',
                    'class' => 'js-select',
                    'label' => false,
                    'options' => $arrSeikyuPatternList,
                    'value' => $arrDataParams['sel_SeikyuPattern'],
                  ]) ?>
                </div>
              <?php if(!empty($arrErrorList['fields']['insert']['sel_SeikyuPattern'])): ?>
                <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['sel_SeikyuPattern']) ?></span>
              <?php endif; ?>
              </dd>
            </dl>
            <dl class="table_input">
              <dt>
                消費税丸め単位
              </dt>
              <dd class="item1">
                <div class="cp_ipselect cp_sl02 w20">
                  <?= $this->Form->control('sel_ZeiMarumeKb', [
                    'type' => 'select',
                    'id' => 'sel_ZeiMarumeKb',
                    'class' => 'js-select',
                    'label' => false,
                    'options' => $arrZeiMarumeKbList,
                    'value' => $arrDataParams['sel_ZeiMarumeKb'],
                  ]) ?>
                </div>
              <?php if(!empty($arrErrorList['fields']['insert']['sel_ZeiMarumeKb'])): ?>
                <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['sel_ZeiMarumeKb']) ?></span>
              <?php endif; ?>
              </dd>
            </dl>
            <dl class="table_input">
              <dt>
                消費税端数処理
              </dt>
              <dd class="item1">
                <div class="cp_ipselect cp_sl02 w20">
                  <?= $this->Form->control('sel_ZeiHasuKb', [
                    'type' => 'select',
                    'id' => 'sel_ZeiHasuKb',
                    'class' => 'js-select',
                    'label' => false,
                    'options' => $arrZeiHasuKbList,
                    'value' => $arrDataParams['sel_ZeiHasuKb'],
                  ]) ?>
                </div>
              <?php if(!empty($arrErrorList['fields']['insert']['sel_ZeiHasuKb'])): ?>
                <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['sel_ZeiHasuKb']) ?></span>
              <?php endif; ?>
              </dd>
            </dl>
            <dl class="table_input">
              <dt>
                締区分
                <span class="must"></span>
              </dt>
              <dd class="item1">
                <div class="cp_ipselect cp_sl02 w10">
                  <?= $this->Form->control('sel_SeikyuShimeKb', [
                    'type' => 'select',
                    'id' => 'sel_SeikyuShimeKb',
                    'class' => 'js-select',
                    'label' => false,
                    'options' => $arrSeikyuShimeKbList,
                    'value' => $arrDataParams['sel_SeikyuShimeKb'],
                  ]) ?>
                </div>
                <div id='hdn_SeikyuShimeKb'></div>
              <?php if(!empty($arrErrorList['fields']['insert']['sel_SeikyuShimeKb'])): ?>
                <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['sel_SeikyuShimeKb']) ?></span>
              <?php endif; ?>
              </dd>
            </dl>
            <dl class="table_input">
              <dt>
              締日
              </dt>
              <dd class="item1">
                <div class="shimebi">
                <?= $this->Form->control('txt_Shimebi', [
                    'type' => 'text',
                    'id' => 'txt_Shimebi',
                    'class' => 'txt w100',
                    'label' => false,
                    'maxlength' => 2,
                    'value' => isset($arrDataParams['txt_Shimebi']) ? $arrDataParams['txt_Shimebi'] : '',
                  ])
                ?>
                　日締め　（末締の場合は"99"）
                </div>
                <?php if(!empty($arrErrorList['fields']['insert']['txt_Shimebi'])): ?>
                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['txt_Shimebi']) ?></span>
                <?php endif; ?>
              </dd>
            </dl>
            <dl class="table_input">
              <dt>
              入金サイト
              </dt>
              <dd>
                <div class="item1 flex">
                  <div class="cp_ipselect cp_sl02 w30">
                    <?= $this->Form->control('sel_NyukinSiteKb', [
                      'type' => 'select',
                      'id' => 'sel_NyukinSiteKb',
                      'class' => 'js-select',
                      'label' => false,
                      'options' => $arrNyukinSiteKbList,
                      'value' => $arrDataParams['sel_NyukinSiteKb'],
                    ]) ?>
                  </div>
                  <div class="nyukinsite">
                    <?= $this->Form->control('txt_NyukinSiteDate', [
                      'type' => 'text',
                      'id' => 'txt_NyukinSiteDate',
                      'class' => 'txt w100',
                      'label' => false,
                      'value' => $arrDataParams['txt_NyukinSiteDate'],
                      'maxlength' => 2,
                    ])
                    ?>
                  　日　（月末の場合は"99"）
                  </div>
                </div>

              <?php if(!empty($arrErrorList['fields']['insert']['sel_NyukinSiteKb'])): ?>
                <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['sel_NyukinSiteKb']) ?></span>
              <?php endif; ?>
              <?php if(!empty($arrErrorList['fields']['insert']['txt_NyukinSiteDate'])): ?>
                <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['txt_NyukinSiteDate']) ?></span>
              <?php endif; ?>
              </dd>
            </dl>

            <dl class="table_input bikou">
              <dt>
                請求書備考
              </dt>
              <dd class="item1">
                <?= $this->Form->control('txa_Bikou', [
                  'type' => 'textarea',
                  'id' => 'txa_Bikou',
                  'class' => 'txt w100',
                  'label' => false,
                  'value' => $arrDataParams['txa_Bikou'],
                  'maxlength' => 500,
                ])
                ?>
                <?php if(!empty($arrErrorList['fields']['insert']['txa_Bikou'])): ?>
                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['txa_Bikou']) ?></span>
                <?php endif; ?>
              </dd>
            </dl>
            <dl class="table_input">
              <dt>
                承認フロー機能利用
              </dt>
              <dd class="item1 flex">
                <div class="cp_ipselect cp_sl02 w10">
                  <?= $this->Form->control('sel_ShouninFlowRiyouUmu', [
                    'type' => 'select',
                    'id' => 'sel_ShouninFlowRiyouUmu',
                    'class' => 'js-select',
                    'label' => false,
                    'options' => $arrOnOffList,
                    'value' => $arrDataParams['sel_ShouninFlowRiyouUmu'],
                  ]) ?>
                </div>
              <?php if(!empty($arrErrorList['fields']['insert']['sel_ShouninFlowRiyouUmu'])): ?>
                <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['sel_ShouninFlowRiyouUmu']) ?></span>
              <?php endif; ?>
              </dd>
            </dl>
          </div>
        <?= $this->AspitFood->formEnd(); ?>
      </div>
  </div>
</div>