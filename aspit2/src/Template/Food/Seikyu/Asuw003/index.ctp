<script>
  editData = <?= json_encode($pagingData->data) ?>;
</script>
<?php
// 画面毎のcss、jsはここで指定
$this->append('localCss', $this->Html->css('food/seikyu/width_rate.css',['timestamp' => 'force']));
$this->append('localCss', $this->Html->css('food/seikyu/asuw003.css',['timestamp' => 'force']));
$this->append('localScripts', $this->Html->script('food/seikyu/asuw003.js',['timestamp' => 'force']));
?>
<script type="text/javascript">
  blnComplete = <?php echo $blnComplete; ?>;
  strSelHakkou = <?php echo $arrDataParams['kaisou1CD']; ?>;
  strRegistFlg = "0";
  strMode = "0";
  <?php if( isset($arrDataParams['registFlg']) ){?>
    strRegistFlg = <?php echo $arrDataParams['registFlg']; ?>;
  <?php } ?>
  <?php if( isset($arrDataParams['mode']) ){?>
    strMode = <?php echo $arrDataParams['mode']; ?>;
  <?php } ?>
  console.log('strMode::'+strMode+'');
</script>
<div class="main_inner">
  <div class="tabs">
    <div class="contents">
        <?php // 相関エラー表示 ?>
          <div class="contents_inner">
          <?php if(!empty($arrErrorList['area'])): ?>
          <div class='error_area'>
            <ul>
              <li><?= implode('</li><li>', $arrErrorList['area']) ?></li>
            </ul>
          </div>
          <?php endif; ?>
          <?php // 相関エラー表示 ?>
          <div class='btn_area'>
            <ul>
              <li>
                <!--<a href="../seikyu/Asuw002" id="btn_Return" name="btn_Return" class="btn btn_green">一覧に戻る</a>-->
                <a href="javascript:move_Asuw002();" id="btn_Return" name="btn_Return" class="btn btn_green">一覧に戻る</a>
              </li>
            </ul>
          </div>
          <?= $this->AspitFood->formCreate('data_form', ['type' => 'post', 'id' => 'data_form', 'class' => 'data_form']); ?>
          <input type="hidden" name="form_type" id="form_type" value="<?= h($arrDataParams['form_type']) ?>">
            <dl class="table_input">
              <dt>
              発行側
              </dt>
              <dd class="item1 selbox_relative">
                <div class="w91 kaisou_name" style="padding:8px;">
                  <?php echo $strKaisou1Name; ?>
                </div>
              </dd>

              <dt class="dt_blank"></dt><dd class="item1 selbox_relative"></dd>

              <dt>
              承認フロー機能利用
              <span class="must"></span>
              </dt>
              <dd class="item1 selbox_relative">
                <div class="cp_ipselect cp_sl02 w10">
                  <select id="sel_syonin_flow" name="sel_syonin_flow" class='js_syonin_flow'>
                    <?php foreach($arrSyoninFlowList as $key => $item): ?>
                    <option value="<?= h($key) ?>" data-name='<?= h($item) ?>' <?php if($key === $arrDataParams['sel_syonin_flow']) echo "selected" ?>><?= h($item) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <span class='select_label'></span>
                  <?php if(!empty($arrErrorList['fields']['search']['sel_syonin_flow'])): ?>
                    <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['sel_syonin_flow']) ?></span>
                  <?php endif; ?>
                </div>
              </dd>

              <dt>
              メールアドレス1
              </dt>
              <dd class="item1">
              <?= $this->Form->control('txt_mailaddress_1', [
                  'type' => 'text',
                  'id' => 'txt_mailaddress_1',
                  'class' => 'txt w30',
                  'label' => false,
                  'value' => $arrDataParams['txt_mailaddress_1'],
                  'maxlength' => 100,
                ])
                ?>
                <?php if(!empty($arrErrorList['fields']['search']['txt_mailaddress_1'])): ?>
                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['txt_mailaddress_1']) ?></span>
                <?php endif; ?>
              </dd>
              <dt>
              メールアドレス2
              </dt>
              <dd class="item1">
              <?= $this->Form->control('txt_mailaddress_2', [
                  'type' => 'text',
                  'id' => 'txt_mailaddress_2',
                  'class' => 'txt w30',
                  'label' => false,
                  'value' => $arrDataParams['txt_mailaddress_2'],
                  'maxlength' => 100,
                ])
                ?>
                <?php if(!empty($arrErrorList['fields']['search']['txt_mailaddress_2'])): ?>
                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['txt_mailaddress_2']) ?></span>
                <?php endif; ?>
              </dd>
              <dt>
              メールアドレス3
              </dt>
              <dd class="item1">
              <?= $this->Form->control('txt_mailaddress_3', [
                  'type' => 'text',
                  'id' => 'txt_mailaddress_3',
                  'class' => 'txt w30',
                  'label' => false,
                  'value' => $arrDataParams['txt_mailaddress_3'],
                  'maxlength' => 100,
                ])
                ?>
                <?php if(!empty($arrErrorList['fields']['search']['txt_mailaddress_3'])): ?>
                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['txt_mailaddress_3']) ?></span>
                <?php endif; ?>
              </dd>
              <dt>
              メールアドレス4
              </dt>
              <dd class="item1">
              <?= $this->Form->control('txt_mailaddress_4', [
                  'type' => 'text',
                  'id' => 'txt_mailaddress_4',
                  'class' => 'txt w30',
                  'label' => false,
                  'value' => $arrDataParams['txt_mailaddress_4'],
                  'maxlength' => 100,
                ])
                ?>
                <?php if(!empty($arrErrorList['fields']['search']['txt_mailaddress_4'])): ?>
                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['txt_mailaddress_4']) ?></span>
                <?php endif; ?>
              </dd>
              <dt>
              メールアドレス5
              </dt>
              <dd class="item1">
              <?= $this->Form->control('txt_mailaddress_5', [
                  'type' => 'text',
                  'id' => 'txt_mailaddress_5',
                  'class' => 'txt w30',
                  'label' => false,
                  'value' => $arrDataParams['txt_mailaddress_5'],
                  'maxlength' => 100,
                ])
                ?>
                <?php if(!empty($arrErrorList['fields']['search']['txt_mailaddress_5'])): ?>
                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['txt_mailaddress_5']) ?></span>
                <?php endif; ?>
              </dd>
            </dl>

            <?= $this->AspitFood->hidden('riyousyaKubun', ['val' => $arrDataParams['riyousyaKubun']]); ?>
            <?= $this->AspitFood->hidden('kaisou1CD', ['val' => $arrDataParams['kaisou1CD']]); ?>
            <?= $this->AspitFood->hidden('registFlg', ['val' => '1']); ?>

            <div class='btn_area_commit'>
              <ul>
                <li>
                  <a href="javascript:register();" id="btn_Reg" name="btn_Reg" class="btn btn_green">登録</a>
                </li>
              </ul>
            </div>
          </div>
          <?= $this->AspitFood->formEnd(); ?>
      </div><!-- <div class="contents_inner"></div> -->
      <?php // 請求書受取個別設定一覧 ?>
      <?= $this->AspitFood->formCreate(NULL, ['id'  => 'gotoAsuw002Form', 'type' => 'post', 'target' => '',
                                      'url' => $this->Url->build(['controller' => 'asuw002', 'prefix' => 'food/seikyu', '_base' =>false])]); ?>
        <?= $this->AspitFood->hidden('sel_Hakkou', ['val' => ""]); ?>
        <?= $this->AspitFood->hidden('sel_regist_status', ['val' => ""]); ?>
        <?= $this->AspitFood->hidden('now_page', ['val' => ""]); ?>
        <?= $this->AspitFood->hidden('sel_DispNum', ['val' => ""]); ?>
      <?= $this->AspitFood->formEnd(); ?>
    </div><!-- <div class="contents"> -->
  </div><!-- <div class="tabs"></div> -->
</div>
