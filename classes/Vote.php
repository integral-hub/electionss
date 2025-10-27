<?php
require_once "Database.php";

class Vote {
    private $conn;

    public function __construct() {
        $this->conn = (new Database())->getConnection();
    }

    /**
     * ✅ Cast a vote for a candidate by a voter
     */
public function castVote($user_id, $candidate_ids = []) {
    // Ensure candidate_ids is an array
    if (!is_array($candidate_ids) || empty($candidate_ids)) {
        return ['status' => false, 'message' => 'No candidates selected.'];
    }

    // Check if voter has already voted
    if ($this->hasVoted($user_id)) {
        return ['status' => false, 'message' => 'You have already voted.'];
    }

    // Begin transaction for safety
    $this->conn->beginTransaction();

    try {
        $stmt = $this->conn->prepare("
            INSERT INTO votes (voter_id, candidate_id, created_at)
            VALUES (:user_id, :candidate_id, NOW())
        ");

        foreach ($candidate_ids as $candidate_id) {
            $stmt->execute([
                ':user_id' => $user_id,
                ':candidate_id' => $candidate_id
            ]);
        }

        $this->conn->commit();

        return ['status' => true, 'message' => 'Votes submitted successfully.'];

    } catch (Exception $e) {
        $this->conn->rollBack();
        return ['status' => false, 'message' => 'Failed to submit votes. Please try again.'];
    }
}


    /**
     * ✅ Get total vote results (only valid votes)
     */
    public function getResults() {
        $stmt = $this->conn->query("
            SELECT 
                p.name AS position, 
                c.name AS candidate, 
                COUNT(v.id) AS votes
            FROM candidates c
            LEFT JOIN votes v ON c.id = v.candidate_id AND v.is_valid = 1
            JOIN positions p ON c.position_id = p.id
            GROUP BY c.id, p.name, c.name
            ORDER BY p.id ASC, votes DESC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * ✅ Get total number of valid votes
     */
public function getTotalVotes() {
    $stmt = $this->conn->query("SELECT COUNT(DISTINCT voter_id) AS total FROM votes WHERE is_valid = 1");
    return $stmt->fetch(PDO::FETCH_ASSOC)['total'];
}


    /**
     * ✅ Get all valid votes made by a voter (for confirmation or summary)
     */
    public function getVotesByVoter($user_id) {
        $stmt = $this->conn->prepare("
            SELECT 
                p.name AS position, 
                c.name AS candidate
            FROM votes v
            JOIN candidates c ON v.candidate_id = c.id
            JOIN positions p ON c.position_id = p.id
            WHERE v.voter_id = :user_id
            ORDER BY p.id ASC
        ");
        $stmt->execute([':user_id' => $user_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * ✅ Check if a voter has any valid votes
     */
    public function hasVoted($user_id) {
        $stmt = $this->conn->prepare("SELECT COUNT(*) AS total FROM votes WHERE voter_id = :user_id");
        $stmt->execute([':user_id' => $user_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC)['total'] > 0;
    }

    /**
     * ✅ Generate Chart.js friendly data (only valid votes)
     */
    public function getChartData() {
        $rows = $this->getResults();
        $labels = [];
        $votes = [];
        $colors = [];

        foreach ($rows as $r) {
            $labels[] = $r['position'] . ' - ' . $r['candidate'];
            $votes[] = (int)$r['votes'];
            // random pastel-ish color
            $r1 = rand(50, 200);
            $r2 = rand(50, 200);
            $r3 = rand(50, 200);
            $colors[] = sprintf('rgba(%d, %d, %d, 0.7)', $r1, $r2, $r3);
        }

        return [
            'labels' => $labels,
            'votes'  => $votes,
            'colors' => $colors
        ];
    }
    public function getChartDataGroupedByPosition() {
    $positions = (new Position())->getAll();
    $chartData = [];

    $colors = ['#1f77b4','#ff7f0e','#2ca02c','#d62728','#9467bd','#8c564b','#e377c2','#7f7f7f','#bcbd22','#17becf'];

    foreach ($positions as $pos) {
        $candidates = (new Candidate())->getByPosition($pos['id']);
        $posCandidates = [];

        $colorIndex = 0;
        foreach ($candidates as $c) {
            $votesCount = $this->getVotesByCandidate($c['id']);
            $posCandidates[] = [
                'name' => $c['name'],
                'votes' => (int)$votesCount,
                'color' => $colors[$colorIndex % count($colors)]
            ];
            $colorIndex++;
        }

        $chartData[] = [
            'position' => $pos['name'],
            'candidates' => $posCandidates
        ];
    }

    return $chartData;
}
// Vote.php
public function getVotesByCandidate($candidateId) {
    $stmt = $this->conn->prepare("
        SELECT COUNT(*) as total 
        FROM votes 
        WHERE candidate_id = :candidate_id 
          AND is_valid = 1
    ");
    $stmt->execute([':candidate_id' => $candidateId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return $row ? (int)$row['total'] : 0;
}

public function getChartDataGroupedByPositionChunked($chunkSize = 4) {
    $positions = (new Position())->getAll();
    $colors = ['#1f77b4','#ff7f0e','#2ca02c','#d62728','#9467bd','#8c564b','#e377c2','#7f7f7f','#bcbd22','#17becf'];

    $chartData = [];
    foreach ($positions as $pos) {
        $candidates = (new Candidate())->getByPosition($pos['id']);
        $chunks = array_chunk($candidates, $chunkSize);

        foreach ($chunks as $chunkIndex => $chunk) {
            $labels = [];
            $votes = [];
            $bgColors = [];

            foreach ($chunk as $i => $c) {
                $labels[] = $c['name'];
                $votes[] = $this->getVotesByCandidate($c['id']);
                $bgColors[] = $colors[$i % count($colors)];
            }

            $chartData[] = [
                'position' => $pos['name'] . ($chunkIndex > 0 ? " (cont.)" : ""),
                'labels' => $labels,
                'votes' => $votes,
                'colors' => $bgColors
            ];
        }
    }

    return $chartData;
}



}
?>
