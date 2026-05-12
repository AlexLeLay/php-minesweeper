<?php
sapi_windows_vt100_support(STDOUT, true);
define("BOMB_PERCENTAGE", 10);
define("ROWS", 10);
define("COLS", 10);

require_once "./helpers.php";

$difficulty = null;

enum Difficulty {
	case Easy;
	case Medium;
	case Hard;

	public function config(): array
	{
		return match ($this) {
			self::Easy => [
				'Row' => 1,
				'Col' => 1,
				'Bomb_percentage' => 1,
			],

			self::Medium => [
				'Row' => 1.5,
				'Col' => 1.5,
				'Bomb_percentage' => 1.5,
			],

			self::Hard => [
				'Row' => 1.75,
				'Col' => 1.75,
				'Bomb_percentage' => 2,
			],
		};
	}
}

enum Cell {
	case Empty;
	case Bomb;
}

enum State {
	case Open;
	case Closed;
	case Flagged;
}

$isGameRunning = true;
$isFirstMove = true;
$areBombsPlaced = false;

function generateField(int $rows, int $cols): array {
	$grid = [];

	for ($row = 0; $row < $rows; $row++) {
		for ($col = 0; $col < $cols; $col++) {
			$grid[$row][$col]['type'] = Cell::Empty;
			$grid[$row][$col]['state'] = State::Closed;
		}
	}

	return $grid;
}

function placeBombs(array &$grid, int $rows, int $cols, int $safeRow, int $safeCol): void {

    for ($row = 0; $row < $rows; $row++) {
        for ($col = 0; $col < $cols; $col++) {
            if ($row === $safeRow && $col === $safeCol) {
                continue;
            }
            $grid[$row][$col]['type'] = (rand(1, 100)) < BOMB_PERCENTAGE ? Cell::Bomb : Cell::Empty;
        }
    }
}

function printField(array $grid): void {
	echo "   ";
	for ($col = 0; $col < count($grid[0]); $col++) {
		echo "\033[32m";
		if (($col + 1) < 10) {
			echo " " . ($col + 1) . " ";
		} else {
			echo ($col + 1) . " ";
		}
		echo "\033[0m";
	}
	echo PHP_EOL;

	for ($row = 0; $row < count($grid); $row++) {
		echo "\033[32m";
		if (($row + 1) < 10) {
			echo ($row + 1) . "  ";
		} else {
			echo ($row + 1) . " ";
		}
		echo "\033[0m";

		for ($col = 0; $col < count($grid[$row]); $col++) {
			echo "\033[47m";
			$cell = $grid[$row][$col];
			$neighborsCount = countNeighbors($grid, $row, $col);

			if ($cell['state'] == State::Open) {
				if ($cell['type'] == Cell::Bomb) {
					echo "\033[31m\033[100m * \033[0m\033[47m";
				} else {
					if ($neighborsCount === 0) {
						echo "   ";
					} else {
						$color = match($neighborsCount) {
							1 => "\033[34m",
							2 => "\033[32m",
							3 => "\033[31m",   
							4 => "\033[36m",
							5 => "\033[35m",
							default => "\033[33m"
						};
						echo $color . " " . $neighborsCount . " \033[0m";
					}
				}
			} else {
				if ($cell['state'] == State::Closed) {
					echo "\033[33m # \033[0m";
				} elseif ($cell['state'] == State::Flagged) {
					echo "\033[31m\033[100m F \033[0m\033[47m";
				}
			}
		}
		echo "\033[40m";
		echo PHP_EOL;
	}
}

function countNeighbors($grid, $row, $col): int {
	$neighborsCount = 0;
	for ($drow = -1; $drow <= 1; $drow++) {
		for ($dcol = -1; $dcol <= 1; $dcol++) {
			if ($drow !== 0 || $dcol !== 0) {
				$nrow = $row + $drow;
				$ncol = $col + $dcol;
				
				if ($nrow >= 0 && $nrow < count($grid) && $ncol >= 0 && $ncol < count($grid[$nrow])) {
					if ($grid[$nrow][$ncol]['type'] === Cell::Bomb) $neighborsCount++;
				}
			}
		}
	}
	
	
	return $neighborsCount;
}

function quitGame(): void {
	echo "\033[0m";
	exit;
}

function resetGame(): void {
	
}



function flag(array &$grid, int $row, int $col): void {
	if ($row < 0 || $row >= count($grid) || $col < 0 || $col >= count($grid[0])) {
		return;
	}

	if ($grid[$row][$col]['state'] === State::Open) {
		return;
	}

	if ($grid[$row][$col]['state'] === State::Closed) {
		$grid[$row][$col]['state'] = State::Flagged;
	} else {
		$grid[$row][$col]['state'] = State::Closed;
	}
}

function reveal(array &$grid, int $row, int $col): bool {
    if ($row < 0 || $row >= count($grid) || $col < 0 || $col >= count($grid[0])) {
        return false;
    }

    $cell = &$grid[$row][$col];

    if ($cell['state'] !== State::Closed) {
        return false;
    }

    $cell['state'] = State::Open;

    if ($cell['type'] === Cell::Bomb) {
        return true;
    }
	
	revealAdjacentsEmptyCells($grid, $row, $col);

    return false;
}

function revealAllBombs(array &$grid): void {
	for ($row = 0; $row < count($grid); $row++) {
		for ($col = 0; $col < count($grid[$row]); $col++) {
			if ($grid[$row][$col]['type'] === Cell::Bomb) {
				$grid[$row][$col]['state'] = State::Open;
			}
		}
	}
}

