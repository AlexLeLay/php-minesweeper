<?php

function moveCursorAt(int $row, int $col): void {
	echo "\033[{$row};{$col}H";
} 

function clearLine(int $type): void {
	echo "\033[{$type}K";
}

function getTerminalSize(): array {
		$output = [];
		exec('mode con', $output);

		$width = 0;
		$height = 0;


		foreach ($output as $line) {

			if (preg_match('/(Columns|Colonnes)[^0-9]*([0-9]+)/i', $line, $m)) {
				$width = (int)$m[2];
			}

			if (preg_match('/(Lines|Lignes)[^0-9]*([0-9]+)/i', $line, $m)) {
				$height = (int)$m[2];
			}
		}
		return [$width, $height];
}

function clearScreen(): void {
	echo "\033[2J\033[3J\033[H";
}

function requiredSize(int $rows, int $cols): array {
	return [
		'width' => (int)ceil($cols * 1.25),
		'height' => (int)ceil($rows * 1.5),
	];
}

function printTitle(): void {
	[$width, $height] = getTerminalSize();

	$title = "\033[32mPHP Minesweeper\033[0m\n";
	$titleText = "PHP Minesweeper";

	echo str_repeat(" ", max(0, intval(($width - strlen($titleText)) / 2))) . $title;
}