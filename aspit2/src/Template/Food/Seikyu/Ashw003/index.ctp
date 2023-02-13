
<?php
//画面毎のcss、jsはここで指定
$this->append('localCss', $this->Html->css('food/seikyu/ashw003.css',['timestamp' => 'force']));
$this->append('localScripts', $this->Html->script('food/seikyu/ashw003.js',['timestamp' => 'force']));
?>
<div class="main_inner">
  <div class="tabs">
    <div class="contents">
        <?php //相関エラー表示 ?>
          <div class="contents_inner">
          <?php if(!empty($arrErrorList['area'])): ?>
          <div class='error_area'>
            <ul>
              <li><?= implode('</li><li>', $arrErrorList['area']) ?></li>
            </ul>
          </div>
          <?php endif; ?>
          <?php ///相関エラー表示 ?>
          <div class='btn_area upper_part'>
            <ul>
              <li>
                <a href="javascript:back('')" id="btn_Return" name="btn_Return" class="btn btn_green">戻る</a>
              </li>
            </ul>
          </div>
          <?= $this->AspitFood->formCreate('data_form', ['type' => 'post', 'id' => 'data_form', 'class' => 'data_form']); ?>
          <input type="hidden" name="form_type" id="form_type" value="<?= h($arrDataParams['form_type']) ?>">
          <input type="hidden" name="hid_jump_ashw002_flg" id="hid_jump_ashw002_flg" value="<?= $intJumpToAshw002 ?>">
            <dl class="table_input">
              <dt>
                書式
                <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "1") ?>
              <span class="must"></span>
              </dt>
              <dd class="item1">
                <div class="w91">
                  <select id="sel_Syoshiki" name="sel_Syoshiki" class='js_syoshiki'>
                    <?php foreach($arrSyoshikiList as $key => $item): ?>
                    <option value="<?= h($key) ?>" data-name='<?= h($item) ?>' <?php if($key === (int)$arrDataParams['sel_Syoshiki']) echo "selected" ?> <?php if($arrDataParams['form_type'] === 'update' && $key !== (int)$arrDataParams['sel_Syoshiki']) echo "disabled" ?>> <?= h($item) ?> </option>
                    <?php endforeach; ?>
                  </select>
                  <span class='select_label'></span>
                  <?php if(!empty($arrErrorList['fields']['search']['sel_Syoshiki'])): ?>
                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['sel_Syoshiki']) ?></span>
                  <?php endif; ?>
                </div>
              </dd>
              <dt>
                受取側
              <span class="must"></span>
              </dt>
              <dd class="item1 selbox_relative">
                <div class="w91">
                  <select id="sel_Uketori" name="sel_Uketori" class='js_uketori'>
                    <?php foreach($arrUketoriList as $row): ?>
                    <option value="<?= h($row['受取先階層1CD']) ?>,<?= h($row['受取先利用者区分']) ?>" data-name='<?= h($row['名称']) ?>' <?php if(h($row['受取先階層1CD']) === $arrDataParams['sel_Uketori']) echo "selected" ?> <?php if($arrDataParams['form_type'] === 'update' && h($row['受取先階層1CD']) !== $arrDataParams['sel_Uketori']) echo "disabled" ?>> <?= h($row['受取先階層1CD']) ?> <?= h($row['名称']) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <span class='select_label'></span>
                  <?php if(!empty($arrErrorList['fields']['search']['sel_Uketori'])): ?>
                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['sel_Uketori']) ?></span>
                  <?php endif; ?>
                </div>
              </dd>

              <dt class="dt_blank"></dt><dd class="item1 selbox_relative"></dd>

              <dt>
                消費税計算単位
              <span class="must"></span>
              </dt>
              <dd class="item1 selbox_relative">
                <div class="w91">
                  <select id="sel_seikyu_tax_unit" name="sel_seikyu_tax_unit" class='js_seikyu_tax_unit'>
                    <option value='' data-name=''>&nbsp;</option>
                    <?php foreach($arrTaxUnitList as $key => $item): ?>
                    <option value="<?= h($key) ?>" data-name='<?= h($item) ?>' <?php if($key === (int)$arrDataParams['sel_seikyu_tax_unit']) echo "selected" ?>> <?= h($item) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <span class='select_label'></span>
                  <?php if(!empty($arrErrorList['fields']['search']['sel_seikyu_tax_unit'])): ?>
                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['sel_seikyu_tax_unit']) ?></span>
                  <?php endif; ?>
                </div>
              </dd>
              <dt>
                請求書出力パターン
                <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "2") ?>
              <span class="must"></span>
              </dt>
              <dd class="item1 selbox_relative">
                <div class="w91">
                  <select id="sel_seikyu_pattern" name="sel_seikyu_pattern" class='js_seikyu_pattern'>
                    <option value='' data-name=''>&nbsp;</option>
                    <?php foreach($arrSeikyuPatternList as $key => $item): ?>
                    <option value="<?= h($key) ?>" data-name='<?= h($item) ?>' <?php if($key === $arrDataParams['sel_seikyu_pattern']) echo "selected" ?>> <?= h($item) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <span class='select_label'></span>
                  <?php if(!empty($arrErrorList['fields']['search']['sel_seikyu_pattern'])): ?>
                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['sel_seikyu_pattern']) ?></span>
                  <?php endif; ?>
                </div>
              </dd>

              <dt class="dt_blank"></dt><dd class="item1 selbox_relative"></dd>

              <dt>
                消費税計算区分
              <span class="must"></span>
              </dt>
              <dd class="item1 selbox_relative">
                <div class="w91">
                  <select id="sel_zei_calc_kb" name="sel_zei_calc_kb" class='js_zei_calc_kb'>
                    <option value='' data-name=''>&nbsp;</option>
                    <?php foreach($arrZeiCalcList as $key => $item): ?>
                    <option value="<?= h($key) ?>" data-name='<?= h($item) ?>' <?php if((string)$key === (string)$arrDataParams['sel_zei_calc_kb']) echo "selected" ?>> <?= h($item) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <span class='select_label'></span>
                  <?php if(!empty($arrErrorList['fields']['search']['sel_zei_calc_kb'])): ?>
                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['sel_zei_calc_kb']) ?></span>
                  <?php endif; ?>
                </div>
              </dd>
              <dt>
                消費税丸め単位
              <span class="must"></span>
              </dt>
              <dd class="item1 selbox_relative">
                <div class="w91">
                  <select id="sel_zei_marume_kb" name="sel_zei_marume_kb" class='js_zei_marume_kb '>
                    <option value='' data-name=''>&nbsp;</option>
                    <?php foreach($arrZeiMarumeList as $key => $item): ?>
                    <option value="<?= h($key) ?>" data-name='<?= h($item) ?>' <?php if($key === (int)$arrDataParams['sel_zei_marume_kb']) echo "selected" ?> > <?= h($item) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <span class='select_label'></span>
                  <?php if(!empty($arrErrorList['fields']['search']['sel_zei_marume_kb'])): ?>
                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['sel_zei_marume_kb']) ?></span>
                  <?php endif; ?>
                </div>
              </dd>
              <dt>
                消費税端数処理
              <span class="must"></span>
              </dt>
              <dd class="item1 selbox_relative">
                <div class="w91">
                  <select id="sel_zei_hasu_kb" name="sel_zei_hasu_kb" class='js_zei_hasu_kb'>
                    <option value='' data-name=''>&nbsp;</option>
                    <?php foreach($arrZeiHasuList as $key => $item): ?>
                    <option value="<?= h($key) ?>" data-name='<?= h($item) ?>' <?php if($key === (int)$arrDataParams['sel_zei_hasu_kb']) echo "selected" ?>> <?= h($item) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <span class='select_label'></span>
                  <?php if(!empty($arrErrorList['fields']['search']['sel_zei_hasu_kb'])): ?>
                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['sel_zei_hasu_kb']) ?></span>
                  <?php endif; ?>
                </div>
              </dd>

              <dt class="dt_blank"></dt><dd class="item1 selbox_relative"></dd>

              <dt>
                入金方法
              </dt>
              <dd class="item1 selbox_relative">
                <div class="w91">
                  <select id="sel_nyukin_hoho" name="sel_nyukin_hoho" class='js_nyukin_hoho'>
                    <option value='' data-name=''>&nbsp;</option>
                    <?php foreach($arrNyukinHohoList as $key => $item): ?>
                    <option value="<?= h($key) ?>" data-name='<?= h($item) ?>' <?php if($key === (int)$arrDataParams['sel_nyukin_hoho']) echo "selected" ?>> <?= h($item) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <span class='select_label'></span>
                  <?php if(!empty($arrErrorList['fields']['search']['sel_nyukin_hoho'])): ?>
                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['sel_nyukin_hoho']) ?></span>
                  <?php endif; ?>
                </div>
              </dd>
              <dt>
                締区分
              </dt>
              <dd class="item1 selbox_relative">
                <div class="w91">
                  <select id="sel_seikyu_shime_kb" name="sel_seikyu_shime_kb" class='js_seikyu_shime_kb'>
                    <?php foreach($arrShimeKbList as $key => $item): ?>
                    <option value="<?= h($key) ?>" data-name='<?= h($item) ?>' <?php echo ($key === (int)$arrDataParams['sel_seikyu_shime_kb']) ? 'selected' : 'disabled' ?> > <?= h($item) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <span class='select_label'></span>
                  <?php if(!empty($arrErrorList['fields']['search']['sel_seikyu_shime_kb'])): ?>
                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['sel_seikyu_shime_kb']) ?></span>
                  <?php endif; ?>
                </div>
              </dd>
              <dt>
                締日
              </dt>
              <dd class="item1 selbox_relative">
                <div class="flex">
                <?php if((int)$arrDataParams['sel_seikyu_shime_kb'] === INT_SHIME_KBN_SHIMEJI): ?>
                  <?= $this->Form->control('txt_shimebi', [
                    'type' => 'text',
                    'id' => 'txt_shimebi',
                    'class' => 'txt w5 disabled',
                    'label' => false,
                    'value' => (is_null($arrDataParams['txt_shimebi'])? '': $arrDataParams['txt_shimebi']),
                    'maxlength' => 2,
                    'readonly' => true
                  ]) ?>
                <?php else: ?>
                  <?= $this->Form->control('txt_shimebi', [
                    'type' => 'text',
                    'id' => 'txt_shimebi',
                    'class' => 'txt w5',
                    'label' => false,
                    'value' => (is_null($arrDataParams['txt_shimebi'])? '': $arrDataParams['txt_shimebi']),
                    'maxlength' => 2
                  ]) ?>
                <?php endif; ?>
                  <span class="span_notice">日締め（末締の場合は"99"）</span>
                  </div>
                <?php if(!empty($arrErrorList['fields']['search']['txt_shimebi'])): ?>
                <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['txt_shimebi']) ?></span>
                <?php endif; ?>
              </dd>
              <dt>
                入金サイト
              </dt>
              <dd class="item1">
                <div class="w91 flex ">
                  <select id="sel_nyukin_site_kb" name="sel_nyukin_site_kb" class='js_nyukin_site_kb'>
                    <?php foreach($arrNyukinSiteList as $key => $item): ?>
                    <option value="<?= h($key) ?>" data-name='<?= h($item) ?>' <?php if($key === (int)$arrDataParams['sel_nyukin_site_kb']) echo "selected" ?>> <?= h($item) ?></option>
                    <?php endforeach; ?>
                  </select>

                  <?= $this->Form->control('txt_nyukin_site_dt', [
                    'type' => 'text',
                    'id' => 'txt_nyukin_site_dt',
                    'class' => 'txt',
                    'label' => false,
                    'value' => (is_null($arrDataParams['txt_nyukin_site_dt'])? '': $arrDataParams['txt_nyukin_site_dt']),
                    'maxlength' => 2,
                  ]) ?>
                  <span class="span_notice span_nyukin_site">日（月末の場合は"99"）</span>
                </div>
                  <?php if(!empty($arrErrorList['fields']['search']['sel_nyukin_site_kb'])): ?>
                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['sel_nyukin_site_kb']) ?></span>
                  <?php endif; ?>
                  <?php if(!empty($arrErrorList['fields']['search']['txt_nyukin_site_dt'])): ?>
                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['txt_nyukin_site_dt']) ?></span>
                  <?php endif; ?>
              </dd>

              <dt class="dt_blank"></dt><dd class="item1 selbox_relative"></dd>

              <dt>
                承認フロー機能利用
              </dt>
              <dd class="item1 selbox_relative">
                <div class="w91">
                  <select id="sel_syonin_flow" name="sel_syonin_flow" class='js_syonin_flow'>
                    <?php foreach($arrSyoninFlowList as $key => $item): ?>
                    <option value="<?= h($key) ?>" data-name='<?= h($item) ?>' <?php if($key === (int)$arrDataParams['sel_syonin_flow']) echo "selected" ?>> <?= h($item) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <span class='select_label'></span>
                  <?php if(!empty($arrErrorList['fields']['search']['sel_syonin_flow'])): ?>
                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['sel_syonin_flow']) ?></span>
                  <?php endif; ?>
                </div>
              </dd>
            </dl>
            <div class='btn_area_commit'>
              <ul>
                <li>
                  <a href="javascript:register('<?= h($arrDataParams['form_type']) ?>');" id="btn_Reg" name="btn_Reg" class="btn btn_green">登録</a>
                </li>
              </ul>
            </div>
          </div>
          <?php foreach($arrHandoverListSearchParams as $hidId => $key){ ?>
            <?= $this->AspitFood->hidden($hidId, ['val' => $key[2]]); ?>
          <?php } ?>
          <?= $this->AspitFood->formEnd(); ?>
      </div><!-- <div class="contents_inner"></div> -->
    </div><!-- <div class="contents"> -->
  </div><!-- <div class="tabs"></div> -->
</div>
