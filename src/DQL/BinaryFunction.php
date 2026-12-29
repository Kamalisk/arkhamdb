<?php

namespace App\DQL;

use Doctrine\ORM\Query\AST\Functions\FunctionNode;
use Doctrine\ORM\Query\TokenType;

/**
 * "BINARY" "(" StringPrimary ")"
 */
class BinaryFunction extends FunctionNode {

    public $stringPrimary;

    /**
     * @override
     */
    public function getSql(\Doctrine\ORM\Query\SqlWalker $sqlWalker): string {
		return 'binary ' . $this->stringPrimary->dispatch($sqlWalker);
    }

    /**
     * @override
     */
    public function parse(\Doctrine\ORM\Query\Parser $parser): void {
        $parser->match(TokenType::T_IDENTIFIER);
        $parser->match(TokenType::T_OPEN_PARENTHESIS);
        $this->stringPrimary = $parser->StringPrimary();
        $parser->match(TokenType::T_CLOSE_PARENTHESIS);
    }

}