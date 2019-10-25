<?php

namespace App\Controller\Food\Xxx03test\MemoryTest;


trait MemoryTestTrait_087
{
    public function selectExistListOfKigyo_087(string $fcmode, string $tenpoKubun, string $baseDate): bool
    {
        $criteria = [
            'fcmode'     => $fcmode,
            'tenpoKubun' => $tenpoKubun,
            'baseDate'   => $baseDate,
            'codeFrom'   => 0,
            'codeTo'     => 99999999,
            'name'       => '',
        ];
        $stmt = $this->createStatementOfKigyo_087($criteria);

        //存在チェック
        return $stmt !== '';
    }

    private function createStatementOfKigyo_087(array $criteria): string
    {
        //条件のデフォルト値をマージ
        //条件の詳細確認
        //・コード（From・To）
        $criteria['codeFrom'] = ctype_digit($criteria['codeFrom']) ? (int)$criteria['codeFrom'] : 0;
        $criteria['codeTo'] = ctype_digit($criteria['codeTo']) ? (int)$criteria['codeTo'] : 9999;

        //SQL構築
        $sql = '';
        $sql .= 'SELECT';
        $sql .= ' [M_企業].[企業CD]';
        $sql .= ',[M_企業].[企業略称]';
        $sql .= ',[M_企業].[企業名称]';
        $sql .= ' FROM [M_企業] WITH(NOLOCK)';
        $sql .= ' INNER JOIN ';
        $sql .= '(';
        $sql .= '$this->getSelectedKigyoSubQuery($criteria[fcmode], $criteria[tenpoKubun], $criteria[baseDate], prefix)';
        $sql .= ') AS 抽出企業';
        $sql .= ' ON 抽出企業.[企業CD] = [M_企業].[企業CD]';
        $sql .= ' WHERE [M_企業].[企業CD] BETWEEN :codeFrom AND :codeTo';
        if ($criteria['name'] !== '') {
            $sql .= ' AND ([M_企業].[企業名称] LIKE :nameLike OR [M_企業].[企業略称] LIKE :nameLike)';
        }
        $sql .= ' ORDER BY';
        $sql .= ' 抽出企業.[ソート用企業]';
        return $sql;
    }
}
