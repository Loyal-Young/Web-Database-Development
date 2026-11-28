<?php
/**
 * NKU观球台 · BracketController.php
 * 所属模块：淘汰赛。
 * MVC 层级：Controller（控制器）。
 * 实际职责：读取淘汰赛数据，组织决赛两侧晋级分支及季军赛并交给视图展示。
 */

declare(strict_types=1);

final class BracketController
{
    public function __construct(private BracketModel $model, private CommunityModel $community)
    {
    }

    public function show(): void
    {
        $matches = $this->model->matches();
        $finalMatch = $matches[104] ?? null;
        $thirdMatch = $matches[103] ?? null;

        $leftRounds = [1 => [], 2 => [], 3 => [], 4 => []];
        $rightRounds = [1 => [], 2 => [], 3 => [], 4 => []];

        if ($finalMatch) {
            if (!empty($finalMatch['home_previous'])) {
                $leftRounds = $this->collectBranch($matches, (int)$finalMatch['home_previous'], 4);
            }
            if (!empty($finalMatch['away_previous'])) {
                $rightRounds = $this->collectBranch($matches, (int)$finalMatch['away_previous'], 4);
            }
        }

        render('bracket', [
            'team' => $this->community->team(),
            'matches' => $matches,
            'leftRounds' => $leftRounds,
            'rightRounds' => $rightRounds,
            'finalMatch' => $finalMatch,
            'thirdMatch' => $thirdMatch,
        ]);
    }

    private function collectBranch(array $matches, int $matchNumber, int $depth): array
    {
        $rounds = [1 => [], 2 => [], 3 => [], 4 => []];
        if (!isset($matches[$matchNumber]) || $depth < 1) {
            return $rounds;
        }
        $match = $matches[$matchNumber];
        $rounds[$depth][] = $match;
        if ($depth > 1) {
            if (!empty($match['home_previous'])) {
                $sub = $this->collectBranch($matches, (int)$match['home_previous'], $depth - 1);
                for ($d = 1; $d < $depth; $d++) {
                    $rounds[$d] = array_merge($rounds[$d], $sub[$d]);
                }
            }
            if (!empty($match['away_previous'])) {
                $sub = $this->collectBranch($matches, (int)$match['away_previous'], $depth - 1);
                for ($d = 1; $d < $depth; $d++) {
                    $rounds[$d] = array_merge($rounds[$d], $sub[$d]);
                }
            }
        }
        return $rounds;
    }
}
