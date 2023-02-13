<div class="main_inner">
    <p>テスト用</p>
    <?= $this->AspitFood->formCreate('data_form', ['type' => 'post', 'id' => 'data_form', 'class' => 'data_form']); ?>
    <p>請求番号：<input type='text' name='hid_seikyusyo_no' id='hid_seikyusyo_no' value='2218310105050000'></p>
    <p>改訂番号：<input type='text' name='hid_kaitei_no' id='hid_kaitei_no' value='1'></p>
    <?= $this->Form->submit() ?>
</div>