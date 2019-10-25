<?php
/**
 * Aspit
 */
declare(strict_types = 1)
;

namespace App\View\Helper;

// CakePHP
use Cake\Utility\Hash;
use Cake\View\Helper\FormHelper;

/**
 * ASPITポータルのinput部品を作成するHelper
 *
 * @category Helper
 */
class AspitPortalFormHelper extends FormHelper {
	/**
	 * 参照ヘルパー
	 */
	public $helpers = [
			'Form',
			'Html',
			'Url'
	];

	protected $_defaultConfig = [
			'idPrefix' => null,
			'errorClass' => 'form-error',
			'typeMap' => [
					'string' => 'text', 'datetime' => 'datetime', 'boolean' => 'checkbox',
					'timestamp' => 'datetime', 'text' => 'textarea', 'time' => 'time',
					'date' => 'date', 'float' => 'number', 'integer' => 'number',
					'decimal' => 'number', 'binary' => 'file', 'uuid' => 'string'
			],
			'templates' => [
					'button' => '<button{{attrs}}>{{text}}</button>',
					'checkbox' => '<input type="checkbox" name="{{name}}" value="{{value}}"{{attrs}}>',
					'checkboxFormGroup' => '{{label}}',
					'checkboxWrapper' => '{{label}}',
					'dateWidget' => '{{year}}年 {{month}}月 {{day}}日 {{hour}}{{minute}}{{second}}{{meridian}}',
					'error' => '<div class="error-message">{{content}}</div>',
					'errorList' => '<ul>{{content}}</ul>',
					'errorItem' => '<li>{{text}}</li>',
					'file' => '<input type="file" name="{{name}}"{{attrs}}>',
					'fieldset' => '<fieldset{{attrs}}>{{content}}</fieldset>',
					'formStart' => '<form{{attrs}}>',
					'formEnd' => '</form>',
					'formGroup' => '{{label}}{{input}}',
					'hiddenBlock' => '<div style="display:none;">{{content}}</div>',
					'input' => '<input type="{{type}}" name="{{name}}"{{attrs}}/>',
					'inputSubmit' => '<input type="{{type}}"{{attrs}}/>',
					'inputContainer' => '{{content}}',
					'inputContainerError' => '<div class="input {{type}}{{required}} error">{{content}}{{error}}</div>',
					'label' => '<label{{attrs}}>{{text}}</label>',
					'nestingLabel' => '{{hidden}}<label{{attrs}}>{{input}}{{text}}</label>',
					'legend' => '<legend>{{text}}</legend>',
					'multicheckboxTitle' => '<legend>{{text}}</legend>',
					'multicheckboxWrapper' => '<fieldset{{attrs}}>{{content}}</fieldset>',
					'option' => '<option value="{{value}}"{{attrs}}>{{text}}</option>',
					'optgroup' => '<optgroup label="{{label}}"{{attrs}}>{{content}}</optgroup>',
					'select' => '<select name="{{name}}"{{attrs}}>{{content}}</select>',
					'selectMultiple' => '<select name="{{name}}[]" multiple="multiple"{{attrs}}>{{content}}</select>',
					'radio' => '<input type="radio" name="{{name}}" value="{{value}}"{{attrs}}>',
					'radioWrapper' => '{{label}}',
					'textarea' => '<textarea name="{{name}}"{{attrs}}>{{value}}</textarea>',
					'submitContainer' => '<div class="submit">{{content}}</div>',
			]
	];
	
	/**
	 * ページネイション用ヘルパーメソッド
	 * 使い方はpostlinkと同一
	 * 
	 * @param unknown $title
	 * @param unknown $url
	 * @param array $options
	 * @return string
	 */
	public function postTag($title, $url = null, array $options = [], $tag = 'div')
	{
		$options += ['block' => null, 'confirm' => null];
		
		$requestMethod = 'POST';
		if (!empty($options['method'])) {
			$requestMethod = strtoupper($options['method']);
			unset($options['method']);
		}
		
		$confirmMessage = $options['confirm'];
		unset($options['confirm']);
		
		$formName = str_replace('.', '', uniqid('post_', true));
		$formOptions = [
				'name' => $formName,
				'style' => 'display:none;',
				'method' => 'post',
		];
		if (isset($options['target'])) {
			$formOptions['target'] = $options['target'];
			unset($options['target']);
		}
		$templater = $this->templater();
		
		$restoreAction = $this->_lastAction;
		$this->_lastAction($url);
		
		$action = $templater->formatAttributes([
				'action' => $this->Url->build($url),
				'escape' => false
		]);
		
		$out = $this->formatTemplate('formStart', [
				'attrs' => $templater->formatAttributes($formOptions) . $action
		]);
		$out .= $this->hidden('_method', [
				'value' => $requestMethod,
				'secure' => static::SECURE_SKIP
		]);
		$out .= $this->_csrfField();
		
		$fields = [];
		if (isset($options['data']) && is_array($options['data'])) {
			foreach (Hash::flatten($options['data']) as $key => $value) {
				$fields[$key] = $value;
				$out .= $this->hidden($key, ['value' => $value, 'secure' => static::SECURE_SKIP]);
			}
			unset($options['data']);
		}
		$out .= $this->secure($fields);
		$out .= $this->formatTemplate('formEnd', []);
		$this->_lastAction = $restoreAction;
		
		if ($options['block']) {
			if ($options['block'] === true) {
				$options['block'] = __FUNCTION__;
			}
			$this->_View->append($options['block'], $out);
			$out = '';
		}
		unset($options['block']);
		
		$onClick = 'document.' . $formName . '.submit();';
		if ($confirmMessage) {
			$options['onclick'] = $this->_confirm($confirmMessage, $onClick, '', $options);
		} else {
			$options['onclick'] = $onClick . ' ';
		}
		$options['onclick'] .= 'event.returnValue = false; return false;';
		
		$out .= $this->Html->tag($tag, $title, $options);
		
		return $out;
	}

