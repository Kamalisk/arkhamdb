<?php

namespace App\DQL;

use Doctrine\ORM\Query\AST\Functions\FunctionNode;
use Doctrine\ORM\Query\TokenType;

/**
 * "REPLACE" "(" StringPrimary "," StringSecondary "," StringThird ")"
 *
 * 
 * @link    www.prohoney.com
 * @since   2.0
 * @author  Igor Aleksejev
 */
class ReplaceFunction extends FunctionNode {

    public $stringPrimary;
    public $stringSecondary;
    public $stringThird;

    /**
     * @override
     */
    public function getSql(\Doctrine\ORM\Query\SqlWalker $sqlWalker): string {
		return 'REPLACE(' .
		            $this->stringPrimary->dispatch($sqlWalker) . ', ' .
		            $this->stringSecondary->dispatch($sqlWalker) . ', ' .
					$this->stringThird->dispatch($sqlWalker) .
		        ')';
/*        return $sqlWalker->getConnection()->getDatabasePlatform()->getReplaceExpression(
                        $this->stringPrimary, $this->stringSecondary, $this->stringThird
        );*/
    }

    /**
     * @override
     */
    public function parse(\Doctrine\ORM\Query\Parser $parser): void {
        $parser->match(TokenType::T_IDENTIFIER);
        $parser->match(TokenType::T_OPEN_PARENTHESIS);
        $this->stringPrimary = $parser->StringPrimary();
        $parser->match(TokenType::T_COMMA);
        $this->stringSecondary = $parser->StringPrimary();
        $parser->match(TokenType::T_COMMA);
        $this->stringThird = $parser->StringPrimary();
        $parser->match(TokenType::T_CLOSE_PARENTHESIS);
    }

}