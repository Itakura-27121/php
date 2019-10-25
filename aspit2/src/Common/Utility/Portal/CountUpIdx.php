<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Utility\Portal;

class CountUpIdx{
	private $i = 0;
	public function __toString(){
		return (string)++$this->i;
	}
}