	/**
	 * 標準POSTリンクの上書き　GET対応
	 * 
	 * @see \Cake\View\Helper\FormHelper::postLink()*/
    public function postLink($title, $url = null, array $options = [])
    {
        $options += ['block' => null, 'confirm' => null];

        $requestMethod = 'POST';
        if (!empty($options['method'])) {
            $requestMethod = strtoupper($options['method']);
            unset($options['method']);
        }

        $confirmMessage = $options['confirm'];
        unset($options['confirm']);

        $formName = str_replace('.', '', uniqid('post_', true));
        $formOptions = [
            'name' => $formName,
            'style' => 'display:none;',
            'method' => $requestMethod,
        ];
        if (isset($options['target'])) {
            $formOptions['target'] = $options['target'];
            unset($options['target']);
        }
        $templater = $this->templater();

        $restoreAction = $this->_lastAction;
        $this->_lastAction($url);

        $action = $templater->formatAttributes([
            'action' => $this->Url->build($url),
            'escape' => false
        ]);

        $out = $this->formatTemplate('formStart', [
            'attrs' => $templater->formatAttributes($formOptions) . $action
        ]);
        $out .= $this->hidden('_method', [
            'value' => $requestMethod,
            'secure' => static::SECURE_SKIP
        ]);
        $out .= $this->_csrfField();

        $fields = [];
        if (isset($options['data']) && is_array($options['data'])) {
            foreach (Hash::flatten($options['data']) as $key => $value) {
                $fields[$key] = $value;
                $out .= $this->hidden($key, ['value' => $value, 'secure' => static::SECURE_SKIP]);
            }
            unset($options['data']);
        }
        $out .= $this->secure($fields);
        $out .= $this->formatTemplate('formEnd', []);
        $this->_lastAction = $restoreAction;

        if ($options['block']) {
            if ($options['block'] === true) {
                $options['block'] = __FUNCTION__;
            }
            $this->_View->append($options['block'], $out);
            $out = '';
        }
        unset($options['block']);

        $url = '#';
        $onClick = 'document.' . $formName . '.submit();';
        if ($confirmMessage) {
            $options['onclick'] = $this->_confirm($confirmMessage, $onClick, '', $options);
        } else {
            $options['onclick'] = $onClick . ' ';
        }
        $options['onclick'] .= 'event.returnValue = false; return false;';

        $out .= $this->Html->link($title, $url, $options);

        return $out;
    }
    
    /**
	 * 空のリンクと対応するフォームを作成するメソッド
	 * 使い方はpostlinkと同一
	 * onclickは別途javascriptで実装すること
	 * 
	 * @param unknown $title
	 * @param unknown $url
	 * @param array $options
	 * @return postlinkのAタグにdata-target-form="#フォームのid"を付加したもの
	 */
   public function linkWithForm($title, $url = null, array $options = [])
    {
        $options += ['block' => null, 'confirm' => null];

        $requestMethod = 'POST';
        if (!empty($options['method'])) {
            $requestMethod = strtoupper($options['method']);
            unset($options['method']);
        }

        $confirmMessage = $options['confirm'];
        unset($options['confirm']);

        $formName = str_replace('.', '', uniqid('post_', true));
        $formId = $this->_id('form', 'portal');
        $formOptions = [
            'name' => $formName,
			'id' => $formId,
        	'style' => 'display:none;',
            'method' => 'post',
        ];
        if (isset($options['target'])) {
            $formOptions['target'] = $options['target'];
            unset($options['target']);
        }
        $templater = $this->templater();

        $restoreAction = $this->_lastAction;
        $this->_lastAction($url);

        $action = $templater->formatAttributes([
            'action' => $this->Url->build($url),
            'escape' => false
        ]);

        $out = $this->formatTemplate('formStart', [
            'attrs' => $templater->formatAttributes($formOptions) . $action
        ]);
        $out .= $this->hidden('_method', [
            'value' => $requestMethod,
            'secure' => static::SECURE_SKIP
        ]);
        $out .= $this->_csrfField();

        $fields = [];
        if (isset($options['data']) && is_array($options['data'])) {
            foreach (Hash::flatten($options['data']) as $key => $value) {
                $fields[$key] = $value;
                $out .= $this->hidden($key, ['value' => $value, 'secure' => static::SECURE_SKIP]);
            }
            unset($options['data']);
        }
        $out .= $this->secure($fields);
        $out .= $this->formatTemplate('formEnd', []);
        $this->_lastAction = $restoreAction;

        if ($options['block']) {
            if ($options['block'] === true) {
                $options['block'] = __FUNCTION__;
            }
            $this->_View->append($options['block'], $out);
            $out = '';
        }
        unset($options['block']);

        $url = '#';
        $options['data-target-form'] = '#'.$formId;
        
        $out .= $this->Html->link($title, $url, $options);

        return $out;
    }
}
