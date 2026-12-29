<?php

namespace App\DQL;

use Doctrine\ORM\Query\AST\Functions\FunctionNode;
use Doctrine\ORM\Query\TokenType;

/**
 * "POWER" "(" IntegerPrimary "," IntegerPrimary ")"
 */
class PowerFunction extends FunctionNode {

	public $basePrimary;
	public $exponentPrimary;

	/**
	 * @override
	 */
	public function getSql(\Doctrine\ORM\Query\SqlWalker $sqlWalker): string {
		return sprintf(
				"POW(%s,%s)",
				$this->basePrimary->dispatch($sqlWalker),
				$this->exponentPrimary->dispatch($sqlWalker)
				);
	}

	/**
	 * @override
	 */
	public function parse(\Doctrine\ORM\Query\Parser $parser): void {
		$parser->match(TokenType::T_IDENTIFIER);
		$parser->match(TokenType::T_OPEN_PARENTHESIS);
		$this->basePrimary = $parser->StringExpression();
		$parser->match(TokenType::T_COMMA);
		$this->exponentPrimary = $parser->ArithmeticPrimary();
		$parser->match(TokenType::T_CLOSE_PARENTHESIS);
	}

}