function revealAdjacentsEmptyCells(array &$grid, int $row, int $col): void {
    if (countNeighbors($grid, $row, $col) !== 0) {
        return;
    }

    for ($drow = -1; $drow <= 1; $drow++) {
        for ($dcol = -1; $dcol <= 1; $dcol++) {
            if ($drow === 0 && $dcol === 0) continue;

            $nrow = $row + $drow;
            $ncol = $col + $dcol;

            if ($nrow >= 0 && $nrow < count($grid) && $ncol >= 0 && $ncol < count($grid[$nrow])) {
                if ($grid[$nrow][$ncol]['state'] === State::Closed && $grid[$nrow][$ncol]['type'] !== Cell::Bomb) {
                    $grid[$nrow][$ncol]['state'] = State::Open;
                    revealAdjacentsEmptyCells($grid, $nrow, $ncol);
                }
            }
        }
    }
}

function isGameWon(array &$grid): bool {
		for ($row = 0; $row < count($grid); $row++) {
		for ($col = 0; $col < count($grid[$row]); $col++) {
			if ($grid[$row][$col]['type'] !== Cell::Bomb && $grid[$row][$col]['state'] !== State::Open) {
				return false;
			}
		}
	}
	return true;
}

$eraseTypes = [ 
	"left" => 1,
	"right" => 0,
	"whole" => 2
];

$difficulties = [
	'Easy' => Difficulty::Easy,
	'Medium' => Difficulty::Medium,
	'Hard' => Difficulty::Hard,
];



while (true) {
clearScreen();

printTitle();
	[$width, $height] = getTerminalSize();

	moveCursorAt(3, 1);
	clearLine($eraseTypes["whole"]);

	$line = 3;
	
	$maxPad = 0;
	foreach ($difficulties as $name => $diff) {
		if (strlen($name) > $maxPad) {
			$maxPad = strlen($name);
		}
	}
	foreach ($difficulties as $name => $diff) {

		$config = $diff->config();

		$rows = (int)($config['Row'] * ROWS);
		$cols = (int)($config['Col'] * COLS);

		$req = requiredSize($rows, $cols);

		$ok = ($width >= $req['width'] && $height >= $req['height']);

		$color = $ok ? "\033[32m" : "\033[31m";
		$status = $ok ? "OK " : "NO ";

		moveCursorAt($line, 1);
		clearLine($eraseTypes["whole"]);


		$namePad = $maxPad + 1;
		$statusPad = strlen($status) + 1;

		echo
			"{$color}"
			. str_pad($status, $statusPad)
			. "\033[0m "
			. str_pad($name, $namePad)
			. " → "
			. "{$rows} x {$cols} required size "
			. "{$req['width']} x {$req['height']}";
		$line++;
	}

	moveCursorAt($line + 1, 1);
	clearLine($eraseTypes["whole"]);
	echo "Current size: {$width} x {$height}\n";

	if ($width >= 1 && $height >= 1) {
		break;
	}

	usleep(200000);
}


$input = trim(readline("Choose difficulty (easy/medium/hard): "));
switch (strtolower($input)) {
	case "e":
	case "easy":
		$difficulty = Difficulty::Easy;
		$isDifficultySelected = true;
		break;
	case "m":
	case "medium":
		$difficulty = Difficulty::Medium;
		$isDifficultySelected = true;
		break;
	case "h":
	case "hard":
		$difficulty = Difficulty::Hard;
		$isDifficultySelected = true;
		break;
	
}

$config = $difficulty->config();
$rows = $config['Row'] * ROWS;
$cols = $config['Col'] * COLS;


$bombPercentage = $config['Bomb_percentage'] * BOMB_PERCENTAGE;
$field = generateField($rows, $cols);

while($isGameRunning && $isDifficultySelected) {
	clearScreen();
	printTitle();
	echo "\n";
	printField($field);
	echo "\n";
	if (isGameWon($field)) {
		echo "\n\033[32mYou won!\033[0m\n";
		quitGame();
	}
	$input = trim(readline("Enter row and col (or flag/f row col): "));
	$parts = explode(' ', $input);

	if (count($parts) > 3) {
		echo "Invalid input\n";
		continue;
	} else {
		if (count($parts) === 1) {
			switch (strtolower($parts[0])) {
				case "pause":
				case "p":
				pauseGame();
				break;
				case "quit":
				case "q":
				quitGame();
				break;
				case "reset":
				case "r":
				resetGame();
				break;
			}	
		}
		if (count($parts) === 2) {
			$row = (int)$parts[0] - 1;
			$col = (int)$parts[1] - 1;
			if ($isFirstMove) {
				placeBombs($field, $rows, $cols, $row, $col);
				$isFirstMove = false;
			}

			$hitBomb = reveal($field, $row, $col);
			if ($hitBomb) {
				revealAllBombs($field);
				clearScreen();
				printTitle();
				printField($field);
				echo "\n\033[31mYou lost! Hit a bomb.\033[0m\n";
				quitGame();
			}
		}
		if (count($parts) === 3 && (strtolower($parts[0]) === "f" || strtolower($parts[0]) === "flag")) {
			$row = (int)$parts[1] - 1;
			$col = (int)$parts[2] - 1;
			flag($field, $row, $col);
		}
		
	}

	echo "\033[0;0H";
}
